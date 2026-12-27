<?php

namespace App\CharacterServices;

use App\Reset\InventoryPolicy;
use App\Reset\PointsMode;
use App\Reset\ResetProfileSettings;

/**
 * Carries the immutable reset rules used by one paid reset operation.
 */
final readonly class PurchasedResetPolicy
{
    /**
     * Creates the minimal reset policy required inside the game write boundary.
     *
     * @param  int  $resetPointsPerGrandReset  Extra points for each grand reset the character has.
     */
    public function __construct(
        public int $maximumResets,
        public bool $clearStats,
        public PointsMode $pointsMode,
        public int $pointsPerReset,
        public InventoryPolicy $inventoryPolicy,
        public int $resetPointsPerGrandReset = 0,
    ) {}

    /**
     * Captures the relevant rules from the active reset profile.
     */
    public static function fromResetSettings(ResetProfileSettings $settings): self
    {
        return new self(
            maximumResets: $settings->maximumResets,
            clearStats: $settings->clearStats,
            pointsMode: $settings->pointsMode,
            pointsPerReset: $settings->pointsPerReset,
            inventoryPolicy: $settings->inventoryPolicy,
            resetPointsPerGrandReset: $settings->resetPointsPerGrandReset,
        );
    }

    /**
     * Restores the immutable rules recorded with a pending operation.
     *
     * Operations recorded before the grand-reset bonus existed carry no bonus.
     *
     * @param  array<string, bool|int|string>  $snapshot
     */
    public static function fromSnapshot(array $snapshot): self
    {
        return new self(
            maximumResets: (int) $snapshot['maximum_resets'],
            clearStats: (bool) $snapshot['clear_stats'],
            pointsMode: PointsMode::from((string) $snapshot['points_mode']),
            pointsPerReset: (int) $snapshot['points_per_reset'],
            inventoryPolicy: InventoryPolicy::from((string) $snapshot['inventory_policy']),
            resetPointsPerGrandReset: (int) ($snapshot['reset_points_per_grand_reset'] ?? 0),
        );
    }

    /**
     * Calculates the unallocated points produced by the final purchased reset.
     *
     * Uses the same formula and lasting grand-reset bonus as an ordinary reset.
     */
    public function pointsFor(int $resultingResets, int $grandResets): int
    {
        return $this->pointsMode->pointsFor($resultingResets, $this->pointsPerReset)
            + ($this->resetPointsPerGrandReset * max(0, $grandResets));
    }

    /**
     * Calculates the free points after a paid package of resets.
     *
     * Cleared stats give back every point the resets have earned, so the last reset sets the total. Kept
     * stats still hold the points already spent, so each reset of the package adds the points of one reset
     * to the free points the character has, as one ordinary reset after another would.
     */
    public function pointsAfterPurchase(
        int $currentPoints,
        int $currentResets,
        int $resetCount,
        int $grandResets,
    ): int {
        $resultingResets = $currentResets + $resetCount;

        if ($this->clearStats) {
            return $this->pointsFor($resultingResets, $grandResets);
        }

        $pointsAddedByOneReset = $this->pointsMode->pointsAddedByOneReset($this->pointsPerReset)
            + ($this->resetPointsPerGrandReset * max(0, $grandResets));

        return $currentPoints + ($pointsAddedByOneReset * $resetCount);
    }

    /**
     * Converts the policy to the operation's durable settings snapshot.
     *
     * The bonus is written only when it is used. Season 21 hashes this snapshot into its native
     * receipt, so an operation recorded before the bonus existed must keep the same content.
     *
     * @return array<string, bool|int|string>
     */
    public function toSnapshot(): array
    {
        $snapshot = [
            'maximum_resets' => $this->maximumResets,
            'clear_stats' => $this->clearStats,
            'points_mode' => $this->pointsMode->value,
            'points_per_reset' => $this->pointsPerReset,
            'inventory_policy' => $this->inventoryPolicy->value,
        ];

        if ($this->resetPointsPerGrandReset > 0) {
            $snapshot['reset_points_per_grand_reset'] = $this->resetPointsPerGrandReset;
        }

        return $snapshot;
    }
}
