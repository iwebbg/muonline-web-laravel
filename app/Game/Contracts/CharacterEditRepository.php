<?php

namespace App\Game\Contracts;

use App\CharacterEdit\CharacterEditChanges;
use App\CharacterEdit\CharacterEditResult;
use App\CharacterEdit\CharacterEditSnapshot;
use App\CharacterEdit\Exceptions\CharacterEditRejected;

/**
 * Defines version-specific reads and the transactional write for administrator character edits.
 */
interface CharacterEditRepository
{
    /**
     * Reads the editable fields of one character without locking it.
     */
    public function find(string $characterName): ?CharacterEditSnapshot;

    /**
     * Lists real character names starting with the given prefix, alphabetically.
     *
     * @return list<string>
     */
    public function searchNames(string $prefix, int $limit): array;

    /**
     * Overwrites the requested fields of an offline character in one transaction.
     *
     * @throws CharacterEditRejected When the character is missing, online or a value is invalid.
     */
    public function apply(string $characterName, CharacterEditChanges $changes): CharacterEditResult;
}
