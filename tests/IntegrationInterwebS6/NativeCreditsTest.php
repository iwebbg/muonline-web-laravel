<?php

namespace Tests\IntegrationInterwebS6;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Economy\WalletAdjustmentBlockReason;
use App\Game\Contracts\NativeCreditsRepository;
use PDO;
use Symfony\Component\Process\Process;

/**
 * Proves MEMB_CREDITS is one balance shared with the Season 6 game, even under concurrent requests.
 */
final class NativeCreditsTest extends TestCase
{
    /**
     * Starts every test from empty game tables and one account.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanGameTables();
        $this->seedAccount('Buyer01', 'x');
    }

    /**
     * Confirms the row the game wrote is found and changed without regard to letter case.
     */
    public function test_row_written_by_the_game_is_used_in_any_letter_case(): void
    {
        $this->seedRow('MEMB_CREDITS', ['memb___id' => 'BUYER01', 'credits' => 500]);
        $credits = $this->app->make(NativeCreditsRepository::class);

        $this->assertSame(500, $credits->balance('Buyer01'));
        $this->assertSame(300, $credits->apply('buyer01', -200)->balanceAfter);
        $this->assertSame([300], $this->storedBalances());
    }

    /**
     * Confirms an overdraft is refused and changes nothing.
     */
    public function test_overdraft_is_refused(): void
    {
        $credits = $this->app->make(NativeCreditsRepository::class);
        $credits->apply('Buyer01', 300);

        try {
            $credits->apply('Buyer01', -301);
            $this->fail('An overdraft must be refused.');
        } catch (WalletAdjustmentRejected $exception) {
            $this->assertSame(WalletAdjustmentBlockReason::InsufficientBalance, $exception->reason);
        }

        $this->assertSame([300], $this->storedBalances());
    }

    /**
     * Confirms two simultaneous first credits leave one row with the full sum.
     */
    public function test_two_concurrent_credits_leave_one_row_with_the_full_sum(): void
    {
        $this->assertSame([0, 0], $this->runTogether([100, 250]));
        $this->assertSame([350], $this->storedBalances());
    }

    /**
     * Confirms two simultaneous purchases cannot both spend the same Credits.
     */
    public function test_two_concurrent_purchases_cannot_spend_the_same_credits(): void
    {
        $this->seedRow('MEMB_CREDITS', ['memb___id' => 'Buyer01', 'credits' => 100]);

        $exitCodes = $this->runTogether([-80, -80]);

        $this->assertSame([20], $this->storedBalances());
        sort($exitCodes);
        $this->assertSame([0, 2], $exitCodes);
    }

    /**
     * Applies each change from its own process at the same moment and returns the exit codes.
     *
     * @param  list<int>  $amounts
     * @return list<int|null>
     */
    private function runTogether(array $amounts): array
    {
        $startAt = microtime(true) + 3.0;
        $workers = [];

        foreach ($amounts as $amount) {
            $worker = new Process([
                PHP_BINARY,
                __DIR__.'/Support/credit-worker.php',
                'Buyer01',
                (string) $amount,
                (string) $startAt,
            ]);
            $worker->start();
            $workers[] = $worker;
        }

        $exitCodes = [];

        foreach ($workers as $worker) {
            $exitCodes[] = $worker->wait();
        }

        return $exitCodes;
    }

    /**
     * Reads every stored balance as the database owner.
     *
     * @return list<int>
     */
    private function storedBalances(): array
    {
        $balances = $this->owner()->query('select credits from public."MEMB_CREDITS"')->fetchAll(PDO::FETCH_COLUMN);

        return array_map(intval(...), $balances);
    }
}
