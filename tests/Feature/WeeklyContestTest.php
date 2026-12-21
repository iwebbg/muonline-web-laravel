<?php

namespace Tests\Feature;

use App\Game\Rankings\WeeklyContestBoard;
use App\Game\Repositories\Interweb97d99iWeeklyContestRepository;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\Version97d99i\Version97d99iProfile;
use App\Models\HallOfFamePeriod;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\InteractsWithWeeklyContest;
use Tests\TestCase;

/**
 * Verifies the public weekly contest, past weeks, hall of fame and home page box.
 */
final class WeeklyContestTest extends TestCase
{
    use InteractsWithWeeklyContest;
    use LazilyRefreshDatabase;

    private const string FIRST_WEEK_END = '2026-12-08 10:00:00.123456+00';

    private const string SECOND_WEEK_END = '2026-12-15 10:00:00.654321+00';

    /**
     * Prepares empty contest tables for every test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareWeeklyContest();
    }

    /**
     * Confirms castles are added together and ties fall to wins, then to the name.
     */
    public function test_current_table_adds_levels_and_orders_by_points_wins_and_name(): void
    {
        $this->chooseContestEvent('BC');
        $this->recordWeekResult('Charlie', 'BC', points: 100, wins: 1, level: 1);
        $this->recordWeekResult('Bravo', 'BC', points: 100, wins: 1, level: 1);
        $this->recordWeekResult('Alpha', 'BC', points: 60, wins: 1, level: 1);
        $this->recordWeekResult('Alpha', 'BC', points: 40, wins: 1, level: 2);
        $this->recordWeekResult('Deleted', 'BC', points: 900, level: 6);

        $places = $this->board()->currentTables()[0]['places'];

        $this->assertSame(['Deleted', 'Alpha', 'Bravo', 'Charlie'], array_column($places, 'name'));
        $this->assertSame([1, 2, 3, 4], array_column($places, 'rank'));
        $this->assertSame(100, $places[1]['points']);
        $this->assertSame(2, $places[1]['wins']);
        $this->assertSame(2, $places[1]['plays']);
        $this->assertNull($places[0]['profileUrl']);
        $this->assertSame(route('characters.show', 'Alpha'), $places[1]['profileUrl']);
    }

    /**
     * Confirms only chosen events appear, in the usual event order, with at most ten characters each.
     */
    public function test_current_page_shows_only_chosen_events_and_ten_places(): void
    {
        $this->chooseContestEvent('SKY');
        $this->chooseContestEvent('DS');
        $this->recordWeekResult('QuizOnly', 'QUIZ', points: 5);

        foreach (range(1, 11) as $position) {
            $this->recordWeekResult('Hero'.$position, 'SKY', points: 100 - $position);
        }

        $this->get(route('rankings.contest'))
            ->assertOk()
            ->assertSeeInOrder(['Top 3 win credits every week', 'Devil Square', 'Nobody has results in this event this week.', 'Sky Event', 'Hero1', 'Hero10'])
            ->assertSee('Since 21.12.2026 12:00')
            ->assertDontSee('Hero11')
            ->assertDontSee('QuizOnly')
            ->assertDontSee('secret', false);
    }

    /**
     * Confirms an empty contest is explained in both languages even when week rows exist.
     */
    #[TestWith(['en', 'events are not chosen yet.'])]
    #[TestWith(['bg', 'Събитията за тази седмица още не са избрани.'])]
    public function test_current_page_explains_that_no_events_are_chosen(string $locale, string $message): void
    {
        $this->recordWeekResult('Alpha', 'BC', points: 10);

        $this->withSession(['locale' => $locale])
            ->get(route('rankings.contest'))
            ->assertOk()
            ->assertSee($message)
            ->assertDontSee('Alpha');
    }

    /**
     * Confirms closed weeks are listed newest first by their winner.
     */
    public function test_past_weeks_are_listed_newest_first(): void
    {
        $this->recordTwoWeeks();

        $this->get(route('rankings.weeks.index'))
            ->assertOk()
            ->assertSeeInOrder(['Sky Event', '15.12.2026', 'Bravo', 'Blood Castle', '08.12.2026', 'Alpha'])
            ->assertSee(route('rankings.weeks.show', 1), false)
            ->assertDontSee('Charlie')
            ->assertDontSee('secret', false);
    }

