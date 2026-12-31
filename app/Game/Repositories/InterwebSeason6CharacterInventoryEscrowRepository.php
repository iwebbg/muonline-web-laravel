<?php

namespace App\Game\Repositories;

use App\Game\Contracts\CharacterInventoryEscrowRepository;
use App\Game\Data\ExpectedInventoryItem;
use App\Game\Versions\InterwebSeason6\ItemGridInterwebSeason6;
use App\Market\Exceptions\MarketListingRejected;
use App\Market\MarketEscrowResult;
use App\Market\MarketListingBlockReason;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * Moves exact items between character bags of the Interweb Season 6 server and application custody.
 *
 * Slots given by callers count from the first bag slot, after the twelve worn ones.
 */
final readonly class InterwebSeason6CharacterInventoryEscrowRepository implements CharacterInventoryEscrowRepository
{
    /**
     * Creates the repository with the game database and the server's storage rules.
     */
    public function __construct(
        private DatabaseManager $database,
        private InterwebSeason6ItemBlobStore $blobStore,
        private ItemGridInterwebSeason6 $grid,
    ) {}

    /**
     * Removes the exact expected item from one bag slot of an offline character.
     */
    public function extract(
        string $accountId,
        string $characterName,
        int $slot,
        string $expectedBinary,
    ): MarketEscrowResult {
        return $this->extractMany($accountId, $characterName, [
            new ExpectedInventoryItem(slot: $slot, binary: $expectedBinary),
        ]);
    }

    /**
     * Removes all expected items in one write, or none of them.
     *
     * @param  list<ExpectedInventoryItem>  $expectedItems
     */
    public function extractMany(
        string $accountId,
        string $characterName,
        array $expectedItems,
    ): MarketEscrowResult {
        $this->assertDistinctItems($expectedItems);
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $accountId,
            $characterName,
            $expectedItems,
        ): MarketEscrowResult {
            $this->blobStore->assertOffline($connection, $accountId);
            $character = $this->lockedCharacter($connection, $accountId, $characterName);
            $boxes = $this->grid->inventoryBoxes((int) $character->ExtInventory);
            $inventory = $this->storage($character);
            $alreadyExtracted = 0;

            foreach ($expectedItems as $expectedItem) {
                $updatedInventory = $this->blobStore->withoutItem(
                    connection: $connection,
                    storage: $inventory,
                    boxes: $boxes,
                    slot: ItemGridInterwebSeason6::EQUIPMENT_SLOTS + $expectedItem->slot,
                    expectedBinary: $expectedItem->binary,
                );

                if ($updatedInventory === null) {
                    $alreadyExtracted++;

                    continue;
                }

                $inventory = $updatedInventory;
            }

            if ($alreadyExtracted === count($expectedItems)) {
                return MarketEscrowResult::AlreadyExtracted;
            }

            if ($alreadyExtracted > 0) {
                throw new MarketListingRejected(MarketListingBlockReason::ItemChanged);
            }

            $this->write($connection, $accountId, $characterName, $inventory);

            return MarketEscrowResult::Extracted;
        }, attempts: 3);
    }

    /**
     * Puts the item in the first free place of the bag or an opened extension.
     */
    public function deposit(
        string $accountId,
        string $characterName,
        string $itemBinary,
        int $width,
        int $height,
    ): MarketEscrowResult {
        $this->blobStore->assertDepositable($itemBinary);
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $accountId,
            $characterName,
            $itemBinary,
        ): MarketEscrowResult {
            $this->blobStore->assertOffline($connection, $accountId);
            $character = $this->lockedCharacter($connection, $accountId, $characterName);
            $updatedInventory = $this->blobStore->withDepositedItem(
                connection: $connection,
                accountId: $accountId,
                storage: $this->storage($character),
                boxes: $this->grid->inventoryBoxes((int) $character->ExtInventory),
                itemBinary: $itemBinary,
            );

            if ($updatedInventory === null) {
                return MarketEscrowResult::AlreadyDeposited;
            }

            $this->write($connection, $accountId, $characterName, $updatedInventory);

            return MarketEscrowResult::Deposited;
        }, attempts: 3);
    }

    /**
     * Refuses an empty batch and one that names the same slot twice.
     *
     * @param  list<ExpectedInventoryItem>  $expectedItems
     */
    private function assertDistinctItems(array $expectedItems): void
    {
        $slots = array_map(
            static fn (ExpectedInventoryItem $expectedItem): int => $expectedItem->slot,
            $expectedItems,
        );

        if ($slots === [] || min($slots) < 0 || count(array_unique($slots)) !== count($slots)) {
            throw new MarketListingRejected(MarketListingBlockReason::ItemNotFound);
        }
    }

    /**
     * Locks one owned character.
     */
    private function lockedCharacter(Connection $connection, string $accountId, string $characterName): stdClass
    {
        $character = $connection
            ->table('Character')
            ->where('AccountID', $accountId)
            ->where('Name', $characterName)
            ->lockForUpdate()
            ->first(['Inventory', 'ExtInventory']);

        if (! $character instanceof stdClass) {
            throw new MarketListingRejected(MarketListingBlockReason::CharacterNotFound);
        }

        return $character;
    }

    /**
     * Returns the 236 slots of the locked character.
     */
    private function storage(stdClass $character): string
    {
        return $this->blobStore->completeBlob(
            $character->Inventory,
            ItemGridInterwebSeason6::STORED_INVENTORY_SLOTS,
        );
    }

    /**
     * Writes the inventory back.
     */
    private function write(
        Connection $connection,
        string $accountId,
        string $characterName,
        string $inventory,
    ): void {
        $this->blobStore->write(
            connection: $connection,
            table: 'Character',
            column: 'Inventory',
            rowKey: ['AccountID' => $accountId, 'Name' => $characterName],
            storage: $inventory,
            slotCount: ItemGridInterwebSeason6::STORED_INVENTORY_SLOTS,
        );
    }
}
