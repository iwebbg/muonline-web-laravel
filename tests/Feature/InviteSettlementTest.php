<?php

namespace Tests\Feature;

use App\Economy\Actions\AdjustWalletBalance;
use App\Economy\WalletCurrency;
use App\Economy\WalletTransactionType;
use App\Models\AccountSignup;
use App\Models\Referral;
use App\Models\WalletTransaction;
use App\Models\WelcomeBonus;
use App\Referrals\Actions\RecordAccountAddress;
use App\Referrals\Actions\SettleReferral;
use App\Referrals\Actions\SettleWelcomeBonus;
use App\Referrals\InviteRejectionReason;
use App\Referrals\InviteRewardStatus;
use App\Referrals\InviteWaitReason;
use App\Referrals\ReferralSettingReader;
use App\Referrals\ReferralSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Ramsey\Uuid\Uuid;
use Tests\Support\InteractsWithInviteAccounts;
use Tests\TestCase;

/**
 * Verifies that welcome bonuses and invites are paid once, and only to eligible accounts.
 */
final class InviteSettlementTest extends TestCase
{
    use InteractsWithInviteAccounts;
    use LazilyRefreshDatabase;

    /**
     * Creates the isolated game accounts used by every scenario.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareInviteAccounts();
    }

    /**
     * Confirms repeated scheduler runs pay the welcome bonus once.
     */
    public function test_welcome_bonus_is_paid_exactly_once(): void
    {
        $this->savePolicy();
        $bonus = $this->addWelcomeBonus('newhero');
        $this->setHero('newhero', level: 49);

        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(0, $this->creditsOf('newhero'));
        $this->assertSame(InviteWaitReason::Progress, $bonus->refresh()->waiting_for);

        $this->setHero('newhero', level: 50);
        $this->artisan('invites:settle')->assertSuccessful();
        $this->artisan('invites:settle')->assertSuccessful();

        $this->assertSame(InviteRewardStatus::Paid, $bonus->refresh()->status);
        $this->assertSame(50, $this->creditsOf('newhero'));
        $this->assertSame(1, WalletTransaction::query()->count());
        $this->assertSame(WalletTransaction::query()->sole()->getKey(), $bonus->wallet_transaction_id);
    }

