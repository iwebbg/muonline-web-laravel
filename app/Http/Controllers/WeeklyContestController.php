<?php

namespace App\Http\Controllers;

use App\Game\Rankings\WeeklyContestBoard;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/**
 * Displays the weekly event contest, its closed weeks and the server's hall of fame.
 */
final class WeeklyContestController extends Controller
{
    private const int WEEKS_PER_PAGE = 20;

    /**
     * Creates the controller with the cached contest reader.
     */
    public function __construct(private readonly WeeklyContestBoard $contestBoard) {}

    /**
     * Displays the current table of every event in this week's contest.
     */
    public function current(): View
    {
        $this->requireContest();

        return view('rankings.contest', ['tables' => $this->contestBoard->currentTables()]);
    }

    /**
     * Lists the closed weeks, newest first.
     */
    public function weeks(): View
    {
        $this->requireContest();
        $page = Paginator::resolveCurrentPage();

        return view('rankings.weeks', [
            'weeks' => new LengthAwarePaginator(
                items: $this->contestBoard->closedWeeks($page, self::WEEKS_PER_PAGE),
                total: $this->contestBoard->closedWeekCount(),
                perPage: self::WEEKS_PER_PAGE,
                currentPage: $page,
                options: ['path' => route('rankings.weeks.index')],
            ),
        ]);
    }

    /**
     * Displays the paid places and the full table of one closed week.
     */
    public function week(int $week): View
    {
        $this->requireContest();
        $closedWeek = $this->contestBoard->closedWeek($week);

        abort_if($closedWeek === null, 404);

        return view('rankings.week', $closedWeek);
    }

    /**
     * Displays the server firsts and the latest weekly winners.
     */
    public function hallOfFame(): View
    {
        $this->requireContest();

        return view('rankings.hall-of-fame', [
            'serverFirsts' => $this->contestBoard->serverFirsts(),
            'recentWinners' => $this->contestBoard->recentWinners(),
        ]);
    }

    /**
     * Answers "not found" for game versions without a weekly contest.
     */
    private function requireContest(): void
    {
        abort_unless($this->contestBoard->isAvailable(), 404);
    }
}
