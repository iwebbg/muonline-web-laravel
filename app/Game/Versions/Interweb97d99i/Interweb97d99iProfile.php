<?php

namespace App\Game\Versions\Interweb97d99i;

use App\Game\Contracts\CharacterServiceRepository;
use App\Game\Contracts\EventRankingRepository;
use App\Game\Contracts\ItemSerialRepository;
use App\Game\Contracts\WeeklyContestRepository;
use App\Game\Repositories\Interweb97d99iCharacterServiceRepository;
use App\Game\Repositories\Interweb97d99iEventRankingRepository;
use App\Game\Repositories\Interweb97d99iWeeklyContestRepository;
use App\Game\Repositories\Postgres97d99iItemSerialRepository;
use App\Game\Versions\GameVersionCapabilities;
use App\Game\Versions\Version97d99i\Version97d99iProfile;

/**
 * Defines the Interweb 97d+99i server: DarksTeam 97d+99i rules stored in PostgreSQL.
 *
 * The 23 legacy tables keep their exact names, columns and meaning, so classes, stats, items and every
 * repository are shared with the SQL Server profile. Only the dialect-specific pieces differ: the item
 * serial comes from a PostgreSQL function instead of a stored procedure, and there are no `dbo` objects.
 */
final class Interweb97d99iProfile extends Version97d99iProfile
{
    /**
     * Returns the stable profile key used by environment configuration.
     */
    public function key(): string
    {
        return 'interweb_97d99i';
    }

    /**
     * Returns the 97d+99i capabilities plus the server's own event ranking and class-change rules.
     */
    public function capabilities(): GameVersionCapabilities
    {
        return new GameVersionCapabilities(
            grandResets: true,
            characterVip: true,
            vipResetRules: true,
            billingRecord: true,
            nativeCredits: true,
            eventRanking: true,
            weeklyContest: true,
            classChangeReplacesSkills: true,
        );
    }

    /**
     * Returns the SQL adapters, replacing the pieces that depend on PostgreSQL or on the server's own triggers.
     *
     * @return array<class-string, class-string>
     */
    public function repositoryBindings(): array
    {
        $bindings = parent::repositoryBindings();
        $bindings[ItemSerialRepository::class] = Postgres97d99iItemSerialRepository::class;
        $bindings[CharacterServiceRepository::class] = Interweb97d99iCharacterServiceRepository::class;
        $bindings[EventRankingRepository::class] = Interweb97d99iEventRankingRepository::class;
        $bindings[WeeklyContestRepository::class] = Interweb97d99iWeeklyContestRepository::class;

        return $bindings;
    }

    /**
     * Returns the exact rights the website needs in the server's public schema.
     *
     * Write rights exist only where the Interweb repositories write: account rows, the starting
     * billing row, character and warehouse payloads, character options and the MEMB_CREDITS balance.
     * Everything else stays read-only. PostgreSQL has no VIEW DEFINITION, so only EXECUTE is listed for the serial function.
     *
     * @return array<string, list<string>>
     */
    public function databaseObjectPermissions(): array
    {
        return [
            'public.MEMB_INFO' => ['SELECT', 'INSERT', 'UPDATE'],
            // PostgreSQL requires UPDATE on at least one column for SELECT ... FOR UPDATE, which escrow uses to lock ConnectStat.
            // The website never writes ServerName, so the column grant carries no data-changing use.
            'public.MEMB_STAT' => ['SELECT', 'UPDATE(ServerName)'],
            'public.MEMB_CREDITS' => ['SELECT', 'INSERT', 'UPDATE'],
            'public.VI_CURR_INFO' => ['SELECT', 'INSERT'],
            'public.AccountCharacter' => ['SELECT'],
            'public.Character' => ['SELECT', 'UPDATE'],
            'public.warehouse' => ['SELECT', 'UPDATE'],
            'public.OptionData' => ['SELECT', 'UPDATE'],
            'public.Guild' => ['SELECT'],
            'public.GuildMember' => ['SELECT'],
            'public.GameServerInfo' => ['SELECT'],
            'public.EventRanking' => ['SELECT'],
            'public.EventRankingWeek' => ['SELECT'],
            'public.EventRankingHistory' => ['SELECT'],
            'public.WeeklyContest' => ['SELECT'],
            'public.WeeklyContestWinner' => ['SELECT'],
            'public.ServerFirst' => ['SELECT'],
            'public.WZ_GetItemSerial' => ['EXECUTE'],
        ];
    }
}
