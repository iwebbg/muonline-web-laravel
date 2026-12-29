<?php

namespace App\Reset;

/**
 * Holds the level a reset requires from one current reset count upward.
 *
 * The tier is chosen by the character's reset count before the reset, the
 * same way the game server chooses it.
 */
final readonly class ResetLevelTier
{
    /**
     * Creates one tier; a null VIP level means VIP characters need the normal level.
     */
    public function __construct(
        public int $fromResets,
        public int $level,
        public ?int $vipLevel = null,
    ) {}

    /**
     * Rebuilds the tiers saved as JSON rows, ordered by their first reset count.
     *
     * @param  mixed  $rows  The stored list of {fromResets, level, vipLevel} rows, or null.
     * @return list<self>
     */
    public static function listFrom(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $tiers = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['fromResets'], $row['level'])) {
                continue;
            }

            $tiers[] = new self(
                fromResets: (int) $row['fromResets'],
                level: (int) $row['level'],
                vipLevel: isset($row['vipLevel']) ? (int) $row['vipLevel'] : null,
            );
        }

        usort($tiers, static fn (self $first, self $second): int => $first->fromResets <=> $second->fromResets);

        return $tiers;
    }

    /**
     * Returns the level for a character with or without active VIP.
     */
    public function levelFor(bool $vipActive): int
    {
        if ($vipActive && $this->vipLevel !== null) {
            return $this->vipLevel;
        }

        return $this->level;
    }

    /**
     * Converts the tier to the stored and client row shape.
     *
     * @return array{fromResets: int, level: int, vipLevel: int|null}
     */
    public function toArray(): array
    {
        return [
            'fromResets' => $this->fromResets,
            'level' => $this->level,
            'vipLevel' => $this->vipLevel,
        ];
    }
}
