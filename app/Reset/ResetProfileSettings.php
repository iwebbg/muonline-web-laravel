<?php

namespace App\Reset;

use App\GrandReset\GrandResetPointsMode;
use App\PkClear\PkClearPriceMode;

/**
 * Carries one validated reset policy without leaking unstructured setting arrays.
 */
final readonly class ResetProfileSettings
{
    /**
     * Creates an immutable reset policy used by previews and persistence.
     *
     * A null VIP value means the ordinary level or price also applies to active VIP characters.
     *
     * @param  int  $resetPointsPerGrandReset  Extra points every reset grants for each grand reset the character has.
     * @param  bool  $statResetPointsFromResets  When on, a stat reset sets the free points from the
     *                                           reset formula and the level instead of refunding the points spent on stats.
     * @param  int  $levelUpPointsPerLevel  Points the game server gives per level after level 1, used
     *                                      by a stat reset that recalculates points from resets.
     * @param  list<ResetLevelTier>  $resetLevelTiers  Reset levels by current reset count, ascending and
     *                                                 starting at 0. With no tiers the single required levels apply.
     */
    public function __construct(
        public bool $enabled,
        public int $requiredLevel,
        public int $maximumResets,
        public int $maximumStat,
        public int $grandResetRequiredResets,
        public int $baseZenCost,
        public bool $multiplyCostByReset,
        public bool $clearStats,
        public PointsMode $pointsMode,
        public int $pointsPerReset,
        public InventoryPolicy $inventoryPolicy,
        public ResetRewardType $resetRewardType = ResetRewardType::None,
        public int $resetRewardCredits = 0,
        public ?int $resetRewardShopOfferId = null,
        public bool $grandResetEnabled = true,
        public int $grandResetRequiredLevel = 350,
        public int $maximumGrandResets = 999,
        public int $grandResetBaseZenCost = 5_000_000,
        public bool $grandResetMultiplyCost = false,
        public bool $grandResetClearStats = false,
        public GrandResetPointsMode $grandResetPointsMode = GrandResetPointsMode::AddFixed,
        public int $grandResetPoints = 500,
        public InventoryPolicy $grandResetInventoryPolicy = InventoryPolicy::KeepAll,
        public bool $grandResetConsumeRequiredResets = true,
        public ResetRewardType $grandResetRewardType = ResetRewardType::None,
        public int $grandResetRewardCredits = 0,
        public ?int $grandResetRewardShopOfferId = null,
        public bool $statResetEnabled = true,
        public int $statResetRequiredLevel = 1,
        public int $statResetRequiredResets = 1,
        public int $statResetZenCost = 0,
        public bool $pkClearEnabled = true,
        public int $pkClearRequiredLevel = 100,
        public int $pkClearBaseZenCost = 100_000,
        public PkClearPriceMode $pkClearPriceMode = PkClearPriceMode::Fixed,
        public bool $moveToTownEnabled = true,
        public int $moveToTownMap = 0,
        public int $moveToTownX = 137,
        public int $moveToTownY = 125,
        public int $moveToTownZenCost = 0,
        public int $resetPointsPerGrandReset = 0,
        public ?int $vipRequiredLevel = null,
        public ?int $vipBaseZenCost = null,
        public ?int $grandResetVipRequiredLevel = null,
        public ?int $grandResetVipBaseZenCost = null,
        public bool $statResetPointsFromResets = false,
        public int $levelUpPointsPerLevel = 5,
        public array $resetLevelTiers = [],
    ) {}

    /**
     * Returns the safe default policy before the first saved revision exists.
     */
    public static function defaults(int $maximumStat = 32_767): self
    {
        return new self(
            enabled: true,
            requiredLevel: 350,
            maximumResets: 999,
            maximumStat: $maximumStat,
            grandResetRequiredResets: 100,
            baseZenCost: 15000000,
            multiplyCostByReset: true,
            clearStats: true,
            pointsMode: PointsMode::Cumulative,
            pointsPerReset: 500,
            inventoryPolicy: InventoryPolicy::KeepAll,
            resetRewardType: ResetRewardType::None,
            resetRewardCredits: 0,
            resetRewardShopOfferId: null,
            grandResetEnabled: true,
            grandResetRequiredLevel: 350,
            maximumGrandResets: 999,
            grandResetBaseZenCost: 5_000_000,
            grandResetMultiplyCost: false,
            grandResetClearStats: false,
            grandResetPointsMode: GrandResetPointsMode::AddFixed,
            grandResetPoints: 500,
            grandResetInventoryPolicy: InventoryPolicy::KeepAll,
            grandResetConsumeRequiredResets: true,
            grandResetRewardType: ResetRewardType::None,
            grandResetRewardCredits: 0,
            grandResetRewardShopOfferId: null,
            statResetEnabled: true,
            statResetRequiredLevel: 1,
            statResetRequiredResets: 1,
            statResetZenCost: 0,
            pkClearEnabled: true,
            pkClearRequiredLevel: 100,
            pkClearBaseZenCost: 100_000,
            pkClearPriceMode: PkClearPriceMode::Fixed,
            moveToTownEnabled: true,
            moveToTownMap: 0,
            moveToTownX: 137,
            moveToTownY: 125,
            moveToTownZenCost: 0,
            resetPointsPerGrandReset: 0,
            vipRequiredLevel: null,
            vipBaseZenCost: null,
            grandResetVipRequiredLevel: null,
            grandResetVipBaseZenCost: null,
            statResetPointsFromResets: false,
            levelUpPointsPerLevel: 5,
            resetLevelTiers: [],
        );
    }

    /**
     * Calculates the DarksTeam-compatible Zen charge for clearing PK state.
     */
    public function pkClearZenCostFor(int $pkLevel, int $pkCount): int
    {
        return $this->pkClearPriceMode->zenCost(
            baseZenCost: $this->pkClearBaseZenCost,
            pkLevel: $pkLevel,
            pkCount: $pkCount,
        );
    }

    /**
     * Returns the level a character must reach before a grand reset.
     */
    public function grandResetRequiredLevelFor(bool $vipActive): int
    {
        if ($vipActive && $this->grandResetVipRequiredLevel !== null) {
            return $this->grandResetVipRequiredLevel;
        }

        return $this->grandResetRequiredLevel;
    }

    /**
     * Calculates the Zen charge for the next grand reset number and the character's VIP state.
     */
    public function grandResetZenCostFor(int $grandResetNumber, bool $vipActive): int
    {
        $baseZenCost = $this->grandResetBaseZenCost;

        if ($vipActive && $this->grandResetVipBaseZenCost !== null) {
            $baseZenCost = $this->grandResetVipBaseZenCost;
        }

        if (! $this->grandResetMultiplyCost) {
            return $baseZenCost;
        }

        return $baseZenCost * max(1, $grandResetNumber);
    }

    /**
     * Calculates unallocated points after one grand reset.
     */
    public function grandResetPointsAfter(
        int $currentPoints,
        int $grandResetNumber,
    ): int {
        return $this->grandResetPointsMode->pointsAfter(
            currentPoints: $currentPoints,
            newGrandResetNumber: $grandResetNumber,
            pointsPerGrandReset: $this->grandResetPoints,
        );
    }

    /**
     * Calculates remaining normal resets after one grand reset.
     */
    public function resetsAfterGrandReset(int $currentResets): int
    {
        if (! $this->grandResetConsumeRequiredResets) {
            return $currentResets;
        }

        return max(0, $currentResets - $this->grandResetRequiredResets);
    }

    /**
     * Returns the level a character must reach before its next reset.
     *
     * The tier is picked by the reset count before the reset, as the game server does.
     */
    public function requiredLevelFor(bool $vipActive, int $currentResets): int
    {
        return $this->levelTierFor($currentResets)->levelFor($vipActive);
    }

    /**
     * Returns the tier for a character's current reset count.
     *
     * Without tier rows the single required levels act as one tier that starts at 0 resets.
     */
    public function levelTierFor(int $currentResets): ResetLevelTier
    {
        $matchingTier = null;

        foreach ($this->levelTiers() as $tier) {
            if ($tier->fromResets <= $currentResets) {
                $matchingTier = $tier;
            }
        }

        return $matchingTier ?? $this->levelTiers()[0];
    }

    /**
     * Returns every tier in ascending order, or the single required levels as one tier.
     *
     * @return non-empty-list<ResetLevelTier>
     */
    public function levelTiers(): array
    {
        if ($this->resetLevelTiers !== []) {
            return $this->resetLevelTiers;
        }

        return [new ResetLevelTier(0, $this->requiredLevel, $this->vipRequiredLevel)];
    }

    /**
     * Calculates the Zen charge for a reset number and the character's VIP state.
     */
    public function zenCostFor(int $resetNumber, bool $vipActive): int
    {
        $baseZenCost = $this->baseZenCost;

        if ($vipActive && $this->vipBaseZenCost !== null) {
            $baseZenCost = $this->vipBaseZenCost;
        }

        if (! $this->multiplyCostByReset) {
            return $baseZenCost;
        }

        return $baseZenCost * max(1, $resetNumber);
    }

    /**
     * Returns the free points of a character whose stats were cleared at this reset number.
     *
     * Every reset up to this one gives back its points, plus the lasting grand-reset bonus.
     */
    public function pointsFor(int $resetNumber, int $grandResets): int
    {
        return $this->pointsMode->pointsFor($resetNumber, $this->pointsPerReset)
            + $this->grandResetBonusPointsFor($grandResets);
    }

    /**
     * Returns the points one reset adds to a character that keeps its stats.
     */
    public function pointsAddedByOneReset(int $grandResets): int
    {
        return $this->pointsMode->pointsAddedByOneReset($this->pointsPerReset)
            + $this->grandResetBonusPointsFor($grandResets);
    }

    /**
     * Calculates the points every reset adds for the grand resets the character already has.
     */
    public function grandResetBonusPointsFor(int $grandResets): int
    {
        return $this->resetPointsPerGrandReset * max(0, $grandResets);
    }

    /**
     * Converts the policy to the camel-case shape consumed by the admin interface.
     *
     * @return array<string, bool|int|string|array<int, array{fromResets: int, level: int, vipLevel: int|null}>|null>
     */
    public function toClientArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'requiredLevel' => $this->requiredLevel,
            'maximumResets' => $this->maximumResets,
            'maximumStat' => $this->maximumStat,
            'grandResetRequiredResets' => $this->grandResetRequiredResets,
            'baseZenCost' => $this->baseZenCost,
            'multiplyCostByReset' => $this->multiplyCostByReset,
            'clearStats' => $this->clearStats,
            'pointsMode' => $this->pointsMode->value,
            'pointsPerReset' => $this->pointsPerReset,
            'inventoryPolicy' => $this->inventoryPolicy->value,
            'resetRewardType' => $this->resetRewardType->value,
            'resetRewardCredits' => $this->resetRewardCredits,
            'resetRewardShopOfferId' => $this->resetRewardShopOfferId,
            'grandResetEnabled' => $this->grandResetEnabled,
            'grandResetRequiredLevel' => $this->grandResetRequiredLevel,
            'maximumGrandResets' => $this->maximumGrandResets,
            'grandResetBaseZenCost' => $this->grandResetBaseZenCost,
            'grandResetMultiplyCost' => $this->grandResetMultiplyCost,
            'grandResetClearStats' => $this->grandResetClearStats,
            'grandResetPointsMode' => $this->grandResetPointsMode->value,
            'grandResetPoints' => $this->grandResetPoints,
            'grandResetInventoryPolicy' => $this->grandResetInventoryPolicy->value,
            'grandResetConsumeRequiredResets' => $this->grandResetConsumeRequiredResets,
            'grandResetRewardType' => $this->grandResetRewardType->value,
            'grandResetRewardCredits' => $this->grandResetRewardCredits,
            'grandResetRewardShopOfferId' => $this->grandResetRewardShopOfferId,
            'statResetEnabled' => $this->statResetEnabled,
            'statResetRequiredLevel' => $this->statResetRequiredLevel,
            'statResetRequiredResets' => $this->statResetRequiredResets,
            'statResetZenCost' => $this->statResetZenCost,
            'pkClearEnabled' => $this->pkClearEnabled,
            'pkClearRequiredLevel' => $this->pkClearRequiredLevel,
            'pkClearBaseZenCost' => $this->pkClearBaseZenCost,
            'pkClearPriceMode' => $this->pkClearPriceMode->value,
            'moveToTownEnabled' => $this->moveToTownEnabled,
            'moveToTownMap' => $this->moveToTownMap,
            'moveToTownX' => $this->moveToTownX,
            'moveToTownY' => $this->moveToTownY,
            'moveToTownZenCost' => $this->moveToTownZenCost,
            'resetPointsPerGrandReset' => $this->resetPointsPerGrandReset,
            'vipRequiredLevel' => $this->vipRequiredLevel,
            'vipBaseZenCost' => $this->vipBaseZenCost,
            'grandResetVipRequiredLevel' => $this->grandResetVipRequiredLevel,
            'grandResetVipBaseZenCost' => $this->grandResetVipBaseZenCost,
            'statResetPointsFromResets' => $this->statResetPointsFromResets,
            'levelUpPointsPerLevel' => $this->levelUpPointsPerLevel,
            'resetLevelTiers' => $this->resetLevelTierRows(),
        ];
    }

    /**
     * Converts the policy to explicit database column values.
     *
     * @return array<string, bool|int|string|array<int, array{fromResets: int, level: int, vipLevel: int|null}>|null>
     */
    public function toPersistenceArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'required_level' => $this->requiredLevel,
            'maximum_resets' => $this->maximumResets,
            'maximum_stat' => $this->maximumStat,
            'grand_reset_required_resets' => $this->grandResetRequiredResets,
            'base_zen_cost' => $this->baseZenCost,
            'multiply_cost_by_reset' => $this->multiplyCostByReset,
            'clear_stats' => $this->clearStats,
            'points_mode' => $this->pointsMode->value,
            'points_per_reset' => $this->pointsPerReset,
            'inventory_policy' => $this->inventoryPolicy->value,
            'reset_reward_type' => $this->resetRewardType->value,
            'reset_reward_credits' => $this->resetRewardCredits,
            'reset_reward_shop_offer_id' => $this->resetRewardShopOfferId,
            'grand_reset_enabled' => $this->grandResetEnabled,
            'grand_reset_required_level' => $this->grandResetRequiredLevel,
            'maximum_grand_resets' => $this->maximumGrandResets,
            'grand_reset_base_zen_cost' => $this->grandResetBaseZenCost,
            'grand_reset_multiply_cost' => $this->grandResetMultiplyCost,
            'grand_reset_clear_stats' => $this->grandResetClearStats,
            'grand_reset_points_mode' => $this->grandResetPointsMode->value,
            'grand_reset_points' => $this->grandResetPoints,
            'grand_reset_inventory_policy' => $this->grandResetInventoryPolicy->value,
            'grand_reset_consume_required_resets' => $this->grandResetConsumeRequiredResets,
            'grand_reset_reward_type' => $this->grandResetRewardType->value,
            'grand_reset_reward_credits' => $this->grandResetRewardCredits,
            'grand_reset_reward_shop_offer_id' => $this->grandResetRewardShopOfferId,
            'stat_reset_enabled' => $this->statResetEnabled,
            'stat_reset_required_level' => $this->statResetRequiredLevel,
            'stat_reset_required_resets' => $this->statResetRequiredResets,
            'stat_reset_zen_cost' => $this->statResetZenCost,
            'pk_clear_enabled' => $this->pkClearEnabled,
            'pk_clear_required_level' => $this->pkClearRequiredLevel,
            'pk_clear_base_zen_cost' => $this->pkClearBaseZenCost,
            'pk_clear_price_mode' => $this->pkClearPriceMode->value,
            'move_to_town_enabled' => $this->moveToTownEnabled,
            'move_to_town_map' => $this->moveToTownMap,
            'move_to_town_x' => $this->moveToTownX,
            'move_to_town_y' => $this->moveToTownY,
            'move_to_town_zen_cost' => $this->moveToTownZenCost,
            'reset_points_per_grand_reset' => $this->resetPointsPerGrandReset,
            'vip_required_level' => $this->vipRequiredLevel,
            'vip_base_zen_cost' => $this->vipBaseZenCost,
            'grand_reset_vip_required_level' => $this->grandResetVipRequiredLevel,
            'grand_reset_vip_base_zen_cost' => $this->grandResetVipBaseZenCost,
            'stat_reset_points_from_resets' => $this->statResetPointsFromResets,
            'level_up_points_per_level' => $this->levelUpPointsPerLevel,
            'reset_level_tiers' => $this->resetLevelTiers === [] ? null : $this->resetLevelTierRows(),
        ];
    }

    /**
     * Returns the saved tier rows; empty when the single required levels apply.
     *
     * @return list<array{fromResets: int, level: int, vipLevel: int|null}>
     */
    private function resetLevelTierRows(): array
    {
        return array_map(
            static fn (ResetLevelTier $tier): array => $tier->toArray(),
            $this->resetLevelTiers,
        );
    }
}
