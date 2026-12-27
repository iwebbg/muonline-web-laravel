<?php

namespace Tests\Unit;

use App\CharacterServices\PurchasedResetPolicy;
use App\Reset\InventoryPolicy;
use App\Reset\PointsMode;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the rules stored with a paid reset keep working across releases.
 */
final class PurchasedResetPolicyTest extends TestCase
{
    /**
     * Confirms an operation recorded before the bonus existed is restored and stored unchanged.
     */
    public function test_snapshot_without_the_bonus_keeps_its_old_points_and_content(): void
    {
        $oldSnapshot = [
            'maximum_resets' => 999,
            'clear_stats' => true,
            'points_mode' => 'cumulative',
            'points_per_reset' => 500,
            'inventory_policy' => 'keep_all',
        ];

        $policy = PurchasedResetPolicy::fromSnapshot($oldSnapshot);

        $this->assertSame(3_500, $policy->pointsFor(7, grandResets: 3));
        $this->assertSame($oldSnapshot, $policy->toSnapshot());
    }

    /**
     * Confirms the bonus survives the snapshot a retried purchase is restored from.
     */
    public function test_bonus_survives_the_operation_snapshot(): void
    {
        $policy = new PurchasedResetPolicy(
            maximumResets: 999,
            clearStats: true,
            pointsMode: PointsMode::Fixed,
            pointsPerReset: 500,
            inventoryPolicy: InventoryPolicy::KeepAll,
            resetPointsPerGrandReset: 10_000,
        );

        $restored = PurchasedResetPolicy::fromSnapshot($policy->toSnapshot());

        $this->assertSame((7 * 500) + 30_000, $restored->pointsFor(7, grandResets: 3));
    }

    /**
     * Confirms kept stats add the points of one reset per reset bought, and cleared stats set the linear total.
     */
    public function test_purchase_adds_points_only_when_stats_are_kept(): void
    {
        $keptStats = new PurchasedResetPolicy(
            maximumResets: 999,
            clearStats: false,
            pointsMode: PointsMode::Cumulative,
            pointsPerReset: 100,
            inventoryPolicy: InventoryPolicy::KeepAll,
            resetPointsPerGrandReset: 1_000,
        );
        $clearedStats = new PurchasedResetPolicy(...[...get_object_vars($keptStats), 'clearStats' => true]);

        $this->assertSame(
            7 + (3 * (100 + 1_000)),
            $keptStats->pointsAfterPurchase(currentPoints: 7, currentResets: 4, resetCount: 3, grandResets: 1),
        );
        $this->assertSame(
            700 + 1_000,
            $clearedStats->pointsAfterPurchase(currentPoints: 7, currentResets: 4, resetCount: 3, grandResets: 1),
        );
    }
}
