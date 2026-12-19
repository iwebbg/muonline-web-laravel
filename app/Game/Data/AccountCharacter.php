<?php

namespace App\Game\Data;

use App\Stats\CharacterStats;

/**
 * Carries one private account character without exposing legacy column names.
 */
final readonly class AccountCharacter
{
    /**
     * Creates an immutable character record for the account dashboard.
     *
     * @param  array<string, int>  $additionalStats
     * @param  bool  $vipActive  Whether paid VIP time applies to this character right now.
     */
    public function __construct(
        public string $name,
        public string $className,
        public int $classCode,
        public string $image,
        public int $level,
        public int $resets,
        public int $grandResets,
        public int $zen,
        public int $points,
        public int $strength,
        public int $agility,
        public int $vitality,
        public int $energy,
        public string $map,
        public bool $online,
        public array $additionalStats = [],
        public string $imagePosition = 'center top',
        public ?int $masterLevel = null,
        public bool $vipActive = false,
    ) {}

    /**
     * Returns every base and version-specific attribute as one typed snapshot.
     */
    public function stats(): CharacterStats
    {
        return new CharacterStats(
            strength: $this->strength,
            agility: $this->agility,
            vitality: $this->vitality,
            energy: $this->energy,
            additional: $this->additionalStats,
        );
    }

    /**
     * Returns the displayed total while preserving the normal level for game operations.
     */
    public function displayLevel(): int
    {
        return $this->level + ($this->masterLevel ?? 0);
    }

    /**
     * Converts the character to the stable shape consumed by the Alpine panel.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $stats = $this->stats()->toArray();

        return [
            'name' => $this->name,
            'class' => $this->className,
            'classCode' => $this->classCode,
            'image' => $this->image,
            ...($this->imagePosition === 'center top' ? [] : ['imagePosition' => $this->imagePosition]),
            'level' => $this->level,
            ...($this->masterLevel === null ? [] : [
                'masterLevel' => $this->masterLevel,
                'displayLevel' => $this->displayLevel(),
            ]),
            'resets' => $this->resets,
            'grandResets' => $this->grandResets,
            'zen' => $this->zen,
            'points' => $this->points,
            'stats' => $stats,
            ...$stats,
            'map' => $this->map,
            'online' => $this->online,
        ];
    }
}
