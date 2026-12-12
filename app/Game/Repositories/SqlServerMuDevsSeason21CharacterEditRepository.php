<?php

namespace App\Game\Repositories;

/**
 * Edits characters in the verified MuDevs Season 21 schema.
 */
final readonly class SqlServerMuDevsSeason21CharacterEditRepository extends AbstractSqlCharacterEditRepository
{
    /**
     * Returns the legacy column holding the character's reset counter.
     */
    protected function resetsColumn(): string
    {
        return 'ResetCount';
    }

    /**
     * Returns the legacy column holding the character's grand-reset counter.
     */
    protected function grandResetsColumn(): string
    {
        return 'MasterResetCount';
    }
}
