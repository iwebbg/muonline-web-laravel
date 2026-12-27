<?php

namespace App\Reset;

/**
 * Names the reset points formula an owner selected.
 *
 * Both formulas are linear, like the in-game /reset: every reset is worth the
 * points per reset, so the points earned by N resets are points per reset × N.
 * The two values are kept because saved profiles and paid-reset snapshots
 * store them.
 */
enum PointsMode: string
{
    case Cumulative = 'cumulative';
    case Fixed = 'fixed';

    /**
     * Returns every point the resets up to this reset number have earned.
     */
    public function pointsFor(int $resetNumber, int $pointsPerReset): int
    {
        return match ($this) {
            self::Cumulative, self::Fixed => $pointsPerReset * max(1, $resetNumber),
        };
    }

    /**
     * Returns the points one more reset adds to a character that keeps its stats.
     */
    public function pointsAddedByOneReset(int $pointsPerReset): int
    {
        return match ($this) {
            self::Cumulative, self::Fixed => $pointsPerReset,
        };
    }
}
