<?php

namespace App\CharacterEdit;

/**
 * Carries the character fields an administrator chose to overwrite.
 *
 * A null scalar and a missing stat key both mean "leave unchanged".
 */
final readonly class CharacterEditChanges
{
    /**
     * Creates one immutable set of requested overwrites.
     *
     * @param  array<string, int>  $stats  New attribute values keyed by the version profile's stat key.
     */
    public function __construct(
        public ?int $classCode = null,
        public ?int $level = null,
        public ?int $levelUpPoints = null,
        public array $stats = [],
        public ?int $pkLevel = null,
        public ?int $pkCount = null,
        public ?int $pkTime = null,
        public ?int $zen = null,
        public ?int $resets = null,
        public ?int $grandResets = null,
    ) {}

    /**
     * Reports whether no field was selected for change.
     */
    public function isEmpty(): bool
    {
        return $this->toArray() === [];
    }

    /**
     * Lists only the requested overwrites, in the same shape as the snapshot values.
     *
     * @return array<string, int|array<string, int>>
     */
    public function toArray(): array
    {
        $requested = [
            'class_code' => $this->classCode,
            'level' => $this->level,
            'level_up_points' => $this->levelUpPoints,
            'pk_level' => $this->pkLevel,
            'pk_count' => $this->pkCount,
            'pk_time' => $this->pkTime,
            'zen' => $this->zen,
            'resets' => $this->resets,
            'grand_resets' => $this->grandResets,
        ];
        $changes = array_filter(
            $requested,
            static fn (?int $value): bool => $value !== null,
        );

        if ($this->stats !== []) {
            $changes['stats'] = $this->stats;
        }

        return $changes;
    }
}
