<?php

namespace Tests\IntegrationInterweb;

use App\AccountCredentials\AccountCredentialBlockReason;
use App\AccountCredentials\Exceptions\AccountCredentialUpdateRejected;
use App\AccountRegistration\Exceptions\AccountRegistrationRejected;
use App\Auth\GameAccount;
use App\Game\Contracts\AccountActivationRepository;
use App\Game\Contracts\AccountCredentialRepository;
use App\Game\Contracts\AccountPasswordRecoveryRepository;
use App\Game\Contracts\AccountRegistrationRepository;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Auth;

/**
 * Proves registration, activation, sign-in, password change and recovery work on PostgreSQL with bcrypt.
 */
final class AccountPasswordFlowTest extends TestCase
{
    /**
     * Starts every test from empty game tables.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanGameTables();
    }

    /**
     * Confirms a new account is stored blocked with a bcrypt hash and activates to a working sign-in.
     */
    public function test_register_activate_and_sign_in_store_a_bcrypt_hash(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('player01', 'secret1', 'p@example.com', true);

        $row = $this->game()->table('MEMB_INFO')->where('memb___id', 'player01')->first();

        $this->assertStringStartsWith('$2b$10$', $row->memb__pwd);
        $this->assertSame(60, strlen($row->memb__pwd));
        $this->assertNotSame('secret1', $row->memb__pwd);
        $this->assertSame('1', $row->bloc_code);
        $this->assertSame(1, $this->game()->table('VI_CURR_INFO')->where('memb___id', 'player01')->count());

        $this->assertTrue($this->app->make(AccountActivationRepository::class)->activate('player01'));
        $this->assertSame('0', $this->game()->table('MEMB_INFO')->where('memb___id', 'player01')->value('bloc_code'));
        $this->assertTrue($this->validates('player01', 'secret1'));
        $this->assertFalse($this->validates('player01', 'secret2'));
    }

    /**
     * Confirms an account that still holds an old plain-text password is refused, not silently accepted.
     */
    public function test_old_plain_text_password_is_refused(): void
    {
        $this->seedAccount('legacy01', 'plain1');

        $this->assertFalse($this->validates('legacy01', 'plain1'));
        $this->assertFalse($this->validates('legacy01', 'plain2'));
    }

    /**
     * Confirms the account name is matched case-insensitively and a second registration is refused.
     */
    public function test_duplicate_account_name_is_refused_regardless_of_case(): void
    {
        $registration = $this->app->make(AccountRegistrationRepository::class);
        $registration->register('Player02', 'secret1', 'p@example.com', false);

        $this->expectException(AccountRegistrationRejected::class);

        $registration->register('player02', 'secret1', 'q@example.com', false);
    }

    /**
     * Confirms a password change checks the current hash, writes a new one and refuses the old one.
     */
    public function test_password_change_rewrites_the_hash(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('player03', 'secret1', 'p@example.com', false);
        $repository = $this->app->make(AccountCredentialRepository::class);

        try {
            $repository->update('player03', 'wrong99', 'p@example.com', 'newpass1');
            $this->fail('A wrong current password was accepted.');
        } catch (AccountCredentialUpdateRejected $exception) {
            $this->assertSame(AccountCredentialBlockReason::CurrentPasswordInvalid, $exception->reason);
        }

        $this->assertTrue($repository->update('player03', 'secret1', 'p@example.com', 'newpass1')->passwordChanged);
        $this->assertTrue($this->validates('player03', 'newpass1'));
        $this->assertFalse($this->validates('player03', 'secret1'));
        $this->assertStringStartsWith('$2b$10$', $this->game()->table('MEMB_INFO')->where('memb___id', 'player03')->value('memb__pwd'));
    }

    /**
     * Confirms password recovery stores a fresh hash and finds the account by its email.
     */
    public function test_recovery_replaces_the_hash(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('player04', 'secret1', 'p@example.com', false);
        $recovery = $this->app->make(AccountPasswordRecoveryRepository::class);

        $this->assertNotNull($recovery->findRecipient('player04', 'p@example.com'));

        $recovery->replacePassword('player04', 'reset123');

        $this->assertTrue($this->validates('player04', 'reset123'));
        $this->assertFalse($this->validates('player04', 'secret1'));
    }

    /**
     * Checks one typed password through the application's game-account provider.
     */
    private function validates(string $accountId, string $password): bool
    {
        $provider = Auth::createUserProvider('users');

        $this->assertInstanceOf(UserProvider::class, $provider);
        $account = $provider->retrieveById($accountId);

        $this->assertInstanceOf(GameAccount::class, $account);

        return $provider->validateCredentials($account, ['password' => $password]);
    }
}
