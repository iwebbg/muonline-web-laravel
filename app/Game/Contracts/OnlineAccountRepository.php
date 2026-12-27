<?php

namespace App\Game\Contracts;

use App\Game\Data\OnlineAccountSession;

/**
 * Reads currently connected account sessions from a version-owned game schema.
 */
interface OnlineAccountRepository
{
    /**
     * Returns every account currently reported online with its current session start.
     *
     * @return list<OnlineAccountSession>
     */
    public function onlineSessions(): array;

    /**
     * Reports whether the game server holds the account in the game right now.
     *
     * An account without a connection row has never entered the game and is
     * not in it. When the row exists, any status that does not prove the
     * account offline counts as in the game, exactly as game deliveries do.
     */
    public function isInGame(string $accountId): bool;
}
