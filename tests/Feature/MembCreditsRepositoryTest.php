<?php

namespace Tests\Feature;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Economy\WalletAdjustmentBlockReason;
use App\Game\Repositories\MembCreditsRepository;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Tests\TestCase;

/**
 * Verifies that the game's MEMB_CREDITS table is changed atomically and never goes negative.
 */
final class MembCreditsRepositoryTest extends TestCase
{
    /**
     * Creates isolated account and Credits tables with one registered account.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        $database = $this->app->make(DatabaseManager::class);
        $database->purge('game');
        $connection = $this->gameConnection();
        $connection->statement('CREATE TABLE MEMB_INFO (memb___id TEXT PRIMARY KEY)');
        $connection->statement('CREATE TABLE MEMB_CREDITS (memb___id TEXT NOT NULL, credits INTEGER NOT NULL DEFAULT 0)');
        $connection->table('MEMB_INFO')->insert(['memb___id' => 'player01']);
    }

    /**
     * Confirms an account without a Credits row reads as zero.
     */
    public function test_missing_row_reads_as_zero(): void
    {
        $this->assertSame(0, $this->repository()->balance('player01'));
    }

    /**
     * Confirms the first credit creates the row and a debit then updates the same row.
     */
    public function test_credit_creates_row_and_debit_updates_it(): void
    {
        $credit = $this->repository()->apply('player01', 500);
        $debit = $this->repository()->apply('player01', -120);

        $this->assertSame(0, $credit->balanceBefore);
        $this->assertSame(500, $credit->balanceAfter);
        $this->assertSame(500, $debit->balanceBefore);
        $this->assertSame(380, $debit->balanceAfter);
        $this->assertSame(1, $this->gameConnection()->table('MEMB_CREDITS')->count());
        $this->assertSame(380, $this->repository()->balance('player01'));
    }

    /**
     * Confirms credits already earned in the game are visible to the website balance.
     */
    public function test_reads_balance_written_by_the_game(): void
    {
        $this->gameConnection()->table('MEMB_CREDITS')->insert(['memb___id' => 'player01', 'credits' => 42]);

        $this->assertSame(42, $this->repository()->balance('player01'));
        $this->assertSame(50, $this->repository()->apply('player01', 8)->balanceAfter);
    }

    /**
     * Confirms an overdraft is refused and leaves the stored balance untouched.
     */
    public function test_rejects_overdraft_without_changing_balance(): void
    {
        $this->repository()->apply('player01', 10);

        try {
            $this->repository()->apply('player01', -11);
            $this->fail('The overdraft was accepted.');
        } catch (WalletAdjustmentRejected $exception) {
            $this->assertSame(WalletAdjustmentBlockReason::InsufficientBalance, $exception->reason);
        }

        $this->assertSame(10, $this->repository()->balance('player01'));
    }

    /**
     * Confirms the game's 32-bit column limit is enforced.
     */
    public function test_rejects_balance_above_the_game_column_limit(): void
    {
        $this->repository()->apply('player01', 2_147_483_647);

        $this->expectException(WalletAdjustmentRejected::class);

        $this->repository()->apply('player01', 1);
    }

    /**
     * Confirms Credits cannot be created for an account the game does not know.
     */
    public function test_rejects_unknown_account(): void
    {
        try {
            $this->repository()->apply('ghost01', 5);
            $this->fail('An unknown account received Credits.');
        } catch (WalletAdjustmentRejected $exception) {
            $this->assertSame(WalletAdjustmentBlockReason::AccountNotFound, $exception->reason);
        }

        $this->assertSame(0, $this->gameConnection()->table('MEMB_CREDITS')->count());
    }

    /**
     * Returns the isolated game connection.
     */
    private function gameConnection(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }

    /**
     * Builds the repository under test.
     */
    private function repository(): MembCreditsRepository
    {
        return new MembCreditsRepository($this->app->make(DatabaseManager::class));
    }
}
