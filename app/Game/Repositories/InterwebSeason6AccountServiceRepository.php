<?php

namespace App\Game\Repositories;

use App\Economy\Exceptions\NativePurchaseRejected;
use App\Economy\NativeAccountMutation;
use App\Economy\NativeCurrency;
use App\Economy\NativePurchaseBlockReason;
use App\Economy\NativePurchaseKind;
use App\Economy\NativePurchaseResult;
use App\Game\Contracts\SettledCoinExchangeRepository;
use App\Game\Data\NativeCreditsChange;
use App\Game\Data\SettledCoinExchange;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * Sells WCoin and Goblin Points for Credits through the one function the Season 6 server allows the website.
 *
 * The website has no right to write "CashShopData". The player may be in the game: the server reads the coins on
 * every request and checks them again under a lock when something is bought.
 */
final readonly class InterwebSeason6AccountServiceRepository implements SettledCoinExchangeRepository
{
    /** The largest value of MEMB_CREDITS.credits, so no account can ever pay more. */
    private const int MAXIMUM_CREDITS = 2_147_483_647;

    /** How often a deadlock or serialization failure is repeated before the purchase is left pending. */
    private const int TRANSACTION_ATTEMPTS = 3;

    /**
     * Creates the repository with the configured game database manager.
     */
    public function __construct(
        private DatabaseManager $database,
    ) {}

    /**
     * Returns no character, because this server has no Ruud to deliver to one.
     */
    public function characterIndexFor(string $accountId, string $characterName): ?int
    {
        return null;
    }

    /**
     * Refuses grants that are not paid in the same transaction, including account VIP.
     *
     * @throws NativePurchaseRejected Always.
     */
    public function apply(string $accountId, NativeAccountMutation $mutation, string $operationKey): NativePurchaseResult
    {
        throw new NativePurchaseRejected(NativePurchaseBlockReason::ModuleDisabled);
    }

    /**
     * Gives the coins and takes the Credits together, or changes nothing.
     *
     * The coins come first because the game locks the two tables in this order; the opposite one could deadlock.
     *
     * @throws NativePurchaseRejected When the server refuses the grant or the account cannot pay.
     */
    public function settle(
        string $accountId,
        NativeAccountMutation $mutation,
        int $creditCost,
        string $operationKey,
    ): SettledCoinExchange {
        $coinName = $this->coinName($mutation);

        if ($creditCost < 1) {
            throw new NativePurchaseRejected(NativePurchaseBlockReason::InvalidQuantity);
        }

        if ($creditCost > self::MAXIMUM_CREDITS) {
            throw new NativePurchaseRejected(NativePurchaseBlockReason::InsufficientCredits);
        }

        $connection = $this->database->connection('game');

        try {
            return $connection->transaction(
                function () use ($connection, $accountId, $mutation, $coinName, $creditCost, $operationKey): SettledCoinExchange {
                    $grant = $connection->selectOne(
                        'select balance_before, balance_after, replayed from public."WZ_WebAddCoins"(?, ?, ?, ?)',
                        [$accountId, $coinName, $mutation->amount, $operationKey],
                    );
                    $replayed = (bool) $grant->replayed;
                    $creditsAfter = $replayed
                        ? $this->currentCredits($connection, $accountId)
                        : $this->takeCredits($connection, $accountId, $creditCost);
                    $currency = $mutation->currency?->value;
                    $coins = new NativePurchaseResult(
                        ['currency' => $currency, 'balance' => (int) $grant->balance_before, 'character_index' => null],
                        ['currency' => $currency, 'balance' => (int) $grant->balance_after, 'character_index' => null],
                    );
                    $credits = new NativeCreditsChange($creditsAfter + $creditCost, $creditsAfter);

                    return new SettledCoinExchange($coins, $credits, $replayed);
                },
                self::TRANSACTION_ATTEMPTS,
            );
        } catch (QueryException $exception) {
            $reason = $this->refusalReason($exception, $operationKey);

            if ($reason === null) {
                throw $exception;
            }

            throw new NativePurchaseRejected($reason);
        }
    }

    /**
     * Returns the server's name of the requested coin.
     *
     * @throws NativePurchaseRejected When the mutation is not an exchange or its currency does not exist on this server.
     */
    private function coinName(NativeAccountMutation $mutation): string
    {
        if ($mutation->kind !== NativePurchaseKind::CurrencyExchange) {
            throw new NativePurchaseRejected(NativePurchaseBlockReason::ModuleDisabled);
        }

        return match ($mutation->currency) {
            NativeCurrency::WCoinC => 'wCoinC',
            NativeCurrency::WCoinP => 'wCoinP',
            NativeCurrency::GoblinPoints => 'goblinPoints',
            default => throw new NativePurchaseRejected(NativePurchaseBlockReason::OfferUnavailable),
        };
    }

    /**
     * Takes the price only from a balance that covers it and returns what is left.
     *
     * @throws NativePurchaseRejected When the account has too few Credits; the surrounding transaction takes the coins back.
     */
    private function takeCredits(Connection $connection, string $accountId, int $creditCost): int
    {
        $paidRows = $connection->select(
            'update public."MEMB_CREDITS" set "credits" = "credits" - ? '
            .'where lower("memb___id") = lower(?) and "credits" >= ? returning "credits"',
            [$creditCost, $accountId, $creditCost],
        );

        if ($paidRows === []) {
            throw new NativePurchaseRejected(NativePurchaseBlockReason::InsufficientCredits);
        }

        return (int) $paidRows[0]->credits;
    }

    /**
     * Reads the Credits an account has now, or zero without a row.
     */
    private function currentCredits(Connection $connection, string $accountId): int
    {
        $row = $connection->selectOne(
            'select "credits" from public."MEMB_CREDITS" where lower("memb___id") = lower(?)',
            [$accountId],
        );

        return (int) ($row?->credits ?? 0);
    }

    /**
     * Translates the server's own SQLSTATE codes; null means the result of the call is unknown.
     *
     * A used or invalid key is a mistake of the website, so it is logged for the operator.
     */
    private function refusalReason(QueryException $exception, string $operationKey): ?NativePurchaseBlockReason
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $reason = match ($sqlState) {
            'MU010' => NativePurchaseBlockReason::AccountNotFound,
            'MU011' => NativePurchaseBlockReason::InvalidQuantity,
            'MU012' => NativePurchaseBlockReason::BalanceLimit,
            'MU013', 'MU014' => NativePurchaseBlockReason::IdempotencyConflict,
            default => null,
        };

        if ($reason === NativePurchaseBlockReason::IdempotencyConflict) {
            Log::error('The game server refused the operation key of a coin exchange.', [
                'sqlstate' => $sqlState,
                'operation_key' => $operationKey,
            ]);
        }

        return $reason;
    }
}
