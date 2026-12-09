<?php

namespace App\Game\Contracts;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Game\Data\NativeCreditsChange;

/**
 * Reads and changes the single Credits balance owned by the game server's MEMB_CREDITS table.
 */
interface NativeCreditsRepository
{
    /**
     * Returns the account's current in-game Credits, or zero when it has no balance row.
     */
    public function balance(string $accountId): int;

    /**
     * Atomically adds a signed amount to the in-game Credits balance of one account.
     *
     * @throws WalletAdjustmentRejected When the account is missing, the result would be
     *                                  negative or the result exceeds the game's column.
     */
    public function apply(string $accountId, int $delta): NativeCreditsChange;
}
