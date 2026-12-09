<?php

namespace App\Game\Data;

/**
 * Carries one public event ranking row: a character's wins, points and finished events.
 */
final readonly class EventRankingEntry
{
    /**
     * Creates an immutable public event ranking entry.
     */
    public function __construct(
        public string $name,
        public int $classCode,
        public string $className,
        public string $classAbbreviation,
        public string $image,
        public int $wins,
        public int $points,
        public int $plays,
        public bool $online,
    ) {}

    /**
     * Converts the entry to the stable shape consumed by the ranking view.
     *
     * @return array{name: string, class_code: int, class: string, class_abbreviation: string, image: string, wins: int, points: int, plays: int, online: bool}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'class_code' => $this->classCode,
            'class' => $this->className,
            'class_abbreviation' => $this->classAbbreviation,
            'image' => $this->image,
            'wins' => $this->wins,
            'points' => $this->points,
            'plays' => $this->plays,
            'online' => $this->online,
        ];
    }
}
