<?php

namespace App\Game\Repositories;

use App\Database\GameTextQuery;
use App\Game\GameAccountConnectionState;
use App\Game\GameAccountWriteStatus;
use App\Game\Versions\InterwebSeason6\ItemBoxInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemCatalogInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemCodecInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemGridInterwebSeason6;
use App\Market\Exceptions\MarketListingRejected;
use App\Market\MarketListingBlockReason;
use Illuminate\Database\Connection;
use stdClass;

/**
 * Holds the checks and changes shared by vault and inventory moves on the Interweb Season 6 server.
 *
 * Every method that takes a connection expects an open transaction. The rows are always locked in one order:
 * MEMB_STAT, AccountCharacter, Character, Warehouse.
 */
final readonly class InterwebSeason6ItemBlobStore
{
    /**
     * Creates the store with the server's item format, item list and slot rules.
     */
    public function __construct(
        private ItemCodecInterwebSeason6 $codec,
        private ItemCatalogInterwebSeason6 $catalog,
        private ItemGridInterwebSeason6 $grid,
    ) {}

    /**
     * Locks the account's connection row and refuses anything but a known offline state.
     *
     * @throws MarketListingRejected When the account is online, unknown or has no connection row.
     */
    public function assertOffline(Connection $connection, string $accountId): void
    {
        $connectStatus = GameAccountConnectionState::lockedConnectStatus($connection, $accountId);

        if (GameAccountWriteStatus::blocksWrites($connectStatus)) {
            throw new MarketListingRejected(MarketListingBlockReason::CharacterOnline);
        }
    }

    /**
     * Returns the stored bytes at their full size; what is missing at the end is empty, as on the server.
     *
     * @throws MarketListingRejected When the stored bytes are longer than the storage or cut inside an item.
     */
    public function completeBlob(mixed $storedBytes, int $slotCount): string
    {
        $storage = GameTextQuery::bytes($storedBytes) ?? '';
        $expectedBytes = $slotCount * ItemCodecInterwebSeason6::SLOT_BYTES;

        if (strlen($storage) > $expectedBytes || strlen($storage) % ItemCodecInterwebSeason6::SLOT_BYTES !== 0) {
            throw new MarketListingRejected(MarketListingBlockReason::InvalidItemBytes);
        }

        return str_pad($storage, $expectedBytes, "\xFF");
    }

    /**
     * Takes one exact item out of the storage, or returns null when it has already left the game.
     *
     * @param  list<ItemBoxInterwebSeason6>  $boxes
     *
     * @throws MarketListingRejected When the slot, the item or its rules do not allow the move.
     */
    public function withoutItem(
        Connection $connection,
        string $storage,
        array $boxes,
        int $slot,
        string $expectedBinary,
    ): ?string {
        $this->assertItemSize($expectedBinary);

        if (! $this->grid->hasSlot($boxes, $slot)) {
            throw new MarketListingRejected(MarketListingBlockReason::ItemNotFound);
        }

        $currentBinary = $this->itemAt($storage, $slot);

        if ($this->codec->isEmptyItem($currentBinary)) {
            // Moved in the game meanwhile: taking it for "already extracted" would make a second copy.
            if ($this->accountsHoldingCopy($connection, $expectedBinary) !== []) {
                throw new MarketListingRejected(MarketListingBlockReason::ItemChanged);
            }

            return null;
        }

        if (! hash_equals($expectedBinary, $currentBinary)) {
            throw new MarketListingRejected(MarketListingBlockReason::ItemChanged);
        }

        $item = $this->codec->decode($currentBinary, 1)[0];

        if ($item->transferable !== true) {
            throw new MarketListingRejected(MarketListingBlockReason::UnsupportedItem);
        }

        return $this->withItemAt($storage, $slot, $this->emptyItem());
    }

    /**
     * Puts the item in the first free place, or returns null when the account already has it.
     *
     * The size comes from the server's own item list, never from the caller.
     *
     * @param  list<ItemBoxInterwebSeason6>  $boxes
     *
     * @throws MarketListingRejected When the item is not acceptable, exists elsewhere or has no free place.
     */
    public function withDepositedItem(
        Connection $connection,
        string $accountId,
        string $storage,
        array $boxes,
        string $itemBinary,
    ): ?string {
        $holders = $this->accountsHoldingCopy($connection, $itemBinary);

        if (in_array($accountId, $holders, true)) {
            return null;
        }

        if ($holders !== []) {
            throw new MarketListingRejected(MarketListingBlockReason::ItemChanged);
        }

        $kind = $this->codec->kind($itemBinary);
        $definition = $this->catalog->definitionFor($kind >> 9, $kind & 0x1FF);

        if ($definition === null) {
            throw new MarketListingRejected(MarketListingBlockReason::UnsupportedItem);
        }

        $freeSlot = $this->grid->firstFreeSlot($storage, $boxes, $definition->width, $definition->height);

        if ($freeSlot === null) {
            throw new MarketListingRejected(MarketListingBlockReason::StorageFull);
        }

        return $this->withItemAt($storage, $freeSlot, $itemBinary);
    }

    /**
     * Refuses bytes that may never be put in the game, before anything is read or locked.
     *
     * @throws MarketListingRejected When the bytes are no complete item, or an item with an end date.
     */
    public function assertDepositable(string $itemBinary): void
    {
        $this->assertItemSize($itemBinary);

        if ($this->codec->isEmptyItem($itemBinary) || ! $this->hasSerial($itemBinary)) {
            throw new MarketListingRejected(MarketListingBlockReason::InvalidItemBytes);
        }

        if ($this->codec->hasEndDate($itemBinary)) {
            throw new MarketListingRejected(MarketListingBlockReason::UnsupportedItem);
        }
    }

    /**
     * Writes the complete storage into one bytea column of one row.
     *
     * @param  array<string, string>  $rowKey  Column names and values that identify the row.
     *
     * @throws MarketListingRejected When the size changed or not exactly one row was written.
     */
    public function write(
        Connection $connection,
        string $table,
        string $column,
        array $rowKey,
        string $storage,
        int $slotCount,
    ): void {
        if (strlen($storage) !== $slotCount * ItemCodecInterwebSeason6::SLOT_BYTES) {
            throw new MarketListingRejected(MarketListingBlockReason::InvalidItemBytes);
        }

        $grammar = $connection->getQueryGrammar();
        $conditions = array_map(
            static fn (string $keyColumn): string => $grammar->wrap($keyColumn).' = ?',
            array_keys($rowKey),
        );
        $updatedRows = $connection->update(
            'UPDATE '.$grammar->wrapTable($table).' SET '.$grammar->wrap($column)." = decode(?, 'hex') WHERE "
            .implode(' AND ', $conditions),
            [bin2hex($storage), ...array_values($rowKey)],
        );

        if ($updatedRows !== 1) {
            throw new MarketListingRejected(MarketListingBlockReason::ItemChanged);
        }
    }

    /**
     * Returns the accounts that have an item with this serial and kind in any bag or vault.
     *
     * What lies on the ground, in a trade or in a mix window is in the server's private schema and cannot be seen.
     *
     * @return list<string>
     */
    private function accountsHoldingCopy(Connection $connection, string $itemBinary): array
    {
        if (! $this->hasSerial($itemBinary)) {
            throw new MarketListingRejected(MarketListingBlockReason::UnsupportedItem);
        }

        $serialHex = bin2hex($this->codec->serialBytes($itemBinary));
        $rows = $connection->select(
            'SELECT "AccountID" AS account_id, "Inventory" AS items FROM "Character" '
            ."WHERE position(decode(?, 'hex') in \"Inventory\") > 0 "
            .'UNION ALL SELECT "AccountID", "Items" FROM "Warehouse" '
            ."WHERE position(decode(?, 'hex') in \"Items\") > 0 "
            .'UNION ALL SELECT "AccountID", "Items" FROM "ExtWarehouse" '
            ."WHERE position(decode(?, 'hex') in \"Items\") > 0",
            [$serialHex, $serialHex, $serialHex],
        );
        $holders = [];

        foreach ($rows as $row) {
            if ($this->rowHoldsCopy($row, $itemBinary)) {
                $holders[] = (string) $row->account_id;
            }
        }

        return array_values(array_unique($holders));
    }

    /**
     * Confirms the serial belongs to an item of the same kind and is not a chance match across two items.
     */
    private function rowHoldsCopy(stdClass $row, string $itemBinary): bool
    {
        $storage = GameTextQuery::bytes($row->items) ?? '';

        foreach (str_split($storage, ItemCodecInterwebSeason6::SLOT_BYTES) as $storedItem) {
            if (strlen($storedItem) !== ItemCodecInterwebSeason6::SLOT_BYTES || $this->codec->isEmptyItem($storedItem)) {
                continue;
            }

            $hasSameSerial = $this->codec->serialBytes($storedItem) === $this->codec->serialBytes($itemBinary);

            if ($hasSameSerial && $this->codec->kind($storedItem) === $this->codec->kind($itemBinary)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Refuses bytes that do not fill exactly one slot.
     */
    private function assertItemSize(string $itemBinary): void
    {
        if (strlen($itemBinary) !== ItemCodecInterwebSeason6::SLOT_BYTES) {
            throw new MarketListingRejected(MarketListingBlockReason::InvalidItemBytes);
        }
    }

    /**
     * Reports whether the item has a serial that tells it apart from every other one.
     */
    private function hasSerial(string $itemBinary): bool
    {
        return trim($this->codec->serialBytes($itemBinary), "\x00") !== '';
    }

    /**
     * Returns the sixteen bytes of one slot.
     */
    private function itemAt(string $storage, int $slot): string
    {
        return substr($storage, $slot * ItemCodecInterwebSeason6::SLOT_BYTES, ItemCodecInterwebSeason6::SLOT_BYTES);
    }

    /**
     * Returns the storage with one slot replaced and every other byte unchanged.
     */
    private function withItemAt(string $storage, int $slot, string $itemBinary): string
    {
        return substr_replace(
            $storage,
            $itemBinary,
            $slot * ItemCodecInterwebSeason6::SLOT_BYTES,
            ItemCodecInterwebSeason6::SLOT_BYTES,
        );
    }

    /**
     * Returns the bytes of an empty slot.
     */
    private function emptyItem(): string
    {
        return str_repeat("\xFF", ItemCodecInterwebSeason6::SLOT_BYTES);
    }
}
