<?php

namespace App\Economy\Actions;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Economy\WalletAdjustmentBlockReason;
use App\Economy\WalletCurrency;
use App\Economy\WalletTransactionType;
use App\Game\Contracts\GameAccountLookupRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Data\NativeCreditsChange;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Models\AccountWallet;
use App\Models\WalletTransaction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Applies one idempotent, append-only administrator wallet adjustment atomically.
 */
final readonly class AdjustWalletBalance
{
    private const MAX_BALANCE = 9_000_000_000_000_000;

    /**
     * Creates the action with the account lookup, active profile and game Credits adapter.
     */
    public function __construct(
        private GameAccountLookupRepository $accountLookup,
        private GameVersionProfile $versionProfile,
        private NativeCreditsRepository $nativeCredits,
    ) {}

    /**
     * Applies one signed balance delta and returns the immutable ledger entry.
     *
     * @throws WalletAdjustmentRejected When account, balance or idempotency checks fail.
     */
    public function execute(
        string $accountId,
        WalletCurrency $currency,
        WalletTransactionType $type,
        int $amount,
        string $reason,
        ?int $administratorId,
        string $idempotencyKey,
    ): WalletTransaction {
        $isCredit = in_array(
            $type,
            [
                WalletTransactionType::AdminCredit,
                WalletTransactionType::Reward,
                WalletTransactionType::Sale,
                WalletTransactionType::AuctionRelease,
                WalletTransactionType::Refund,
                WalletTransactionType::Payment,
            ],
            true,
        ) && $amount > 0;
        $isDebit = in_array(
            $type,
            [
                WalletTransactionType::AdminDebit,
                WalletTransactionType::Purchase,
                WalletTransactionType::AuctionHold,
            ],
            true,
        ) && $amount < 0;

        if (! $isCredit && ! $isDebit) {
            throw new WalletAdjustmentRejected(
                WalletAdjustmentBlockReason::InvalidAdjustment,
            );
        }

        $requestHash = $this->requestHash(
            accountId: $accountId,
            currency: $currency,
            type: $type,
            amount: $amount,
            reason: $reason,
            administratorId: $administratorId,
        );
        $existingTransaction = WalletTransaction::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingTransaction instanceof WalletTransaction) {
            return $this->resolveExisting($existingTransaction, $requestHash);
        }

        if (! $this->accountLookup->exists($accountId)) {
            throw new WalletAdjustmentRejected(WalletAdjustmentBlockReason::AccountNotFound);
        }

        try {
            return DB::transaction(function () use (
                $accountId,
                $currency,
                $type,
                $amount,
                $reason,
                $administratorId,
                $idempotencyKey,
                $requestHash,
            ): WalletTransaction {
                AccountWallet::query()->firstOrCreate(
                    [
                        'account_id' => $accountId,
                        'currency' => $currency->value,
                    ],
                    ['balance' => 0],
                );

                $wallet = AccountWallet::query()
                    ->where('account_id', $accountId)
                    ->where('currency', $currency)
                    ->lockForUpdate()
                    ->firstOrFail();
                $usesNativeCredits = $this->versionProfile->capabilities()->nativeCredits;

                if ($usesNativeCredits) {
                    return $this->recordNativeAdjustment(
                        wallet: $wallet,
                        accountId: $accountId,
                        currency: $currency,
                        type: $type,
                        amount: $amount,
                        reason: $reason,
                        administratorId: $administratorId,
                        idempotencyKey: $idempotencyKey,
                        requestHash: $requestHash,
                    );
                }

                $balanceBefore = $wallet->balance;
                $balanceAfter = $balanceBefore + $amount;

                if ($balanceAfter < 0) {
                    throw new WalletAdjustmentRejected(
                        WalletAdjustmentBlockReason::InsufficientBalance,
                    );
                }

                if ($balanceAfter > self::MAX_BALANCE) {
                    throw new WalletAdjustmentRejected(
                        WalletAdjustmentBlockReason::BalanceLimitExceeded,
                    );
                }

                $wallet->update([
                    'balance' => $balanceAfter,
                ]);

                return $this->createLedgerEntry(
                    wallet: $wallet,
                    accountId: $accountId,
                    currency: $currency,
                    type: $type,
                    amount: $amount,
                    balanceBefore: $balanceBefore,
                    balanceAfter: $balanceAfter,
                    reason: $reason,
                    administratorId: $administratorId,
                    idempotencyKey: $idempotencyKey,
                    requestHash: $requestHash,
                );
            }, attempts: 3);
        } catch (QueryException $exception) {
            $existingTransaction = WalletTransaction::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingTransaction instanceof WalletTransaction) {
                return $this->resolveExisting($existingTransaction, $requestHash);
            }

            throw $exception;
        }
    }

    /**
     * Records a purchase whose Credits the game database has already taken, without charging them again.
     *
     * Call it inside the transaction that completes the purchase. The key makes a repeated call return the first entry.
     *
     * @param  bool  $balancesDerived  The original balances were lost with the first answer and are calculated from the
     *                                 current one; the entry says so in its metadata.
     *
     * @throws WalletAdjustmentRejected When the key already belongs to another adjustment.
     */
    public function recordSettledPurchase(
        string $accountId,
        NativeCreditsChange $change,
        string $reason,
        string $idempotencyKey,
        bool $balancesDerived,
    ): WalletTransaction {
        $amount = $change->balanceAfter - $change->balanceBefore;
        $requestHash = $this->requestHash(
            accountId: $accountId,
            currency: WalletCurrency::Credits,
            type: WalletTransactionType::Purchase,
            amount: $amount,
            reason: $reason,
            administratorId: null,
        );
        $existingTransaction = WalletTransaction::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingTransaction instanceof WalletTransaction) {
            return $this->resolveExisting($existingTransaction, $requestHash);
        }

        AccountWallet::query()->firstOrCreate(
            [
                'account_id' => $accountId,
                'currency' => WalletCurrency::Credits->value,
            ],
            ['balance' => 0],
        );
        $wallet = AccountWallet::query()
            ->where('account_id', $accountId)
            ->where('currency', WalletCurrency::Credits)
            ->lockForUpdate()
            ->firstOrFail();
        $this->mirrorNativeBalance($wallet, $change->balanceAfter);

        return $this->createLedgerEntry(
            wallet: $wallet,
            accountId: $accountId,
            currency: WalletCurrency::Credits,
            type: WalletTransactionType::Purchase,
            amount: $amount,
            balanceBefore: $change->balanceBefore,
            balanceAfter: $change->balanceAfter,
            reason: $reason,
            administratorId: null,
            idempotencyKey: $idempotencyKey,
            requestHash: $requestHash,
            metadata: $balancesDerived ? ['balances_derived' => true] : null,
        );
    }

    /**
     * Applies the delta to the game's MEMB_CREDITS balance and mirrors it into the website ledger.
     *
     * The game write commits first because it lives in another database. If the ledger write then fails, the
     * game change is reversed so both sides keep one balance.
     *
     * @throws WalletAdjustmentRejected When the game balance cannot take the change.
     * @throws Throwable When the ledger write fails after the game balance was restored.
     */
    private function recordNativeAdjustment(
        AccountWallet $wallet,
        string $accountId,
        WalletCurrency $currency,
        WalletTransactionType $type,
        int $amount,
        string $reason,
        ?int $administratorId,
        string $idempotencyKey,
        string $requestHash,
    ): WalletTransaction {
        $change = $this->nativeCredits->apply($accountId, $amount);

        try {
            $this->mirrorNativeBalance($wallet, $change->balanceAfter);

            return $this->createLedgerEntry(
                wallet: $wallet,
                accountId: $accountId,
                currency: $currency,
                type: $type,
                amount: $amount,
                balanceBefore: $change->balanceBefore,
                balanceAfter: $change->balanceAfter,
                reason: $reason,
                administratorId: $administratorId,
                idempotencyKey: $idempotencyKey,
                requestHash: $requestHash,
            );
        } catch (Throwable $exception) {
            $this->nativeCredits->apply($accountId, -$amount);

            throw $exception;
        }
    }

    /**
     * Copies the game balance into the wallet row unless it still holds an unmigrated website-only balance.
     *
     * Overwriting such a balance would lose Credits that `credits:migrate-to-native` has yet to move.
     */
    private function mirrorNativeBalance(AccountWallet $wallet, int $balanceAfter): void
    {
        $holdsUnmigratedBalance = $wallet->native_migrated_at === null && $wallet->balance > 0;

        if ($holdsUnmigratedBalance) {
            return;
        }

        $wallet->update([
            'balance' => $balanceAfter,
            'native_migrated_at' => $wallet->native_migrated_at ?? now(),
        ]);
    }

    /**
     * Appends the immutable ledger row for one completed balance change.
     *
     * @param  array<string, bool>|null  $metadata
     */
    private function createLedgerEntry(
        AccountWallet $wallet,
        string $accountId,
        WalletCurrency $currency,
        WalletTransactionType $type,
        int $amount,
        int $balanceBefore,
        int $balanceAfter,
        string $reason,
        ?int $administratorId,
        string $idempotencyKey,
        string $requestHash,
        ?array $metadata = null,
    ): WalletTransaction {
        return WalletTransaction::query()->create([
            'idempotency_key' => $idempotencyKey,
            'request_hash' => $requestHash,
            'account_wallet_id' => $wallet->getKey(),
            'account_id' => $accountId,
            'currency' => $currency->value,
            'type' => $type->value,
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'reason' => $reason,
            'metadata' => $metadata,
            'performed_by_administrator_id' => $administratorId,
        ]);
    }

    /**
     * Returns an identical replay or rejects reuse for different adjustment data.
     */
    private function resolveExisting(
        WalletTransaction $transaction,
        string $requestHash,
    ): WalletTransaction {
        if (! hash_equals($transaction->request_hash, $requestHash)) {
            throw new WalletAdjustmentRejected(
                WalletAdjustmentBlockReason::IdempotencyConflict,
            );
        }

        return $transaction;
    }

    /**
     * Produces the deterministic fingerprint bound to one idempotency key.
     */
    private function requestHash(
        string $accountId,
        WalletCurrency $currency,
        WalletTransactionType $type,
        int $amount,
        string $reason,
        ?int $administratorId,
    ): string {
        $payload = json_encode([
            'account_id' => $accountId,
            'currency' => $currency->value,
            'type' => $type->value,
            'amount' => $amount,
            'reason' => $reason,
            'administrator_id' => $administratorId,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $payload);
    }
}
