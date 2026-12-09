<?php

namespace App\Game\Repositories;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Economy\WalletAdjustmentBlockReason;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Data\NativeCreditsChange;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use stdClass;

/**
 * Keeps website and game Credits identical by using MEMB_CREDITS as the only balance.
 *
 * Works on SQL Server and on the PostgreSQL schema, where names are case-sensitive and the table has no key.
 */
final readonly class MembCreditsRepository implements NativeCreditsRepository
{
    private const MAXIMUM_BALANCE = 2_147_483_647;

    /**
     * Creates the repository with the configured game database manager.
     */
    public function __construct(
        private DatabaseManager $database,
    ) {}

    /**
     * Returns the account's game Credits, treating a missing row as zero.
     */
    public function balance(string $accountId): int
    {
        $connection = $this->database->connection('game');
        $query = $connection->table('MEMB_CREDITS');
        $this->whereAccount($connection, $query, 'memb___id', $accountId);
        $credits = $query->value('credits');

        return (int) ($credits ?? 0);
    }

    /**
     * Locks the account, then updates or inserts its single Credits row in one game transaction.
     *
     * @throws WalletAdjustmentRejected When the account is unknown, the balance would go negative or overflow.
     */
    public function apply(string $accountId, int $delta): NativeCreditsChange
    {
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use ($connection, $accountId, $delta): NativeCreditsChange {
            $accountQuery = $connection->table('MEMB_INFO');
            $this->whereAccount($connection, $accountQuery, 'memb___id', $accountId);
            $account = $accountQuery->lockForUpdate()->first(['memb___id']);

            if (! $account instanceof stdClass) {
                throw new WalletAdjustmentRejected(WalletAdjustmentBlockReason::AccountNotFound);
            }

            $storedAccountId = (string) $account->memb___id;
            $creditsQuery = $connection->table('MEMB_CREDITS');
            $this->whereAccount($connection, $creditsQuery, 'memb___id', $storedAccountId);
            $row = $creditsQuery->lockForUpdate()->first(['credits']);
            $balanceBefore = $row instanceof stdClass ? (int) $row->credits : 0;
            $balanceAfter = $balanceBefore + $delta;

            if ($balanceAfter < 0) {
                throw new WalletAdjustmentRejected(WalletAdjustmentBlockReason::InsufficientBalance);
            }

            if ($balanceAfter > self::MAXIMUM_BALANCE) {
                throw new WalletAdjustmentRejected(WalletAdjustmentBlockReason::BalanceLimitExceeded);
            }

            $this->storeBalance($connection, $storedAccountId, $row instanceof stdClass, $balanceAfter);

            return new NativeCreditsChange($balanceBefore, $balanceAfter);
        });
    }

    /**
     * Writes the new balance to the existing row, or creates the account's first row.
     */
    private function storeBalance(
        ConnectionInterface $connection,
        string $accountId,
        bool $rowExists,
        int $balance,
    ): void {
        if (! $rowExists) {
            $connection->table('MEMB_CREDITS')->insert([
                'memb___id' => $accountId,
                'credits' => $balance,
            ]);

            return;
        }

        $updateQuery = $connection->table('MEMB_CREDITS');
        $this->whereAccount($connection, $updateQuery, 'memb___id', $accountId);
        $updateQuery->update(['credits' => $balance]);
    }

    /**
     * Matches an account name without case on PostgreSQL, as the game server does; SQL Server already ignores case.
     */
    private function whereAccount(
        ConnectionInterface $connection,
        Builder $query,
        string $column,
        string $accountId,
    ): void {
        if ($connection->getDriverName() !== 'pgsql') {
            $query->where($column, $accountId);

            return;
        }

        $query->whereRaw(
            'lower("'.$column.'" COLLATE "C") = lower(? COLLATE "C")',
            [$accountId],
        );
    }
}
