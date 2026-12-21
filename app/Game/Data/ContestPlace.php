<?php

namespace App\Game\Data;

/**
 * Carries one character's place in one contest week, with every level of the event added together.
 */
final readonly class ContestPlace
{
    /**
     * Creates an immutable contest place.
     *
     * @param  bool  $characterExists  False when the character was deleted or renamed after the week was closed.
     */
    public function __construct(
        public int $rank,
        public string $name,
        public bool $characterExists,
        public int $points,
        public int $wins,
        public int $plays,
    ) {}
}
