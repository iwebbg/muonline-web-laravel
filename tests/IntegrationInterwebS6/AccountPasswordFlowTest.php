<?php

namespace Tests\IntegrationInterwebS6;

use App\AccountCredentials\AccountCredentialBlockReason;
use App\AccountCredentials\Exceptions\AccountCredentialUpdateRejected;
use App\AccountRegistration\AccountRegistrationBlockReason;
use App\AccountRegistration\Exceptions\AccountRegistrationRejected;
use App\Auth\GameAccount;
use App\Game\Contracts\AccountActivationRepository;
use App\Game\Contracts\AccountCredentialRepository;
use App\Game\Contracts\AccountPasswordRecoveryRepository;
use App\Game\Contracts\AccountRegistrationRepository;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;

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
        $this->app->make(AccountRegistrationRepository::class)->register('player01', 'secret1', 'p@example.com', true, 'Code7');

        $row = $this->game()->table('MEMB_INFO')->where('memb___id', 'player01')->first();

        $this->assertStringStartsWith('$2b$10$', $row->memb__pwd);
        $this->assertSame(60, strlen($row->memb__pwd));
        $this->assertNotSame('secret1', $row->memb__pwd);
        $this->assertSame('1', $row->bloc_code);
        $this->assertSame('Code7', trim($row->sno__numb));

        $this->assertTrue($this->app->make(AccountActivationRepository::class)->activate('player01'));
        $this->assertSame('0', $this->game()->table('MEMB_INFO')->where('memb___id', 'player01')->value('bloc_code'));
        $this->assertTrue($this->validates('player01', 'secret1'));
        $this->assertFalse($this->validates('player01', 'secret2'));
    }

    /**
     * Confirms no code path can create an account without a usable personal code of its own.
     */
    #[DataProvider('unusablePersonalCodes')]
    public function test_account_without_a_usable_personal_code_is_refused(?string $personalCode): void
    {
        try {
            $this->app->make(AccountRegistrationRepository::class)
                ->register('player09', 'secret1', 'p@example.com', false, $personalCode);
            $this->fail('An account needs a personal code of its own.');
        } catch (AccountRegistrationRejected $exception) {
            $this->assertSame(AccountRegistrationBlockReason::PersonalCodeInvalid, $exception->reason);
        }

        $this->assertSame(0, $this->game()->table('MEMB_INFO')->count());
    }

    /**
     * Returns codes that must never reach the database.
     *
     * @return array<string, array{?string}>
     */
    public static function unusablePersonalCodes(): array
    {
        return [
            'missing' => [null],
            'the old shared code' => ['1111111111111'],
            'the password' => ['secret1'],
        ];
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
     * Confirms a name that differs only in letter case is reported as taken instead of failing in the database.
     */
    public function test_duplicate_account_name_is_refused_regardless_of_case(): void
    {
        $registration = $this->app->make(AccountRegistrationRepository::class);
        $registration->register('Player02', 'secret1', 'p@example.com', false, 'Code7');

        try {
            $registration->register('player02', 'secret1', 'q@example.com', false, 'Code7');
            $this->fail('A second account that differs only in letter case was created.');
        } catch (AccountRegistrationRejected $exception) {
            $this->assertSame(AccountRegistrationBlockReason::AccountAlreadyExists, $exception->reason);
        }

        $this->assertSame(['Player02'], $this->game()->table('MEMB_INFO')->pluck('memb___id')->all());
    }

    /**
     * Confirms sign-in needs the exact letter case, because the game accepts nothing else.
     */
    public function test_sign_in_needs_the_exact_letter_case(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('Player05', 'secret1', 'p@example.com', false, 'Code7');
        $provider = Auth::createUserProvider('users');

        $this->assertTrue($this->validates('Player05', 'secret1'));
        $this->assertNull($provider?->retrieveById('player05'));
    }

    /**
     * Confirms the longest password of the Season 6 client is stored and signs in, and no byte of it is ignored.
     */
    public function test_twenty_character_password_signs_in(): void
    {
        $password = 'abcdefghij0123456789';
        $this->app->make(AccountRegistrationRepository::class)->register('player06', $password, 'p@example.com', false, 'Code7');

        $this->assertTrue($this->validates('player06', $password));
        $this->assertFalse($this->validates('player06', substr($password, 0, 19)));
    }

    /**
     * Confirms a timed block of the server ends by itself on the website too, while an open-ended one stays.
     */
    public function test_timed_block_ends_by_itself(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('player08', 'secret1', 'p@example.com', true, 'Code7');

        $this->assertFalse($this->validates('player08', 'secret1'));

        $this->owner()->exec('UPDATE public."MEMB_INFO" SET bloc_expire = LOCALTIMESTAMP + interval \'5 minutes\'');
        $this->assertFalse($this->validates('player08', 'secret1'));

        $this->owner()->exec('UPDATE public."MEMB_INFO" SET bloc_expire = LOCALTIMESTAMP - interval \'5 minutes\'');
        $this->assertTrue($this->validates('player08', 'secret1'));
    }

    /**
     * Confirms the database itself refuses a plain password from the website's role.
     */
    public function test_database_refuses_a_plain_password_from_the_website_role(): void
    {
        $this->seedAccount('player07', password_hash('secret1', PASSWORD_BCRYPT));

        try {
            $this->game()->table('MEMB_INFO')->where('memb___id', 'player07')->update(['memb__pwd' => 'plain1']);
            $this->fail('A plain password was stored.');
        } catch (QueryException $exception) {
            $this->assertSame('MU002', $exception->errorInfo[0] ?? null);
        }
    }

    /**
     * Confirms a password change checks the current hash, writes a new one and refuses the old one.
     */
    public function test_password_change_rewrites_the_hash(): void
    {
        $this->app->make(AccountRegistrationRepository::class)->register('player03', 'secret1', 'p@example.com', false, 'Code7');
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
        $this->app->make(AccountRegistrationRepository::class)->register('player04', 'secret1', 'p@example.com', false, 'Code7');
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
