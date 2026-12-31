<?php

namespace App\Game;

use App\Game\Versions\Contracts\GameVersionProfile;

/**
 * Tells forms how long a password may be, so the website never accepts one the game client cannot type.
 */
final class GamePasswordLength
{
    /**
     * Returns the longest password the active game version's client can send at sign-in.
     */
    public static function maximum(): int
    {
        $versionProfile = app(GameVersionProfile::class);

        return $versionProfile->capabilities()->maximumPasswordLength;
    }
}
