<?php

namespace App\Game\Repositories;

use App\CharacterServices\CharacterServiceBlockReason;
use App\CharacterServices\CharacterServiceResult;
use App\CharacterServices\Exceptions\CharacterServiceRejected;

/**
 * Sells resets and points on the Interweb Season 6 server, and refuses what its database role may not write.
 *
 * The role has no right on Character.Name and Character.Class, so both services stop before any query.
 */
final readonly class InterwebSeason6CharacterServiceRepository extends SqlServerMuEmuSeason6CharacterServiceRepository
{
    /**
     * Refuses every rename.
     *
     * @throws CharacterServiceRejected Always.
     */
    public function rename(string $accountId, string $currentName, string $newName): CharacterServiceResult
    {
        throw new CharacterServiceRejected(CharacterServiceBlockReason::ServiceDisabled);
    }

    /**
     * Refuses every class change.
     *
     * @throws CharacterServiceRejected Always.
     */
    public function changeClass(string $accountId, string $characterName, int $targetClassCode): CharacterServiceResult
    {
        throw new CharacterServiceRejected(CharacterServiceBlockReason::ServiceDisabled);
    }

    /**
     * Refuses a class change before it is charged.
     *
     * @throws CharacterServiceRejected Always.
     */
    public function ensureClassCanChange(string $accountId, string $characterName): void
    {
        throw new CharacterServiceRejected(CharacterServiceBlockReason::ServiceDisabled);
    }
}
