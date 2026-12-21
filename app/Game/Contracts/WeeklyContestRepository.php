<?php

namespace App\Game\Contracts;

use App\Game\Data\ContestPlace;
use App\Game\Data\ContestStanding;
use App\Game\Data\ContestWin;
use App\Game\Data\ServerFirstRecord;

/**
 * Defines read-only access to the weekly event contest and the server firsts.
 *
 * The game control panel chooses the events, closes the weeks and pays the prizes. No result carries an account name.
 */
interface WeeklyContestRepository
{
    /**
     * Returns the current table of every event chosen for this week's contest.
     *
     * @return list<ContestStanding>
     */
    public function standings(int $placesPerEvent): array;

    /**
     * Counts the closed weeks that have a winner.
     */
    public function closedWeekCount(): int;

    /**
     * Returns the first place of each closed week, newest week first.
     *
     * @return list<ContestWin>
     */
    public function closedWeeks(int $offset, int $limit): array;

    /**
     * Finds a closed week by the identifier of its first place.
     */
    public function closedWeek(int $weekId): ?ContestWin;

    /**
     * Returns the paid places of a closed week in order.
     *
     * @return list<ContestWin>
     */
    public function paidPlaces(ContestWin $week): array;

    /**
     * Returns the complete final table of a closed week.
     *
     * @return list<ContestPlace>
     */
    public function finalTable(ContestWin $week): array;

    /**
     * Returns every server first in the order it was achieved.
     *
     * @return list<ServerFirstRecord>
     */
    public function serverFirsts(): array;
}
