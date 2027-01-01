<?php

namespace App\Game\Contracts;

use App\Economy\Exceptions\NativePurchaseRejected;
use App\Economy\NativeAccountMutation;
use App\Game\Data\SettledCoinExchange;

/**
 * Marks an adapter that takes the Credits and gives the coins in one game transaction, so nothing is ever refunded.
 */
interface SettledCoinExchangeRepository extends NativeAccountServiceRepository
{
    /**
     * Takes the price and gives the coins once per operation key, also when the call is repeated.
     *
     * Any exception other than a rejection leaves the result unknown; the caller must repeat it with the same key.
     *
     * @throws NativePurchaseRejected When the game refused the exchange and neither balance changed.
     */
    public function settle(
        string $accountId,
        NativeAccountMutation $mutation,
        int $creditCost,
        string $operationKey,
    ): SettledCoinExchange;
}
