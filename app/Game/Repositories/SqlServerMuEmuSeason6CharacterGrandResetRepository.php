<?php

namespace App\Game\Repositories;

use App\Game\AccountVipStatus;
use App\Game\CharacterHomeTown;
use App\Game\Contracts\CharacterGrandResetRepository;
use App\Game\Data\AccountCharacter;
use App\Game\GameAccountWriteStatus;
use App\GrandReset\Actions\PreviewCharacterGrandReset;
use App\GrandReset\CharacterGrandResetResult;
use App\GrandReset\Exceptions\CharacterGrandResetRejected;
use App\GrandReset\GrandResetBlockReason;
use App\Reset\ResetProfileSettings;
use App\Stats\CharacterStats;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * Applies guarded grand resets to the verified MuEMU Season 6 schema.
 */
readonly class SqlServerMuEmuSeason6CharacterGrandResetRepository implements CharacterGrandResetRepository
{
    /**
     * Creates the repository with its transaction manager and preview calculator.
     */
    public function __construct(
        private DatabaseManager $database,
        private PreviewCharacterGrandReset $previewCharacterGrandReset,
    ) {}

    /**
     * Rechecks every mutable requirement before one atomic grand-reset write.
     *
     * The same write moves the character to its home town, as the in-game
     * /reset does, so a level-one character is never left in a high-level map.
     */
    public function grandReset(
        string $accountId,
        string $characterName,
        ResetProfileSettings $settings,
    ): CharacterGrandResetResult {
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $accountId,
            $characterName,
            $settings,
        ): CharacterGrandResetResult {
            $connectStatus = $connection
                ->table('MEMB_STAT')
                ->where('memb___id', $accountId)
                ->lockForUpdate()
                ->value('ConnectStat');
            $characterRow = $connection
                ->table('Character')
                ->where('AccountID', $accountId)
                ->where('Name', $characterName)
                ->lockForUpdate()
                ->first($this->characterColumns());

            if (! $characterRow instanceof stdClass) {
                throw new CharacterGrandResetRejected(
                    reason: GrandResetBlockReason::CharacterNotFound,
                    httpStatus: 404,
                );
            }

            $character = $this->mapCharacter(
                row: $characterRow,
                online: GameAccountWriteStatus::blocksWrites($connectStatus),
                vipActive: AccountVipStatus::isActive($connection, $accountId, lockAccount: true),
            );
            $preview = $this->previewCharacterGrandReset->handle(
                character: $character,
                settings: $settings,
            );

            if (! $preview->eligible) {
                throw new CharacterGrandResetRejected(
                    $preview->blockReasons[0],
                );
            }

            $updatedRows = $connection
                ->table('Character')
                ->where('AccountID', $accountId)
                ->where('Name', $characterName)
                ->update([
                    'cLevel' => $preview->resultingLevel,
                    'Experience' => 0,
                    'ResetCount' => $preview->resultingResets,
                    'MasterResetCount' => $preview->resultingGrandResets,
                    'Money' => $preview->resultingZen,
                    'LevelUpPoint' => $preview->resultingPoints,
                    ...$this->statColumns($preview->resultingStats, $character->classCode),
                    ...CharacterHomeTown::columnsForClassCode($character->classCode),
                ]);

            if ($updatedRows !== 1) {
                throw new CharacterGrandResetRejected(
                    GrandResetBlockReason::OperationInProgress,
                    409,
                );
            }

            return new CharacterGrandResetResult(
                characterName: $characterName,
                beforeLevel: $preview->currentLevel,
                afterLevel: $preview->resultingLevel,
                beforeResets: $preview->currentResets,
                afterResets: $preview->resultingResets,
                beforeGrandResets: $preview->currentGrandResets,
                afterGrandResets: $preview->resultingGrandResets,
                beforeZen: $preview->currentZen,
                afterZen: $preview->resultingZen,
                beforePoints: $preview->currentPoints,
                afterPoints: $preview->resultingPoints,
                beforeStats: $preview->currentStats,
                afterStats: $preview->resultingStats,
            );
        }, 3);
    }

    /**
     * Lists verified legacy fields required by grand-reset checks and audit.
     *
     * @return list<string>
     */
    protected function characterColumns(): array
    {
        return [
            'Name',
            'cLevel',
            'LevelUpPoint',
            'Class',
            'Strength',
            'Dexterity',
            'Vitality',
            'Energy',
            'Money',
            'MapNumber',
            'ResetCount',
            'MasterResetCount',
        ];
    }

    /**
     * Returns the attribute columns a grand reset writes.
     *
     * @return array<string, int>
     */
    protected function statColumns(CharacterStats $resultingStats, int $classCode): array
    {
        return [
            'Strength' => $resultingStats->strength,
            'Dexterity' => $resultingStats->agility,
            'Vitality' => $resultingStats->vitality,
            'Energy' => $resultingStats->energy,
        ];
    }

    /**
     * Returns the class-specific attributes, beyond the four common ones, that the preview should carry.
     *
     * @return array<string, int>
     */
    protected function additionalStats(stdClass $row): array
    {
        return [];
    }

    /**
     * Maps the locked legacy row to the portable grand-reset preview boundary.
     */
    private function mapCharacter(stdClass $row, bool $online, bool $vipActive): AccountCharacter
    {
        return new AccountCharacter(
            name: (string) $row->Name,
            className: '',
            classCode: (int) $row->Class,
            image: '',
            level: (int) $row->cLevel,
            resets: (int) $row->ResetCount,
            grandResets: (int) $row->MasterResetCount,
            zen: (int) $row->Money,
            points: (int) $row->LevelUpPoint,
            strength: (int) $row->Strength,
            agility: (int) $row->Dexterity,
            vitality: (int) $row->Vitality,
            energy: (int) $row->Energy,
            map: '',
            online: $online,
            vipActive: $vipActive,
            additionalStats: $this->additionalStats($row),
        );
    }
}
