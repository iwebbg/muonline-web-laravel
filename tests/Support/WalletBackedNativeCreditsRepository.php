<?php

namespace Tests\Support;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Economy\WalletAdjustmentBlockReason;
use App\Economy\WalletCurrency;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Data\NativeCreditsChange;
use App\Models\AccountWallet;

/**
 * Lets feature tests seed Credits through the wallet table while a native-Credits profile is active.
 *
 * The real MEMB_CREDITS adapter has its own focused tests; this double keeps the many purchase and
 * reward tests independent of a game-database schema.
 */
final class WalletBackedNativeCreditsRepository implements NativeCreditsRepository
{
    /**
     * Returns the wallet balance seeded for the account.
     */
    public function balance(string $accountId): int
    {
        $balance = AccountWallet::query()
            ->where('account_id', $accountId)
            ->where('currency', WalletCurrency::Credits)
            ->value('balance');

        return (int) ($balance ?? 0);
    }

    /**
     * Applies the signed change to the wallet row with the same limits as the real adapter.
     */
    public function apply(string $accountId, int $delta): NativeCreditsChange
    {
        $balanceBefore = $this->balance($accountId);
        $balanceAfter = $balanceBefore + $delta;

        if ($balanceAfter < 0) {
            throw new WalletAdjustmentRejected(WalletAdjustmentBlockReason::InsufficientBalance);
        }

        if ($balanceAfter > 2_147_483_647) {
            throw new WalletAdjustmentRejected(WalletAdjustmentBlockReason::BalanceLimitExceeded);
        }

        AccountWallet::query()->updateOrCreate(
            ['account_id' => $accountId, 'currency' => WalletCurrency::Credits],
            ['balance' => $balanceAfter],
        );

        return new NativeCreditsChange($balanceBefore, $balanceAfter);
    }
}
