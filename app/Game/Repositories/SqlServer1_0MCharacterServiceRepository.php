<?php

namespace App\Game\Repositories;

use App\Game\Versions\Version1_0M\CharacterHomeTown1_0M;

/**
 * Applies paid identity services to the verified DarksTeam 1.0M schema.
 */
final readonly class SqlServer1_0MCharacterServiceRepository extends SqlServerCharacterServiceRepository
{
    /**
     * Moves a character bought resets for to its home town, as the in-game /reset does.
     *
     * @return array{MapNumber: int, MapPosX: int, MapPosY: int}
     */
    protected function homeTownUpdates(int $classCode): array
    {
        $homeTown = CharacterHomeTown1_0M::forClassCode($classCode);

        return [
            'MapNumber' => $homeTown->map,
            'MapPosX' => $homeTown->x,
            'MapPosY' => $homeTown->y,
        ];
    }
}
