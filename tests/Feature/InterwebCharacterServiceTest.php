<?php

namespace Tests\Feature;

use App\Auth\GameAccount;
use App\Game\Contracts\GameAccountLookupRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Contracts\RealmReadRepository;
use App\Game\Data\NativeCreditsChange;
use App\Game\Operations\CharacterOperationStatus;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Models\AccountWallet;
use App\Models\CharacterServiceOperation;
use App\Models\EconomySetting;
use App\Models\WalletTransaction;
use App\Modules\ModuleManager;
use App\Providers\AppServiceProvider;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\WalletBackedNativeCreditsRepository;
use Tests\TestCase;

/**
 * Verifies what a player pays and reads when the Interweb 97d+99i server accepts or refuses a name or class change.
 */
final class InterwebCharacterServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const KEY = '6d0c9f4e-64c4-4c0c-8b62-5f5f0e0f7c11';

    private const EMPTY_INVENTORY_BYTES = 760;

    /**
     * Selects the Interweb profile on an isolated legacy schema.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('game.profile.key', 'interweb_97d99i');
        config()->set('game.writes_enabled', true);
        config()->set('database.connections.game.readonly', false);
        $this->app->forgetInstance(GameVersionProfile::class);
        $this->app->forgetInstance(ModuleManager::class);
        $this->app->forgetInstance(RealmReadRepository::class);
        (new AppServiceProvider($this->app))->register();
        $this->app->bind(NativeCreditsRepository::class, WalletBackedNativeCreditsRepository::class);
        $this->mock(GameAccountLookupRepository::class, function (MockInterface $mock): void {
            $mock->shouldReceive('exists')->andReturnTrue();
        });

        $connection = $this->game();
        $connection->statement('CREATE TABLE MEMB_STAT (memb___id TEXT PRIMARY KEY, ConnectStat INTEGER NULL)');
        $connection->statement('CREATE TABLE Character (AccountID TEXT NOT NULL, Name TEXT PRIMARY KEY, Class INTEGER NOT NULL, Inventory BLOB NULL, MarryName TEXT NULL, cLevel INTEGER NULL, LevelUpPoint INTEGER NULL, Strength INTEGER NULL, Dexterity INTEGER NULL, Vitality INTEGER NULL, Energy INTEGER NULL, Money INTEGER NULL, MapNumber INTEGER NULL, Resets INTEGER NULL, GrandResets INTEGER NULL, IsVip INTEGER NULL, VipExpirationTime INTEGER NULL)');
        $connection->statement('CREATE TABLE AccountCharacter (Id TEXT PRIMARY KEY, GameID1 TEXT NULL, GameID2 TEXT NULL, GameID3 TEXT NULL, GameID4 TEXT NULL, GameID5 TEXT NULL, GameIDC TEXT NULL)');
        $connection->statement('CREATE TABLE Guild (G_Name TEXT PRIMARY KEY, G_Master TEXT NULL)');
        $connection->statement('CREATE TABLE GuildMember (Name TEXT PRIMARY KEY, G_Name TEXT NOT NULL)');
        $connection->statement('CREATE TABLE OptionData (Name TEXT PRIMARY KEY)');
    }

    /**
     * Confirms any item in places 0 to 11 stops the purchase before a single Credit moves.
     */
    #[DataProvider('equippedItems')]
    public function test_class_change_with_an_equipped_item_is_refused_before_credits_are_charged(
        int $slot,
        string $item,
    ): void {
        $this->seedPlayer(inventory: $this->inventoryWith($slot, $item));

        $response = $this->postClassChange();

        $response->assertSessionHasErrors(['character_service' => 'Unequip all items before changing class.']);
        $this->assertSame(17, $this->storedClass());
        $this->assertSame(1000, $this->balance());
        $this->assertDatabaseCount('wallet_transactions', 0);
        $this->assertDatabaseCount('character_service_operations', 0);
    }

    /**
     * Lists the first and last equipment places and an item whose index byte alone looks empty.
     *
     * @return iterable<string, array{int, string}>
     */
    public static function equippedItems(): iterable
    {
        yield 'first place' => [0, "\x00\x00\x14\x00\x00\x00\x01\x00\xFF\xFF"];
        yield 'last place' => [11, "\x00\x00\x14\x00\x00\x00\x01\x00\xFF\xFF"];
        yield 'item index 255 without the empty flag' => [7, "\xFF\x00\x14\x00\x00\x00\x01\x00\xFF\xFF"];
    }

    /**
     * Confirms a class change charges once, writes the class and ignores items in the bag, also when repeated.
     */
    public function test_class_change_is_applied_and_charged_once_for_a_repeated_request(): void
    {
        $this->seedPlayer(inventory: $this->inventoryWith(12, "\x00\x00\x14\x00\x00\x00\x01\x00\xFF\xFF"));

        $this->postClassChange()->assertSessionHasNoErrors();
        $this->postClassChange()->assertSessionHasNoErrors();

        $this->assertSame(33, $this->storedClass());
        $this->assertSame(600, $this->balance());
        $this->assertSame([-400], $this->ledgerAmounts());
        $this->assertSame(CharacterOperationStatus::Completed, CharacterServiceOperation::query()->sole()->status);
    }

    /**
     * Confirms a rename charges once and stays successful when the same request arrives again.
     */
    public function test_rename_is_applied_and_charged_once_for_a_repeated_request(): void
    {
        $this->seedPlayer();

        $this->postRename()->assertSessionHasNoErrors();
        $this->postRename()->assertSessionHasNoErrors();

        $this->assertTrue($this->game()->table('Character')->where('Name', 'NewHero')->exists());
        $this->assertSame(750, $this->balance());
        $this->assertSame([-250], $this->ledgerAmounts());
    }

    /**
     * Confirms refusals raised by the game database read as their reason and return the Credits exactly once.
     */
    #[DataProvider('databaseRefusals')]
    public function test_database_refusal_is_explained_and_refunded_once(
        string $service,
        string $sqlState,
        string $message,
        int $price,
    ): void {
        $this->seedPlayer();
        $this->failCharacterUpdate(fn (string $query, array $bindings): never => throw $this->queryException(
            $query,
            $bindings,
            $sqlState,
        ));

        $this->postService($service)->assertSessionHasErrors(['character_service' => $message]);
        $this->postService($service)->assertSessionHasErrors(['character_service' => $message]);

        $this->assertSame(17, $this->storedClass());
        $this->assertSame(1000, $this->balance());
        $this->assertSame([-$price, $price], $this->ledgerAmounts());
    }

    /**
     * Lists the SQLSTATE codes the game database uses for a refused purchase.
     *
     * @return iterable<string, array{string, string, string, int}>
     */
    public static function databaseRefusals(): iterable
    {
        yield 'MU001 equipped items' => ['class-change', 'MU001', 'Unequip all items before changing class.', 400];
        yield '23505 name already stored' => ['rename', '23505', 'That character name is already in use.', 250];
    }

    /**
     * Confirms an unexpected failure is logged, refunded once and shown as a message instead of error 500.
     */
    #[DataProvider('services')]
    public function test_unexpected_failure_is_logged_and_refunded_once(string $service, int $price): void
    {
        $this->seedPlayer();
        $this->failCharacterUpdate(fn (): never => throw new RuntimeException('The game database went away.'));
        $logged = $this->captureErrorLog();
        $message = 'An unexpected error occurred. The service was not applied and your Credits were returned.';

        $this->postService($service)->assertRedirect()->assertSessionHasErrors(['character_service' => $message]);
        $this->postService($service)->assertRedirect()->assertSessionHasErrors(['character_service' => $message]);

        $this->assertSame(17, $this->storedClass());
        $this->assertSame(1000, $this->balance());
        $this->assertSame([-$price, $price], $this->ledgerAmounts());
        $this->assertSame(['The game database went away.'], $logged->getArrayCopy());
    }

    /**
     * Lists both paid services with their configured prices.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function services(): iterable
    {
        yield 'rename' => ['rename', 250];
        yield 'class change' => ['class-change', 400];
    }

    /**
     * Confirms the player is not told about a refund that failed, and a repeated request returns the Credits once.
     */
    public function test_failed_refund_is_not_reported_as_returned_and_is_retried_by_the_same_key(): void
    {
        $this->seedPlayer();
        $this->failCharacterUpdate(fn (): never => throw new RuntimeException('The game database went away.'));
        $credits = $this->creditsThatRefuseRefunds();

        $this->postClassChange()->assertSessionHasErrors([
            'character_service' => __('ui.account.character_service_errors.refund_unconfirmed'),
        ]);

        $operation = CharacterServiceOperation::query()->sole();
        $this->assertSame(600, $this->balance());
        $this->assertSame(CharacterOperationStatus::Failed, $operation->status);
        $this->assertSame('refund_unconfirmed', $operation->failure_code);

        $credits->refusesRefunds = false;
        $this->postClassChange()->assertSessionHasErrors([
            'character_service' => __('ui.account.character_service_errors.unexpected_error'),
        ]);
        $this->postClassChange();

        $this->assertSame(17, $this->storedClass());
        $this->assertSame(1000, $this->balance());
        $this->assertSame([-400, 400], $this->ledgerAmounts());
    }

    /**
     * Confirms a second request for a key still being processed neither charges nor changes anything.
     */
    public function test_request_for_a_key_in_progress_does_not_charge(): void
    {
        $this->seedPlayer();
        Sleep::fake(syncWithCarbon: true);
        $runningRequest = Cache::lock('character-service:'.self::KEY, 60);
        $this->assertTrue($runningRequest->get());

        $this->postClassChange()->assertSessionHasErrors([
            'character_service' => 'This operation is already in progress or requires administrator review.',
        ]);

        $this->assertSame(1000, $this->balance());
        $this->assertSame(17, $this->storedClass());
        $this->assertDatabaseCount('character_service_operations', 0);
    }

    /**
     * Confirms the server demands the player's acceptance of what a class change costs the character.
     */
    public function test_class_change_without_accepted_consequences_is_not_started(): void
    {
        $this->seedPlayer();

        $response = $this->actingAs($this->account())->post(route('account.character-class-change'), [
            'character_name' => 'OldHero',
            'target_family' => 'elf',
            'idempotency_key' => self::KEY,
        ]);

        $response->assertSessionHasErrors([
            'consequences_accepted' => 'Confirm that you accept what the class change does.',
        ]);
        $this->assertSame(17, $this->storedClass());
        $this->assertSame(1000, $this->balance());
    }

    /**
     * Confirms the purchase form explains this server's rules and not the Season 21 ones.
     */
    public function test_dashboard_explains_the_class_change_before_purchase(): void
    {
        $this->seedPlayer();

        $response = $this->actingAs($this->account())->get('/account?character=OldHero&tab=services');

        $response->assertOk()->assertSee('name="consequences_accepted"', false);

        foreach (__('ui.account.character_class_change_consequences') as $consequence) {
            $response->assertSee($consequence);
        }

        $response->assertDontSee(__('ui.account.native_identity_help'));
    }

    /**
     * Buys the class change from Blade Knight to the elf family.
     */
    private function postClassChange(): TestResponse
    {
        return $this->actingAs($this->account())->post(route('account.character-class-change'), [
            'character_name' => 'OldHero',
            'target_family' => 'elf',
            'consequences_accepted' => '1',
            'idempotency_key' => self::KEY,
        ]);
    }

    /**
     * Buys the rename from OldHero to NewHero.
     */
    private function postRename(): TestResponse
    {
        return $this->actingAs($this->account())->post(route('account.character-rename'), [
            'character_name' => 'OldHero',
            'new_name' => 'NewHero',
            'idempotency_key' => self::KEY,
        ]);
    }

    /**
     * Buys the named service.
     */
    private function postService(string $service): TestResponse
    {
        if ($service === 'rename') {
            return $this->postRename();
        }

        return $this->postClassChange();
    }

    /**
     * Seeds one offline Blade Knight, its account balance and both enabled services.
     */
    private function seedPlayer(?string $inventory = null): void
    {
        EconomySetting::factory()->create([
            'character_rename_enabled' => true,
            'character_rename_price_credits' => 250,
            'character_class_change_enabled' => true,
            'character_class_change_price_credits' => 400,
        ]);
        AccountWallet::factory()->create(['account_id' => 'owner', 'balance' => 1000]);
        $this->game()->table('MEMB_STAT')->insert(['memb___id' => 'owner', 'ConnectStat' => 0]);
        $this->game()->table('Character')->insert([
            'AccountID' => 'owner',
            'Name' => 'OldHero',
            'Class' => 17,
            'Inventory' => $inventory ?? str_repeat("\xFF", self::EMPTY_INVENTORY_BYTES),
            'cLevel' => 200,
            'LevelUpPoint' => 9,
            'Strength' => 100,
            'Dexterity' => 100,
            'Vitality' => 100,
            'Energy' => 100,
            'Money' => 0,
            'MapNumber' => 0,
            'Resets' => 3,
            'GrandResets' => 0,
        ]);
    }

    /**
     * Returns an otherwise empty inventory holding one item in the given place.
     */
    private function inventoryWith(int $slot, string $item): string
    {
        return substr_replace(str_repeat("\xFF", self::EMPTY_INVENTORY_BYTES), $item, $slot * 10, 10);
    }

    /**
     * Makes the final name or class write fail the way the given callback decides.
     *
     * @param  Closure(string, array<mixed>): never  $failure
     */
    private function failCharacterUpdate(Closure $failure): void
    {
        $this->game()->beforeExecuting(function (string $query, array $bindings) use ($failure): void {
            if (preg_match('/^update "Character" set "(Name|Class)"/', $query) === 1) {
                $failure($query, $bindings);
            }
        });
    }

    /**
     * Builds the exception Laravel raises for a PostgreSQL error with the given SQLSTATE.
     *
     * @param  array<mixed>  $bindings
     */
    private function queryException(string $query, array $bindings, string $sqlState): QueryException
    {
        $databaseError = new PDOException('SQLSTATE['.$sqlState.']');
        $databaseError->errorInfo = [$sqlState, 7, 'ERROR'];

        return new QueryException('game', $query, $bindings, $databaseError);
    }

    /**
     * Collects the exception message of every logged service failure.
     *
     * @return \ArrayObject<int, string>
     */
    private function captureErrorLog(): \ArrayObject
    {
        $messages = new \ArrayObject;
        $this->app['log']->listen(function ($event) use ($messages): void {
            if (($event->context['exception'] ?? null) instanceof \Throwable) {
                $messages->append($event->context['exception']->getMessage());
            }
        });

        return $messages;
    }

    /**
     * Binds a Credits balance that accepts charges but fails every refund until told otherwise.
     */
    private function creditsThatRefuseRefunds(): NativeCreditsRepository
    {
        $credits = new class(new WalletBackedNativeCreditsRepository) implements NativeCreditsRepository
        {
            public bool $refusesRefunds = true;

            /**
             * Wraps the wallet-backed balance used by the other tests.
             */
            public function __construct(private readonly NativeCreditsRepository $balance) {}

            /**
             * Returns the wrapped balance.
             */
            public function balance(string $accountId): int
            {
                return $this->balance->balance($accountId);
            }

            /**
             * Fails positive changes while refunds are refused.
             */
            public function apply(string $accountId, int $delta): NativeCreditsChange
            {
                if ($delta > 0 && $this->refusesRefunds) {
                    throw new RuntimeException('The Credits table is unavailable.');
                }

                return $this->balance->apply($accountId, $delta);
            }
        };
        $this->app->instance(NativeCreditsRepository::class, $credits);

        return $credits;
    }

    /**
     * Returns the stored class of the seeded character.
     */
    private function storedClass(): int
    {
        return (int) $this->game()->table('Character')->where('AccountID', 'owner')->value('Class');
    }

    /**
     * Returns the player's current Credits.
     */
    private function balance(): int
    {
        return AccountWallet::query()->where('account_id', 'owner')->sole()->balance;
    }

    /**
     * Returns every Credits movement in order.
     *
     * @return list<int>
     */
    private function ledgerAmounts(): array
    {
        return WalletTransaction::query()->orderBy('id')->pluck('amount')->all();
    }

    /**
     * Returns the isolated game connection.
     */
    private function game(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }

    /**
     * Returns the signed-in owner of the seeded character.
     */
    private function account(): GameAccount
    {
        return new GameAccount(
            guid: 1,
            username: 'owner',
            displayName: 'Owner',
            email: null,
            blocked: false,
            vip: false,
            password: 'secret1',
        );
    }
}
