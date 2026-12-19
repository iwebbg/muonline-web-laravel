<?php

namespace App\Game\Contracts;

use App\CharacterServices\Exceptions\CharacterServiceRejected;

/**
 * Checks before any Credits are charged whether the game would refuse a class change.
 */
interface ClassChangePreflightRepository
{
    /**
     * Confirms an owned character is ready for another class without writing or locking anything.
     *
     * The answer may be outdated by the time the class is written, so the write repeats the check on the locked row.
     *
     * @throws CharacterServiceRejected When the character may not change class now.
     */
    public function ensureClassCanChange(string $accountId, string $characterName): void;
}
