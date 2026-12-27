<?php

namespace App\Game\Repositories;

use App\CharacterServices\CharacterServiceBlockReason;
use App\CharacterServices\CharacterServiceResult;
use App\CharacterServices\Exceptions\CharacterServiceRejected;
use App\CharacterServices\PurchasedResetPolicy;
use App\Game\Contracts\CharacterServiceRepository;
use App\Game\Contracts\ClassChangePreflightRepository;
use App\Game\GameAccountWriteStatus;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\Version97d99i\ItemCodec97d99i;
use App\Reset\InventoryPolicy;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use InvalidArgumentException;
use stdClass;
use UnexpectedValueException;

/**
 * Mutates identity fields shared by the verified DarksTeam schemas.
 */
abstract readonly class SqlServerCharacterServiceRepository implements CharacterServiceRepository, ClassChangePreflightRepository
{
    private const MAXIMUM_LEVEL_UP_POINTS = 2_147_483_647;

    private const EQUIPMENT_SLOTS = 12;

    private const EMPTY_ITEM_INDEX = 0xFF;

    private const EMPTY_ITEM_FLAG = 0x80;

    /**
     * Creates the repository with the isolated game database manager.
     */
    public function __construct(
        protected DatabaseManager $database,
        private GameVersionProfile $versionProfile,
    ) {}

    /**
     * Renames one owned offline character and all verified core name references atomically.
     */
    public function rename(string $accountId, string $currentName, string $newName): CharacterServiceResult
    {
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use ($connection, $accountId, $currentName, $newName): CharacterServiceResult {
            $this->ensureAccountIsOffline($connection, $accountId);
            $current = $this->lockedCharacter($connection, $accountId, $currentName);

            if (! $current instanceof stdClass) {
                $alreadyRenamed = $this->lockedCharacter($connection, $accountId, $newName);

                if ($alreadyRenamed instanceof stdClass) {
                    return $this->renameResult($currentName, $newName, (int) $alreadyRenamed->Class);
                }

                throw new CharacterServiceRejected(CharacterServiceBlockReason::CharacterNotFound, 404);
            }

            if (strcasecmp($currentName, $newName) === 0) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::SameName);
            }

            $nameQuery = $connection->table('Character');
            $this->whereRequestedName($connection, $nameQuery, $newName);
            $nameTaken = $nameQuery
                ->lockForUpdate()
                ->exists();

            if ($nameTaken) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::NameTaken);
            }

            foreach ($this->accountCharacterSlots() as $slot) {
                $connection->table('AccountCharacter')
                    ->where('Id', $accountId)
                    ->where($slot, $currentName)
                    ->update([$slot => $newName]);
            }

            $connection->table('GuildMember')->where('Name', $currentName)->update(['Name' => $newName]);
            $connection->table('Guild')->where('G_Master', $currentName)->update(['G_Master' => $newName]);
            $connection->table('Character')->where('MarryName', $currentName)->update(['MarryName' => $newName]);
            $this->updateProfileNameReferences($connection, $currentName, $newName);

            $updatedRows = $connection->table('Character')
                ->where('AccountID', $accountId)
                ->where('Name', $currentName)
                ->update(['Name' => $newName]);

            if ($updatedRows !== 1) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::OperationInProgress, 409);
            }

            return $this->renameResult($currentName, $newName, (int) $current->Class);
        }, 3);
    }

    /**
     * Changes one owned offline character class atomically.
     */
    public function changeClass(string $accountId, string $characterName, int $targetClassCode): CharacterServiceResult
    {
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use ($connection, $accountId, $characterName, $targetClassCode): CharacterServiceResult {
            $this->ensureAccountIsOffline($connection, $accountId);
            $character = $this->lockedCharacter($connection, $accountId, $characterName, ['Inventory']);

            if (! $character instanceof stdClass) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::CharacterNotFound, 404);
            }

            $currentClassCode = (int) $character->Class;

            if ($currentClassCode !== $targetClassCode) {
                $this->ensureNothingIsEquipped($character->Inventory);
                $updatedRows = $connection->table('Character')
                    ->where('AccountID', $accountId)
                    ->where('Name', $characterName)
                    ->where('Class', $currentClassCode)
                    ->update(['Class' => $targetClassCode]);

                if ($updatedRows !== 1) {
                    throw new CharacterServiceRejected(CharacterServiceBlockReason::OperationInProgress, 409);
                }
            }

            return new CharacterServiceResult(
                before: ['name' => $characterName, 'class_code' => $currentClassCode],
                after: ['name' => $characterName, 'class_code' => $targetClassCode],
            );
        }, 3);
    }

    /**
     * Confirms an owned character wears nothing before the class change is charged.
     *
     * @throws CharacterServiceRejected When an item is equipped.
     */
    public function ensureClassCanChange(string $accountId, string $characterName): void
    {
        $inventory = $this->database
            ->connection('game')
            ->table('Character')
            ->where('AccountID', $accountId)
            ->where('Name', $characterName)
            ->value('Inventory');

        $this->ensureNothingIsEquipped($inventory);
    }

    /**
     * Applies purchased resets using the captured profile rules without Zen or rewards.
     */
    public function purchaseResets(
        string $accountId,
        string $characterName,
        int $resetCount,
        PurchasedResetPolicy $policy,
    ): CharacterServiceResult {
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $accountId,
            $characterName,
            $resetCount,
            $policy,
        ): CharacterServiceResult {
            $this->ensureAccountIsOffline($connection, $accountId);
            $character = $this->lockedProgressionCharacter($connection, $accountId, $characterName);

            if (! $character instanceof stdClass) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::CharacterNotFound, 404);
            }

            if ($resetCount < 1) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::InvalidQuantity);
            }

            if ($policy->inventoryPolicy !== InventoryPolicy::KeepAll) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::ResetPolicyUnsupported);
            }

            $resetColumn = $this->resetColumn();
            $resultingResets = (int) $character->{$resetColumn} + $resetCount;

            if ($resultingResets > $policy->maximumResets) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::MaximumResetsReached);
            }

            $resultingPoints = $policy->pointsAfterPurchase(
                currentPoints: (int) $character->LevelUpPoint,
                currentResets: (int) $character->{$resetColumn},
                resetCount: $resetCount,
                grandResets: (int) $character->{$this->grandResetColumn()},
            );

            if ($resultingPoints > self::MAXIMUM_LEVEL_UP_POINTS) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::PointLimitExceeded);
            }

            $before = $this->progressionSnapshot($character);
            $updates = [
                'cLevel' => 1,
                'Experience' => 0,
                'LevelUpPoint' => $resultingPoints,
                $resetColumn => $resultingResets,
                ...$this->homeTownUpdates((int) $character->Class),
            ];
            $afterStats = $this->statsFromRow($character);

            if ($policy->clearStats) {
                try {
                    $afterStats = $this->versionProfile
                        ->baseStatsForClass((int) $character->Class)
                        ->toArray();
                } catch (InvalidArgumentException) {
                    throw new CharacterServiceRejected(CharacterServiceBlockReason::InvalidClass);
                }

                foreach ($this->versionProfile->statsForClass((int) $character->Class) as $statDefinition) {
                    $updates[$statDefinition->databaseColumn] = $afterStats[$statDefinition->key];
                }
            }

            $updatedRows = $connection->table('Character')
                ->where('AccountID', $accountId)
                ->where('Name', $characterName)
                ->update($updates);

            if ($updatedRows !== 1) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::OperationInProgress, 409);
            }

            return new CharacterServiceResult(
                before: $before,
                after: [
                    'level' => 1,
                    'resets' => $resultingResets,
                    'points' => $resultingPoints,
                    'zen' => (int) $character->Money,
                    ...$afterStats,
                ],
            );
        }, 3);
    }

    /**
     * Adds purchased unallocated points after rechecking ownership and offline state.
     */
    public function purchaseLevelUpPoints(
        string $accountId,
        string $characterName,
        int $pointCount,
    ): CharacterServiceResult {
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $accountId,
            $characterName,
            $pointCount,
        ): CharacterServiceResult {
            $this->ensureAccountIsOffline($connection, $accountId);
            $character = $this->lockedProgressionCharacter($connection, $accountId, $characterName);

            if (! $character instanceof stdClass) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::CharacterNotFound, 404);
            }

            if ($pointCount < 1) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::InvalidQuantity);
            }

            $resultingPoints = (int) $character->LevelUpPoint + $pointCount;

            if ($resultingPoints > self::MAXIMUM_LEVEL_UP_POINTS) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::PointLimitExceeded);
            }

            $before = $this->progressionSnapshot($character);
            $updatedRows = $connection->table('Character')
                ->where('AccountID', $accountId)
                ->where('Name', $characterName)
                ->update(['LevelUpPoint' => $resultingPoints]);

            if ($updatedRows !== 1) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::OperationInProgress, 409);
            }

            return new CharacterServiceResult(
                before: $before,
                after: [
                    ...$before,
                    'points' => $resultingPoints,
                ],
            );
        }, 3);
    }

    /**
     * Locks and returns one ownership-scoped character identity with any further columns the caller checks.
     *
     * @param  list<string>  $additionalColumns
     */
    private function lockedCharacter(
        ConnectionInterface $connection,
        string $accountId,
        string $characterName,
        array $additionalColumns = [],
    ): ?stdClass {
        $character = $connection->table('Character')
            ->where('AccountID', $accountId)
            ->where('Name', $characterName)
            ->lockForUpdate()
            ->first(['Name', 'Class', ...$additionalColumns]);

        return $character instanceof stdClass ? $character : null;
    }

    /**
     * Locks and returns the complete profile-aware progression snapshot.
     */
    private function lockedProgressionCharacter(
        ConnectionInterface $connection,
        string $accountId,
        string $characterName,
    ): ?stdClass {
        $columns = [
            'Name',
            'Class',
            'cLevel',
            'LevelUpPoint',
            'Money',
            $this->resetColumn(),
            $this->grandResetColumn(),
        ];

        foreach ($this->versionProfile->stats() as $statDefinition) {
            $columns[] = $statDefinition->databaseColumn;
        }

        $character = $connection->table('Character')
            ->where('AccountID', $accountId)
            ->where('Name', $characterName)
            ->lockForUpdate()
            ->first(array_values(array_unique($columns)));

        return $character instanceof stdClass ? $character : null;
    }

    /**
     * Converts a locked character row to the normalized progression audit shape.
     *
     * @return array<string, int>
     */
    private function progressionSnapshot(stdClass $character): array
    {
        return [
            'level' => (int) $character->cLevel,
            'resets' => (int) $character->{$this->resetColumn()},
            'points' => (int) $character->LevelUpPoint,
            'zen' => (int) $character->Money,
            ...$this->statsFromRow($character),
        ];
    }

    /**
     * Reads every stat supported by the character's current class.
     *
     * @return array<string, int>
     */
    private function statsFromRow(stdClass $character): array
    {
        $stats = [];

        try {
            $statDefinitions = $this->versionProfile->statsForClass((int) $character->Class);
        } catch (InvalidArgumentException) {
            throw new CharacterServiceRejected(CharacterServiceBlockReason::InvalidClass);
        }

        foreach ($statDefinitions as $statDefinition) {
            $databaseColumn = $statDefinition->databaseColumn;
            $stats[$statDefinition->key] = (int) $character->{$databaseColumn};
        }

        return $stats;
    }

    /**
     * Rejects all character writes while the owning account is connected.
     */
    private function ensureAccountIsOffline(ConnectionInterface $connection, string $accountId): void
    {
        $connectionQuery = $connection->table('MEMB_STAT')
            ->where('memb___id', $accountId);

        if ($this->canLockConnectionState($connection)) {
            $connectionQuery->lockForUpdate();
        }

        $connectStatus = $connectionQuery->value('ConnectStat');

        if (GameAccountWriteStatus::blocksWrites($connectStatus)) {
            throw new CharacterServiceRejected(CharacterServiceBlockReason::CharacterOnline);
        }
    }

    /**
     * Builds the stable rename audit snapshots.
     */
    private function renameResult(string $currentName, string $newName, int $classCode): CharacterServiceResult
    {
        return new CharacterServiceResult(
            before: ['name' => $currentName, 'class_code' => $classCode],
            after: ['name' => $newName, 'class_code' => $classCode],
        );
    }

    /**
     * Reports whether the game role may lock the account's connection row during a character write.
     */
    protected function canLockConnectionState(ConnectionInterface $connection): bool
    {
        return true;
    }

    /**
     * Matches characters that already use the requested name under the active schema's uniqueness rule.
     */
    protected function whereRequestedName(
        ConnectionInterface $connection,
        Builder $query,
        string $newName,
    ): void {
        $query->where('Name', $newName);
    }

    /**
     * Rejects an inventory with an item in the equipment places 0 to 11.
     *
     * A missing or shorter inventory has no equipment section and therefore passes.
     *
     * @throws CharacterServiceRejected When an item is equipped.
     */
    private function ensureNothingIsEquipped(mixed $storedInventory): void
    {
        $inventory = $this->inventoryBytes($storedInventory);
        $slotBytes = $this->itemSlotBytes();

        if (strlen($inventory) < self::EQUIPMENT_SLOTS * $slotBytes) {
            return;
        }

        for ($slot = 0; $slot < self::EQUIPMENT_SLOTS; $slot++) {
            $slotBinary = substr($inventory, $slot * $slotBytes, $slotBytes);

            if (! $this->itemSlotIsEmpty($slotBinary)) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::EquippedItems);
            }
        }
    }

    /**
     * Reads inventory bytes from a string or from the stream some database drivers return.
     */
    private function inventoryBytes(mixed $storedInventory): string
    {
        $inventory = is_resource($storedInventory)
            ? stream_get_contents($storedInventory)
            : ($storedInventory ?? '');

        if (! is_string($inventory)) {
            throw new UnexpectedValueException('The game database returned an unsupported inventory value.');
        }

        return $inventory;
    }

    /**
     * Returns the size of one stored item; 97d+99i and 1.0M share the ten-byte format.
     */
    protected function itemSlotBytes(): int
    {
        return ItemCodec97d99i::SLOT_BYTES;
    }

    /**
     * Recognizes an empty place as the game does: item index 255 together with the high bit of byte 7.
     */
    protected function itemSlotIsEmpty(string $slotBinary): bool
    {
        $itemIndex = ord($slotBinary[0]);
        $itemFlags = ord($slotBinary[7]);

        return $itemIndex === self::EMPTY_ITEM_INDEX
            && ($itemFlags & self::EMPTY_ITEM_FLAG) !== 0;
    }

    /**
     * Updates verified profile-specific name references before the character key changes.
     */
    protected function updateProfileNameReferences(
        ConnectionInterface $connection,
        string $currentName,
        string $newName,
    ): void {}

    /**
     * Returns character slots referenced by rename operations in the active schema.
     *
     * @return list<string>
     */
    protected function accountCharacterSlots(): array
    {
        return ['GameID1', 'GameID2', 'GameID3', 'GameID4', 'GameID5', 'GameIDC'];
    }

    /**
     * Returns the native reset counter used by purchased reset packages.
     */
    protected function resetColumn(): string
    {
        return 'Resets';
    }

    /**
     * Returns the legacy column holding the character's grand-reset counter.
     */
    protected function grandResetColumn(): string
    {
        return 'GrandResets';
    }

    /**
     * Returns the map columns that move a reset character to its home town.
     *
     * Versions with a verified home town cell override this; the default keeps
     * the character's current position.
     *
     * @return array<string, int>
     */
    protected function homeTownUpdates(int $classCode): array
    {
        return [];
    }
}
