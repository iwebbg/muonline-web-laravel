<?php

namespace App\CharacterEdit;

/**
 * Carries the editable fields of one legacy character row at a point in time.
 */
final readonly class CharacterEditSnapshot
{
    /**
     * Creates one immutable character snapshot.
     *
     * @param  array<string, int>  $stats  Attribute values keyed by the version profile's stat key.
     */
    public function __construct(
        public string $characterName,
        public string $accountId,
        public int $classCode,
        public int $level,
        public int $levelUpPoints,
        public array $stats,
        public int $pkLevel,
        public int $pkCount,
        public int $pkTime,
        public int $zen,
        public int $resets,
        public int $grandResets,
        public bool $online,
    ) {}

    /**
     * Serializes the editable values for the audit trail and the editor form.
     *
     * @return array{class_code: int, level: int, level_up_points: int, stats: array<string, int>, pk_level: int, pk_count: int, pk_time: int, zen: int, resets: int, grand_resets: int}
     */
    public function editableValues(): array
    {
        return [
            'level' => $this->level,
            'class_code' => $this->classCode,
            'level_up_points' => $this->levelUpPoints,
            'stats' => $this->stats,
            'pk_level' => $this->pkLevel,
            'pk_count' => $this->pkCount,
            'pk_time' => $this->pkTime,
            'zen' => $this->zen,
            'resets' => $this->resets,
            'grand_resets' => $this->grandResets,
        ];
    }
}
