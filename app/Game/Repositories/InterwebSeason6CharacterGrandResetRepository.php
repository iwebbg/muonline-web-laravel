<?php

namespace App\Game\Repositories;

use App\Game\Versions\Contracts\GameVersionProfile;
use App\GrandReset\Actions\PreviewCharacterGrandReset;
use App\Stats\CharacterStats;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * Applies grand resets on the Interweb Season 6 server, which also returns a Dark Lord's Leadership to its start value.
 */
final readonly class InterwebSeason6CharacterGrandResetRepository extends SqlServerMuEmuSeason6CharacterGrandResetRepository
{
    /**
     * Creates the repository with the profile that knows which attributes each class owns.
     */
    public function __construct(
        DatabaseManager $database,
        PreviewCharacterGrandReset $previewCharacterGrandReset,
        private GameVersionProfile $versionProfile,
    ) {
        parent::__construct($database, $previewCharacterGrandReset);
    }

    /**
     * Adds Leadership to the fields read under the lock.
     *
     * @return list<string>
     */
    protected function characterColumns(): array
    {
        return [...parent::characterColumns(), 'Leadership'];
    }

    /**
     * Returns every attribute the class owns, so Leadership is written for a Dark Lord only.
     *
     * @return array<string, int>
     */
    protected function statColumns(CharacterStats $resultingStats, int $classCode): array
    {
        $resultingValues = $resultingStats->toArray();
        $columns = [];

        foreach ($this->versionProfile->statsForClass($classCode) as $statDefinition) {
            $columns[$statDefinition->databaseColumn] = $resultingValues[$statDefinition->key];
        }

        return $columns;
    }

    /**
     * Returns Leadership when the class owns it.
     *
     * @return array<string, int>
     */
    protected function additionalStats(stdClass $row): array
    {
        foreach ($this->versionProfile->statsForClass((int) $row->Class) as $statDefinition) {
            if ($statDefinition->databaseColumn === 'Leadership') {
                return [$statDefinition->key => (int) $row->Leadership];
            }
        }

        return [];
    }
}
