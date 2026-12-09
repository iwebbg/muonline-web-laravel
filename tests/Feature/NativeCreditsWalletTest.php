<?php

namespace Tests\Feature;

use App\Economy\AccountCreditsBalanceReader;
use App\Economy\Actions\AdjustWalletBalance;
use App\Economy\Actions\MigrateWalletBalancesToGameCredits;
use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Economy\WalletAdjustmentBlockReason;
use App\Economy\WalletCurrency;
use App\Economy\WalletTransactionType;
use App\Game\Contracts\GameAccountLookupRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Repositories\MembCreditsRepository;
use App\Models\AccountWallet;
use App\Models\WalletTransaction;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies that website Credits and the game's MEMB_CREDITS stay one balance on native-Credits profiles.
 */
final class NativeCreditsWalletTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Uses the real MEMB_CREDITS adapter on an isolated game schema.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->app->make(AccountCreditsBalanceReader::class)->usesGameBalance()) {
            $this->markTestSkipped('The active profile keeps Credits in the website wallet.');
        }

        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        $database = $this->app->make(DatabaseManager::class);
        $database->purge('game');
        $connection = $database->connection('game');
        $connection->statement('CREATE TABLE MEMB_INFO (memb___id TEXT PRIMARY KEY)');
        $connection->statement('CREATE TABLE MEMB_CREDITS (memb___id TEXT NOT NULL, credits INTEGER NOT NULL DEFAULT 0)');
        $connection->table('MEMB_INFO')->insert([['memb___id' => 'player01'], ['memb___id' => 'player02']]);
        $this->app->bind(NativeCreditsRepository::class, MembCreditsRepository::class);
        $this->mock(GameAccountLookupRepository::class)->shouldReceive('exists')->andReturnTrue();
    }

    /**
     * Confirms an adjustment lands in MEMB_CREDITS and the ledger records the game balances.
     */
    public function test_adjustment_writes_game_balance_and_ledger(): void
    {
        $this->app->make(AdjustWalletBalance::class)->execute(
            accountId: 'player01',
            currency: WalletCurrency::Credits,
            type: WalletTransactionType::AdminCredit,
            amount: 300,
            reason: 'Test credit',
            administratorId: null,
            idempotencyKey: 'f1b7f8f0-3b1e-4b0e-9d58-0a1c2d3e4f50',
        );

        $transaction = WalletTransaction::query()->firstOrFail();
        $gameBalance = $this->app->make(DatabaseManager::class)
            ->connection('game')
            ->table('MEMB_CREDITS')
            ->where('memb___id', 'player01')
            ->value('credits');

        $this->assertSame(300, (int) $gameBalance);
        $this->assertSame(0, $transaction->balance_before);
        $this->assertSame(300, $transaction->balance_after);
        $this->assertSame(300, $this->app->make(AccountCreditsBalanceReader::class)->balance('player01'));
    }

    /**
     * Confirms Credits earned in the game show up on the website and can be spent there.
     */
    public function test_website_spends_credits_earned_in_game(): void
    {
        $this->app->make(DatabaseManager::class)
            ->connection('game')
            ->table('MEMB_CREDITS')
            ->insert(['memb___id' => 'player01', 'credits' => 90]);

        $transaction = $this->app->make(AdjustWalletBalance::class)->execute(
            accountId: 'player01',
            currency: WalletCurrency::Credits,
            type: WalletTransactionType::Purchase,
            amount: -40,
            reason: 'Test purchase',
            administratorId: null,
            idempotencyKey: '0c6b6c0e-8d8e-4a53-b1c7-6f0f1e2d3c4b',
        );

        $this->assertSame(90, $transaction->balance_before);
        $this->assertSame(50, $transaction->balance_after);
        $this->assertSame(50, $this->app->make(AccountCreditsBalanceReader::class)->balance('player01'));
    }

    /**
     * Confirms a debit above the game balance is rejected without a ledger entry.
     */
    public function test_overdraft_is_rejected_without_ledger_entry(): void
    {
        try {
            $this->app->make(AdjustWalletBalance::class)->execute(
                accountId: 'player01',
                currency: WalletCurrency::Credits,
                type: WalletTransactionType::Purchase,
                amount: -1,
                reason: 'Test purchase',
                administratorId: null,
                idempotencyKey: '5d0b7c42-2b53-46f9-a3f7-0a6a4f3a9d11',
            );
            $this->fail('The overdraft was accepted.');
        } catch (WalletAdjustmentRejected $exception) {
            $this->assertSame(WalletAdjustmentBlockReason::InsufficientBalance, $exception->reason);
        }

        $this->assertSame(0, WalletTransaction::query()->count());
    }

    /**
     * Confirms the one-time migration adds the old balance to the game balance exactly once.
     */
    public function test_migration_moves_legacy_balance_once(): void
    {
        $this->app->make(DatabaseManager::class)
            ->connection('game')
            ->table('MEMB_CREDITS')
            ->insert(['memb___id' => 'player02', 'credits' => 10]);
        AccountWallet::factory()->create(['account_id' => 'player02', 'balance' => 250]);

        $dryRun = $this->app->make(MigrateWalletBalancesToGameCredits::class)->execute(dryRun: true);
        $first = $this->app->make(MigrateWalletBalancesToGameCredits::class)->execute(dryRun: false);
        $second = $this->app->make(MigrateWalletBalancesToGameCredits::class)->execute(dryRun: false);

        $this->assertSame(250, $dryRun['credits']);
        $this->assertSame(250, $first['credits']);
        $this->assertSame(0, $second['migrated']);
        $this->assertSame(260, $this->app->make(AccountCreditsBalanceReader::class)->balance('player02'));
        $this->assertNotNull(AccountWallet::query()->where('account_id', 'player02')->firstOrFail()->native_migrated_at);
    }

    /**
     * Confirms an unmigrated website balance is not overwritten by a game-side adjustment.
     */
    public function test_adjustment_keeps_unmigrated_legacy_balance_for_the_migration(): void
    {
        AccountWallet::factory()->create(['account_id' => 'player01', 'balance' => 400]);

        $this->app->make(AdjustWalletBalance::class)->execute(
            accountId: 'player01',
            currency: WalletCurrency::Credits,
            type: WalletTransactionType::AdminCredit,
            amount: 5,
            reason: 'Test credit',
            administratorId: null,
            idempotencyKey: '9a2b8d34-4c1e-4a68-8f77-3b5c6d7e8f90',
        );
        $this->app->make(MigrateWalletBalancesToGameCredits::class)->execute(dryRun: false);

        $this->assertSame(405, $this->app->make(AccountCreditsBalanceReader::class)->balance('player01'));
    }
}
