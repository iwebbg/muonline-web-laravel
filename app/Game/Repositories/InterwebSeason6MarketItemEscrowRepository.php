<?php

namespace App\Game\Repositories;

use App\Game\Contracts\MarketItemEscrowRepository;
use App\Game\Versions\InterwebSeason6\ItemGridInterwebSeason6;
use App\Market\Exceptions\MarketListingRejected;
use App\Market\MarketEscrowResult;
use App\Market\MarketListingBlockReason;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * Moves exact items between the open vault of the Interweb Season 6 server and application escrow.
 *
 * The open vault is always the row in "Warehouse". On this server AccountCharacter.ExtWarehouse says that the second
 * half of the vault is bought, not which vault is open. Closed vaults in "ExtWarehouse" belong to the server, which
 * swaps them when the player types /vault, so they are never written here.
 */
final readonly class InterwebSeason6MarketItemEscrowRepository implements MarketItemEscrowRepository
{
    private const int OPEN_VAULT = 0;

    /**
     * Creates the repository with the game database and the server's storage rules.
     */
    public function __construct(
        private DatabaseManager $database,
        private InterwebSeason6ItemBlobStore $blobStore,
        private ItemGridInterwebSeason6 $grid,
    ) {}

    /**
     * Removes the exact expected item from the open vault of an offline account.
     */
    public function extract(
        string $accountId,
        int $vault,
        int $slot,
        string $expectedBinary,
    ): MarketEscrowResult {
        if ($vault !== self::OPEN_VAULT) {
            throw new MarketListingRejected(MarketListingBlockReason::UnsupportedItem);
        }

        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $accountId,
            $slot,
            $expectedBinary,
        ): MarketEscrowResult {
            $this->blobStore->assertOffline($connection, $accountId);
            $boxes = $this->grid->warehouseBoxes($this->lockedExtension($connection, $accountId));
            $updatedStorage = $this->blobStore->withoutItem(
                connection: $connection,
                storage: $this->lockedStorage($connection, $accountId),
                boxes: $boxes,
                slot: $slot,
                expectedBinary: $expectedBinary,
            );

            if ($updatedStorage === null) {
                return MarketEscrowResult::AlreadyExtracted;
            }

            $this->write($connection, $accountId, $updatedStorage);

            return MarketEscrowResult::Extracted;
        }, attempts: 3);
    }

    /**
     * Puts the item in the first free place of the open vault; the server's item list decides its size.
     */
    public function deposit(
        string $accountId,
        string $itemBinary,
        int $width,
        int $height,
    ): MarketEscrowResult {
        $this->blobStore->assertDepositable($itemBinary);
        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $accountId,
            $itemBinary,
        ): MarketEscrowResult {
            $this->blobStore->assertOffline($connection, $accountId);
            $boxes = $this->grid->warehouseBoxes($this->lockedExtension($connection, $accountId));
            $updatedStorage = $this->blobStore->withDepositedItem(
                connection: $connection,
                accountId: $accountId,
                storage: $this->lockedStorage($connection, $accountId),
                boxes: $boxes,
                itemBinary: $itemBinary,
            );

            if ($updatedStorage === null) {
                return MarketEscrowResult::AlreadyDeposited;
            }

            $this->write($connection, $accountId, $updatedStorage);

            return MarketEscrowResult::Deposited;
        }, attempts: 3);
    }

    /**
     * Locks the account's character list and reports whether the second half of the vault is bought.
     */
    private function lockedExtension(Connection $connection, string $accountId): bool
    {
        $extension = $connection
            ->table('AccountCharacter')
            ->where('Id', $accountId)
            ->lockForUpdate()
            ->value('ExtWarehouse');

        return (int) $extension > 0;
    }

    /**
     * Locks the open vault and returns its 240 slots.
     *
     * @throws MarketListingRejected When the account has never opened a vault.
     */
    private function lockedStorage(Connection $connection, string $accountId): string
    {
        $warehouse = $connection
            ->table('Warehouse')
            ->where('AccountID', $accountId)
            ->lockForUpdate()
            ->first(['Items']);

        if (! $warehouse instanceof stdClass) {
            throw new MarketListingRejected(MarketListingBlockReason::WarehouseNotFound);
        }

        return $this->blobStore->completeBlob($warehouse->Items, ItemGridInterwebSeason6::STORED_WAREHOUSE_SLOTS);
    }

    /**
     * Writes the open vault back.
     */
    private function write(Connection $connection, string $accountId, string $storage): void
    {
        $this->blobStore->write(
            connection: $connection,
            table: 'Warehouse',
            column: 'Items',
            rowKey: ['AccountID' => $accountId],
            storage: $storage,
            slotCount: ItemGridInterwebSeason6::STORED_WAREHOUSE_SLOTS,
        );
    }
}
