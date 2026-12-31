<?php

namespace Tests\Feature;

use App\Game\Contracts\AccountRegistrationRepository;
use App\Game\Repositories\InterwebSeason6AccountRegistrationRepository;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\InterwebSeason6\InterwebSeason6Profile;
use App\Models\AccountRegistrationOperation;
use App\Models\WebsiteSetting;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Verifies the personal code that a player of the Interweb Season 6 server chooses at registration.
 */
final class InterwebSeason6RegistrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Activates the Season 6 profile over an isolated account table.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('game.writes_enabled', true);
        config()->set('game.profile.key', 'interweb_season_6');
        config()->set('game.account_password_scheme', 'bcrypt');
        config()->set('services.recaptcha.enabled', false);
        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
            'readonly' => false,
        ]);
        Mail::fake();
        $this->app->instance(GameVersionProfile::class, new InterwebSeason6Profile);
        $this->app->bind(AccountRegistrationRepository::class, InterwebSeason6AccountRegistrationRepository::class);
        $this->app->make(DatabaseManager::class)->purge('game');
        $this->gameConnection()->statement(
            'CREATE TABLE MEMB_INFO (memb_guid INTEGER PRIMARY KEY AUTOINCREMENT, memb___id TEXT NOT NULL UNIQUE, '
            .'memb__pwd TEXT NOT NULL, memb_name TEXT NOT NULL, sno__numb TEXT NOT NULL, mail_addr TEXT NULL, '
            .'bloc_code TEXT NOT NULL, ctl1_code TEXT NOT NULL)',
        );
        WebsiteSetting::query()->create(['require_email_verification' => false]);
        RateLimiter::clear(md5('registrationregistration|127.0.0.1'));
    }

    /**
     * Confirms the form explains the code in both languages.
     */
    #[DataProvider('explanations')]
    public function test_form_asks_for_the_code_and_explains_it(string $locale, string $explanation): void
    {
        $this->withSession(['locale' => $locale])
            ->get('/register')
            ->assertOk()
            ->assertSee('name="personal_code"', false)
            ->assertSee($explanation);
    }

    /**
     * Returns one sentence of the explanation in each language.
     *
     * @return array<string, array{string, string}>
     */
    public static function explanations(): array
    {
        return [
            'English' => ['en', 'Only an administrator can change it later.'],
            'Bulgarian' => ['bg', 'По-късно може да го смени само администратор.'],
        ];
    }

    /**
     * Confirms the code is stored in its exact letter case and stays out of the audit record.
     */
    public function test_chosen_code_is_stored_and_not_audited(): void
    {
        $this->register(['personal_code' => 'aB3xY7z'])->assertRedirect('/login')->assertSessionHasNoErrors();

        $this->assertSame('aB3xY7z', $this->gameConnection()->table('MEMB_INFO')->value('sno__numb'));

        $audit = json_encode(AccountRegistrationOperation::query()->sole()->toArray(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('aB3xY7z', $audit);
    }

    /**
     * Confirms a code the game cannot use is refused, and is not kept in the session for the next page.
     */
    #[DataProvider('refusedCodes')]
    public function test_unusable_code_is_refused(?string $personalCode, string $message): void
    {
        $this->register(['personal_code' => $personalCode])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['personal_code' => $message])
            ->assertSessionMissing('_old_input.personal_code');

        $this->assertSame(0, $this->gameConnection()->table('MEMB_INFO')->count());
    }

    /**
     * Returns codes outside the rule with the message the player reads.
     *
     * @return array<string, array{?string, string}>
     */
    public static function refusedCodes(): array
    {
        $formatMessage = 'The personal code must be 1 to 7 Latin letters or digits.';

        return [
            'missing' => [null, 'Choose a personal code.'],
            'too long' => ['abcd1234', $formatMessage],
            'not Latin' => ['код1', $formatMessage],
            'with a sign' => ['ab-1', $formatMessage],
            'same as the password' => ['secret1', 'The personal code must be different from the password.'],
        ];
    }

    /**
     * Confirms a database failure reports neither the code nor an exception that carries it.
     */
    public function test_database_failure_does_not_reveal_the_code(): void
    {
        $this->gameConnection()->statement('DROP TABLE MEMB_INFO');
        $this->gameConnection()->statement(
            'CREATE TABLE MEMB_INFO (memb_guid INTEGER PRIMARY KEY, memb___id TEXT, required_by_nobody TEXT NOT NULL)',
        );

        try {
            $this->app->make(AccountRegistrationRepository::class)
                ->register('player01', 'secret1', 'p@example.com', false, 'aB3xY7z');
            $this->fail('The database must refuse the account.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('SQLSTATE', $exception->getMessage());
            $this->assertStringNotContainsString('aB3xY7z', (string) $exception);
            $this->assertNull($exception->getPrevious());
        }
    }

    /**
     * Submits one valid registration with the given changes.
     *
     * @param  array<string, string|null>  $changes
     */
    private function register(array $changes): TestResponse
    {
        return $this->from('/register')->post('/register', [
            'username' => 'player01',
            'email' => 'player@example.com',
            'password' => 'secret1',
            'password_confirmation' => 'secret1',
            ...$changes,
        ]);
    }

    /**
     * Returns the isolated game connection.
     */
    private function gameConnection(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }
}
