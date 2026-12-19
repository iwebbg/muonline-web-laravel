<?php

namespace App\Game\Repositories;

use App\Game\Versions\MuEmuSeason6\ItemCodecMuEmuSeason6;

/**
 * Applies paid identity and progression services to the MuEMU Season 6 schema.
 */
final readonly class SqlServerMuEmuSeason6CharacterServiceRepository extends SqlServerCharacterServiceRepository
{
    private const ITEM_GROUP_MASK = 0xF0;

    /**
     * Returns the size of MuEMU's sixteen-byte item.
     */
    protected function itemSlotBytes(): int
    {
        return ItemCodecMuEmuSeason6::SLOT_BYTES;
    }

    /**
     * Also requires the item group in byte 9 to be empty, because MuEMU stores it apart from the index.
     */
    protected function itemSlotIsEmpty(string $slotBinary): bool
    {
        $itemGroup = ord($slotBinary[9]) & self::ITEM_GROUP_MASK;

        return parent::itemSlotIsEmpty($slotBinary)
            && $itemGroup === self::ITEM_GROUP_MASK;
    }

    /**
     * Returns all ten native MuEMU character slots and the active character slot.
     *
     * @return list<string>
     */
    protected function accountCharacterSlots(): array
    {
        return [
            'GameID1',
            'GameID2',
            'GameID3',
            'GameID4',
            'GameID5',
            'GameID6',
            'GameID7',
            'GameID8',
            'GameID9',
            'GameID10',
            'GameIDC',
        ];
    }

    /**
     * Returns MuEMU's native character reset counter.
     */
    protected function resetColumn(): string
    {
        return 'ResetCount';
    }

    /**
     * Returns the MuEMU master-reset counter used in place of grand resets.
     */
    protected function grandResetColumn(): string
    {
        return 'MasterResetCount';
    }
}
