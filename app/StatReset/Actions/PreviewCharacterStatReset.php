<?php

namespace App\StatReset\Actions;

use App\Game\Data\AccountCharacter;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Reset\ResetProfileSettings;
use App\StatReset\CharacterStatResetPreview;
use App\StatReset\StatResetBlockReason;
use InvalidArgumentException;

/**
 * Calculates a safe class-aware stat reset without changing game data.
 */
final readonly class PreviewCharacterStatReset
{
    /**
     * Creates the preview calculator with its version-specific class mapper.
     */
    public function __construct(
        private GameVersionProfile $versionProfile,
    ) {}

    /**
     * Builds a server-authoritative stat-reset preview from current game state.
     */
    public function handle(
        AccountCharacter $character,
        ResetProfileSettings $settings,
    ): CharacterStatResetPreview {
        $currentStats = $character->stats();
        $resultingStats = $currentStats;
        $refundedPoints = 0;
        $blockReasons = [];

        try {
            $baseStats = $this->versionProfile->baseStatsForClass($character->classCode);
            $resultingStats = $baseStats;
            $hasInvalidStats = ! $currentStats->containsAtLeast($baseStats);

            if ($hasInvalidStats) {
                $blockReasons[] = StatResetBlockReason::CharacterStatsInvalid;
            } else {
                $refundedPoints = $currentStats->allocatedAbove($baseStats);
            }
        } catch (InvalidArgumentException) {
            $blockReasons[] = StatResetBlockReason::CharacterClassUnsupported;
        }

        $resultingPoints = $character->points + $refundedPoints;

        if ($settings->statResetPointsFromResets && $refundedPoints > 0) {
            $resultingPoints = $this->pointsFromResetsAndLevel($character, $settings);
            $refundedPoints = $resultingPoints - $character->points;
        }

        if (! $settings->statResetEnabled) {
            $blockReasons[] = StatResetBlockReason::ProfileDisabled;
        }

        if ($character->online) {
            $blockReasons[] = StatResetBlockReason::CharacterOnline;
        }

        if ($character->level < $settings->statResetRequiredLevel) {
            $blockReasons[] = StatResetBlockReason::LevelTooLow;
        }

        if ($character->resets < $settings->statResetRequiredResets) {
            $blockReasons[] = StatResetBlockReason::InsufficientResets;
        }

        if ($character->zen < $settings->statResetZenCost) {
            $blockReasons[] = StatResetBlockReason::InsufficientZen;
        }

        if ($refundedPoints === 0) {
            $blockReasons[] = StatResetBlockReason::NoAllocatedStats;
        }

        $maximumPoints = $this->versionProfile->capabilities()->maximumLevelUpPoints ?? 2_000_000_000;

        if ($resultingPoints > $maximumPoints) {
            $blockReasons[] = StatResetBlockReason::PointLimitExceeded;
        }

        return new CharacterStatResetPreview(
            characterName: $character->name,
            eligible: $blockReasons === [],
            blockReasons: $blockReasons,
            requiredLevel: $settings->statResetRequiredLevel,
            requiredResets: $settings->statResetRequiredResets,
            zenCost: $settings->statResetZenCost,
            currentZen: $character->zen,
            resultingZen: $character->zen - $settings->statResetZenCost,
            currentPoints: $character->points,
            refundedPoints: $refundedPoints,
            resultingPoints: $resultingPoints,
            currentStats: $currentStats,
            resultingStats: $resultingStats,
        );
    }

    /**
     * Recalculates every free point the character should hold with base stats.
     *
     * Matches the in-game reset with cleared stats: the points earned by its
     * resets (points per reset × resets, plus the lasting grand-reset bonus)
     * and the points of every level after level 1.
     */
    private function pointsFromResetsAndLevel(
        AccountCharacter $character,
        ResetProfileSettings $settings,
    ): int {
        $resetPoints = $character->resets > 0
            ? $settings->pointsFor($character->resets, $character->grandResets)
            : 0;
        $levelPoints = max(0, $character->level - 1) * $settings->levelUpPointsPerLevel;

        return $resetPoints + $levelPoints;
    }
}
