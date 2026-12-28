<?php

namespace App\Polls;

use App\Game\Data\AccountCharacter;

/**
 * Names what one of the account's characters must reach before the account may vote.
 */
enum PollRequirementType: string
{
    case Level = 'level';
    case Resets = 'resets';

    /**
     * Reports whether one character meets the minimum for this requirement.
     */
    public function isMetBy(AccountCharacter $character, int $minimum): bool
    {
        return match ($this) {
            self::Level => $character->level >= $minimum,
            self::Resets => $character->resets >= $minimum,
        };
    }
}
