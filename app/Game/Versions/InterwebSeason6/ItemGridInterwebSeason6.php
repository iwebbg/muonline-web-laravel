<?php

namespace App\Game\Versions\InterwebSeason6;

/**
 * Finds free places by the server's own rules (services/gameserver/src/items/grid.ts).
 *
 * The bag, each bag extension and each half of the vault are separate boxes. The personal store and extensions the
 * character has not opened are never offered.
 */
final readonly class ItemGridInterwebSeason6
{
    public const int EQUIPMENT_SLOTS = 12;

    public const int STORED_INVENTORY_SLOTS = 236;

    public const int STORED_WAREHOUSE_SLOTS = 240;

    private const int BAG_ROWS = 8;

    private const int EXTENSION_ROWS = 4;

    private const int MAXIMUM_EXTENSIONS = 4;

    private const int WAREHOUSE_HALF_ROWS = 15;

    /**
     * Creates the grid with the server's item format and item sizes.
     */
    public function __construct(
        private ItemCodecInterwebSeason6 $codec,
        private ItemCatalogInterwebSeason6 $catalog,
    ) {}

    /**
     * Returns the bag and the extensions the character has opened.
     *
     * @return list<ItemBoxInterwebSeason6>
     */
    public function inventoryBoxes(int $extensions): array
    {
        $boxes = [new ItemBoxInterwebSeason6(self::EQUIPMENT_SLOTS, self::BAG_ROWS)];
        $openedExtensions = max(0, min(self::MAXIMUM_EXTENSIONS, $extensions));

        for ($extension = 0; $extension < $openedExtensions; $extension++) {
            $previousBox = $boxes[array_key_last($boxes)];
            $boxes[] = new ItemBoxInterwebSeason6(
                $previousBox->firstSlot + $previousBox->slotCount(),
                self::EXTENSION_ROWS,
            );
        }

        return $boxes;
    }

    /**
     * Returns the vault, and its second half once the account has bought it.
     *
     * @return list<ItemBoxInterwebSeason6>
     */
    public function warehouseBoxes(bool $extended): array
    {
        $firstHalf = new ItemBoxInterwebSeason6(0, self::WAREHOUSE_HALF_ROWS);

        if (! $extended) {
            return [$firstHalf];
        }

        return [
            $firstHalf,
            new ItemBoxInterwebSeason6($firstHalf->slotCount(), self::WAREHOUSE_HALF_ROWS),
        ];
    }

    /**
     * Reports whether the player can reach the slot.
     *
     * @param  list<ItemBoxInterwebSeason6>  $boxes
     */
    public function hasSlot(array $boxes, int $slot): bool
    {
        foreach ($boxes as $box) {
            if ($box->contains($slot)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the first slot where the item fits completely inside one box, or null when there is none.
     *
     * @param  list<ItemBoxInterwebSeason6>  $boxes
     */
    public function firstFreeSlot(string $storage, array $boxes, int $width, int $height): ?int
    {
        foreach ($boxes as $box) {
            $occupiedSlots = $this->occupiedSlots($storage, $box);

            for ($slot = $box->firstSlot; $box->contains($slot); $slot++) {
                $coveredSlots = $box->coveredSlots($slot, $width, $height);

                if ($coveredSlots === null) {
                    continue;
                }

                if (array_intersect_key(array_flip($coveredSlots), $occupiedSlots) === []) {
                    return $slot;
                }
            }
        }

        return null;
    }

    /**
     * Returns the taken slots of one box, keyed by slot number.
     *
     * An item of unknown size, or one that already stands across the border, still holds its own slot.
     *
     * @return array<int, true>
     */
    private function occupiedSlots(string $storage, ItemBoxInterwebSeason6 $box): array
    {
        $occupiedSlots = [];

        for ($slot = $box->firstSlot; $box->contains($slot); $slot++) {
            $itemBinary = substr(
                $storage,
                $slot * ItemCodecInterwebSeason6::SLOT_BYTES,
                ItemCodecInterwebSeason6::SLOT_BYTES,
            );

            if ($this->codec->isEmptyItem($itemBinary)) {
                continue;
            }

            $kind = $this->codec->kind($itemBinary);
            $definition = $this->catalog->definitionFor($kind >> 9, $kind & 0x1FF);
            $coveredSlots = $definition === null
                ? null
                : $box->coveredSlots($slot, $definition->width, $definition->height);

            foreach ($coveredSlots ?? [$slot] as $coveredSlot) {
                $occupiedSlots[$coveredSlot] = true;
            }
        }

        return $occupiedSlots;
    }
}
