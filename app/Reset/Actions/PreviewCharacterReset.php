<?php

namespace App\Reset\Actions;

use App\Game\Data\AccountCharacter;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Reset\ResetBlockReason;
use App\Reset\ResetPreview;
use App\Reset\ResetProfileSettings;

/**
 * Calculates reset eligibility and outcome without writing to either database.
 */
final readonly class PreviewCharacterReset
{
    /**
     * Creates the calculator; without a profile only the column limit applies to free points.
     */
    public function __construct(private ?GameVersionProfile $versionProfile = null) {}

    /**
     * Builds a server-authoritative reset preview from current character data.
     *
     * The required level comes from the tier of the character's current reset
     * count; the cap on total resets is checked separately.
     */
    public function handle(
        AccountCharacter $character,
        ResetProfileSettings $settings,
    ): ResetPreview {
        $resultingResets = $character->resets + 1;
        $levelTier = $settings->levelTierFor($character->resets);
        $requiredLevel = $levelTier->levelFor($character->vipActive);
        $zenCost = $settings->zenCostFor($resultingResets, $character->vipActive);
        $calculatedPoints = $this->resultingPoints($character, $settings, $resultingResets);
        $resultingPoints = $this->versionProfile?->capabilities()->storableLevelUpPoints($calculatedPoints)
            ?? $calculatedPoints;
        $blockReasons = [];

        if (! $settings->enabled) {
            $blockReasons[] = ResetBlockReason::ProfileDisabled;
        }

        if ($character->online) {
            $blockReasons[] = ResetBlockReason::CharacterOnline;
        }

        if ($character->level < $requiredLevel) {
            $blockReasons[] = ResetBlockReason::LevelTooLow;
        }

        if ($resultingResets > $settings->maximumResets) {
            $blockReasons[] = ResetBlockReason::MaximumResetsReached;
        }

        if ($character->zen < $zenCost) {
            $blockReasons[] = ResetBlockReason::InsufficientZen;
        }

        if ($resultingPoints > 2_000_000_000) {
            $blockReasons[] = ResetBlockReason::PointLimitExceeded;
        }

        return new ResetPreview(
            characterName: $character->name,
            eligible: $blockReasons === [],
            blockReasons: $blockReasons,
            requiredLevel: $requiredLevel,
            normalRequiredLevel: $levelTier->level,
            vipRequiredLevel: $levelTier->vipLevel,
            vipActive: $character->vipActive,
            maximumResets: $settings->maximumResets,
            currentLevel: $character->level,
            resultingLevel: 1,
            currentResets: $character->resets,
            resultingResets: $resultingResets,
            currentZen: $character->zen,
            zenCost: $zenCost,
            resultingZen: $character->zen - $zenCost,
            resultingPoints: $resultingPoints,
            grandResetBonusPoints: $settings->grandResetBonusPointsFor($character->grandResets),
            clearStats: $settings->clearStats,
            inventoryPolicy: $settings->inventoryPolicy,
        );
    }

    /**
     * Calculates the free points after the reset.
     *
     * Cleared stats give back every point the resets have earned, so the reset sets the total: points per
     * reset × reset number, as the in-game /reset does. Kept stats still hold the points already spent, so
     * the reset adds the points of this one reset to the free points the character has; replacing them
     * would take away points the player has not spent yet.
     */
    private function resultingPoints(
        AccountCharacter $character,
        ResetProfileSettings $settings,
        int $resultingResets,
    ): int {
        if ($settings->clearStats) {
            return $settings->pointsFor($resultingResets, $character->grandResets);
        }

        return $character->points + $settings->pointsAddedByOneReset($character->grandResets);
    }
}
