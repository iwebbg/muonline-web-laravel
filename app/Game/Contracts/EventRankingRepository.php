<?php

namespace App\Game\Contracts;

use App\Game\Data\EventRankingPage;
use App\Game\Data\EventRankingQuery;

/**
 * Defines the public leaderboard of game events (Blood Castle, Devil Square, Sky, Find and Race).
 */
interface EventRankingRepository
{
    /**
     * Returns one searched, ordered and paginated standings page for one event.
     */
    public function rankings(EventRankingQuery $query): EventRankingPage;
}
