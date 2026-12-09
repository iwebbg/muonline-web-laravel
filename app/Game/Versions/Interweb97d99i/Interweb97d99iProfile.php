<?php

namespace App\Game\Versions\Interweb97d99i;

use App\Game\Contracts\EventRankingRepository;
use App\Game\Contracts\ItemSerialRepository;
use App\Game\Repositories\Interweb97d99iEventRankingRepository;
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
     * Returns the 97d+99i capabilities plus the server's own event ranking.
     */
    public function capabilities(): GameVersionCapabilities
    {
        return new GameVersionCapabilities(
            grandResets: true,
            characterVip: true,
            billingRecord: true,
            nativeCredits: true,
            eventRanking: true,
        );
    }

    /**
     * Returns the SQL adapters, replacing the stored-procedure serial source with the PostgreSQL function.
     *
     * @return array<class-string, class-string>
     */
    public function repositoryBindings(): array
    {
        $bindings = parent::repositoryBindings();
        $bindings[ItemSerialRepository::class] = Postgres97d99iItemSerialRepository::class;
        $bindings[EventRankingRepository::class] = Interweb97d99iEventRankingRepository::class;

        return $bindings;
    }

    /**
     * Returns the objects the website needs on the PostgreSQL server, named as the server's public schema has them.
     *
     * @return array<string, list<string>>
     */
    public function databaseObjectPermissions(): array
    {
        $permissions = [];

        foreach (parent::databaseObjectPermissions() as $object => $objectPermissions) {
            $permissions[str_replace('dbo.', 'public.', $object)] = $objectPermissions;
        }

        return $permissions;
    }
}
