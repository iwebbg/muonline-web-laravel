<?php

namespace App\Game\Repositories;

use App\Game\Versions\Version97d99i\CharacterHomeTown;
use Illuminate\Database\ConnectionInterface;

/**
 * Applies paid identity services to the verified DarksTeam 97d+99i schema.
 */
readonly class SqlServer97d99iCharacterServiceRepository extends SqlServerCharacterServiceRepository
{
    /**
     * Keeps the 97d+99i character option row attached to the renamed character.
     */
    protected function updateProfileNameReferences(
        ConnectionInterface $connection,
        string $currentName,
        string $newName,
    ): void {
        $connection->table('OptionData')
            ->where('Name', $currentName)
            ->update(['Name' => $newName]);
    }

    /**
     * Moves a character bought resets for to its home town, as the in-game /reset does.
     *
     * @return array{MapNumber: int, MapPosX: int, MapPosY: int}
     */
    protected function homeTownUpdates(int $classCode): array
    {
        $homeTown = CharacterHomeTown::forClassCode($classCode);

        return [
            'MapNumber' => $homeTown->map,
            'MapPosX' => $homeTown->x,
            'MapPosY' => $homeTown->y,
        ];
    }
}
