<?php

namespace App\Game\Versions\InterwebSeason6;

use App\Game\Data\ItemSlot;
use App\Game\Versions\MuEmuSeason6\ItemCodecMuEmuSeason6;

/**
 * Decodes the Interweb Season 6 server's items as its own code does (services/gameserver/src/items/item.ts).
 *
 * The sixteen bytes are MuEMU's. This server also uses bit 80 of byte 7 for item numbers above 255 and two bits of
 * byte 9 for items with an end date, and it says which items may be stored or traded.
 */
final readonly class ItemCodecInterwebSeason6 extends ItemCodecMuEmuSeason6
{
    private const int NUMBER_HIGH_BIT = 0x80;

    private const int EMPTY_GROUP = 0xF0;

    private const int ANCIENT_BITS = 0x0F;

    private const int END_DATE_BITS = 0x06;

    private const int NO_VALUE = 0xFF;

    private const int SERIAL_OFFSET = 3;

    private const int SERIAL_BYTES = 4;

    private const int TALISMAN_OF_MOBILITY_GROUP = 13;

    private const int TALISMAN_OF_MOBILITY_INDEX = 70;

    /**
     * Creates the codec with the server's item list, which holds the storage and trade rules.
     */
    public function __construct(private ItemCatalogInterwebSeason6 $catalog) {}

    /**
     * Reports whether sixteen bytes hold no item, by the server's own test.
     */
    public function isEmptyItem(string $itemBinary): bool
    {
        return ord($itemBinary[0]) === self::NO_VALUE
            && ord($itemBinary[7]) >= self::NUMBER_HIGH_BIT
            && ord($itemBinary[9]) >= self::EMPTY_GROUP;
    }

    /**
     * Reports whether the item ends at a date, or has already ended.
     */
    public function hasEndDate(string $itemBinary): bool
    {
        return (ord($itemBinary[9]) & self::END_DATE_BITS) !== 0;
    }

    /**
     * Returns the four serial bytes.
     */
    public function serialBytes(string $itemBinary): string
    {
        return substr($itemBinary, self::SERIAL_OFFSET, self::SERIAL_BYTES);
    }

    /**
     * Returns group and number as one value: what the item is, whatever happens to its level and options.
     */
    public function kind(string $itemBinary): int
    {
        $group = ord($itemBinary[9]) >> 4;
        $numberHighBit = (ord($itemBinary[7]) & self::NUMBER_HIGH_BIT) << 1;

        return ($group << 9) | $numberHighBit | ord($itemBinary[0]);
    }

    /**
     * Decodes one item and adds whether the website may move or sell it.
     */
    protected function decodeSlot(string $binary, int $slot): ItemSlot
    {
        if ($this->isEmptyItem($binary)) {
            return new ItemSlot(
                slot: $slot,
                binary: $binary,
                group: null,
                index: null,
                level: null,
                durability: null,
                optionLevel: null,
                hasSkill: false,
                hasLuck: false,
                excellentMask: 0,
                ancientOption: 0,
                serial: null,
            );
        }

        $item = parent::decodeSlot($binary, $slot);
        $kind = $this->kind($binary);
        $group = $kind >> 9;
        $index = $kind & 0x1FF;
        $hasSockets = array_filter(
            $item->socketOptions,
            static fn (int $socketOption): bool => $socketOption !== self::NO_VALUE,
        ) !== [];
        $harmonyOption = $hasSockets || ord($binary[10]) === self::NO_VALUE ? 0 : ord($binary[10]);
        $definition = $this->catalog->definitionFor($group, $index);

        return new ItemSlot(
            slot: $slot,
            binary: $binary,
            group: $group,
            index: $index,
            level: $item->level,
            durability: $item->durability,
            optionLevel: $item->optionLevel,
            hasSkill: $item->hasSkill,
            hasLuck: $item->hasLuck,
            excellentMask: $item->excellentMask,
            ancientOption: $item->ancientOption & self::ANCIENT_BITS,
            serial: $item->serial,
            harmonyOption: $harmonyOption,
            socketBonus: $hasSockets ? $item->socketBonus : null,
            socketOptions: $hasSockets ? $item->socketOptions : [],
            has380Option: $item->has380Option,
            transferable: $definition?->storable === true && $this->canLeaveTheGame($binary, $group, $index),
            tradable: $definition?->tradable === true && $harmonyOption === 0,
        );
    }

    /**
     * Reports whether the item itself allows a move out of the game.
     *
     * An item with an end date would keep running, or lose its date. One without a serial cannot be told apart from
     * its copy. A used Talisman of Mobility holds a place that belongs to one character.
     */
    private function canLeaveTheGame(string $itemBinary, int $group, int $index): bool
    {
        $holdsPlace = $group === self::TALISMAN_OF_MOBILITY_GROUP
            && $index === self::TALISMAN_OF_MOBILITY_INDEX
            && ord($itemBinary[2]) === 1;

        return ! $holdsPlace
            && ! $this->hasEndDate($itemBinary)
            && $this->serialBytes($itemBinary) !== str_repeat("\x00", self::SERIAL_BYTES);
    }
}
