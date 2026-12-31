<?php

namespace App\Game\Data;

use InvalidArgumentException;

/**
 * Represents one decoded version-owned item slot while retaining its original bytes.
 */
final readonly class ItemSlot
{
    /**
     * Creates an immutable item slot decoded by one version-owned codec.
     *
     * @param  bool  $identityVerified  False only for an occupied native record whose identity header is unknown.
     * @param  bool|null  $transferable  Native custody eligibility; null preserves legacy operation behavior.
     * @param  bool|null  $tradable  Whether the game lets another account have it; null when the version does not say.
     * @param  list<int>  $socketOptions
     * @param  array{title: string, details: list<array{label: string, value: string}>}|null  $nativePresentation
     */
    public function __construct(
        public int $slot,
        private string $binary,
        public ?int $group,
        public ?int $index,
        public ?int $level,
        public ?int $durability,
        public ?int $optionLevel,
        public bool $hasSkill,
        public bool $hasLuck,
        public int $excellentMask,
        public int $ancientOption,
        public ?string $serial,
        public ?string $name = null,
        public int $width = 1,
        public int $height = 1,
        public ?string $image = null,
        public int $excellentType = 0,
        public int $optionType = 0,
        public int $harmonyOption = 0,
        public ?int $socketBonus = null,
        public array $socketOptions = [],
        public bool $has380Option = false,
        public ?array $nativePresentation = null,
        public bool $identityVerified = true,
        public ?bool $transferable = null,
        public ?bool $tradable = null,
    ) {
        if (! in_array(strlen($this->binary), [10, 16, 25], true)) {
            throw new InvalidArgumentException('An item slot must contain exactly 10, 16 or 25 bytes.');
        }
    }

    /**
     * Returns whether the slot contains no item.
     *
     * An unverified native identity still occupies its stored position.
     */
    public function isEmpty(): bool
    {
        if (! $this->identityVerified) {
            return false;
        }

        return $this->group === null || $this->index === null;
    }

    /**
     * Returns the untouched bytes required for lossless re-encoding.
     */
    public function binary(): string
    {
        return $this->binary;
    }

    /**
     * Returns the same decoded item addressed by a different UI slot number.
     */
    public function withSlot(int $slot): self
    {
        return new self(
            slot: $slot,
            binary: $this->binary,
            group: $this->group,
            index: $this->index,
            level: $this->level,
            durability: $this->durability,
            optionLevel: $this->optionLevel,
            hasSkill: $this->hasSkill,
            hasLuck: $this->hasLuck,
            excellentMask: $this->excellentMask,
            ancientOption: $this->ancientOption,
            serial: $this->serial,
            name: $this->name,
            width: $this->width,
            height: $this->height,
            image: $this->image,
            excellentType: $this->excellentType,
            optionType: $this->optionType,
            harmonyOption: $this->harmonyOption,
            socketBonus: $this->socketBonus,
            socketOptions: $this->socketOptions,
            has380Option: $this->has380Option,
            nativePresentation: $this->nativePresentation,
            identityVerified: $this->identityVerified,
            transferable: $this->transferable,
            tradable: $this->tradable,
        );
    }

    /**
     * Returns the decoded item enriched with shared version catalog metadata.
     */
    public function withDefinition(ItemDefinition $definition): self
    {
        return new self(
            slot: $this->slot,
            binary: $this->binary,
            group: $this->group,
            index: $this->index,
            level: $this->level,
            durability: $this->durability,
            optionLevel: $this->optionLevel,
            hasSkill: $this->hasSkill,
            hasLuck: $this->hasLuck,
            excellentMask: $this->excellentMask,
            ancientOption: $this->ancientOption,
            serial: $this->serial,
            name: $definition->name,
            width: $definition->width,
            height: $definition->height,
            image: $definition->image,
            excellentType: $definition->excellentType,
            optionType: $definition->optionType,
            harmonyOption: $this->harmonyOption,
            socketBonus: $this->socketBonus,
            socketOptions: $this->socketOptions,
            has380Option: $this->has380Option,
            nativePresentation: $this->nativePresentation,
            identityVerified: $this->identityVerified,
            transferable: $this->transferable,
            tradable: $this->tradable,
        );
    }

    /**
     * Returns the same item marked as one the website may show but not move.
     */
    public function withTransferRefused(): self
    {
        return new self(...[...get_object_vars($this), 'transferable' => false]);
    }

    /**
     * Returns the stable group:index identifier shared by every item feature.
     */
    public function code(): string
    {
        if ($this->isEmpty() || ! $this->identityVerified) {
            return '';
        }

        return $this->group.':'.$this->index;
    }

    /**
     * Classifies the item for the existing account-panel visual treatment.
     */
    public function rarity(): string
    {
        if ($this->ancientOption > 0) {
            return 'ancient';
        }

        if ($this->excellentMask > 0) {
            return 'excellent';
        }

        if (($this->level ?? 0) >= 9 || $this->hasLuck) {
            return 'rare';
        }

        return 'normal';
    }

    /**
     * Serializes an occupied slot for the authenticated account interface.
     *
     * @return array{slot: int, code: string, name: string, width: int, height: int, image: string|null, excellentType: int, optionType: int, rarity: string, level: int, durability: int, optionLevel: int, hasSkill: bool, hasLuck: bool, excellentMask: int, ancientOption: int, harmonyOption: int, socketBonus: int|null, socketOptions: list<int>, has380Option: bool, identityVerified?: bool, transferable?: bool, tradable?: bool, nativePresentation?: array{title: string, details: list<array{label: string, value: string}>}}
     */
    public function toArray(): array
    {
        $presentation = [
            'slot' => $this->slot,
            'code' => $this->code(),
            'name' => $this->name ?? 'Item '.$this->code(),
            'width' => $this->width,
            'height' => $this->height,
            'image' => $this->image,
            'excellentType' => $this->excellentType,
            'optionType' => $this->optionType,
            'rarity' => $this->rarity(),
            'level' => $this->level ?? 0,
            'durability' => $this->durability ?? 0,
            'optionLevel' => $this->optionLevel ?? 0,
            'hasSkill' => $this->hasSkill,
            'hasLuck' => $this->hasLuck,
            'excellentMask' => $this->excellentMask,
            'ancientOption' => $this->ancientOption,
            'harmonyOption' => $this->harmonyOption,
            'socketBonus' => $this->socketBonus,
            'socketOptions' => $this->socketOptions,
            'has380Option' => $this->has380Option,
        ];

        if ($this->nativePresentation !== null) {
            $presentation['nativePresentation'] = $this->nativePresentation;
        }

        if (! $this->identityVerified) {
            $presentation['identityVerified'] = false;
        }

        if ($this->transferable !== null) {
            $presentation['transferable'] = $this->transferable;
        }

        if ($this->tradable !== null) {
            $presentation['tradable'] = $this->tradable;
        }

        return $presentation;
    }
}
