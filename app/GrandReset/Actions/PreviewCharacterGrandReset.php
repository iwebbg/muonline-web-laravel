<?php

namespace App\GrandReset\Actions;

use App\Game\Data\AccountCharacter;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\GrandReset\GrandResetBlockReason;
use App\GrandReset\GrandResetPreview;
use App\Reset\InventoryPolicy;
use App\Reset\ResetProfileSettings;
use InvalidArgumentException;

/**
 * Calculates grand-reset eligibility and outcome without writing game data.
 */
final readonly class PreviewCharacterGrandReset
{
    /**
     * Creates the preview calculator with the active class-stat adapter.
     */
    public function __construct(
        private GameVersionProfile $versionProfile,
    ) {}

    /**
     * Builds a server-authoritative grand-reset preview from current game state.
     */
    public function handle(
        AccountCharacter $character,
        ResetProfileSettings $settings,
    ): GrandResetPreview {
        $resultingGrandResets = $character->grandResets + 1;
        $requiredLevel = $settings->grandResetRequiredLevelFor($character->vipActive);
        $zenCost = $settings->grandResetZenCostFor($resultingGrandResets, $character->vipActive);
        $calculatedPoints = $settings->grandResetPointsAfter(
            currentPoints: $character->points,
            grandResetNumber: $resultingGrandResets,
        );
        $resultingPoints = $this->versionProfile->capabilities()->storableLevelUpPoints($calculatedPoints);
        $currentStats = $character->stats();
        $resultingStats = $currentStats;
        $blockReasons = [];

        if (! $settings->grandResetEnabled) {
            $blockReasons[] = GrandResetBlockReason::ProfileDisabled;
        }

        if ($character->online) {
            $blockReasons[] = GrandResetBlockReason::CharacterOnline;
        }

        if ($character->level < $requiredLevel) {
            $blockReasons[] = GrandResetBlockReason::LevelTooLow;
        }

        if ($character->resets < $settings->grandResetRequiredResets) {
            $blockReasons[] = GrandResetBlockReason::InsufficientResets;
        }

        if ($resultingGrandResets > $settings->maximumGrandResets) {
            $blockReasons[] = GrandResetBlockReason::MaximumGrandResetsReached;
        }

        if ($character->zen < $zenCost) {
            $blockReasons[] = GrandResetBlockReason::InsufficientZen;
        }

        if ($resultingPoints > 2_000_000_000) {
            $blockReasons[] = GrandResetBlockReason::PointLimitExceeded;
        }

        if ($settings->grandResetInventoryPolicy !== InventoryPolicy::KeepAll) {
            $blockReasons[] = GrandResetBlockReason::InventoryPolicyUnsupported;
        }

        if ($settings->grandResetClearStats) {
            try {
                $resultingStats = $this->versionProfile->baseStatsForClass(
                    $character->classCode,
                );
            } catch (InvalidArgumentException) {
                $blockReasons[] = GrandResetBlockReason::CharacterClassUnsupported;
            }
        }

        return new GrandResetPreview(
            characterName: $character->name,
            eligible: $blockReasons === [],
            blockReasons: $blockReasons,
            requiredLevel: $requiredLevel,
            normalRequiredLevel: $settings->grandResetRequiredLevel,
            vipRequiredLevel: $settings->grandResetVipRequiredLevel,
            vipActive: $character->vipActive,
            maximumGrandResets: $settings->maximumGrandResets,
            currentLevel: $character->level,
            resultingLevel: 1,
            requiredResets: $settings->grandResetRequiredResets,
            currentResets: $character->resets,
            resultingResets: $settings->resetsAfterGrandReset($character->resets),
            currentGrandResets: $character->grandResets,
            resultingGrandResets: $resultingGrandResets,
            currentZen: $character->zen,
            zenCost: $zenCost,
            resultingZen: $character->zen - $zenCost,
            currentPoints: $character->points,
            resultingPoints: $resultingPoints,
            lastingBonusPoints: $settings->grandResetBonusPointsFor($resultingGrandResets),
            currentStats: $currentStats,
            resultingStats: $resultingStats,
            clearStats: $settings->grandResetClearStats,
            inventoryPolicy: $settings->grandResetInventoryPolicy,
        );
    }
}
