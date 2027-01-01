<?php

namespace App\Game\Versions\InterwebSeason6;

use App\Game\Contracts\AccountCredentialRepository;
use App\Game\Contracts\AccountPasswordRecoveryRepository;
use App\Game\Contracts\AccountRegistrationRepository;
use App\Game\Contracts\CastleSiegeReadRepository;
use App\Game\Contracts\CharacterEditRepository;
use App\Game\Contracts\CharacterGrandResetRepository;
use App\Game\Contracts\CharacterInventoryEscrowRepository;
use App\Game\Contracts\CharacterServiceRepository;
use App\Game\Contracts\EventRankingRepository;
use App\Game\Contracts\GameCurrencyBalanceRepository;
use App\Game\Contracts\GensMembershipRepository;
use App\Game\Contracts\ItemCatalog;
use App\Game\Contracts\ItemCodec;
use App\Game\Contracts\ItemEscrowRepository;
use App\Game\Contracts\ItemGeneratorCatalog;
use App\Game\Contracts\ItemGrantRules;
use App\Game\Contracts\ItemSerialRepository;
use App\Game\Contracts\ItemStorageRepository;
use App\Game\Contracts\MarketItemEscrowRepository;
use App\Game\Contracts\ModerationRepository;
use App\Game\Contracts\NativeAccountServiceRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Contracts\WeeklyContestRepository;
use App\Game\Contracts\ZenBankRepository;
use App\Game\Rankings\EventRankingEvent;
use App\Game\Repositories\Interweb97d99iEventRankingRepository;
use App\Game\Repositories\Interweb97d99iWeeklyContestRepository;
use App\Game\Repositories\InterwebSeason6AccountRegistrationRepository;
use App\Game\Repositories\InterwebSeason6AccountServiceRepository;
use App\Game\Repositories\InterwebSeason6CastleSiegeReadRepository;
use App\Game\Repositories\InterwebSeason6CharacterEditRepository;
use App\Game\Repositories\InterwebSeason6CharacterGrandResetRepository;
use App\Game\Repositories\InterwebSeason6CharacterInventoryEscrowRepository;
use App\Game\Repositories\InterwebSeason6CharacterServiceRepository;
use App\Game\Repositories\InterwebSeason6CurrencyBalanceRepository;
use App\Game\Repositories\InterwebSeason6GensMembershipRepository;
use App\Game\Repositories\InterwebSeason6ItemStorageRepository;
use App\Game\Repositories\InterwebSeason6MarketItemEscrowRepository;
use App\Game\Repositories\InterwebSeason6ModerationRepository;
use App\Game\Repositories\InterwebSeason6ZenBankRepository;
use App\Game\Repositories\MembCreditsRepository;
use App\Game\Repositories\Postgres97d99iItemSerialRepository;
use App\Game\Repositories\SqlServer97d99iAccountCredentialRepository;
use App\Game\Repositories\SqlServer97d99iAccountPasswordRecoveryRepository;
use App\Game\Versions\CharacterStatDefinition;
use App\Game\Versions\GameVersionCapabilities;
use App\Game\Versions\MuEmuSeason6\MuEmuSeason6Profile;
use App\Modules\ServerModule;

/**
 * Defines the Interweb Season 6 Episode 3 server: MuEMU Season 6 tables stored in PostgreSQL.
 *
 * Tables, columns, classes and most repositories are shared with the MuEMU profile. What differs is bound here:
 * bcrypt passwords, vaults that always live in "Warehouse", item writes in PostgreSQL, Credits shared with the game,
 * and services the server's database role refuses (character names, classes and VIP).
 */
final class InterwebSeason6Profile extends MuEmuSeason6Profile
{
    /** The largest value the server stores for one stat (config/commands/stat-limits.json). */
    private const int MAXIMUM_STAT = 65_535;

    /**
     * The most free points the game server saves (its MOST_FREE_POINTS).
     *
     * The game client shows at most 65,535 of them; the server keeps the rest.
     */
    private const int MAXIMUM_LEVEL_UP_POINTS = 2_000_000_000;

    /** The Season 6 client's password field (MAX_PASSWORD_SIZE), which is also the auth server's limit. */
    private const int MAXIMUM_PASSWORD_LENGTH = 20;

    /**
     * Returns the stable profile key used by environment configuration.
     */
    public function key(): string
    {
        return 'interweb_season_6';
    }

