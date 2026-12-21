<?php

namespace Tests\Feature;

use App\Auth\GameAccount;
use App\Models\AccountAddress;
use App\Models\AccountSignup;
use App\Models\GameAccountActivation;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\WebsiteSetting;
use App\Models\WelcomeBonus;
use App\Referrals\InviteCodes;
use App\Referrals\InviteRejectionReason;
use App\Referrals\WelcomeBonusTrigger;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\Support\InteractsWithInviteAccounts;
use Tests\TestCase;

/**
 * Verifies invite links, registration records and the player's invite page.
 */
final class InviteRegistrationTest extends TestCase
{
    use InteractsWithInviteAccounts;
    use LazilyRefreshDatabase;

    /**
     * Creates the isolated game accounts and requires email confirmation as in production.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->prepareInviteAccounts();
        WebsiteSetting::query()->create(['require_email_verification' => true]);
        RateLimiter::clear(md5('registrationregistration|127.0.0.1'));
    }

    /**
     * Confirms the link is remembered for the configured days and announced on the form.
     */
    public function test_invite_link_sets_cookie_and_names_the_inviter(): void
    {
        $this->savePolicy(['cookieDays' => 12, 'invitedCredits' => 77]);
        ReferralCode::factory()->create(['account_id' => 'inviter', 'code' => 'abcd2345']);
        $this->freezeTime();

        $response = $this->get('/r/ABCD2345');

        $response
            ->assertRedirect(route('register'))
            ->assertCookie(InviteCodes::COOKIE_NAME, 'abcd2345');
        $cookie = $response->getCookie(InviteCodes::COOKIE_NAME);
        $this->assertSame(now()->addDays(12)->getTimestamp(), $cookie->getExpiresTime());
        $this->assertTrue($cookie->isHttpOnly());

        $this->withCookie(InviteCodes::COOKIE_NAME, 'abcd2345')
            ->get('/register')
            ->assertOk()
            ->assertSee('Invited by in***.')
            ->assertSee('77')
            ->assertDontSee('inviter');
    }

    /**
     * Confirms unknown codes and a disabled program lead to a normal registration.
     */
    public function test_unknown_code_and_disabled_program_do_not_set_a_cookie(): void
    {
        $setting = $this->savePolicy();
        ReferralCode::factory()->create(['account_id' => 'inviter', 'code' => 'abcd2345']);

        $this->get('/r/zzzz9999')
            ->assertRedirect(route('register'))
            ->assertCookieMissing(InviteCodes::COOKIE_NAME);

        $setting->update(['settings' => [...$setting->settings, 'referralEnabled' => false]]);
        $this->get('/r/abcd2345')
            ->assertRedirect(route('register'))
            ->assertCookieMissing(InviteCodes::COOKIE_NAME);
    }

    /**
     * Confirms registration stores the link once and email confirmation pays an email-only bonus.
     */
    public function test_registration_and_confirmation_record_the_invite_and_pay_the_bonus(): void
    {
        $this->savePolicy(['welcomeTrigger' => WelcomeBonusTrigger::EmailVerified->value]);
        $this->addGameAccount('inviter', '203.0.113.1');
        ReferralCode::factory()->create(['account_id' => 'inviter', 'code' => 'abcd2345']);

        $this->withCookie(InviteCodes::COOKIE_NAME, 'abcd2345')
            ->register('newhero')
            ->assertRedirect('/login')
            ->assertCookieExpired(InviteCodes::COOKIE_NAME);

        $signup = AccountSignup::query()->sole();
        $this->assertNull($signup->verified_at);
        $this->assertStringNotContainsString('127.0.0.1', json_encode($signup->toArray(), JSON_THROW_ON_ERROR));
        $this->assertSame('inviter', Referral::query()->sole()->referrer_account_id);
        $this->assertSame('newhero', Referral::query()->sole()->invited_account_id);
        $this->assertSame(0, $this->creditsOf('newhero'));

        $token = str_repeat('a', 64);
        GameAccountActivation::query()->where('account_id', 'newhero')->update([
            'token_hash' => hash('sha256', $token),
        ]);
        $this->get(route('account.activation', ['account' => 'newhero', 'token' => $token]))
            ->assertRedirect('/login');

        $this->assertNotNull($signup->refresh()->verified_at);
        $this->assertSame(50, $this->creditsOf('newhero'));
        $this->assertSame(0, $this->creditsOf('inviter'));
    }

    /**
     * Confirms accounts registered while the programs are off never receive a late reward.
     */
    public function test_registration_with_disabled_programs_opens_no_rewards(): void
    {
        ReferralCode::factory()->create(['account_id' => 'inviter', 'code' => 'abcd2345']);

        $this->withCookie(InviteCodes::COOKIE_NAME, 'abcd2345')->register('newhero');

        $this->assertSame(1, AccountSignup::query()->count());
        $this->assertSame(0, WelcomeBonus::query()->count());
        $this->assertSame(0, Referral::query()->count());
    }

