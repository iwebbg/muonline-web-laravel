<?php

namespace Tests\IntegrationInterwebS6;

use App\CastleSiege\CastleSiegeEventProvider;
use App\Game\Contracts\CastleSiegeReadRepository;
use App\Game\Contracts\EventRankingRepository;
use App\Game\Contracts\GensMembershipRepository;
use App\Game\Contracts\LuckyCoinBalanceRepository;
use App\Game\Contracts\MasterProgressionRepository;
use App\Game\Contracts\RealmReadRepository;
use App\Game\Data\CharacterRankingQuery;
use App\Game\Data\EventRankingQuery;
use App\Game\Data\GensRankingQuery;
use App\Game\Data\GuildRankingQuery;
use App\Game\Rankings\EventRankingEvent;
use App\Game\Rankings\RankingBoard;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Proves every ranking, Gens, master level and Castle Siege read works on the server's real PostgreSQL schema.
 */
final class RankingsTest extends TestCase
{
    /**
     * Seeds three characters, one of them with empty numbers, as the server's nullable columns allow.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanGameTables();
        $this->seedAccount('AccountOne', 'x', 1);
        $this->seedAccount('AccountTwo', 'x', 0);
        $this->seedRow('Character', [
            'AccountID' => 'AccountOne', 'Name' => 'Alpha', 'cLevel' => 400, 'Class' => 16, 'ResetCount' => 5,
            'MasterResetCount' => 1, 'PkCount' => 3, 'PkLevel' => 5, 'MapNumber' => 0, 'CtlCode' => 32,
        ]);
        $this->seedRow('Character', [
            'AccountID' => 'AccountOne', 'Name' => 'Empty', 'cLevel' => null, 'Class' => 0, 'ResetCount' => 0,
            'PkCount' => null, 'PkLevel' => null, 'MapNumber' => null, 'CtlCode' => null,
        ]);
        $this->seedRow('Character', [
            'AccountID' => 'AccountTwo', 'Name' => 'Gamma', 'cLevel' => 250, 'Class' => 64, 'ResetCount' => 0,
            'PkCount' => 1, 'PkLevel' => 4, 'MapNumber' => 3, 'CtlCode' => 0,
        ]);
    }

    /**
     * Confirms empty numbers sort last, and search and the online filter ignore letter case.
     */
    public function test_character_boards_order_empty_values_last_and_search_without_case(): void
    {
        $this->assertSame(['Alpha', 'Gamma', 'Empty'], $this->characterNames(RankingBoard::Overall));
        $this->assertSame(['Alpha', 'Gamma', 'Empty'], $this->characterNames(RankingBoard::PlayerKillers));
        $this->assertSame(['Alpha'], $this->characterNames(RankingBoard::Staff));
        $this->assertSame(['Gamma'], $this->characterNames(RankingBoard::Overall, search: 'GAM'));
        $this->assertSame(['Alpha', 'Empty'], $this->characterNames(RankingBoard::Overall, onlineOnly: true));
    }

    /**
     * Confirms totals, distributions and a public profile, whose VIP follows the UTC end date.
     */
    public function test_overview_analytics_and_public_profile(): void
    {
        $this->owner()->exec(
            'UPDATE public."MEMB_INFO" SET "AccountLevel" = 1, "AccountExpireDate" = LOCALTIMESTAMP + interval \'1 hour\' '
            .'WHERE memb___id = \'AccountTwo\'',
        );
        $repository = $this->app->make(RealmReadRepository::class);

        $this->assertSame(2, $repository->overview()->accounts);
        $this->assertSame(1, $repository->overview()->online);
        $this->assertSame(3, $repository->analytics()->characters);

        $profile = $repository->publicCharacter('gamma');

        $this->assertSame('Gamma', $profile?->name);
        $this->assertTrue($profile->vip);
        $this->assertFalse($repository->publicCharacter('Alpha')?->vip);
    }

    /**
     * Confirms guild order, the binary emblem, the roster and a search in another letter case.
     */
    public function test_guild_board_and_profile_read_the_binary_emblem(): void
    {
        $mark = str_repeat("\x12\x34", 16);
        $this->seedRow('Guild', ['G_Name' => 'Knights', 'G_Master' => 'Alpha', 'G_Score' => 7, 'G_Count' => 2], ['G_Mark' => $mark]);
        $this->seedRow('Guild', ['G_Name' => 'Nobody', 'G_Master' => 'Gamma', 'G_Score' => null, 'G_Count' => 1], ['G_Mark' => null]);
        $this->seedRow('GuildMember', ['Name' => 'Alpha', 'G_Name' => 'Knights']);
        $this->seedRow('GuildMember', ['Name' => 'Empty', 'G_Name' => 'Knights']);
        $repository = $this->app->make(RealmReadRepository::class);

        $page = $repository->guildRankings(new GuildRankingQuery(1, 10, ''));
        $found = $repository->guildRankings(new GuildRankingQuery(1, 10, 'KNIG'));
        $foundByMaster = $repository->guildRankings(new GuildRankingQuery(1, 10, 'gamm'));

        $this->assertSame(['Knights', 'Nobody'], array_column($page->entries, 'name'));
        $this->assertCount(4, array_unique($page->entries[0]->markColors));
        $this->assertSame(['Knights'], array_column($found->entries, 'name'));
        $this->assertSame(['Nobody'], array_column($foundByMaster->entries, 'name'));
        $this->assertSame(['Alpha', 'Empty'], array_column($repository->publicGuild('knights')?->members ?? [], 'name'));
    }

