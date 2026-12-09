<?php

namespace App\Game\Repositories;

use App\Game\Contracts\EventRankingRepository;
use App\Game\Data\EventRankingPage;
use App\Game\Data\EventRankingQuery;

/**
 * Disables event standings for game profiles whose server does not record them.
 */
final class UnavailableEventRankingRepository implements EventRankingRepository
{
    /**
     * Returns an empty page because the selected profile has no event ranking table.
     */
    public function rankings(EventRankingQuery $query): EventRankingPage
    {
        return new EventRankingPage(
            entries: [],
            total: 0,
            page: $query->page,
            perPage: $query->perPage,
            lastPage: 1,
        );
    }
}
