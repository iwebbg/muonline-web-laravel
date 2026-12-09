<?php

namespace Tests\Feature;

use App\AccountCredentials\AccountCredentialBlockReason;
use App\AccountCredentials\Exceptions\AccountCredentialUpdateRejected;
use App\Auth\GameAccount;
use App\Game\Contracts\AccountCredentialRepository;
use App\Game\Contracts\AccountPasswordRecoveryRepository;
use App\Game\Contracts\AccountRegistrationRepository;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Verifies registration, sign-in, password change and recovery with the bcrypt password scheme.
 */
final class BcryptPasswordSchemeTest extends TestCase
{
    /**
     * Creates the legacy account tables and selects the bcrypt scheme.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (config('game.profile.key') !== 'darksteam_97d99i') {
            $this->markTestSkipped('The test swaps the profile key itself; run it from the default profile.');
        }

        config()->set('game.profile.key', 'interweb_97d99i');
        config()->set('game.account_password_scheme', 'bcrypt');
        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
            'readonly' => false,
        ]);
        $this->app->make(DatabaseManager::class)->purge('game');
        $connection = $this->gameConnection();
        $connection->statement('CREATE TABLE MEMB_INFO (memb_guid INTEGER PRIMARY KEY AUTOINCREMENT, memb___id TEXT NOT NULL UNIQUE, memb__pwd TEXT NOT NULL, memb_name TEXT NOT NULL, sno__numb TEXT NOT NULL, mail_addr TEXT NULL, bloc_code TEXT NOT NULL, ctl1_code TEXT NOT NULL, IsVip INTEGER NOT NULL, VipExpirationTime INTEGER NOT NULL)');
        $connection->statement('CREATE TABLE VI_CURR_INFO (ends_days TEXT NULL, chek_code TEXT NOT NULL, used_time INTEGER NULL, memb___id TEXT NOT NULL UNIQUE, memb_name TEXT NOT NULL, memb_guid INTEGER NOT NULL, sno__numb TEXT NOT NULL, Bill_Section INTEGER NULL, Bill_Value INTEGER NULL, Bill_Hour INTEGER NULL, Surplus_Point INTEGER NULL, Surplus_Minute TEXT NULL, Increase_Days INTEGER NULL)');
    }

    /**
     * Confirms a new account stores a bcrypt hash and then signs in with the typed password.
     */
    public function test_registered_account_stores_a_hash_and_signs_in(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('player01', 'secret1', 'p@example.com', false);

        $stored = (string) $this->gameConnection()->table('MEMB_INFO')->value('memb__pwd');

        $this->assertStringStartsWith('$2b$10$', $stored);
        $this->assertNotSame('secret1', $stored);
        $this->assertTrue($this->validates('player01', 'secret1'));
        $this->assertFalse($this->validates('player01', 'wrong99'));
    }

    /**
     * Confirms bcrypt is refused outside the Interweb profile instead of locking players out.
     */
    public function test_bcrypt_is_not_accepted_for_other_profiles(): void
    {
        config()->set('game.profile.key', 'darksteam_97d99i');
        $this->gameConnection()->table('MEMB_INFO')->insert($this->account('dark01', password_hash('secret1', PASSWORD_BCRYPT)));

        $this->assertFalse($this->validates('dark01', 'secret1'));
    }

    /**
     * Confirms a leftover plain-text password cannot sign in under bcrypt.
     */
    public function test_plain_text_password_does_not_sign_in(): void
    {
        $this->gameConnection()->table('MEMB_INFO')->insert($this->account('old01', 'plain1'));

        $this->assertFalse($this->validates('old01', 'plain1'));
    }

    /**
     * Confirms a password change verifies the current hash and writes a new one.
     */
    public function test_password_change_rewrites_the_hash(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('player02', 'secret1', 'p@example.com', false);
        $repository = $this->app->make(AccountCredentialRepository::class);

        try {
            $repository->update('player02', 'nope123', 'p@example.com', 'newpass1');
            $this->fail('A wrong current password was accepted.');
        } catch (AccountCredentialUpdateRejected $exception) {
            $this->assertSame(AccountCredentialBlockReason::CurrentPasswordInvalid, $exception->reason);
        }

        $result = $repository->update('player02', 'secret1', 'p@example.com', 'newpass1');

        $this->assertTrue($result->passwordChanged);
        $this->assertTrue($this->validates('player02', 'newpass1'));
        $this->assertFalse($this->validates('player02', 'secret1'));
    }

    /**
     * Confirms password recovery stores a fresh hash.
     */
    public function test_recovery_stores_a_hash(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('player03', 'secret1', 'p@example.com', false);

        $this->app->make(AccountPasswordRecoveryRepository::class)->replacePassword('player03', 'reset123');

        $this->assertStringStartsWith('$2b$10$', (string) $this->gameConnection()->table('MEMB_INFO')->where('memb___id', 'player03')->value('memb__pwd'));
        $this->assertTrue($this->validates('player03', 'reset123'));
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

    /**
     * Builds a minimal legacy account row with a stored password value.
     *
     * @return array<string, mixed>
     */
    private function account(string $accountId, string $storedPassword): array
    {
        return [
            'memb___id' => $accountId,
            'memb__pwd' => $storedPassword,
            'memb_name' => $accountId,
            'sno__numb' => '1111111111111',
            'mail_addr' => 'p@example.com',
            'bloc_code' => '0',
            'ctl1_code' => '0',
            'IsVip' => 0,
            'VipExpirationTime' => 0,
        ];
    }

    /**
     * Returns the isolated game connection.
     */
    private function gameConnection(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }
}
