<?php

namespace App\Game\Repositories;

use App\Game\Contracts\WeeklyContestRepository;
use App\Game\Data\ContestPlace;
use App\Game\Data\ContestStanding;
use App\Game\Data\ContestWin;
use App\Game\Data\ServerFirstRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use stdClass;

/**
 * Reads the Interweb server's weekly contest and server-first tables. AccountID is never selected.
 */
final readonly class Interweb97d99iWeeklyContestRepository implements WeeklyContestRepository
{
    /**
     * Creates the repository with the connections of the website.
     */
    public function __construct(private DatabaseManager $database) {}

    /**
     * Returns the current table of every event listed in WeeklyContest.
     */
    public function standings(int $placesPerEvent): array
    {
        $contestEvents = $this->connection()
            ->table('WeeklyContest')
            ->orderBy('Event')
            ->get(['Event', 'StartedAt']);
        $standings = [];

        foreach ($contestEvents as $contestEvent) {
            $eventCode = (string) $contestEvent->Event;
            $eventRows = $this->connection()
                ->table('EventRankingWeek as results')
                ->where('results.Event', $eventCode)
                ->limit($placesPerEvent);

            $standings[] = new ContestStanding(
                eventCode: $eventCode,
                startedAt: (string) $contestEvent->StartedAt,
                places: $this->places($eventRows),
            );
        }

        return $standings;
    }

    /**
     * Counts first places, because the server writes exactly one for every closed week with a winner.
     */
    public function closedWeekCount(): int
    {
        return $this->winners()->where('winners.Rank', 1)->count();
    }

    /**
     * Returns the first place of each closed week, newest week first.
     */
    public function closedWeeks(int $offset, int $limit): array
    {
        $rows = $this->winners()
            ->where('winners.Rank', 1)
            ->orderByDesc('winners.EndedAt')
            ->orderBy('winners.Event')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return $this->wins($rows->all());
    }

    /**
     * Finds a closed week by the identifier of its first place.
     */
    public function closedWeek(int $weekId): ?ContestWin
    {
        $rows = $this->winners()
            ->where('winners.Rank', 1)
            ->where('winners.Id', $weekId)
            ->get();

        return $this->wins($rows->all())[0] ?? null;
    }

    /**
     * Returns the paid places of a closed week in order.
     */
    public function paidPlaces(ContestWin $week): array
    {
        $rows = $this->winners()
            ->where('winners.Event', $week->eventCode)
            ->where('winners.EndedAt', $week->endedAt)
            ->orderBy('winners.Rank')
            ->get();

        return $this->wins($rows->all());
    }

    /**
     * Returns the complete final table of a closed week from the server's history.
     */
    public function finalTable(ContestWin $week): array
    {
        $weekRows = $this->connection()
            ->table('EventRankingHistory as results')
            ->where('results.Event', $week->eventCode)
            ->where('results.EndedAt', $week->endedAt);

        return $this->places($weekRows);
    }

    /**
     * Returns every server first in the order it was achieved.
     */
    public function serverFirsts(): array
    {
        $rows = $this->connection()
            ->table('ServerFirst as firsts')
            ->leftJoin('Character as characters', 'characters.Name', '=', 'firsts.CharacterName')
            ->orderBy('firsts.AchievedAt')
            ->orderBy('firsts.Goal')
            ->get([
                'firsts.Title as title',
                'firsts.CharacterName as name',
                'characters.Name as existing_name',
                'firsts.Credits as credits',
                'firsts.AchievedAt as achieved_at',
            ]);
        $records = [];

        foreach ($rows as $row) {
            $records[] = new ServerFirstRecord(
                title: (string) $row->title,
                name: (string) $row->name,
                characterExists: $row->existing_name !== null,
                credits: (int) $row->credits,
                achievedAt: (string) $row->achieved_at,
            );
        }

        return $records;
    }

    /**
     * Adds a character's levels together and orders the result exactly as the control panel pays it.
     *
     * @param  Builder  $resultRows  Rows of one event and week, aliased as "results".
     * @return list<ContestPlace>
     */
    private function places(Builder $resultRows): array
    {
        $rows = $resultRows
            ->leftJoin('Character as characters', 'characters.Name', '=', 'results.CharacterName')
            ->groupBy('results.CharacterName', 'characters.Name')
            ->orderByRaw('SUM("results"."Points") DESC')
            ->orderByRaw('SUM("results"."Wins") DESC')
            ->orderBy('results.CharacterName')
            ->selectRaw('"results"."CharacterName" as name')
            ->selectRaw('"characters"."Name" as existing_name')
            ->selectRaw('SUM("results"."Points") as points')
            ->selectRaw('SUM("results"."Wins") as wins')
            ->selectRaw('SUM("results"."Plays") as plays')
            ->get();
        $places = [];

        foreach ($rows as $rowIndex => $row) {
            $places[] = new ContestPlace(
                rank: $rowIndex + 1,
                name: (string) $row->name,
                characterExists: $row->existing_name !== null,
                points: (int) $row->points,
                wins: (int) $row->wins,
                plays: (int) $row->plays,
            );
        }

        return $places;
    }

    /**
     * Selects the public columns of the paid places.
     */
    private function winners(): Builder
    {
        return $this->connection()
            ->table('WeeklyContestWinner as winners')
            ->leftJoin('Character as characters', 'characters.Name', '=', 'winners.CharacterName')
            ->select([
                'winners.Id as id',
                'winners.Event as event_code',
                'winners.StartedAt as started_at',
                'winners.EndedAt as ended_at',
                'winners.Rank as place',
                'winners.CharacterName as name',
                'characters.Name as existing_name',
                'winners.Points as points',
                'winners.Wins as wins',
                'winners.Credits as credits',
            ]);
    }

    /**
     * Maps winner rows into typed paid places.
     *
     * @param  array<int, stdClass>  $rows
     * @return list<ContestWin>
     */
    private function wins(array $rows): array
    {
        $wins = [];

        foreach ($rows as $row) {
            $wins[] = new ContestWin(
                id: (int) $row->id,
                eventCode: (string) $row->event_code,
                startedAt: (string) $row->started_at,
                endedAt: (string) $row->ended_at,
                rank: (int) $row->place,
                name: (string) $row->name,
                characterExists: $row->existing_name !== null,
                points: (int) $row->points,
                wins: (int) $row->wins,
                credits: (int) $row->credits,
            );
        }

        return $wins;
    }

    /**
     * Returns the public ranking connection, defaulting to the game connection.
     */
    private function connection(): Connection
    {
        $connectionName = (string) config('game.database_connections.rankings', 'game');

        return $this->database->connection($connectionName === '' ? 'game' : $connectionName);
    }
}
