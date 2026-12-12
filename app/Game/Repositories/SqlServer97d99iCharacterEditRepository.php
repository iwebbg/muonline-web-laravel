<?php

namespace App\Game\Repositories;

/**
 * Edits characters in the verified DarksTeam 97d+99i (SQL Server and the Interweb PostgreSQL port) schema.
 */
final readonly class SqlServer97d99iCharacterEditRepository extends AbstractSqlCharacterEditRepository
{
    /**
     * Returns the legacy column holding the character's reset counter.
     */
    protected function resetsColumn(): string
    {
        return 'Resets';
    }

    /**
     * Returns the legacy column holding the character's grand-reset counter.
     */
    protected function grandResetsColumn(): string
    {
        return 'GrandResets';
    }
}
