<?php

namespace Tests\IntegrationInterweb;

use App\Game\Contracts\EventRankingRepository;
use App\Game\Contracts\RealmReadRepository;
use App\Game\Data\CharacterRankingQuery;
use App\Game\Data\EventRankingQuery;
use App\Game\Rankings\EventRankingEvent;
use App\Game\Rankings\RankingBoard;

/**
 * Proves the rankings, public profiles and the Events board read the server's real PostgreSQL schema.
 */
final class RankingsAndEventsTest extends TestCase
{
    /**
     * Seeds two accounts, three characters and event rows through the owner connection.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanGameTables();
        $this->seedAccount('AccountOne', 'x', 1);
        $this->seedAccount('AccountTwo', 'x', 0);

        $insert = $this->owner()->prepare(
            'INSERT INTO public."Character" ("AccountID", "Name", "cLevel", "Class", "Resets", "GrandResets", "Money", "CtlCode") VALUES (?, ?, ?, ?, ?, ?, 0, 0)',
        );
        $insert->execute(['AccountOne', 'Alpha', 400, 16, 5, 1]);
        $insert->execute(['AccountOne', 'Beta', 120, 0, 0, 0]);
        $insert->execute(['AccountTwo', 'Gamma', 250, 32, 2, 0]);

        $event = $this->owner()->prepare(
            'INSERT INTO public."EventRanking" ("CharacterName", "AccountID", "Event", "Level", "Points", "Wins", "Plays") VALUES (?, ?, ?, ?, ?, ?, ?)',
        );
        $event->execute(['Alpha', 'AccountOne', 'BC', 1, 900, 3, 5]);
        $event->execute(['Alpha', 'AccountOne', 'BC', 2, 100, 1, 2]);
        $event->execute(['Gamma', 'AccountTwo', 'BC', 1, 500, 4, 4]);
        $event->execute(['Gamma', 'AccountTwo', 'RACE', 1, 70, 1, 1]);
    }

    /**
     * Confirms the overall board orders by the server's own columns and honours search and online filters.
     */
    public function test_character_board_orders_filters_and_searches(): void
    {
        $repository = $this->app->make(RealmReadRepository::class);

        $page = $repository->characterRankings(new CharacterRankingQuery(RankingBoard::Overall, null, 1, 10, '', false));
        $names = array_map(static fn ($entry): string => $entry->name, $page->entries);

        $this->assertSame(['Alpha', 'Gamma', 'Beta'], $names);

        $search = $repository->characterRankings(new CharacterRankingQuery(RankingBoard::Overall, null, 1, 10, 'GAM', false));
        $this->assertSame(['Gamma'], array_map(static fn ($entry): string => $entry->name, $search->entries));

        $online = $repository->characterRankings(new CharacterRankingQuery(RankingBoard::Overall, null, 1, 10, '', true));
        $this->assertSame(['Alpha', 'Beta'], array_map(static fn ($entry): string => $entry->name, $online->entries));
    }

    /**
     * Confirms the overview, public profile and guild-less lookups run on PostgreSQL.
     */
    public function test_overview_and_public_profile_read(): void
    {
        $repository = $this->app->make(RealmReadRepository::class);

        $this->assertSame(2, $repository->overview()->accounts);
        $this->assertSame('Alpha', $repository->publicCharacter('alpha')?->name);
        $this->assertNull($repository->publicCharacter('Nobody'));
        $this->assertSame([], $repository->topGuilds(5));
    }

    /**
     * Confirms the Events board adds up levels, filters a level, and reads public."EventRanking".
     */
    public function test_events_board_reads_the_server_event_ranking_table(): void
    {
        $repository = $this->app->make(EventRankingRepository::class);

        $all = $repository->rankings(new EventRankingQuery(EventRankingEvent::BloodCastle, null, 1, 10, '', false));
        $this->assertSame(['Alpha', 'Gamma'], array_map(static fn ($entry): string => $entry->name, $all->entries));
        $this->assertSame(1000, $all->entries[0]->points);
        $this->assertSame(4, $all->entries[0]->wins);

        $levelTwo = $repository->rankings(new EventRankingQuery(EventRankingEvent::BloodCastle, 2, 1, 10, '', false));
        $this->assertSame(['Alpha'], array_map(static fn ($entry): string => $entry->name, $levelTwo->entries));

        $race = $repository->rankings(new EventRankingQuery(EventRankingEvent::Race, null, 1, 10, '', false));
        $this->assertSame(['Gamma'], array_map(static fn ($entry): string => $entry->name, $race->entries));
    }
}
