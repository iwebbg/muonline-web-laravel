<?php

namespace Tests\Feature;

use App\Game\Contracts\EventRankingRepository;
use App\Game\Data\EventRankingQuery;
use App\Game\Rankings\EventRankingEvent;
use App\Game\Repositories\Interweb97d99iEventRankingRepository;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\Interweb97d99i\Interweb97d99iProfile;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies the Interweb event standings: ordering, level filters, search and the public board.
 */
final class EventRankingTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Creates the Interweb event table beside the character tables on an isolated game connection.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $this->app->make(DatabaseManager::class)->purge('game');
        $connection = $this->gameConnection();
        $connection->statement('CREATE TABLE Character (AccountID TEXT, Name TEXT PRIMARY KEY, Class INTEGER)');
        $connection->statement('CREATE TABLE MEMB_STAT (memb___id TEXT PRIMARY KEY, ConnectStat INTEGER)');
        $connection->statement('CREATE TABLE EventRanking (CharacterName TEXT, AccountID TEXT, Event TEXT, Level INTEGER, Points INTEGER, Wins INTEGER, Plays INTEGER)');
        $connection->table('Character')->insert([
            ['AccountID' => 'acc1', 'Name' => 'Alpha', 'Class' => 16],
            ['AccountID' => 'acc2', 'Name' => 'Bravo', 'Class' => 0],
            ['AccountID' => 'acc3', 'Name' => 'Charlie', 'Class' => 32],
        ]);
        $connection->table('MEMB_STAT')->insert([
            ['memb___id' => 'acc1', 'ConnectStat' => 1],
            ['memb___id' => 'acc2', 'ConnectStat' => 0],
        ]);
        $connection->table('EventRanking')->insert([
            ['CharacterName' => 'Alpha', 'AccountID' => 'acc1', 'Event' => 'BC', 'Level' => 1, 'Points' => 100, 'Wins' => 1, 'Plays' => 2],
            ['CharacterName' => 'Alpha', 'AccountID' => 'acc1', 'Event' => 'BC', 'Level' => 2, 'Points' => 50, 'Wins' => 1, 'Plays' => 1],
            ['CharacterName' => 'Bravo', 'AccountID' => 'acc2', 'Event' => 'BC', 'Level' => 1, 'Points' => 400, 'Wins' => 3, 'Plays' => 5],
            ['CharacterName' => 'Charlie', 'AccountID' => 'acc3', 'Event' => 'DS', 'Level' => 1, 'Points' => 10, 'Wins' => 0, 'Plays' => 1],
            ['CharacterName' => 'Charlie', 'AccountID' => 'acc3', 'Event' => 'FIND', 'Level' => 0, 'Points' => 500, 'Wins' => 1, 'Plays' => 1],
        ]);
    }

    /**
     * Confirms wins decide first, points second, and all levels of an event add up per character.
     */
    public function test_orders_by_wins_then_points_across_all_levels(): void
    {
        $page = $this->repository()->rankings($this->eventQuery(EventRankingEvent::BloodCastle));

        $this->assertSame(2, $page->total);
        $this->assertSame(['Bravo', 'Alpha'], array_map(static fn ($entry): string => $entry->name, $page->entries));
        $this->assertSame(2, $page->entries[1]->wins);
        $this->assertSame(150, $page->entries[1]->points);
        $this->assertSame(3, $page->entries[1]->plays);
        $this->assertTrue($page->entries[1]->online);
    }

    /**
     * Confirms one castle level and the character search narrow the standings.
     */
    public function test_filters_by_level_and_search(): void
    {
        $level = $this->repository()->rankings($this->eventQuery(EventRankingEvent::BloodCastle, level: 2));
        $search = $this->repository()->rankings($this->eventQuery(EventRankingEvent::BloodCastle, search: 'brav'));
        $online = $this->repository()->rankings($this->eventQuery(EventRankingEvent::BloodCastle, onlineOnly: true));

        $this->assertSame(['Alpha'], array_map(static fn ($entry): string => $entry->name, $level->entries));
        $this->assertSame(['Bravo'], array_map(static fn ($entry): string => $entry->name, $search->entries));
        $this->assertSame(['Alpha'], array_map(static fn ($entry): string => $entry->name, $online->entries));
    }

    /**
     * Confirms single-level events are read separately from castles and squares.
     */
    public function test_reads_find_event_separately(): void
    {
        $page = $this->repository()->rankings($this->eventQuery(EventRankingEvent::Find));

        $this->assertSame(['Charlie'], array_map(static fn ($entry): string => $entry->name, $page->entries));
        $this->assertSame(500, $page->entries[0]->points);
    }

    /**
     * Confirms the Interweb profile exposes the Events board with its event and level state.
     */
    public function test_public_events_board_returns_standings_for_interweb(): void
    {
        $this->app->singleton(GameVersionProfile::class, Interweb97d99iProfile::class);
        $this->app->bind(EventRankingRepository::class, Interweb97d99iEventRankingRepository::class);

        $response = $this->getJson(route('rankings.data', ['board' => 'events', 'event' => 'bc', 'level' => 1]));

        $response->assertOk()
            ->assertJsonPath('board', 'events')
            ->assertJsonPath('event', 'bc')
            ->assertJsonPath('level', 1)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('items.0.name', 'Bravo')
            ->assertJsonPath('items.0.wins', 3);
    }

    /**
     * Confirms the rankings page renders the event and level filters for Interweb only.
     */
    public function test_rankings_page_renders_event_filters_for_interweb(): void
    {
        $this->app->singleton(GameVersionProfile::class, Interweb97d99iProfile::class);
        $this->app->bind(EventRankingRepository::class, Interweb97d99iEventRankingRepository::class);

        $this->get(route('rankings', ['board' => 'events']))
            ->assertOk()
            ->assertSee('Blood Castle')
            ->assertSee('Castle 6')
            ->assertSee('Race Event');
    }

    /**
     * Confirms profiles without the server's event table do not offer the board.
     */
    public function test_events_board_is_rejected_for_profiles_without_event_ranking(): void
    {
        $this->getJson(route('rankings.data', ['board' => 'events']))->assertUnprocessable();
    }

    /**
     * Returns the isolated game connection.
     */
    private function gameConnection(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }

    /**
     * Builds the repository under test.
     */
    private function repository(): Interweb97d99iEventRankingRepository
    {
        return $this->app->make(Interweb97d99iEventRankingRepository::class);
    }

    /**
     * Creates a first-page query for one event.
     */
    private function eventQuery(
        EventRankingEvent $event,
        ?int $level = null,
        string $search = '',
        bool $onlineOnly = false,
    ): EventRankingQuery {
        return new EventRankingQuery($event, $level, 1, 12, $search, $onlineOnly);
    }
}
