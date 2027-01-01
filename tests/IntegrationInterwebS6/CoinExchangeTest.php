<?php

namespace Tests\IntegrationInterwebS6;

use App\Auth\GameAccount;
use App\Economy\Actions\PurchaseNativeAccountService;
use App\Economy\Exceptions\NativePurchaseRejected;
use App\Economy\NativeAccountMutation;
use App\Economy\NativeCurrency;
use App\Economy\NativePurchaseBlockReason;
use App\Economy\NativePurchaseKind;
use App\Game\Contracts\GameCurrencyBalanceRepository;
use App\Game\Contracts\NativeAccountServiceRepository;
use App\Game\Operations\CharacterOperationStatus;
use App\Models\GameCurrencyExchangeRate;
use App\Models\NativeAccountPurchase;
use App\Models\WalletTransaction;
use Closure;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Proves Credits and coins change together, once per key, through the server's own WZ_WebAddCoins.
 */
final class CoinExchangeTest extends TestCase
{
    private const string KEY = '5a1e6c1b-7c35-4b9f-8c52-0d4d1f2a9c10';

    /**
     * Seeds one paying account and opens every coin at 3 Credits for 7 coins.
     */
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('game.writes_enabled', true);
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $this->cleanGameTables();
        Artisan::call('migrate', ['--force' => true]);
        $this->cleanApplicationTables();
        GameCurrencyExchangeRate::query()
            ->where('game_profile_key', 'interweb_season_6')
            ->update(['credit_units' => 3, 'coin_units' => 7, 'enabled' => true]);
        $this->seedAccount('Buyer01', 'x');
        $this->seedRow('MEMB_CREDITS', ['memb___id' => 'BUYER01', 'credits' => 1_000]);
    }

    /**
     * Leaves no website rows or open rates for the other tests.
     */
    protected function tearDown(): void
    {
        $this->cleanApplicationTables();
        GameCurrencyExchangeRate::query()
            ->where('game_profile_key', 'interweb_season_6')
            ->update(['credit_units' => 1, 'coin_units' => 1, 'enabled' => false]);
        parent::tearDown();
    }

    /**
     * Confirms each coin is given alone, paid once and written down by both sides, also when the request repeats.
     */
    #[DataProvider('coins')]
    public function test_each_coin_is_given_and_paid_once(NativeCurrency $currency, string $column, string $coinName): void
    {
        $purchase = $this->service()->exchange('Buyer01', $currency, 5, null, self::KEY);
        $repeated = $this->service()->exchange('Buyer01', $currency, 5, null, self::KEY);

        $expectedCoins = ['WCoinC' => 0, 'WCoinP' => 0, 'GoblinPoint' => 0];
        $expectedCoins[$column] = 35;
        $this->assertSame($expectedCoins, $this->storedCoins());
        $this->assertSame(985, $this->storedCredits());
        $this->assertSame($purchase->getKey(), $repeated->getKey());
        $this->assertSame(CharacterOperationStatus::Completed, $purchase->status);
        $this->assertSame(0, $purchase->before_snapshot['balance']);
        $this->assertSame(35, $purchase->after_snapshot['balance']);

        $payment = WalletTransaction::query()->sole();
        $this->assertSame([-15, 1_000, 985], [$payment->amount, $payment->balance_before, $payment->balance_after]);
        $this->assertNull($payment->metadata);

        $events = $this->owner()->query('select kind, coin, amount from mu_runtime.coin_events')->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame([['kind' => 'website', 'coin' => $coinName, 'amount' => 35]], $events);
    }

    /**
     * Lists the three coins with their column and the server's name.
     *
     * @return array<string, array{NativeCurrency, string, string}>
     */
    public static function coins(): array
    {
        return [
            'WCoin(C)' => [NativeCurrency::WCoinC, 'WCoinC', 'wCoinC'],
            'WCoin(P)' => [NativeCurrency::WCoinP, 'WCoinP', 'wCoinP'],
            'Goblin Points' => [NativeCurrency::GoblinPoints, 'GoblinPoint', 'goblinPoints'],
        ];
    }

    /**
     * Confirms a player who is in the game can exchange through the page and then sees the new balances.
     */
    public function test_player_in_the_game_can_exchange_through_the_page(): void
    {
        $this->withoutVite();
        $this->owner()->exec('update public."MEMB_STAT" set "ConnectStat" = 1');
        $this->actingAs(new GameAccount(1, 'Buyer01', 'Buyer', 'buyer@example.test', false, false, 'x'));

        $this->post(route('account.native-services.exchange'), [
            'currency' => 'wcoin_c',
            'units' => 10,
            'idempotency_key' => self::KEY,
        ])->assertRedirect(route('account.native-services.index'))->assertSessionHasNoErrors();

        $balances = $this->app->make(GameCurrencyBalanceRepository::class)->forAccount('Buyer01');
        $this->assertSame(70, $balances->wCoinC);
        $this->assertSame(970, $this->storedCredits());
        $this->get(route('account.native-services.index'))->assertOk()->assertSee('70 WCoin(C)');
    }

    /**
     * Confirms an account that cannot pay gets no coins, no receipt and no ledger entry.
     */
    public function test_too_few_credits_give_no_coins(): void
    {
        $this->assertRejected(
            NativePurchaseBlockReason::InsufficientCredits,
            fn () => $this->service()->exchange('Buyer01', NativeCurrency::WCoinC, 334, null, self::KEY),
        );

        $this->assertNothingMoved();
        $this->assertSame(CharacterOperationStatus::Failed, NativeAccountPurchase::query()->sole()->status);
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    /**
     * Confirms a balance above the server's limit is refused without taking the Credits.
     */
    public function test_balance_limit_takes_no_credits(): void
    {
        $this->seedRow('CashShopData', ['AccountID' => 'Buyer01', 'WCoinC' => 1_999_999_990]);

        $this->assertRejected(
            NativePurchaseBlockReason::BalanceLimit,
            fn () => $this->service()->exchange('Buyer01', NativeCurrency::WCoinC, 2, null, self::KEY),
        );

        $this->assertSame(1_999_999_990, $this->storedCoins()['WCoinC']);
        $this->assertSame(1_000, $this->storedCredits());
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    /**
     * Confirms the server's remaining refusals become clear reasons and move nothing.
     */
    #[DataProvider('refusedCalls')]
    public function test_server_refusals_become_clear_reasons(
        NativePurchaseBlockReason $reason,
        string $accountId,
        int $amount,
        string $operationKey,
    ): void {
        $this->assertRejected($reason, fn () => $this->settle($accountId, $amount, $operationKey));
        $this->assertNothingMoved();
    }

    /**
     * Lists one call for MU010, MU011 and MU014.
     *
     * @return array<string, array{NativePurchaseBlockReason, string, int, string}>
     */
    public static function refusedCalls(): array
    {
        return [
            'MU010 unknown account' => [NativePurchaseBlockReason::AccountNotFound, 'Nobody', 7, 'key'],
            'MU011 amount above the limit' => [NativePurchaseBlockReason::InvalidQuantity, 'Buyer01', 2_000_000_001, 'key'],
            'MU014 key too long' => [NativePurchaseBlockReason::IdempotencyConflict, 'Buyer01', 7, str_repeat('k', 101)],
        ];
    }

    /**
     * Confirms MU013 is logged for the operator and neither gives nor takes anything more.
     */
    public function test_key_of_another_exchange_is_logged_and_refused(): void
    {
        $this->settle('Buyer01', 7, 'key');
        Log::spy();

        $this->assertRejected(NativePurchaseBlockReason::IdempotencyConflict, fn () => $this->settle('Buyer01', 8, 'key'));

        Log::shouldHaveReceived('error')->once();
        $this->assertSame(7, $this->storedCoins()['WCoinC']);
        $this->assertSame(997, $this->storedCredits());
    }

    /**
     * Confirms two simultaneous calls with one key both succeed but give and take once.
     */
    public function test_two_calls_at_once_with_one_key_settle_once(): void
    {
        $startAt = microtime(true) + 3.0;
        $workers = [];

        foreach ([1, 2] as $ignored) {
            $worker = new Process([
                PHP_BINARY,
                __DIR__.'/Support/coin-exchange-worker.php',
                'Buyer01',
                '70',
                '30',
                self::KEY,
                (string) $startAt,
            ]);
            $worker->start();
            $workers[] = $worker;
        }

        $results = [];

        foreach ($workers as $worker) {
            $worker->wait();
            $results[] = trim($worker->getOutput());
        }

        sort($results);
        $this->assertSame(['replayed', 'settled'], $results);
        $this->assertSame(70, $this->storedCoins()['WCoinC']);
        $this->assertSame(970, $this->storedCredits());
    }

    /**
     * Confirms an answer lost after the commit leaves a pending purchase that completes without a second charge.
     */
    public function test_lost_answer_is_completed_with_the_same_key(): void
    {
        Exceptions::fake();
        $answerIsLost = true;
        $this->app['events']->listen(
            TransactionCommitted::class,
            function (TransactionCommitted $event) use (&$answerIsLost): void {
                if ($event->connectionName === 'game' && $answerIsLost) {
                    $answerIsLost = false;

                    throw new RuntimeException('The answer was lost after the game committed.');
                }
            },
        );

        $this->assertRejected(
            NativePurchaseBlockReason::PurchasePending,
            fn () => $this->service()->exchange('Buyer01', NativeCurrency::WCoinC, 5, null, self::KEY),
        );
        $pendingPurchase = NativeAccountPurchase::query()->sole();
        $this->assertSame(CharacterOperationStatus::Pending, $pendingPurchase->status);
        $this->assertSame(0, WalletTransaction::query()->count());
        $this->assertSame(985, $this->storedCredits());

        $completedPurchase = $this->service()->resume('Buyer01', $pendingPurchase);

        $this->assertSame(CharacterOperationStatus::Completed, $completedPurchase->status);
        $this->assertSame(35, $this->storedCoins()['WCoinC']);
        $this->assertSame(985, $this->storedCredits());
        $payment = WalletTransaction::query()->sole();
        $this->assertSame([-15, 1_000, 985], [$payment->amount, $payment->balance_before, $payment->balance_after]);
        $this->assertSame(['balances_derived' => true], $payment->metadata);
    }

    /**
     * Confirms an error before the commit rolls both sides back and the same key still works afterwards.
     */
    public function test_failure_before_the_commit_rolls_back_and_can_be_repeated(): void
    {
        Exceptions::fake();
        $this->owner()->exec('revoke update on public."MEMB_CREDITS" from mu_web_game');

        try {
            $this->assertRejected(
                NativePurchaseBlockReason::PurchasePending,
                fn () => $this->service()->exchange('Buyer01', NativeCurrency::WCoinC, 5, null, self::KEY),
            );
        } finally {
            $this->owner()->exec('grant update on public."MEMB_CREDITS" to mu_web_game');
        }

        Exceptions::assertReported(QueryException::class);
        $this->assertNothingMoved();

        $this->service()->resume('Buyer01', NativeAccountPurchase::query()->sole());

        $this->assertSame(35, $this->storedCoins()['WCoinC']);
        $this->assertSame(985, $this->storedCredits());
    }

    /**
     * Confirms closed game writes stop the exchange before anything is stored.
     */
    public function test_closed_game_writes_stop_the_exchange(): void
    {
        config()->set('game.writes_enabled', false);

        $this->assertRejected(
            NativePurchaseBlockReason::WritesDisabled,
            fn () => $this->service()->exchange('Buyer01', NativeCurrency::WCoinC, 5, null, self::KEY),
        );

        $this->assertNothingMoved();
        $this->assertSame(0, NativeAccountPurchase::query()->count());
    }

    /**
     * Confirms currencies of other versions and account VIP cannot be bought here.
     */
    public function test_other_currencies_and_vip_are_refused(): void
    {
        $repository = $this->app->make(NativeAccountServiceRepository::class);
        $vip = new NativeAccountMutation(kind: NativePurchaseKind::AccountVip, vipLevel: 1, durationDays: 30);

        $this->assertRejected(
            NativePurchaseBlockReason::OfferUnavailable,
            fn () => $this->service()->exchange('Buyer01', NativeCurrency::LuckyCoins, 5, null, self::KEY),
        );
        $this->assertRejected(
            NativePurchaseBlockReason::ModuleDisabled,
            fn () => $repository->settle('Buyer01', $vip, 10, 'key'),
        );
        $this->assertRejected(
            NativePurchaseBlockReason::ModuleDisabled,
            fn () => $repository->apply('Buyer01', $vip, 'key'),
        );
        $this->assertNothingMoved();
    }

    /**
     * Returns the purchase service with the current settings.
     */
    private function service(): PurchaseNativeAccountService
    {
        return $this->app->make(PurchaseNativeAccountService::class);
    }

    /**
     * Settles WCoin(C) for 3 Credits directly through the adapter.
     */
    private function settle(string $accountId, int $amount, string $operationKey): void
    {
        $mutation = new NativeAccountMutation(
            kind: NativePurchaseKind::CurrencyExchange,
            currency: NativeCurrency::WCoinC,
            amount: $amount,
        );

        $this->app->make(NativeAccountServiceRepository::class)->settle($accountId, $mutation, 3, $operationKey);
    }

    /**
     * Expects one call to be rejected for exactly the given reason.
     */
    private function assertRejected(NativePurchaseBlockReason $reason, Closure $call): void
    {
        try {
            $call();
        } catch (NativePurchaseRejected $exception) {
            $this->assertSame($reason, $exception->reason);

            return;
        }

        $this->fail('The exchange must be rejected: '.$reason->value);
    }

    /**
     * Confirms the account has its first Credits, no coins and no receipt.
     */
    private function assertNothingMoved(): void
    {
        $this->assertSame(1_000, $this->storedCredits());
        $this->assertSame([], $this->storedCoins());
        $receipts = $this->owner()->query('select count(*) from mu_runtime.web_coin_receipts')->fetchColumn();
        $this->assertSame(0, (int) $receipts);
    }

    /**
     * Reads the account's coins as the database owner, or an empty list without a row.
     *
     * @return array<string, int>
     */
    private function storedCoins(): array
    {
        $row = $this->owner()
            ->query('select "WCoinC", "WCoinP", "GoblinPoint" from public."CashShopData" where "AccountID" = \'Buyer01\'')
            ->fetch(PDO::FETCH_ASSOC);

        return $row === false ? [] : array_map(intval(...), $row);
    }

    /**
     * Reads the account's Credits as the database owner.
     */
    private function storedCredits(): int
    {
        return (int) $this->owner()->query('select credits from public."MEMB_CREDITS"')->fetchColumn();
    }

    /**
     * Removes the website rows these tests create.
     */
    private function cleanApplicationTables(): void
    {
        foreach (['native_account_purchases', 'wallet_transactions', 'account_wallets'] as $table) {
            DB::table($table)->delete();
        }
    }
}
