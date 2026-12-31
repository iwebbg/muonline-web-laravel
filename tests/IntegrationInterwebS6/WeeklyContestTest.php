<?php

namespace Tests\IntegrationInterwebS6;

use App\Game\Contracts\WeeklyContestRepository;
use App\Game\Data\ContestPlace;
use App\Game\Rankings\WeeklyContestBoard;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Proves the contest reads work with the restricted role on the server's real PostgreSQL column types.
 */
final class WeeklyContestTest extends TestCase
{
    /**
     * Empties every game table through the owner connection.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanGameTables();
    }

    /**
     * Confirms every read accepts empty tables.
     */
    public function test_empty_tables(): void
    {
        $repository = $this->repository();

        $this->assertSame([], $repository->standings(10));
        $this->assertSame(0, $repository->closedWeekCount());
        $this->assertSame([], $repository->closedWeeks(0, 20));
        $this->assertNull($repository->closedWeek(1));
        $this->assertSame([], $repository->serverFirsts());
    }

    /**
     * Confirms the current table adds levels together and leaves unchosen events out.
     */
    public function test_current_standings(): void
    {
        $this->owner()->exec(<<<'SQL'
            INSERT INTO public."WeeklyContest" VALUES ('BC', '2026-12-21 10:00:00.5+00');
            INSERT INTO public."EventRankingWeek" VALUES
                ('Alpha', 'AccountOne', 'BC', 1, 60, 1, 1), ('Alpha', 'AccountOne', 'BC', 2, 50, 0, 1),
                ('Beta', 'AccountTwo', 'BC', 1, 100, 1, 1), ('Gamma', 'AccountTwo', 'SKY', 0, 900, 1, 1);
            SQL);

        $standings = $this->repository()->standings(10);

        $this->assertCount(1, $standings);
        $this->assertSame(['Alpha', 'Beta'], $this->names($standings[0]->places));
        $this->assertSame(110, $standings[0]->places[0]->points);
    }

    /**
     * Confirms Chaos Castle and Illusion Temple, which only Season 6 has, appear by name in the usual event order.
     */
    public function test_season_6_events_are_named_in_the_contest(): void
    {
        $this->owner()->exec(<<<'SQL'
            INSERT INTO public."WeeklyContest" VALUES ('IT', now()), ('SKY', now()), ('CC', now()), ('BC', now()), ('DS', now());
            INSERT INTO public."EventRankingWeek" VALUES ('Alpha', 'AccountOne', 'CC', 0, 12, 0, 1);
            SQL);

        $tables = $this->app->make(WeeklyContestBoard::class)->currentTables();

        $this->assertSame(
            ['Blood Castle', 'Devil Square', 'Chaos Castle', 'Illusion Temple', 'Sky Event'],
            array_column($tables, 'event'),
        );
        $this->assertCount(1, $tables[2]['places']);
    }

    /**
     * Confirms two events closed at the same microsecond remain two separate weeks.
     */
    public function test_closed_weeks_match_their_exact_end(): void
    {
        $this->owner()->exec(<<<'SQL'
            INSERT INTO public."WeeklyContestWinner" ("Id", "Event", "StartedAt", "EndedAt", "Rank", "CharacterName", "AccountID", "Points", "Wins", "Credits") OVERRIDING SYSTEM VALUE VALUES
                (1, 'BC', '2026-12-01 10:00+00', '2026-12-08 10:00:00.123456+00', 1, 'Alpha', 'AccountOne', 110, 1, 500),
                (2, 'BC', '2026-12-01 10:00+00', '2026-12-08 10:00:00.123456+00', 2, 'Beta', 'AccountTwo', 100, 1, 200),
                (3, 'SKY', '2026-12-01 10:00+00', '2026-12-08 10:00:00.123456+00', 1, 'Gamma', 'AccountTwo', 9, 1, 300),
                (4, 'BC', '2026-12-08 10:00+00', '2026-12-08 10:00:00.123457+00', 1, 'Beta', 'AccountTwo', 1, 0, 10);
            INSERT INTO public."EventRankingHistory" ("Event", "Level", "CharacterName", "AccountID", "Points", "Wins", "Plays", "StartedAt", "EndedAt") VALUES
                ('BC', 1, 'Alpha', 'AccountOne', 60, 1, 1, '2026-12-01 10:00+00', '2026-12-08 10:00:00.123456+00'),
                ('BC', 2, 'Alpha', 'AccountOne', 50, 0, 1, '2026-12-01 10:00+00', '2026-12-08 10:00:00.123456+00'),
                ('BC', 1, 'Beta', 'AccountTwo', 100, 1, 1, '2026-12-01 10:00+00', '2026-12-08 10:00:00.123456+00'),
                ('BC', 1, 'Delta', 'AccountTwo', 1, 0, 1, '2026-12-08 10:00+00', '2026-12-08 10:00:00.123457+00');
            SQL);
        $repository = $this->repository();

        $this->assertSame(3, $repository->closedWeekCount());
        $this->assertSame([4, 1, 3], array_map(static fn ($week): int => $week->id, $repository->closedWeeks(0, 20)));
        $this->assertNull($repository->closedWeek(2));

        $week = $repository->closedWeek(1);

        $this->assertNotNull($week);
        $this->assertSame([500, 200], array_map(static fn ($win): int => $win->credits, $repository->paidPlaces($week)));
        $this->assertSame(['Alpha', 'Beta'], $this->names($repository->finalTable($week)));
        $this->assertSame(110, $repository->finalTable($week)[0]->points);
    }

    /**
     * Confirms server firsts are read in the order they were achieved.
     */
    public function test_server_firsts(): void
    {
        $this->owner()->exec(<<<'SQL'
            INSERT INTO public."ServerFirst" VALUES
                ('reset-5', 'First to 5 resets', 'Alpha', 'AccountOne', 100, '2026-12-28 10:00+00'),
                ('reset-1', 'First reset on the server', 'Beta', 'AccountTwo', 50, '2026-12-27 10:00+00');
            SQL);

        $serverFirsts = $this->repository()->serverFirsts();

        $this->assertSame(['First reset on the server', 'First to 5 resets'], array_column($serverFirsts, 'title'));
    }

    /**
     * Confirms the website role cannot change any contest table.
     */
    #[TestWith(['EventRankingWeek'])]
    #[TestWith(['EventRankingHistory'])]
    #[TestWith(['WeeklyContest'])]
    #[TestWith(['WeeklyContestWinner'])]
    #[TestWith(['ServerFirst'])]
    public function test_contest_tables_are_read_only(string $table): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('permission denied');

        DB::connection('game')->table($table)->delete();
    }

    /**
     * Returns the names of a table in order.
     *
     * @param  list<ContestPlace>  $places
     * @return list<string>
     */
    private function names(array $places): array
    {
        return array_map(static fn (ContestPlace $place): string => $place->name, $places);
    }

    /**
     * Resolves the repository bound by the Interweb Season 6 profile.
     */
    private function repository(): WeeklyContestRepository
    {
        return $this->app->make(WeeklyContestRepository::class);
    }
}
