<?php

namespace App\Game\Repositories;

use App\Game\Contracts\WeeklyContestRepository;
use App\Game\Data\ContestWin;

/**
 * Disables the weekly contest for game profiles whose server does not run one.
 */
final class UnavailableWeeklyContestRepository implements WeeklyContestRepository
{
    /**
     * Returns no tables because the selected profile has no contest.
     */
    public function standings(int $placesPerEvent): array
    {
        return [];
    }

    /**
     * Reports no closed weeks because the selected profile has no contest.
     */
    public function closedWeekCount(): int
    {
        return 0;
    }

    /**
     * Returns no closed weeks because the selected profile has no contest.
     */
    public function closedWeeks(int $offset, int $limit): array
    {
        return [];
    }

    /**
     * Finds no week because the selected profile has no contest.
     */
    public function closedWeek(int $weekId): ?ContestWin
    {
        return null;
    }

    /**
     * Returns no paid places because the selected profile has no contest.
     */
    public function paidPlaces(ContestWin $week): array
    {
        return [];
    }

    /**
     * Returns no final table because the selected profile has no contest.
     */
    public function finalTable(ContestWin $week): array
    {
        return [];
    }

    /**
     * Returns no server firsts because the selected profile does not record them.
     */
    public function serverFirsts(): array
    {
        return [];
    }
}
