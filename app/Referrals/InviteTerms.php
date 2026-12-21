<?php

namespace App\Referrals;

/**
 * Writes the reward conditions as player-facing sentences built from the live settings.
 */
final class InviteTerms
{
    /**
     * Describes what the invited friend must do, for example "reaches 5 resets".
     */
    public function inviteCondition(ReferralSettings $settings): string
    {
        $resets = trans_choice('ui.invites.conditions.resets', $settings->requiredResets, [
            'count' => $settings->requiredResets,
        ]);
        $level = __('ui.invites.conditions.level', ['level' => $settings->requiredLevel]);

        if ($settings->requiredResets > 0 && $settings->requiredLevel > 0) {
            return __('ui.invites.conditions.either', ['first' => $resets, 'second' => $level]);
        }

        if ($settings->requiredResets > 0) {
            return $resets;
        }

        if ($settings->requiredLevel > 0) {
            return $level;
        }

        return __('ui.invites.conditions.email');
    }

    /**
     * Describes when a new account receives its welcome bonus.
     */
    public function welcomeCondition(ReferralSettings $settings): string
    {
        if ($settings->welcomeTrigger === WelcomeBonusTrigger::HeroLevel) {
            return __('ui.invites.welcome.after_level', ['level' => $settings->welcomeLevel]);
        }

        return __('ui.invites.welcome.after_email');
    }

    /**
     * Lists every active invite rule with its current value.
     *
     * @return list<string>
     */
    public function rules(ReferralSettings $settings): array
    {
        $rules = [
            __('ui.invites.rules.cookie', ['days' => $settings->cookieDays]),
            __('ui.invites.rules.email'),
            __('ui.invites.rules.progress', ['condition' => $this->inviteCondition($settings)]),
        ];

        if ($settings->minimumAccountAgeDays > 0) {
            $rules[] = __('ui.invites.rules.age', ['days' => $settings->minimumAccountAgeDays]);
        }

        if ($settings->rejectSameAddress) {
            $rules[] = __('ui.invites.rules.same_address');
        }

        $rules[] = __('ui.invites.rules.limits', [
            'total' => $settings->maximumPaidInvites,
            'daily' => $settings->dailyPaidInvites,
        ]);
        $rules[] = __('ui.invites.rules.blocked');

        return $rules;
    }
}
