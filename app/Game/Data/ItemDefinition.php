<?php

namespace App\Game\Data;

/**
 * Describes one version-specific item shared by storage, market and shop features.
 */
final readonly class ItemDefinition
{
    /**
     * Creates immutable presentation metadata for one item group and index.
     *
     * @param  array{constructionSupported?: bool, skill: bool, luck: bool, additional: bool, excellentMask: int, additionalLabel: string|null, additionalValue: int, excellent: list<array{bit: int, label: string}>, additionalVariants?: list<array{mask: int, name: string, label: string, value: int}>, ancientOptions?: list<int>, ancientOptionLabels?: array<int, string>, allows380?: bool, harmonyType?: ?string, harmonyOptions?: list<array{value: int, minimumLevel: int, label: string, values: list<int>}>, maxSockets?: int, harmonyMinimumItemLevel?: int, harmonyLevelFollowsItem?: bool}|null  $nativeOptions
     * @param  bool  $tradable  The game lets players trade it with each other.
     * @param  bool  $storable  The game lets players put it in the vault.
     */
    public function __construct(
        public int $group,
        public int $index,
        public string $name,
        public int $width,
        public int $height,
        public ?string $image,
        public int $excellentType,
        public int $optionType,
        public ?array $nativeOptions = null,
        public bool $tradable = true,
        public bool $storable = true,
    ) {}

    /**
     * Returns the stable group:index identifier used by every item feature.
     */
    public function code(): string
    {
        return $this->group.':'.$this->index;
    }
}
