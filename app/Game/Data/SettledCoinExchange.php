<?php

namespace App\Game\Data;

use App\Economy\NativePurchaseResult;

/**
 * Carries both sides of one exchange that the game database settled in a single transaction.
 */
final readonly class SettledCoinExchange
{
    /**
     * Keeps the coin balances of the original grant and the Credits balances of its payment.
     *
     * @param  bool  $replayed  The exchange had already been settled, so this call moved nothing. The Credits balances
     *                          are then derived from the current balance, because the game keeps no Credits history.
     */
    public function __construct(
        public NativePurchaseResult $coins,
        public NativeCreditsChange $credits,
        public bool $replayed,
    ) {}
}
