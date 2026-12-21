<?php

namespace Tests\Feature;

use App\Admin\Audit\AuditLogReader;
use App\Models\Administrator;
use App\Models\Referral;
use App\Models\ReferralSettingRevision;
use App\Models\WelcomeBonus;
use App\Referrals\InviteRejectionReason;
use App\Referrals\InviteRewardStatus;
use App\Referrals\ReferralSettingReader;
use App\Referrals\ReferralSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Verifies the audited invite policy, reward lists and manual refusals.
 */
final class AdminInviteTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms saving a changed policy creates one complete before/after revision.
     */
    public function test_policy_change_creates_a_revision(): void
    {
        $administrator = Administrator::factory()->create();

        $this->submit($administrator, [
            'welcomeEnabled' => '1',
            'welcomeCredits' => '75',
            'blockedEmailDomains' => "Mailinator.com\r\n@yopmail.com\r\n\r\nyopmail.com",
            'contestPrizesEn' => "First\nSecond",
            'contestPrizesBg' => "Първа\nВтора",
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.invite-settings.edit'));

        $settings = $this->app->make(ReferralSettingReader::class)->current();
        $revision = ReferralSettingRevision::query()->sole();

        $this->assertTrue($settings->welcomeEnabled);
        $this->assertSame(75, $settings->welcomeCredits);
        $this->assertSame(['mailinator.com', 'yopmail.com'], $settings->blockedEmailDomains);
        $this->assertSame(['en' => 'Second', 'bg' => 'Втора'], $settings->contestPrizes[1]);
        $this->assertSame(50, $revision->before_snapshot['welcomeCredits']);
        $this->assertSame(75, $revision->after_snapshot['welcomeCredits']);
        $this->assertSame($administrator->getKey(), $revision->changed_by_administrator_id);

        $this->submit($administrator, ['welcomeCredits' => '80']);
        $this->assertSame(2, $this->app->make(ReferralSettingReader::class)->revision());
        $this->actingAs($administrator, 'admin')
            ->get(route('admin.invite-settings.edit'))
            ->assertOk()
            ->assertSee('Email confirmation is off')
            ->assertSee('Bonus (credits)');
    }

    /**
     * Confirms unpaired prizes, broken domains and reversed dates are refused.
     */
    public function test_invalid_policy_is_rejected(): void
    {
        $this->submit(Administrator::factory()->create(), [
            'welcomeCredits' => '0',
            'blockedEmailDomains' => 'not a domain',
            'contestStartsOn' => '2027-01-02',
            'contestEndsOn' => '2027-01-01',
            'contestPrizesEn' => "First\nSecond",
            'contestPrizesBg' => 'Първа',
        ])->assertSessionHasErrors([
            'welcomeCredits',
            'blockedEmailDomains.0',
            'contestEndsOn',
            'contestPrizesBg',
        ]);

        $this->assertDatabaseCount('referral_settings', 0);
    }

    /**
     * Confirms guests and administrators without economy rights cannot see or change anything.
     */
    public function test_pages_require_the_economy_permission(): void
    {
        $this->get(route('admin.invites.index'))->assertRedirect(route('admin.login'));
        $moderator = Administrator::factory()->gameMaster()->create();

        $this->actingAs($moderator, 'admin')->get(route('admin.invites.index'))->assertForbidden();
        $this->actingAs($moderator, 'admin')->get(route('admin.invite-settings.edit'))->assertForbidden();
        $this->submit($moderator, [])->assertForbidden();
    }

    /**
     * Confirms both lists filter by account, state and reason and show the ranking.
     */
    public function test_lists_can_be_filtered(): void
    {
        $administrator = Administrator::factory()->create();
        Referral::factory()->paid()->create(['referrer_account_id' => 'leader01', 'invited_account_id' => 'friend01']);
        Referral::factory()->create([
            'referrer_account_id' => 'other001',
            'invited_account_id' => 'friend02',
            'status' => InviteRewardStatus::Rejected,
            'rejection_reason' => InviteRejectionReason::SameAddress,
        ]);
        WelcomeBonus::factory()->create(['account_id' => 'bonus001']);

        $this->actingAs($administrator, 'admin')
            ->get(route('admin.invites.index', ['reason' => 'same_address']))
            ->assertOk()
            ->assertSee('leader01')
            ->assertSee('friend02')
            ->assertDontSee('friend01');
        $this->get(route('admin.invites.index', ['search' => 'leader', 'status' => 'paid']))
            ->assertSee('friend01')
            ->assertDontSee('friend02');
        $this->get(route('admin.invites.index', ['list' => 'bonuses']))
            ->assertSee('bonus001')
            ->assertDontSee('friend01');
    }

    /**
     * Confirms a refusal keeps the reviewer and note, and paid rewards cannot be refused.
     */
    public function test_administrator_rejects_only_unpaid_rewards(): void
    {
        $administrator = Administrator::factory()->create();
        $referral = Referral::factory()->create();
        $bonus = WelcomeBonus::factory()->create();
        $paidReferral = Referral::factory()->paid()->create();

        $this->reject($administrator, route('admin.invites.reject', $referral), 'Fake accounts')->assertSessionHasNoErrors();
        $this->reject($administrator, route('admin.welcome-bonuses.reject', $bonus), 'Fake accounts')->assertSessionHasNoErrors();
        $this->reject($administrator, route('admin.invites.reject', $paidReferral), 'Too late')->assertSessionHasErrors('reward');
        $this->reject($administrator, route('admin.invites.reject', $paidReferral), '')->assertSessionHasErrors('note');

        $this->assertSame(InviteRejectionReason::Manual, $referral->refresh()->rejection_reason);
        $this->assertSame('Fake accounts', $referral->review_note);
        $this->assertSame($administrator->getKey(), $referral->reviewed_by_administrator_id);
        $this->assertSame(InviteRewardStatus::Rejected, $bonus->refresh()->status);
        $this->assertSame(InviteRewardStatus::Paid, $paidReferral->refresh()->status);
    }

    /**
     * Confirms settings, invites and bonuses appear in the shared audit log.
     */
    public function test_audit_log_contains_every_invite_record(): void
    {
        $administrator = Administrator::factory()->create();
        $this->submit($administrator, ['welcomeCredits' => '60']);
        Referral::factory()->paid()->create(['referrer_account_id' => 'leader01']);
        WelcomeBonus::factory()->create(['account_id' => 'bonus001']);
        $reader = $this->app->make(AuditLogReader::class);

        foreach (['friend_invite' => 'completed', 'welcome_bonus' => 'pending', 'invite_settings' => 'completed'] as $type => $status) {
            $this->assertContains($type, $reader->supportedTypes());
            $this->assertCount(1, $reader->latest(type: $type, status: $status));
            $this->actingAs($administrator, 'admin')
                ->get(route('admin.audit-log', ['type' => $type]))
                ->assertOk()
                ->assertDontSee('ui.admin.audit_types');
        }
    }

    /**
     * Confirms both languages contain exactly the same invite texts.
     */
    public function test_invite_copy_exists_in_both_languages(): void
    {
        $english = Arr::dot(trans('ui.invites', [], 'en'));
        $bulgarian = Arr::dot(trans('ui.invites', [], 'bg'));

        $this->assertSame(array_keys($english), array_keys($bulgarian));
        $this->assertNotSame($english['navigation'], $bulgarian['navigation']);
    }

    /**
     * Submits the default policy with selected form changes.
     *
     * @param  array<string, mixed>  $changes
     */
    private function submit(Administrator $administrator, array $changes): TestResponse
    {
        $values = Arr::except(ReferralSettings::defaults()->toArray(), ['blockedEmailDomains', 'contestPrizes']);

        return $this
            ->withSession(['_token' => 'token'])
            ->actingAs($administrator, 'admin')
            ->put(route('admin.invite-settings.update'), [
                '_token' => 'token',
                ...array_map(fn (mixed $value): mixed => is_bool($value) ? (int) $value : $value, $values),
                'blockedEmailDomains' => '',
                'contestPrizesEn' => '',
                'contestPrizesBg' => '',
                ...$changes,
            ]);
    }

    /**
     * Submits one manual refusal.
     */
    private function reject(Administrator $administrator, string $url, string $note): TestResponse
    {
        return $this
            ->withSession(['_token' => 'token'])
            ->actingAs($administrator, 'admin')
            ->post($url, ['_token' => 'token', 'note' => $note]);
    }
}