    /**
     * Confirms every sign-in network is remembered once in hashed form.
     */
    public function test_sign_in_records_the_network_once(): void
    {
        $this->addGameAccount('inviter', '203.0.113.1');

        foreach ([1, 2] as $attempt) {
            $this->withSession(['_token' => 'token'])->post('/login', [
                '_token' => 'token',
                'username' => 'inviter',
                'password' => 'secret1',
            ])->assertRedirect();
            $this->withSession(['_token' => 'token'])->post('/logout', ['_token' => 'token']);
        }

        $this->assertSame(2, AccountAddress::query()->where('account_id', 'inviter')->count());
    }

    /**
     * Confirms the page shows live rules, only own friends and masked names.
     */
    public function test_invite_page_shows_link_rules_and_own_friends(): void
    {
        $this->savePolicy(['requiredResets' => 7, 'referrerCredits' => 130, 'dailyPaidInvites' => 4]);
        Referral::factory()->paid()->create(['referrer_account_id' => 'inviter', 'invited_account_id' => 'friendone']);
        Referral::factory()->create([
            'referrer_account_id' => 'inviter',
            'invited_account_id' => 'xyfriend',
            'status' => 'rejected',
            'waiting_for' => null,
            'rejection_reason' => InviteRejectionReason::SameAddress,
        ]);
        Referral::factory()->create(['referrer_account_id' => 'someone', 'invited_account_id' => 'qwfriend']);

        $response = $this->actingAs($this->account('inviter'))->get(route('account.invites.index'));
        $code = ReferralCode::query()->where('account_id', 'inviter')->sole()->code;

        $response
            ->assertOk()
            ->assertSee(route('invites.accept', ['code' => $code]))
            ->assertSee('makes 7 resets with one hero')
            ->assertSee('130 credits')
            ->assertSee('no more than 4 a day')
            ->assertSee('fr***')
            ->assertSee('+100')
            ->assertSee('Both accounts use the same IP address.')
            ->assertDontSee('friendone')
            ->assertDontSee('xyfriend')
            ->assertDontSee('qw***');
        $this->assertMatchesRegularExpression('/\A[a-z2-9]{8}\z/', $code);
        $this->actingAs($this->account('inviter'))->get(route('account.invites.index'))->assertSee($code);
        $this->assertSame(1, ReferralCode::query()->count());
    }

    /**
     * Confirms guests must sign in before they see an invite link.
     */
    public function test_guest_cannot_open_the_invite_page(): void
    {
        $this->get(route('account.invites.index'))->assertRedirect(route('login'));
    }

    /**
     * Confirms the home page announces the reward, prizes and leaders under hero names.
     */
    public function test_home_shows_offer_prizes_and_leaders_only_while_enabled(): void
    {
        $this->get('/')->assertOk()->assertDontSee('invite-a-friend');

        $this->savePolicy([
            'referrerCredits' => 140,
            'contestEnabled' => true,
            'contestStartsOn' => '2026-12-26',
            'contestEndsOn' => '2027-01-26',
            'contestPrizes' => [['en' => '1000 credits', 'bg' => '1000 кредита']],
        ]);
        $this->addGameAccount('leader01', '203.0.113.1');
        $this->addGameAccount('cheater1', '203.0.113.2', blocked: true);
        $this->setHero('leader01', name: 'DragonLord');
        $this->setHero('cheater1', name: 'BadHero');
        Referral::factory()->paid(now()->parse('2026-12-28'))->create(['referrer_account_id' => 'leader01']);
        Referral::factory()->count(2)->paid(now()->parse('2026-12-28'))->create(['referrer_account_id' => 'cheater1']);
        Referral::factory()->paid(now()->parse('2026-12-01'))->create(['referrer_account_id' => 'tooearly']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Invite a friend and get 140 credits')
            ->assertSee('makes 5 resets with one hero')
            ->assertSee('DragonLord')
            ->assertSee('1000 credits')
            ->assertSee('26 Jan 2027')
            ->assertDontSee('leader01')
            ->assertDontSee('BadHero')
            ->assertDontSee('to***');
    }

    /**
     * Submits one valid registration with its CSRF token.
     */
    private function register(string $username): TestResponse
    {
        return $this->withSession(['_token' => 'token'])->post('/register', [
            '_token' => 'token',
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => 'secret_1',
            'password_confirmation' => 'secret_1',
        ]);
    }

    /**
     * Creates one signed-in identity without a persistent web user.
     */
    private function account(string $username): GameAccount
    {
        return new GameAccount(
            guid: 1,
            username: $username,
            displayName: $username,
            email: $username.'@example.com',
            blocked: false,
            vip: false,
            password: 'secret1',
        );
    }
}
