<?php

namespace Tests\IntegrationInterweb;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Game\Contracts\NativeCreditsRepository;
use Symfony\Component\Process\Process;

/**
 * Proves MEMB_CREDITS is one authoritative balance with no duplicate rows, even under concurrent requests.
 */
final class NativeCreditsTest extends TestCase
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
     * Confirms the first credit creates the row, later ones update it and overdrafts are refused.
     */
    public function test_balance_changes_in_one_row(): void
    {
        $this->seedAccount('Buyer01', 'x');
        $credits = $this->app->make(NativeCreditsRepository::class);

        $this->assertSame(0, $credits->balance('Buyer01'));
        $this->assertSame(500, $credits->apply('Buyer01', 500)->balanceAfter);
        $this->assertSame(300, $credits->apply('buyer01', -200)->balanceAfter);
        $this->assertSame(1, (int) $this->owner()->query('select count(*) from public."MEMB_CREDITS"')->fetchColumn());

        $this->expectException(WalletAdjustmentRejected::class);
        $credits->apply('Buyer01', -301);
    }

    /**
     * Confirms two simultaneous first-time credits on an account without a row leave exactly one row and the full sum.
     */
    public function test_two_concurrent_requests_never_create_duplicate_rows(): void
    {
        $this->seedAccount('Racer01', 'x');
        $startAt = microtime(true) + 3.0;

        $workers = [];

        foreach ([100, 250] as $amount) {
            $worker = new Process([PHP_BINARY, __DIR__.'/Support/credit-worker.php', 'Racer01', (string) $amount, (string) $startAt]);
            $worker->start();
            $workers[] = $worker;
        }

        foreach ($workers as $worker) {
            $worker->wait();
            $this->assertSame(0, $worker->getExitCode(), $worker->getErrorOutput().$worker->getOutput());
        }

        $rows = $this->owner()->query("select credits from public.\"MEMB_CREDITS\" where lower(memb___id) = 'racer01'")->fetchAll(\PDO::FETCH_COLUMN);

        $this->assertCount(1, $rows);
        $this->assertSame(350, (int) $rows[0]);
    }
}