    /**
     * Returns the Season 6 systems plus the server's own, without the services its database role refuses.
     *
     * Totals of Blood Castle and Devil Square are in tables the role cannot read, so the event board leaves them out.
     */
    public function capabilities(): GameVersionCapabilities
    {
        return new GameVersionCapabilities(
            grandResets: true,
            characterVip: false,
            vipResetRules: true,
            billingRecord: false,
            itemGenerator: true,
            castleSiege: true,
            masterProgression: true,
            gens: true,
            luckyCoin: true,
            nativeCredits: true,
            eventRanking: true,
            weeklyContest: true,
            maximumPasswordLength: self::MAXIMUM_PASSWORD_LENGTH,
            characterRename: false,
            characterClassChange: false,
            timedAccountBlocks: true,
            eventRankingEvents: EventRankingEvent::ownServerEvents(),
            maximumLevelUpPoints: self::MAXIMUM_LEVEL_UP_POINTS,
            personalCode: true,
            gameCurrencyExchange: true,
            coinExchangeWhileOnline: true,
            availableModules: $this->availableModules(),
        );
    }

    /**
     * Returns every module except the sale of VIP, which the server's role may not write.
     *
     * @return list<ServerModule>
     */
    private function availableModules(): array
    {
        return array_values(array_filter(
            ServerModule::cases(),
            static fn (ServerModule $module): bool => $module !== ServerModule::Vip,
        ));
    }

    /**
     * Returns the MuEMU attributes with the server's own upper limit.
     *
     * @return list<CharacterStatDefinition>
     */
    public function stats(): array
    {
        return [
            new CharacterStatDefinition('strength', 'Strength', 'Сила', 'Strength', 0, self::MAXIMUM_STAT),
            new CharacterStatDefinition('agility', 'Agility', 'Ловкост', 'Dexterity', 0, self::MAXIMUM_STAT),
            new CharacterStatDefinition('vitality', 'Vitality', 'Жизненост', 'Vitality', 0, self::MAXIMUM_STAT),
            new CharacterStatDefinition('energy', 'Energy', 'Енергия', 'Energy', 0, self::MAXIMUM_STAT),
            new CharacterStatDefinition('command', 'Command', 'Команда', 'Leadership', 0, self::MAXIMUM_STAT),
        ];
    }

    /**
     * Returns the MuEMU schema plus the tables only this server has.
     *
     * @return array<string, list<string>>
     */
    public function requiredDatabaseSchema(): array
    {
        $schema = parent::requiredDatabaseSchema();
        $schema['MEMB_INFO'][] = 'bloc_expire';
        $schema['MEMB_CREDITS'] = ['memb___id', 'credits'];
        $schema['CashShopData'] = ['AccountID', 'WCoinC', 'WCoinP', 'GoblinPoint'];

        $eventResultColumns = ['CharacterName', 'Event', 'Level', 'Points', 'Wins', 'Plays'];
        $schema['EventRanking'] = $eventResultColumns;
        $schema['EventRankingWeek'] = $eventResultColumns;
        $schema['EventRankingHistory'] = [...$eventResultColumns, 'EndedAt'];
        $schema['WeeklyContest'] = ['Event', 'StartedAt'];
        $schema['WeeklyContestWinner'] = [
            'Id', 'Event', 'StartedAt', 'EndedAt', 'Rank', 'CharacterName', 'Points', 'Wins', 'Credits',
        ];
        $schema['ServerFirst'] = ['Goal', 'Title', 'CharacterName', 'Credits', 'AchievedAt'];

        return $schema;
    }

    /**
     * Returns the MuEMU adapters, replacing the ones whose storage or rules differ on this server.
     *
     * @return array<class-string, class-string>
     */
    public function repositoryBindings(): array
    {
        $bindings = parent::repositoryBindings();
        $bindings[AccountRegistrationRepository::class] = InterwebSeason6AccountRegistrationRepository::class;
        $bindings[AccountCredentialRepository::class] = SqlServer97d99iAccountCredentialRepository::class;
        $bindings[AccountPasswordRecoveryRepository::class] = SqlServer97d99iAccountPasswordRecoveryRepository::class;
        $bindings[ItemSerialRepository::class] = Postgres97d99iItemSerialRepository::class;
        $bindings[CharacterGrandResetRepository::class] = InterwebSeason6CharacterGrandResetRepository::class;
        $bindings[CharacterServiceRepository::class] = InterwebSeason6CharacterServiceRepository::class;
        $bindings[CharacterEditRepository::class] = InterwebSeason6CharacterEditRepository::class;
        $bindings[ModerationRepository::class] = InterwebSeason6ModerationRepository::class;
        $bindings[GensMembershipRepository::class] = InterwebSeason6GensMembershipRepository::class;
        $bindings[CastleSiegeReadRepository::class] = InterwebSeason6CastleSiegeReadRepository::class;
        $bindings[EventRankingRepository::class] = Interweb97d99iEventRankingRepository::class;
        $bindings[WeeklyContestRepository::class] = Interweb97d99iWeeklyContestRepository::class;
        $bindings[NativeCreditsRepository::class] = MembCreditsRepository::class;
        $bindings[GameCurrencyBalanceRepository::class] = InterwebSeason6CurrencyBalanceRepository::class;
        $bindings[NativeAccountServiceRepository::class] = InterwebSeason6AccountServiceRepository::class;

        $bindings[ItemStorageRepository::class] = InterwebSeason6ItemStorageRepository::class;
        $bindings[ItemEscrowRepository::class] = InterwebSeason6MarketItemEscrowRepository::class;
        $bindings[MarketItemEscrowRepository::class] = InterwebSeason6MarketItemEscrowRepository::class;
        $bindings[CharacterInventoryEscrowRepository::class] = InterwebSeason6CharacterInventoryEscrowRepository::class;
        $bindings[ZenBankRepository::class] = InterwebSeason6ZenBankRepository::class;

        return $bindings;
    }

