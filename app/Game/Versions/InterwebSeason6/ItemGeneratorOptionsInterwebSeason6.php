<?php

namespace App\Game\Versions\InterwebSeason6;

use App\Game\Versions\MuEmuSeason6\ItemGeneratorOptionsMuEmuSeason6;

/**
 * Narrows MuEMU's advanced options to those the Interweb Season 6 server knows (config/items/sets.json, harmony.json).
 */
final readonly class ItemGeneratorOptionsInterwebSeason6 extends ItemGeneratorOptionsMuEmuSeason6
{
    /** Options 5 and 10 store the first and the second ancient set of an item. */
    private const int FIRST_ANCIENT_SET = 5;

    private const int SECOND_ANCIENT_SET = 10;

    private const int MAXIMUM_HARMONY_LEVEL = 13;

    /** @var array<int, list<int>> Items that belong to a second ancient set only. */
    private const ONLY_SECOND_SET_ITEMS = [
        7 => [14],
        8 => [1, 40],
        9 => [1, 3, 14],
        10 => [15, 26],
        11 => [3, 26, 40],
    ];

    /** @var array<int, list<int>> Items that belong to two ancient sets. */
    private const TWO_SET_ITEMS = [
        0 => [32],
        7 => [1, 2, 3, 5, 6, 10, 40],
        8 => [3, 4, 6, 7, 9, 14, 15, 59],
        9 => [0, 2, 5, 6, 7, 8, 10, 11, 12, 13, 15, 26, 59],
        10 => [11, 40],
        11 => [4, 5, 7, 10, 12, 14],
        13 => [9, 21, 22, 24, 25],
    ];

    /**
     * Returns the choices of one item, offering only ancient sets that exist.
     *
     * @return array{ancientOptions: list<int>, allows380: bool, harmonyType: ?string, harmonyOptions: list<array{value: int, minimumLevel: int}>, maxSockets: int}
     */
    public function metadataFor(int $group, int $index): array
    {
        $metadata = parent::metadataFor($group, $index);

        if ($metadata['ancientOptions'] === []) {
            return $metadata;
        }

        $metadata['ancientOptions'] = match (true) {
            in_array($index, self::TWO_SET_ITEMS[$group] ?? [], true) => [self::FIRST_ANCIENT_SET, self::SECOND_ANCIENT_SET],
            in_array($index, self::ONLY_SECOND_SET_ITEMS[$group] ?? [], true) => [self::SECOND_ANCIENT_SET],
            default => [self::FIRST_ANCIENT_SET],
        };

        return $metadata;
    }

    /**
     * Also rejects Harmony levels the server has no value for.
     *
     * @param  array{ancient_option: int, harmony_option: int, socket_count: int, has_380_option: bool}  $options
     */
    public function optionsAreAllowed(int $group, int $index, array $options): bool
    {
        $harmonyLevel = $options['harmony_option'] & 0x0F;

        return $harmonyLevel <= self::MAXIMUM_HARMONY_LEVEL
            && parent::optionsAreAllowed($group, $index, $options);
    }
}
