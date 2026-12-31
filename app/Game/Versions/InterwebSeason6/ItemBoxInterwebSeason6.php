<?php

namespace App\Game\Versions\InterwebSeason6;

/**
 * Describes one window of item slots; an item always lies inside one box completely.
 */
final readonly class ItemBoxInterwebSeason6
{
    public const int WIDTH = 8;

    /**
     * Creates one box from its first slot and its number of rows of eight.
     */
    public function __construct(
        public int $firstSlot,
        public int $rows,
    ) {}

    /**
     * Returns how many slots the box has.
     */
    public function slotCount(): int
    {
        return $this->rows * self::WIDTH;
    }

    /**
     * Reports whether the slot belongs to this box.
     */
    public function contains(int $slot): bool
    {
        return $slot >= $this->firstSlot && $slot < $this->firstSlot + $this->slotCount();
    }

    /**
     * Returns every slot an item covers from its top left corner, or null when it would leave the box.
     *
     * @return list<int>|null
     */
    public function coveredSlots(int $slot, int $width, int $height): ?array
    {
        $position = $slot - $this->firstSlot;
        $column = $position % self::WIDTH;
        $row = intdiv($position, self::WIDTH);

        if ($column + $width > self::WIDTH || $row + $height > $this->rows) {
            return null;
        }

        $coveredSlots = [];

        for ($itemRow = 0; $itemRow < $height; $itemRow++) {
            for ($itemColumn = 0; $itemColumn < $width; $itemColumn++) {
                $coveredSlots[] = $slot + ($itemRow * self::WIDTH) + $itemColumn;
            }
        }

        return $coveredSlots;
    }
}