    /**
     * Confirms Gens places follow the server: from the first point, shared by equals, with a gap after them.
     */
    public function test_gens_places_follow_the_server(): void
    {
        $this->seedRow('Character', ['AccountID' => 'AccountTwo', 'Name' => 'Delta', 'cLevel' => 300, 'Class' => 32]);

        foreach (['Alpha' => 50, 'Gamma' => 50, 'Delta' => 7, 'Empty' => null] as $name => $contribution) {
            $this->seedRow('Gens_Rank', ['Name' => $name, 'Family' => 1, 'Contribution' => $contribution]);
        }

        $repository = $this->app->make(GensMembershipRepository::class);
        $page = $repository->rankings(new GensRankingQuery(1, 10, ''));
        $places = array_combine(array_column($page->entries, 'name'), array_column($page->entries, 'familyRank'));

        $this->assertSame(['Alpha' => 1, 'Gamma' => 1, 'Delta' => 3, 'Empty' => 4], $places);
        $this->assertSame(3, $repository->forCharacter('delta')?->rank);
        $this->assertSame(['Alpha', 'Empty'], array_keys($repository->forAccount('AccountOne')));
        $this->assertSame(1, $repository->rankings(new GensRankingQuery(1, 10, 'DEL'))->total);
    }

    /**
     * Confirms master levels and the lucky coin balance of an account.
     */
    public function test_master_level_and_lucky_coins(): void
    {
        $this->seedRow('MasterSkillTree', ['Name' => 'Alpha', 'MasterLevel' => 12, 'MasterPoint' => 3, 'MasterExperience' => 9_000]);
        $this->seedRow('LuckyCoin', ['AccountID' => 'AccountOne', 'LuckyCoin' => 4]);
        $repository = $this->app->make(MasterProgressionRepository::class);

        $this->assertSame(12, $repository->forAccount('AccountOne')['Alpha']->level);
        $this->assertSame(12, $repository->forCharacter('alpha')?->level);
        $this->assertSame(4, $this->app->make(LuckyCoinBalanceRepository::class)->balanceFor('AccountOne'));
    }

    /**
     * Confirms the siege week stored in UTC gives the battle at 20:00 by the realm's clock, summer or winter.
     */
    #[DataProvider('siegeWeeks')]
    public function test_castle_siege_week_is_read_as_utc(string $storedStart, string $storedEnd, string $now, string $battle): void
    {
        $this->seedRow('MuCastle_DATA', [
            'MAP_SVR_GROUP' => 0, 'SIEGE_START_DATE' => $storedStart, 'SIEGE_END_DATE' => $storedEnd,
            'SIEGE_GUILDLIST_SETTED' => 0, 'CASTLE_OCCUPY' => 1, 'OWNER_GUILD' => 'Knights',
        ]);
        $timezone = new DateTimeZone('Europe/Sofia');
        $state = $this->app->make(CastleSiegeReadRepository::class)->state(0, $timezone);
        $event = $this->app->make(CastleSiegeEventProvider::class)->upcoming(new DateTimeImmutable($now, $timezone));

        $this->assertSame('Knights', $state?->ownerGuild);
        $this->assertSame('22:05', $state->cycleStartsAt->format('H:i'));
        $this->assertSame($battle, $event?->occurrences[0]->format('Y-m-d H:i'));
        $this->assertSame(120, $event->durationMinutes);
    }

    /**
     * Lists one winter and one summer week with the next battle after a given moment.
     *
     * @return array<string, array{string, string, string, string}>
     */
    public static function siegeWeeks(): array
    {
        return [
            'winter' => ['2026-12-26 20:05:00', '2027-01-02 20:05:00', '2026-12-30 12:00', '2027-01-02 20:00'],
            'summer' => ['2026-07-04 19:05:00', '2026-07-11 19:05:00', '2026-07-11 19:59', '2026-07-11 20:00'],
        ];
    }

    /**
     * Confirms the event board reads the server's own events and has no Blood Castle or Devil Square.
     */
    public function test_event_board_offers_only_the_servers_own_events(): void
    {
        $this->seedRow('EventRanking', [
            'CharacterName' => 'Alpha', 'AccountID' => 'AccountOne', 'Event' => 'SKY', 'Level' => 0,
            'Points' => 9, 'Wins' => 1, 'Plays' => 2,
        ]);

        $page = $this->app->make(EventRankingRepository::class)->rankings(
            new EventRankingQuery(EventRankingEvent::Sky, null, 1, 10, 'ALP', false),
        );

        $this->assertSame(['Alpha'], array_column($page->entries, 'name'));
        $this->getJson(route('rankings.data', ['board' => 'events']))
            ->assertOk()
            ->assertJsonPath('event', 'sky')
            ->assertJsonPath('items.0.name', 'Alpha');

        foreach (['bc', 'ds', 'cc', 'it'] as $hiddenEvent) {
            $this->getJson(route('rankings.data', ['board' => 'events', 'event' => $hiddenEvent]))
                ->assertUnprocessable();
        }
    }

    /**
     * Returns the character names of one board in order.
     *
     * @return list<string>
     */
    private function characterNames(RankingBoard $board, string $search = '', bool $onlineOnly = false): array
    {
        $page = $this->app->make(RealmReadRepository::class)->characterRankings(
            new CharacterRankingQuery($board, null, 1, 10, $search, $onlineOnly),
        );

        return array_column($page->entries, 'name');
    }
}
