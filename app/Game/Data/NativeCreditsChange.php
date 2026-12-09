<?php

namespace App\Game\Data;

/**
 * Records the authoritative game-side Credits balance before and after one change.
 */
final readonly class NativeCreditsChange
{
    /**
     * Creates the immutable before/after pair read inside the game transaction.
     */
    public function __construct(
        public int $balanceBefore,
        public int $balanceAfter,
    ) {}
}
