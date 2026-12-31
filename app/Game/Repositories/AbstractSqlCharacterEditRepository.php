<?php

namespace App\Game\Repositories;

use App\CharacterEdit\CharacterEditBlockReason;
use App\CharacterEdit\CharacterEditChanges;
use App\CharacterEdit\CharacterEditLimits;
use App\CharacterEdit\CharacterEditResult;
use App\CharacterEdit\CharacterEditSnapshot;
use App\CharacterEdit\Exceptions\CharacterEditRejected;
use App\Game\Contracts\CharacterEditRepository;
use App\Game\GameAccountConnectionState;
use App\Game\GameAccountWriteStatus;
use App\Game\Versions\Contracts\GameVersionProfile;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * Reads and overwrites the shared legacy Character columns for administrator edits.
 *
 * Every supported schema stores level, attributes, PK state and zen in the same
 * columns; only the reset counters are named differently, so subclasses supply
 * those two column names. Writes lock the owner's MEMB_STAT row first, matching
 * the lock order of the player-facing character operations.
 */
abstract readonly class AbstractSqlCharacterEditRepository implements CharacterEditRepository
{
    /**
     * Creates the repository with the game transaction manager and version profile.
     */
    public function __construct(
        protected DatabaseManager $database,
        protected GameVersionProfile $versionProfile,
    ) {}

    /**
     * Returns the legacy column holding the character's reset counter.
     */
    abstract protected function resetsColumn(): string;

    /**
     * Returns the legacy column holding the character's grand-reset counter.
     */
    abstract protected function grandResetsColumn(): string;

    /**
     * Reads the editable fields of one character without locking it.
     */
    public function find(string $characterName): ?CharacterEditSnapshot
    {
        $connection = $this->database->connection('game');
        $row = $connection
            ->table('Character')
            ->where('Name', $characterName)
            ->first($this->characterColumns());

        if (! $row instanceof stdClass) {
            return null;
        }

        $connectStatus = $connection
            ->table('MEMB_STAT')
            ->where('memb___id', (string) $row->AccountID)
            ->value('ConnectStat');

        return $this->mapSnapshot(
            row: $row,
            online: GameAccountWriteStatus::blocksWrites($connectStatus),
        );
    }

    /**
     * Lists real character names starting with the prefix.
     *
     * The caller restricts the prefix to letters, digits, underscore and hyphen,
     * so the only wildcard that can occur is a single-character underscore.
     *
     * @return list<string>
     */
    public function searchNames(string $prefix, int $limit): array
    {
        $connection = $this->database->connection('game');
        $operator = $connection->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $names = $connection
            ->table('Character')
            ->where('Name', $operator, $prefix.'%')
            ->orderBy('Name')
            ->limit($limit)
            ->pluck('Name')
            ->all();

        return array_values(array_map('strval', $names));
    }

    /**
     * Overwrites the requested fields of an offline character in one transaction.
     *
     * @throws CharacterEditRejected When the character is missing, online or a value is invalid.
     */
    public function apply(string $characterName, CharacterEditChanges $changes): CharacterEditResult
    {
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $characterName,
            $changes,
        ): CharacterEditResult {
            $accountId = $connection
                ->table('Character')
                ->where('Name', $characterName)
                ->value('AccountID');

            if ($accountId === null) {
                throw new CharacterEditRejected(CharacterEditBlockReason::CharacterNotFound, 404);
            }

            $before = $this->lockedSnapshot($connection, (string) $accountId, $characterName);

            if ($before->online) {
                throw new CharacterEditRejected(CharacterEditBlockReason::CharacterOnline, 409);
            }

            $this->assertServerAccepts($changes);

            $effectiveClassCode = $changes->classCode ?? $before->classCode;

            if ($this->versionProfile->classForCode($effectiveClassCode) === null) {
                throw new CharacterEditRejected(CharacterEditBlockReason::InvalidValue);
            }

            CharacterEditLimits::assertWithinLimits(
                $changes,
                $this->versionProfile->statsForClass($effectiveClassCode),
            );

            $updatedRows = $connection
                ->table('Character')
                ->where('AccountID', $accountId)
                ->where('Name', $characterName)
                ->update($this->columnUpdates($changes, $before));

            if ($updatedRows !== 1) {
                throw new CharacterEditRejected(CharacterEditBlockReason::OperationInProgress, 409);
            }

            $afterRow = $connection
                ->table('Character')
                ->where('Name', $characterName)
                ->first($this->characterColumns());

            return new CharacterEditResult(
                before: $before,
                after: $this->mapSnapshot($afterRow, online: false),
            );
        }, 3);
    }

    /**
     * Rejects changes the active game server or its database role does not accept.
     *
     * @throws CharacterEditRejected When the class may not change or the points exceed the server's limit.
     */
    protected function assertServerAccepts(CharacterEditChanges $changes): void
    {
        $capabilities = $this->versionProfile->capabilities();

        if ($changes->classCode !== null && ! $capabilities->characterClassChange) {
            throw new CharacterEditRejected(CharacterEditBlockReason::ClassChangeUnavailable, 409);
        }

        $maximumPoints = $capabilities->maximumLevelUpPoints;

        if ($maximumPoints !== null && $changes->levelUpPoints !== null && $changes->levelUpPoints > $maximumPoints) {
            throw new CharacterEditRejected(CharacterEditBlockReason::InvalidValue);
        }
    }

    /**
     * Locks the owner's status row, then the character row, and maps the locked state.
     *
     * @throws CharacterEditRejected When the character disappeared or changed owner.
     */
    private function lockedSnapshot(
        ConnectionInterface $connection,
        string $accountId,
        string $characterName,
    ): CharacterEditSnapshot {
        $connectStatus = GameAccountConnectionState::lockedConnectStatus($connection, $accountId);
        $row = $connection
            ->table('Character')
            ->where('AccountID', $accountId)
            ->where('Name', $characterName)
            ->lockForUpdate()
            ->first($this->characterColumns());

        if (! $row instanceof stdClass) {
            throw new CharacterEditRejected(CharacterEditBlockReason::CharacterNotFound, 404);
        }

        return $this->mapSnapshot(
            row: $row,
            online: GameAccountWriteStatus::blocksWrites($connectStatus),
        );
    }

    /**
     * Translates the requested overwrites into legacy column assignments.
     *
     * @return array<string, int>
     */
    private function columnUpdates(CharacterEditChanges $changes, CharacterEditSnapshot $before): array
    {
        $scalarColumns = [
            'Class' => $changes->classCode,
            'cLevel' => $changes->level,
            'LevelUpPoint' => $changes->levelUpPoints,
            'PkLevel' => $changes->pkLevel,
            'PkCount' => $changes->pkCount,
            'PkTime' => $changes->pkTime,
            'Money' => $changes->zen,
            $this->resetsColumn() => $changes->resets,
            $this->grandResetsColumn() => $changes->grandResets,
        ];
        $updates = array_filter(
            $scalarColumns,
            static fn (?int $value): bool => $value !== null,
        );

        foreach ($this->versionProfile->statsForClass($changes->classCode ?? $before->classCode) as $definition) {
            if (array_key_exists($definition->key, $changes->stats)) {
                $updates[$definition->databaseColumn] = $changes->stats[$definition->key];
            }
        }

        if ($updates === []) {
            throw new CharacterEditRejected(CharacterEditBlockReason::NothingToChange);
        }

        return $updates;
    }

    /**
     * Lists every legacy column the editor reads.
     *
     * @return list<string>
     */
    private function characterColumns(): array
    {
        $columns = [
            'Name',
            'AccountID',
            'Class',
            'cLevel',
            'LevelUpPoint',
            'PkLevel',
            'PkCount',
            'PkTime',
            'Money',
            $this->resetsColumn(),
            $this->grandResetsColumn(),
        ];

        foreach ($this->versionProfile->stats() as $definition) {
            $columns[] = $definition->databaseColumn;
        }

        return array_values(array_unique($columns));
    }

    /**
     * Maps one legacy row to the portable snapshot used by the editor and audit trail.
     */
    private function mapSnapshot(stdClass $row, bool $online): CharacterEditSnapshot
    {
        $classCode = (int) $row->Class;
        $stats = [];

        foreach ($this->versionProfile->statsForClass($classCode) as $definition) {
            $stats[$definition->key] = (int) $row->{$definition->databaseColumn};
        }

        $resetsColumn = $this->resetsColumn();
        $grandResetsColumn = $this->grandResetsColumn();

        return new CharacterEditSnapshot(
            characterName: (string) $row->Name,
            accountId: (string) $row->AccountID,
            classCode: $classCode,
            level: (int) $row->cLevel,
            levelUpPoints: (int) $row->LevelUpPoint,
            stats: $stats,
            pkLevel: (int) $row->PkLevel,
            pkCount: (int) $row->PkCount,
            pkTime: (int) $row->PkTime,
            zen: (int) $row->Money,
            resets: (int) $row->{$resetsColumn},
            grandResets: (int) $row->{$grandResetsColumn},
            online: $online,
        );
    }
}
