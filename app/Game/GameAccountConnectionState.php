<?php

namespace App\Game;

use Illuminate\Database\ConnectionInterface;

/**
 * Reads the account connection row at the start of a guarded character write.
 */
final class GameAccountConnectionState
{
    /**
     * Returns the raw connection status, locking its row when the website role may do so.
     */
    public static function lockedConnectStatus(ConnectionInterface $connection, string $accountId): mixed
    {
        $connectionQuery = $connection
            ->table('MEMB_STAT')
            ->where('memb___id', $accountId);

        if (self::canLock($connection)) {
            $connectionQuery->lockForUpdate();
        }

        return $connectionQuery->value('ConnectStat');
    }

    /**
     * Reports whether the website role may lock the connection row.
     *
     * The Interweb PostgreSQL server grants its website role no write on MEMB_STAT, and PostgreSQL
     * needs UPDATE on at least one column for SELECT ... FOR UPDATE. Without it the state is still
     * read inside the transaction, immediately before the character row is locked.
     */
    public static function canLock(ConnectionInterface $connection): bool
    {
        if ($connection->getDriverName() !== 'pgsql') {
            return true;
        }

        return (bool) $connection->scalar(
            'select has_any_column_privilege(\'public."MEMB_STAT"\', \'UPDATE\')',
        );
    }
}