    /**
     * Confirms the database itself refuses a second bonus or a second referrer for one account.
     */
    public function test_database_refuses_duplicate_rewards_for_one_account(): void
    {
        WelcomeBonus::factory()->create(['account_id' => 'newhero']);
        Referral::factory()->create(['invited_account_id' => 'newhero']);

        try {
            WelcomeBonus::factory()->create(['account_id' => 'newhero']);
            $this->fail('A second welcome bonus must be refused.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(1, WelcomeBonus::query()->count());
        }

        $this->expectException(UniqueConstraintViolationException::class);
        Referral::factory()->create(['invited_account_id' => 'newhero']);
    }

    /**
     * Confirms nothing is paid before the email is confirmed or while the program is off.
     */
    public function test_unconfirmed_email_and_disabled_program_are_not_paid(): void
    {
        $setting = $this->savePolicy();
        $this->addWelcomeBonus('newhero');
        $this->setHero('newhero', level: 100);
        AccountSignup::query()->update(['verified_at' => null]);

        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(0, $this->creditsOf('newhero'));

        AccountSignup::query()->update(['verified_at' => now()]);
        $setting->update(['settings' => ReferralSettings::defaults()->toArray()]);
        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(0, $this->creditsOf('newhero'));
        $this->assertSame(InviteRewardStatus::Pending, WelcomeBonus::query()->sole()->status);
    }

    /**
     * Confirms temporary email domains and their subdomains earn neither reward.
     */
    public function test_temporary_email_is_rejected_with_a_reason(): void
    {
        $this->savePolicy(['blockedEmailDomains' => ['mailinator.com']]);
        $this->addGameAccount('inviter', '203.0.113.1');
        $bonus = $this->addWelcomeBonus('tempone', email: 'x@mailinator.com');
        $referral = $this->addReferral('temptwo', ipAddress: '198.51.100.11', email: 'x@eu.mailinator.com');
        $this->setHero('tempone', resets: 9);
        $this->setHero('temptwo', resets: 9);

        $this->artisan('invites:settle')->assertSuccessful();

        $this->assertSame(InviteRejectionReason::DisposableEmail, $bonus->refresh()->rejection_reason);
        $this->assertSame(InviteRejectionReason::DisposableEmail, $referral->refresh()->rejection_reason);
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    /**
     * Confirms only the configured number of accounts from one network receives the welcome bonus.
     */
    public function test_welcome_bonus_respects_the_address_limit(): void
    {
        $this->savePolicy(['welcomeMaximumPerAddress' => 2]);

        foreach (['first', 'second', 'third'] as $accountId) {
            $this->addWelcomeBonus($accountId, '198.51.100.7');
            $this->setHero($accountId, level: 60);
        }

        $this->artisan('invites:settle')->assertSuccessful();

        $this->assertSame(2, WelcomeBonus::query()->where('status', InviteRewardStatus::Paid)->count());
        $this->assertSame(
            InviteRejectionReason::AddressLimit,
            WelcomeBonus::query()->where('account_id', 'third')->sole()->rejection_reason,
        );
        $this->assertSame(0, $this->creditsOf('third'));
    }

    /**
     * Confirms an account blocked by moderation receives nothing.
     */
    public function test_blocked_accounts_are_rejected(): void
    {
        $this->savePolicy();
        $this->addGameAccount('inviter', '203.0.113.1', blocked: true);
        $bonus = $this->addWelcomeBonus('blocked1');
        $referral = $this->addReferral('friend01', ipAddress: '198.51.100.11');
        $this->setHero('blocked1', level: 60);
        $this->setHero('friend01', resets: 5);
        $this->gameDatabase()->table('MEMB_INFO')->where('memb___id', 'blocked1')->update(['bloc_code' => '1']);

        $this->artisan('invites:settle')->assertSuccessful();

        $this->assertSame(InviteRejectionReason::BlockedAccount, $bonus->refresh()->rejection_reason);
        $this->assertSame(InviteRejectionReason::BlockedAccount, $referral->refresh()->rejection_reason);
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    /**
     * Confirms the invite waits for the required resets and then pays both sides once.
     */
    public function test_referral_pays_both_friends_after_the_required_resets(): void
    {
        $this->savePolicy();
        $this->addGameAccount('inviter', '203.0.113.1');
        $referral = $this->addReferral('friend01');
        $this->setHero('friend01', level: 400, resets: 4);

        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(InviteWaitReason::Progress, $referral->refresh()->waiting_for);
        $this->assertSame(0, WalletTransaction::query()->count());

        $this->setHero('friend01', resets: 5);
        $this->artisan('invites:settle')->assertSuccessful();
        $this->artisan('invites:settle')->assertSuccessful();

        $this->assertSame(InviteRewardStatus::Paid, $referral->refresh()->status);
        $this->assertSame(100, $this->creditsOf('inviter'));
        $this->assertSame(50, $this->creditsOf('friend01'));
        $this->assertSame(2, WalletTransaction::query()->count());
        $this->assertSame(100, $referral->referrer_credits);
        $this->assertSame(5, $referral->settings_snapshot['requiredResets']);
    }

    /**
     * Confirms a young account waits until it reaches the configured age.
     */
    public function test_referral_waits_for_the_account_age(): void
    {
        $this->savePolicy(['minimumAccountAgeDays' => 3]);
        $this->addGameAccount('inviter', '203.0.113.1');
        $referral = $this->addReferral('friend01');
        $this->setHero('friend01', resets: 5);

        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(InviteWaitReason::AccountAge, $referral->refresh()->waiting_for);

        $this->travel(3)->days();
        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(InviteRewardStatus::Paid, $referral->refresh()->status);
    }

    /**
     * Confirms one shared network is enough for refusal, even when it comes from a later sign-in.
     */
    public function test_same_address_is_rejected_unless_the_check_is_off(): void
    {
        $setting = $this->savePolicy();
        $this->addGameAccount('inviter', '203.0.113.1');
        $sharedReferral = $this->addReferral('friend01', ipAddress: '198.51.100.11');
        $this->app->make(RecordAccountAddress::class)->handle('friend01', '203.0.113.1');
        $this->setHero('friend01', resets: 5);

        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(InviteRejectionReason::SameAddress, $sharedReferral->refresh()->rejection_reason);

        $setting->update(['settings' => [...$setting->settings, 'rejectSameAddress' => false]]);
        $allowedReferral = $this->addReferral('friend02', ipAddress: '203.0.113.1');
        $this->setHero('friend02', resets: 5);
        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(InviteRewardStatus::Paid, $allowedReferral->refresh()->status);
    }

    /**
     * Confirms a second account with the same mailbox counts as inviting yourself.
     */
    public function test_own_invite_is_rejected(): void
    {
        $this->savePolicy();
        $this->addGameAccount('inviter', '203.0.113.1', 'player.one@gmail.com');
        $referral = $this->addReferral('second01', email: 'playerone+mu@gmail.com');
        $this->setHero('second01', resets: 5);

        $this->artisan('invites:settle')->assertSuccessful();

        $this->assertSame(InviteRejectionReason::SelfInvite, $referral->refresh()->rejection_reason);
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    /**
     * Confirms the total limit refuses further invites permanently.
     */
    public function test_total_limit_rejects_further_invites(): void
    {
        $this->savePolicy(['maximumPaidInvites' => 2, 'dailyPaidInvites' => 10]);
        $this->addGameAccount('inviter', '203.0.113.1');

        foreach ([1, 2, 3] as $number) {
            $this->addReferral('friend0'.$number, ipAddress: '198.51.100.'.$number);
            $this->setHero('friend0'.$number, resets: 5);
        }

        $this->artisan('invites:settle')->assertSuccessful();

        $this->assertSame(200, $this->creditsOf('inviter'));
        $this->assertSame(
            InviteRejectionReason::ReferrerLimit,
            Referral::query()->where('invited_account_id', 'friend03')->sole()->rejection_reason,
        );
    }

    /**
     * Confirms the daily limit only postpones an earned reward.
     */
    public function test_daily_limit_postpones_the_reward(): void
    {
        $this->travelTo('2026-12-27 12:00:00');
        $this->savePolicy(['dailyPaidInvites' => 1]);
        $this->addGameAccount('inviter', '203.0.113.1');

        foreach ([1, 2] as $number) {
            $this->addReferral('friend0'.$number, ipAddress: '198.51.100.'.$number);
            $this->setHero('friend0'.$number, resets: 5);
        }

        $this->artisan('invites:settle')->assertSuccessful();
        $secondReferral = Referral::query()->where('invited_account_id', 'friend02')->sole();
        $this->assertSame(InviteWaitReason::DailyLimit, $secondReferral->waiting_for);
        $this->assertSame(100, $this->creditsOf('inviter'));

        $this->travelTo('2026-12-28 12:00:00');
        $this->artisan('invites:settle')->assertSuccessful();
        $this->assertSame(200, $this->creditsOf('inviter'));
    }

    /**
     * Confirms two workers holding the same pending rows cannot pay twice.
     */
    public function test_parallel_checks_with_stale_rows_pay_once(): void
    {
        $this->savePolicy();
        $this->addGameAccount('inviter', '203.0.113.1');
        $this->addWelcomeBonus('newhero', '198.51.100.20');
        $this->addReferral('friend01');
        $this->setHero('newhero', level: 60);
        $this->setHero('friend01', resets: 5);
        $settings = $this->app->make(ReferralSettingReader::class)->current();
        $firstBonus = WelcomeBonus::query()->sole();
        $secondBonus = WelcomeBonus::query()->sole();
        $firstReferral = Referral::query()->sole();
        $secondReferral = Referral::query()->sole();

        $this->app->make(SettleWelcomeBonus::class)->handle($firstBonus, $settings);
        $this->app->make(SettleWelcomeBonus::class)->handle($secondBonus, $settings);
        $this->app->make(SettleReferral::class)->handle($firstReferral, $settings);
        $this->app->make(SettleReferral::class)->handle($secondReferral, $settings);

        $this->assertSame(3, WalletTransaction::query()->count());
        $this->assertSame(100, $this->creditsOf('inviter'));
        $this->assertSame(50, $this->creditsOf('friend01'));
        $this->assertSame(50, $this->creditsOf('newhero'));
    }

    /**
     * Confirms a payout interrupted after the wallet write is finished without adding Credits again.
     */
    public function test_interrupted_payout_is_completed_without_paying_again(): void
    {
        $setting = $this->savePolicy();
        $this->addGameAccount('inviter', '203.0.113.1');
        $referral = $this->addReferral('friend01');
        $referral->update([
            'status' => InviteRewardStatus::Paying,
            'referrer_credits' => 100,
            'invited_credits' => 50,
            'approved_at' => now(),
        ]);
        $this->app->make(AdjustWalletBalance::class)->execute(
            accountId: 'inviter',
            currency: WalletCurrency::Credits,
            type: WalletTransactionType::Reward,
            amount: 100,
            reason: 'Invited a friend',
            administratorId: null,
            idempotencyKey: Uuid::uuid5(
                Uuid::NAMESPACE_URL,
                'muonline-invite-referrer:'.$referral->public_id,
            )->toString(),
        );
        $setting->update(['settings' => ReferralSettings::defaults()->toArray()]);

        $this->artisan('invites:settle')->assertSuccessful();

        $this->assertSame(InviteRewardStatus::Paid, $referral->refresh()->status);
        $this->assertSame(100, $this->creditsOf('inviter'));
        $this->assertSame(50, $this->creditsOf('friend01'));
    }

    /**
     * Confirms one broken account does not stop the remaining payouts.
     */
    public function test_one_failed_payout_does_not_stop_the_others(): void
    {
        $this->savePolicy();
        $broken = WelcomeBonus::factory()->create([
            'account_id' => 'missing1',
            'status' => InviteRewardStatus::Paying,
            'credits' => 50,
        ]);
        $this->addWelcomeBonus('newhero');
        $this->setHero('newhero', level: 60);

        $this->artisan('invites:settle')->assertFailed();

        $this->assertSame(InviteRewardStatus::Paying, $broken->refresh()->status);
        $this->assertSame(50, $this->creditsOf('newhero'));
    }
}
