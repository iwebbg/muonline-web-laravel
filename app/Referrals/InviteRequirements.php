<?php

namespace App\Referrals;

use App\Game\Data\AccountCharacter;

/**
 * Decides whether an account's heroes have earned the welcome bonus or the invite reward.
 */
final class InviteRequirements
{
    /**
     * Checks the hero level selected for the welcome bonus.
     *
     * @param  list<AccountCharacter>  $characters
     */
    public function earnsWelcomeBonus(ReferralSettings $settings, array $characters): bool
    {
        if ($settings->welcomeTrigger === WelcomeBonusTrigger::EmailVerified) {
            return true;
        }

        foreach ($characters as $character) {
            if ($this->hasReachedLevel($character, $settings->welcomeLevel)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks whether one hero reached either the required resets or the required level.
     *
     * With both requirements at zero a confirmed account is enough.
     *
     * @param  list<AccountCharacter>  $characters
     */
    public function earnsInviteReward(ReferralSettings $settings, array $characters): bool
    {
        if ($settings->requiredResets === 0 && $settings->requiredLevel === 0) {
            return true;
        }

        foreach ($characters as $character) {
            if ($settings->requiredResets > 0 && $this->hasReachedResets($character, $settings->requiredResets)) {
                return true;
            }

            if ($settings->requiredLevel > 0 && $this->hasReachedLevel($character, $settings->requiredLevel)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Counts a grand reset as enough, because it returns the reset counter to zero.
     */
    private function hasReachedResets(AccountCharacter $character, int $requiredResets): bool
    {
        return $character->resets >= $requiredResets || $character->grandResets > 0;
    }

    /**
     * Counts a reset hero as enough, because a reset returns the level to the beginning.
     */
    private function hasReachedLevel(AccountCharacter $character, int $requiredLevel): bool
    {
        return $character->level >= $requiredLevel
            || $character->resets > 0
            || $character->grandResets > 0;
    }
}
