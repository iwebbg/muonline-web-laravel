<?php

namespace Tests\Support;

use App\Game\Contracts\AccountReadRepository;
use App\Game\Data\AccountCharacter;
use App\Models\AccountSignup;
use App\Models\AccountWallet;
use App\Models\Referral;
use App\Models\ReferralSetting;
use App\Models\WelcomeBonus;
use App\Referrals\Actions\RecordAccountAddress;
use App\Referrals\AddressFingerprint;
use App\Referrals\EmailIdentity;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * Supplies isolated game accounts and heroes for welcome bonus and invite tests.
 */
trait InteractsWithInviteAccounts
{
    /** @var array<string, list<AccountCharacter>> */
    private array $heroes = [];

    /**
     * Creates the legacy account table and a hero reader controlled by the test.
     */
    protected function prepareInviteAccounts(): void
    {
        config()->set('game.writes_enabled', true);
        config()->set('game.account_password_scheme', 'plaintext');
        config()->set('services.recaptcha.enabled', false);
        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
            'readonly' => false,
        ]);
        $this->app->make(DatabaseManager::class)->purge('game');
        $this->gameDatabase()->statement(
            'CREATE TABLE MEMB_INFO (memb_guid INTEGER PRIMARY KEY AUTOINCREMENT, memb___id TEXT NOT NULL UNIQUE, memb__pwd TEXT NOT NULL, memb_name TEXT NOT NULL, sno__numb TEXT NULL, mail_addr TEXT NULL, bloc_code TEXT NOT NULL, ctl1_code TEXT NULL, IsVip INTEGER NOT NULL DEFAULT 0, VipExpirationTime INTEGER NOT NULL DEFAULT 0)',
        );
        $this->gameDatabase()->statement(
            'CREATE TABLE VI_CURR_INFO (ends_days TEXT NULL, chek_code TEXT NOT NULL, used_time INTEGER NULL, memb___id TEXT NOT NULL UNIQUE, memb_name TEXT NOT NULL, memb_guid INTEGER NOT NULL, sno__numb TEXT NOT NULL, Bill_Section INTEGER NULL, Bill_Value INTEGER NULL, Bill_Hour INTEGER NULL, Surplus_Point INTEGER NULL, Surplus_Minute TEXT NULL, Increase_Days INTEGER NULL)',
        );
        $this->mock(AccountReadRepository::class)
            ->shouldReceive('charactersFor')
            ->andReturnUsing(fn (string $accountId): array => $this->heroes[$accountId] ?? []);
    }

    /**
     * Saves an active policy with both programs on and the given changes.
     *
     * @param  array<string, mixed>  $values
     */
    protected function savePolicy(array $values = []): ReferralSetting
    {
        return ReferralSetting::factory()->withPolicy($values)->create();
    }

    /**
     * Adds one game account that has been seen from the given network.
     */
    protected function addGameAccount(
        string $accountId,
        string $ipAddress,
        ?string $email = null,
        bool $blocked = false,
    ): void {
        $this->gameDatabase()->table('MEMB_INFO')->insert([
            'memb___id' => $accountId,
            'memb__pwd' => 'secret1',
            'memb_name' => $accountId,
            'mail_addr' => $email ?? $accountId.'@example.com',
            'bloc_code' => $blocked ? '1' : '0',
        ]);
        $this->app->make(RecordAccountAddress::class)->handle($accountId, $ipAddress);
    }

    /**
     * Adds a confirmed registration with an open welcome bonus.
     */
    protected function addWelcomeBonus(
        string $accountId,
        string $ipAddress = '198.51.100.10',
        ?string $email = null,
    ): WelcomeBonus {
        $this->addConfirmedAccount($accountId, $ipAddress, $email);

        return WelcomeBonus::factory()->create([
            'account_id' => $accountId,
            'ip_hash' => AddressFingerprint::for($ipAddress),
        ]);
    }

    /**
     * Adds a confirmed registration invited by an existing account.
     */
    protected function addReferral(
        string $invitedAccountId,
        string $referrerAccountId = 'inviter',
        string $ipAddress = '198.51.100.10',
        ?string $email = null,
    ): Referral {
        $this->addConfirmedAccount($invitedAccountId, $ipAddress, $email);

        return Referral::factory()->create([
            'invited_account_id' => $invitedAccountId,
            'referrer_account_id' => $referrerAccountId,
        ]);
    }

    /**
     * Gives an account one hero with the selected progress.
     */
    protected function setHero(
        string $accountId,
        int $level = 1,
        int $resets = 0,
        int $grandResets = 0,
        string $name = 'Hero',
    ): void {
        $this->heroes[$accountId] = [new AccountCharacter(
            name: $name,
            className: 'Dark Knight',
            classCode: 16,
            image: '',
            level: $level,
            resets: $resets,
            grandResets: $grandResets,
            zen: 0,
            points: 0,
            strength: 1,
            agility: 1,
            vitality: 1,
            energy: 1,
            map: 'Lorencia',
            online: false,
        )];
    }

    /**
     * Returns the Credits balance of one account.
     */
    protected function creditsOf(string $accountId): int
    {
        return (int) AccountWallet::query()
            ->where('account_id', $accountId)
            ->value('balance');
    }

    /**
     * Returns the isolated legacy database connection.
     */
    protected function gameDatabase(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }

    /**
     * Adds the game account together with its confirmed website registration.
     */
    private function addConfirmedAccount(string $accountId, string $ipAddress, ?string $email): void
    {
        $address = $email ?? $accountId.'@example.com';
        $this->addGameAccount($accountId, $ipAddress, $address);
        AccountSignup::factory()->create([
            'account_id' => $accountId,
            'ip_hash' => AddressFingerprint::for($ipAddress),
            'email_domain' => EmailIdentity::domain($address),
            'email_hash' => EmailIdentity::fingerprint($address),
        ]);
    }
}