    /**
     * Confirms older weeks move to the next page.
     */
    public function test_past_weeks_are_paginated(): void
    {
        foreach (range(1, 21) as $week) {
            $this->recordWinner($week, 'SKY', sprintf('2026-11-%02d 10:00:00+00', $week), 1, 'Winner'.$week, 10);
        }

        $this->get(route('rankings.weeks.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Winner1')
            ->assertDontSee('Winner2');
    }

    /**
     * Confirms one week shows its own paid places and its complete table with levels added together.
     */
    public function test_past_week_shows_paid_places_and_the_full_table(): void
    {
        $this->recordTwoWeeks();
        $this->recordHistory('BC', self::FIRST_WEEK_END, 'Alpha', points: 70, level: 1);
        $this->recordHistory('BC', self::FIRST_WEEK_END, 'Alpha', points: 80, level: 2);
        $this->recordHistory('BC', self::FIRST_WEEK_END, 'Charlie', points: 90);

        foreach (range(1, 12) as $position) {
            $this->recordHistory('BC', self::FIRST_WEEK_END, 'Hero'.$position, points: 20 - $position);
        }

        $this->recordHistory('SKY', self::FIRST_WEEK_END, 'OtherEvent', points: 999);
        $this->recordHistory('BC', self::SECOND_WEEK_END, 'OtherWeek', points: 999);

        $closedWeek = $this->board()->closedWeek(1);

        $this->assertSame(['Alpha', 'Charlie'], array_column($closedWeek['paidPlaces'], 'name'));
        $this->assertCount(14, $closedWeek['places']);
        $this->assertSame(['Alpha', 'Charlie', 'Hero1'], array_slice(array_column($closedWeek['places'], 'name'), 0, 3));
        $this->assertSame(150, $closedWeek['places'][0]['points']);
        $this->get(route('rankings.weeks.show', 1))
            ->assertOk()
            ->assertSeeInOrder(['Blood Castle', 'Winners', 'Alpha', '500 credits', 'Charlie', '200 credits', 'Full table', 'Hero12'])
            ->assertDontSee('OtherEvent')
            ->assertDontSee('OtherWeek')
            ->assertDontSee('secret', false);
    }

    /**
     * Confirms unknown weeks and the identifiers of lower places answer "not found".
     */
    public function test_unknown_week_is_not_found(): void
    {
        $this->recordTwoWeeks();

        $this->get(route('rankings.weeks.show', 99))->assertNotFound();
        $this->get(route('rankings.weeks.show', 2))->assertNotFound();
    }

    /**
     * Confirms server firsts follow their dates and only first places are shown as weekly winners.
     */
    public function test_hall_of_fame_shows_server_firsts_and_recent_winners(): void
    {
        $this->recordServerFirst('reset-5', 'First to 5 resets', 'Bravo', '2026-12-28 21:30:00+00');
        $this->recordServerFirst('reset-1', 'First reset on the server', 'Deleted', '2026-12-26 22:30:00+00');
        $this->recordTwoWeeks();

        $this->get(route('rankings.hall-of-fame'))
            ->assertOk()
            ->assertSeeInOrder([
                'First reset on the server', 'Deleted', '50 credits', '27.12.2026 00:30',
                'First to 5 resets', 'Bravo', '28.12.2026 23:30',
                'Latest weekly winners', 'Sky Event', 'Bravo', '300 credits', 'Blood Castle', 'Alpha', '500 credits',
            ])
            ->assertDontSee(route('characters.show', 'Deleted'), false)
            ->assertDontSee('Charlie')
            ->assertDontSee('secret', false);
    }

    /**
     * Confirms every read accepts empty tables.
     */
    public function test_empty_tables_are_explained(): void
    {
        $repository = $this->app->make(Interweb97d99iWeeklyContestRepository::class);

        $this->assertSame([], $repository->standings(10));
        $this->assertSame([], $repository->closedWeeks(0, 20));
        $this->assertSame(0, $repository->closedWeekCount());
        $this->assertNull($repository->closedWeek(1));
        $this->assertSame([], $repository->serverFirsts());
        $this->get(route('rankings.weeks.index'))->assertOk()->assertSee('No week has been closed yet.');
        $this->get(route('rankings.hall-of-fame'))
            ->assertOk()
            ->assertSee('Nobody has reached a goal yet.')
            ->assertSee('No week has been closed yet.');
    }

    /**
     * Confirms a week whose table is missing from the history still opens.
     */
    public function test_past_week_without_history_still_shows_the_winners(): void
    {
        $this->recordTwoWeeks();

        $this->get(route('rankings.weeks.show', 1))
            ->assertOk()
            ->assertSee('Alpha')
            ->assertSee('The table of this week was not kept.');
    }

    /**
     * Confirms the home page of each theme names the events and their current leaders.
     */
    #[DataProvider('themes')]
    public function test_home_page_shows_events_and_leaders(string $theme): void
    {
        WebsiteSetting::query()->create(['theme_slug' => $theme]);
        $this->chooseContestEvent('BC');
        $this->chooseContestEvent('KING');
        $this->recordWeekResult('Bravo', 'BC', points: 50);
        $this->recordWeekResult('Charlie', 'BC', points: 70);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="weekly-contest"', false)
            ->assertSeeInOrder(['Blood Castle', 'Charlie', '70 points', 'King of the Hill', 'No results yet'])
            ->assertSee(route('rankings.contest'), false)
            ->assertDontSee('secretCharlie', false);
    }

    /**
     * Provides every installed public theme.
     *
     * @return array<string, array{string}>
     */
    public static function themes(): array
    {
        return [
            'muonline' => ['muonline'],
            'aether' => ['aether'],
            'noria' => ['noria'],
            'devias' => ['devias'],
        ];
    }

    /**
     * Confirms the home page stays available without contest events or contest tables.
     */
    public function test_home_page_hides_the_box_without_events_or_tables(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('id="weekly-contest"', false);

        cache()->flush();
        $this->contestConnection()->statement('DROP TABLE WeeklyContest');

        $this->get(route('home'))->assertOk()->assertDontSee('id="weekly-contest"', false);
    }

    /**
     * Confirms contest reads are kept for one minute.
     */
    public function test_reads_are_cached_for_one_minute(): void
    {
        $this->chooseContestEvent('SKY');
        $this->recordWeekResult('Alpha', 'SKY', points: 10);
        $this->assertCount(1, $this->board()->currentTables()[0]['places']);

        $this->recordWeekResult('Bravo', 'SKY', points: 20);
        $this->travel(59)->seconds();
        $this->assertCount(1, $this->board()->currentTables()[0]['places']);

        $this->travel(2)->seconds();
        $this->assertCount(2, $this->board()->currentTables()[0]['places']);
    }

    /**
     * Confirms an event the website does not know yet is shown by its code after the known ones.
     */
    public function test_unknown_event_is_shown_by_its_code(): void
    {
        $this->chooseContestEvent('AAA');
        $this->chooseContestEvent('QUIZ');

        $this->assertSame(['Quiz', 'AAA'], array_column($this->board()->currentTables(), 'event'));
    }

    /**
     * Confirms the rankings tabs link to the contest pages and keep two different hall of fame names.
     */
    public function test_ranking_tabs_link_to_the_contest_pages(): void
    {
        HallOfFamePeriod::query()->create(['date_from' => '2026-12-01', 'date_to' => '2026-12-07']);

        foreach ([route('rankings'), route('rankings.contest')] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('Events (all time)')
                ->assertSee('Heroes by period')
                ->assertSee(route('rankings.contest'), false)
                ->assertSee(route('rankings.weeks.index'), false)
                ->assertSee(route('rankings.hall-of-fame'), false);
        }
    }

    /**
     * Confirms game versions without a contest offer neither the pages nor their links.
     */
    public function test_other_game_versions_have_no_contest(): void
    {
        $this->app->singleton(GameVersionProfile::class, Version97d99iProfile::class);

        $this->get(route('rankings.contest'))->assertNotFound();
        $this->get(route('rankings.weeks.index'))->assertNotFound();
        $this->get(route('rankings.weeks.show', 1))->assertNotFound();
        $this->get(route('rankings.hall-of-fame'))->assertNotFound();
        $this->get(route('rankings'))->assertOk()->assertDontSee(route('rankings.contest'), false);
    }

    /**
     * Records a Blood Castle week and a newer Sky Event week with their paid places.
     */
    private function recordTwoWeeks(): void
    {
        $this->recordWinner(1, 'BC', self::FIRST_WEEK_END, 1, 'Alpha', 500);
        $this->recordWinner(2, 'BC', self::FIRST_WEEK_END, 2, 'Charlie', 200);
        $this->recordWinner(3, 'SKY', self::SECOND_WEEK_END, 1, 'Bravo', 300);
    }

    /**
     * Resolves the board under test.
     */
    private function board(): WeeklyContestBoard
    {
        return $this->app->make(WeeklyContestBoard::class);
    }
}