    /**
     * Returns the item services limited to what this server and its client have.
     *
     * @return array<class-string, class-string>
     */
    public function itemServiceBindings(): array
    {
        return [
            ItemCatalog::class => ItemCatalogInterwebSeason6::class,
            ItemCodec::class => ItemCodecInterwebSeason6::class,
            ItemGrantRules::class => ItemGrantRulesInterwebSeason6::class,
            ItemGeneratorCatalog::class => ItemGeneratorCatalogInterwebSeason6::class,
        ];
    }

    /**
     * Returns the exact rights the server's docker/web/grants.sql gives the website.
     *
     * The server's own container creates the role, so this list documents and checks its script instead of replacing it.
     * UPDATE on ServerName and ExtClass exists only because PostgreSQL asks for it before SELECT ... FOR UPDATE; the
     * website writes neither column.
     *
     * @return array<string, list<string>>
     */
    public function databaseObjectPermissions(): array
    {
        return [
            'public.MEMB_INFO' => [
                'SELECT',
                'INSERT(memb___id)', 'INSERT(memb__pwd)', 'INSERT(memb_name)', 'INSERT(sno__numb)',
                'INSERT(mail_addr)', 'INSERT(bloc_code)', 'INSERT(ctl1_code)',
                'UPDATE(memb__pwd)', 'UPDATE(mail_addr)', 'UPDATE(bloc_code)',
            ],
            'public.MEMB_STAT' => ['SELECT', 'UPDATE(ServerName)'],
            'public.AccountCharacter' => ['SELECT', 'UPDATE(ExtClass)'],
            'public.Character' => [
                'SELECT',
                'UPDATE(cLevel)', 'UPDATE(Experience)', 'UPDATE(LevelUpPoint)', 'UPDATE(Strength)',
                'UPDATE(Dexterity)', 'UPDATE(Vitality)', 'UPDATE(Energy)', 'UPDATE(Leadership)',
                'UPDATE(ResetCount)', 'UPDATE(MasterResetCount)', 'UPDATE(Money)', 'UPDATE(MapNumber)',
                'UPDATE(MapPosX)', 'UPDATE(MapPosY)', 'UPDATE(PkLevel)', 'UPDATE(PkCount)', 'UPDATE(PkTime)',
                'UPDATE(CtlCode)', 'UPDATE(Inventory)',
            ],
            'public.Warehouse' => ['SELECT', 'UPDATE(Items)', 'UPDATE(Money)'],
            'public.ExtWarehouse' => ['SELECT', 'UPDATE(Items)', 'UPDATE(Money)'],
            'public.MEMB_CREDITS' => ['SELECT', 'INSERT', 'UPDATE'],
            'public.Guild' => ['SELECT'],
            'public.GuildMember' => ['SELECT'],
            'public.GameServerInfo' => ['SELECT'],
            'public.MuCastle_DATA' => ['SELECT'],
            'public.MasterSkillTree' => ['SELECT'],
            'public.Gens_Rank' => ['SELECT'],
            'public.LuckyCoin' => ['SELECT'],
            'public.CashShopData' => ['SELECT'],
            'public.EventRanking' => ['SELECT'],
            'public.EventRankingWeek' => ['SELECT'],
            'public.EventRankingHistory' => ['SELECT'],
            'public.WeeklyContest' => ['SELECT'],
            'public.WeeklyContestWinner' => ['SELECT'],
            'public.ServerFirst' => ['SELECT'],
            'public.WZ_GetItemSerial' => ['EXECUTE'],
            'public.WZ_WebAddCoins' => ['EXECUTE'],
        ];
    }
}
