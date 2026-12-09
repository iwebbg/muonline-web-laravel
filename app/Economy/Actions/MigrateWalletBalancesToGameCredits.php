<?php

namespace App\Economy\Actions;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Economy\WalletCurrency;
use App\Game\Contracts\NativeCreditsRepository;
use App\Models\AccountWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Moves website-only Credits into MEMB_CREDITS once, so site and game start from one balance.
 */
final readonly class MigrateWalletBalancesToGameCredits
{
    /**
     * Creates the action with the game Credits adapter of the active profile.
     */
    public function __construct(
        private NativeCreditsRepository $nativeCredits,
    ) {}

    /**
     * Adds each unmigrated wallet balance to its game balance and marks the wallet as migrated.
     *
     * With $dryRun nothing is written; the result only reports what would move. A wallet whose game
     * account is missing or whose total would overflow is skipped and listed, never partly moved.
     *
     * @return array{migrated: int, credits: int, skipped: array<string, string>}
     */
    public function execute(bool $dryRun, ?string $accountId = null): array
    {
        $wallets = AccountWallet::query()
            ->where('currency', WalletCurrency::Credits)
            ->whereNull('native_migrated_at')
            ->where('balance', '>', 0)
            ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
            ->orderBy('id')
            ->get();
        $migrated = 0;
        $credits = 0;
        $skipped = [];

        foreach ($wallets as $wallet) {
            if ($dryRun) {
                $migrated++;
                $credits += $wallet->balance;

                continue;
            }

            try {
                $movedCredits = $this->migrateWallet($wallet->getKey());
            } catch (WalletAdjustmentRejected $exception) {
                $skipped[$wallet->account_id] = $exception->reason->value;

                continue;
            }

            if ($movedCredits === null) {
                continue;
            }

            $migrated++;
            $credits += $movedCredits;
        }

        return ['migrated' => $migrated, 'credits' => $credits, 'skipped' => $skipped];
    }

    /**
     * Moves one wallet under a row lock and returns the moved amount, or null when already migrated.
     *
     * The game write commits before the marker, so a failed marker write reverses the game change.
     *
     * @throws WalletAdjustmentRejected When the game account is missing or its balance would overflow.
     */
    private function migrateWallet(int|string $walletId): ?int
    {
        return DB::transaction(function () use ($walletId): ?int {
            $wallet = AccountWallet::query()
                ->whereKey($walletId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($wallet->native_migrated_at !== null || $wallet->balance <= 0) {
                return null;
            }

            $legacyBalance = $wallet->balance;
            $change = $this->nativeCredits->apply($wallet->account_id, $legacyBalance);

            try {
                $wallet->update([
                    'balance' => $change->balanceAfter,
                    'native_migrated_at' => now(),
                ]);
            } catch (Throwable $exception) {
                $this->nativeCredits->apply($wallet->account_id, -$legacyBalance);

                throw $exception;
            }

            Log::info('Website Credits moved into the game balance.', [
                'account_id' => $wallet->account_id,
                'moved_credits' => $legacyBalance,
                'game_balance_before' => $change->balanceBefore,
                'game_balance_after' => $change->balanceAfter,
            ]);

            return $legacyBalance;
        });
    }
}
