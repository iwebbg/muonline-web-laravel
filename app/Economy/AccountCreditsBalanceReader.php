<?php

namespace App\Economy;

use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Models\AccountWallet;

/**
 * Resolves the Credits balance a player sees: the game's MEMB_CREDITS or the website wallet, per profile.
 */
final readonly class AccountCreditsBalanceReader
{
    /**
     * Creates the reader with the active profile and its game Credits adapter.
     */
    public function __construct(
        private GameVersionProfile $versionProfile,
        private NativeCreditsRepository $nativeCredits,
    ) {}

    /**
     * Reports whether the active profile keeps Credits in the game database.
     */
    public function usesGameBalance(): bool
    {
        return $this->versionProfile->capabilities()->nativeCredits;
    }

    /**
     * Returns the current Credits balance of one game account.
     */
    public function balance(string $accountId): int
    {
        if ($this->usesGameBalance()) {
            return $this->nativeCredits->balance($accountId);
        }

        $balance = AccountWallet::query()
            ->where('account_id', $accountId)
            ->where('currency', WalletCurrency::Credits)
            ->value('balance');

        return (int) ($balance ?? 0);
    }
}
