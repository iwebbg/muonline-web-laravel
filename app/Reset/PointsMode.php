<?php

namespace App\Reset;

/**
 * Defines how a normal reset calculates its points before any grand-reset bonus.
 */
enum PointsMode: string
{
    case Cumulative = 'cumulative';
    case Fixed = 'fixed';

    /**
     * Calculates the points of one reset number using the selected formula.
     */
    public function pointsFor(int $resetNumber, int $pointsPerReset): int
    {
        return match ($this) {
            self::Cumulative => $pointsPerReset * max(1, $resetNumber),
            self::Fixed => $pointsPerReset,
        };
    }
}
