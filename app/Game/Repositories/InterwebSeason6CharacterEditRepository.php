<?php

namespace App\Game\Repositories;

use App\CharacterEdit\CharacterEditBlockReason;
use App\CharacterEdit\CharacterEditChanges;
use App\CharacterEdit\Exceptions\CharacterEditRejected;

/**
 * Edits characters of the Interweb Season 6 server within the ranges its game server can save.
 */
final readonly class InterwebSeason6CharacterEditRepository extends SqlServerMuEmuSeason6CharacterEditRepository
{
    /** The game server refuses to save a character outside these ranges, so the player would lose progress. */
    private const int MINIMUM_PK_LEVEL = 1;

    private const int MAXIMUM_PK_TIME = 100_000_000;

    /**
     * Also rejects PK values the game server cannot save.
     */
    protected function assertServerAccepts(CharacterEditChanges $changes): void
    {
        parent::assertServerAccepts($changes);

        $pkLevelTooLow = $changes->pkLevel !== null && $changes->pkLevel < self::MINIMUM_PK_LEVEL;
        $pkTimeTooHigh = $changes->pkTime !== null && $changes->pkTime > self::MAXIMUM_PK_TIME;

        if ($pkLevelTooLow || $pkTimeTooHigh) {
            throw new CharacterEditRejected(CharacterEditBlockReason::InvalidValue);
        }
    }
}
