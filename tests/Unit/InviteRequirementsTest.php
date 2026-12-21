<?php

namespace Tests\Unit;

use App\Game\Data\AccountCharacter;
use App\Referrals\InviteRequirements;
use App\Referrals\ReferralSettings;
use App\Referrals\WelcomeBonusTrigger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies hero progress calculations for the welcome bonus and invites.
 */
final class InviteRequirementsTest extends TestCase
{
    /**
     * Confirms resets and level are alternatives and zero switches a condition off.
     */
    #[DataProvider('inviteProgress')]
    public function test_invite_reward_requires_resets_or_level(
        int $requiredResets,
        int $requiredLevel,
        int $level,
        int $resets,
        int $grandResets,
        bool $expected,
    ): void {
        $settings = ReferralSettings::fromArray([
            'requiredResets' => $requiredResets,
            'requiredLevel' => $requiredLevel,
        ]);

        $this->assertSame(
            $expected,
            (new InviteRequirements)->earnsInviteReward($settings, [$this->hero($level, $resets, $grandResets)]),
        );
    }

    /**
     * Returns requirement, hero progress and expected result.
     *
     * @return iterable<string, array{int, int, int, int, int, bool}>
     */
    public static function inviteProgress(): iterable
    {
        yield 'one reset short' => [5, 0, 400, 4, 0, false];
        yield 'exact resets' => [5, 0, 1, 5, 0, true];
        yield 'grand reset cleared the counter' => [5, 0, 1, 0, 1, true];
        yield 'level alternative reached' => [5, 300, 300, 0, 0, true];
        yield 'level alternative one short' => [5, 300, 299, 0, 0, false];
        yield 'level after a reset' => [0, 300, 1, 1, 0, true];
        yield 'no requirement' => [0, 0, 1, 0, 0, true];
    }

    /**
     * Confirms two heroes cannot add up their resets and an account without heroes earns nothing.
     */
    public function test_one_hero_must_meet_the_requirement(): void
    {
        $settings = ReferralSettings::defaults();
        $requirements = new InviteRequirements;

        $this->assertFalse($requirements->earnsInviteReward($settings, [$this->hero(1, 3), $this->hero(1, 4)]));
        $this->assertFalse($requirements->earnsInviteReward($settings, []));
        $this->assertFalse($requirements->earnsWelcomeBonus($settings, []));
    }

    /**
     * Confirms the welcome bonus follows the selected trigger.
     */
    public function test_welcome_bonus_follows_the_selected_trigger(): void
    {
        $requirements = new InviteRequirements;
        $levelSettings = ReferralSettings::defaults();
        $emailSettings = ReferralSettings::fromArray(['welcomeTrigger' => WelcomeBonusTrigger::EmailVerified->value]);

        $this->assertFalse($requirements->earnsWelcomeBonus($levelSettings, [$this->hero(49)]));
        $this->assertTrue($requirements->earnsWelcomeBonus($levelSettings, [$this->hero(50)]));
        $this->assertTrue($requirements->earnsWelcomeBonus($emailSettings, []));
    }

    /**
     * Creates one hero with only the progress that matters here.
     */
    private function hero(int $level, int $resets = 0, int $grandResets = 0): AccountCharacter
    {
        return new AccountCharacter(
            name: 'Hero',
            className: 'Dark Knight',
            classCode: 16,
            image: '',
            level: $level,
            resets: $resets,
            grandResets: $grandResets,
            zen: 0,
            points: 0,
            strength: 1,
            agility: 1,
            vitality: 1,
            energy: 1,
            map: 'Lorencia',
            online: false,
        );
    }
}
