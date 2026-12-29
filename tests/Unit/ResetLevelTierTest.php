<?php

namespace Tests\Unit;

use App\Game\Data\AccountCharacter;
use App\Reset\Actions\PreviewCharacterReset;
use App\Reset\InventoryPolicy;
use App\Reset\PointsMode;
use App\Reset\ResetBlockReason;
use App\Reset\ResetLevelTier;
use App\Reset\ResetProfileSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that the reset level is chosen by the current reset count, like the game server.
 */
final class ResetLevelTierTest extends TestCase
{
    /**
     * Confirms each tier boundary uses the reset count before the reset.
     */
    #[DataProvider('tierBoundaries')]
    public function test_required_level_follows_the_current_reset_tier(int $currentResets, bool $vipActive, int $expectedLevel): void
    {
        $preview = (new PreviewCharacterReset)->handle(
            $this->character(level: 1, resets: $currentResets, vipActive: $vipActive),
            $this->tieredSettings(),
        );

        $this->assertSame($expectedLevel, $preview->requiredLevel);
        $this->assertSame($expectedLevel, $this->tieredSettings()->requiredLevelFor($vipActive, $currentResets));
    }

    /**
     * Lists the tier edges with normal and VIP levels.
     *
     * @return array<string, array{int, bool, int}>
     */
    public static function tierBoundaries(): array
    {
        return [
            '0 resets normal' => [0, false, 350],
            '19 resets normal' => [19, false, 350],
            '19 resets VIP' => [19, true, 300],
            '20 resets normal' => [20, false, 380],
            '20 resets VIP' => [20, true, 330],
            '39 resets normal' => [39, false, 380],
            '39 resets VIP' => [39, true, 330],
            '40 resets normal' => [40, false, 400],
            '40 resets VIP' => [40, true, 360],
            '120 resets VIP' => [120, true, 360],
        ];
    }

    /**
     * Confirms a character one level short of its tier is refused and is eligible at the tier level.
     */
    public function test_level_check_uses_the_tier_of_the_character(): void
    {
        $action = new PreviewCharacterReset;

        $shortAtTwenty = $action->handle($this->character(level: 379, resets: 20), $this->tieredSettings());
        $readyAtTwenty = $action->handle($this->character(level: 380, resets: 20), $this->tieredSettings());
        $readyAtNineteen = $action->handle($this->character(level: 350, resets: 19), $this->tieredSettings());
        $vipReadyAtForty = $action->handle($this->character(level: 360, resets: 40, vipActive: true), $this->tieredSettings());
        $normalShortAtForty = $action->handle($this->character(level: 360, resets: 40), $this->tieredSettings());

        $this->assertSame([ResetBlockReason::LevelTooLow], $shortAtTwenty->blockReasons);
        $this->assertTrue($readyAtTwenty->eligible);
        $this->assertTrue($readyAtNineteen->eligible);
        $this->assertTrue($vipReadyAtForty->eligible);
        $this->assertSame([ResetBlockReason::LevelTooLow], $normalShortAtForty->blockReasons);
        $this->assertSame([400, 360], [$vipReadyAtForty->normalRequiredLevel, $vipReadyAtForty->vipRequiredLevel]);
    }

    /**
     * Confirms the maximum resets cap still refuses a reset inside the highest tier.
     */
    public function test_maximum_resets_cap_is_independent_of_the_tiers(): void
    {
        $settings = $this->tieredSettings(maximumResets: 50);
        $action = new PreviewCharacterReset;

        $lastAllowed = $action->handle($this->character(level: 400, resets: 49), $settings);
        $pastTheCap = $action->handle($this->character(level: 400, resets: 50), $settings);

        $this->assertTrue($lastAllowed->eligible);
        $this->assertSame([ResetBlockReason::MaximumResetsReached], $pastTheCap->blockReasons);
    }

    /**
     * Confirms a profile without tier rows keeps the single normal and VIP levels.
     */
    public function test_profile_without_tiers_keeps_the_single_required_levels(): void
    {
        $settings = $this->tieredSettings(tiers: []);
        $action = new PreviewCharacterReset;

        $normal = $action->handle($this->character(level: 1, resets: 45), $settings);
        $vip = $action->handle($this->character(level: 1, resets: 45, vipActive: true), $settings);

        $this->assertSame([370, 370, 320], [$normal->requiredLevel, $normal->normalRequiredLevel, $normal->vipRequiredLevel]);
        $this->assertSame(320, $vip->requiredLevel);
        $this->assertSame([['fromResets' => 0, 'level' => 370, 'vipLevel' => 320]], array_map(
            static fn (ResetLevelTier $tier): array => $tier->toArray(),
            $settings->levelTiers(),
        ));
        $this->assertNull($settings->toPersistenceArray()['reset_level_tiers']);
        $this->assertSame([], $settings->toClientArray()['resetLevelTiers']);
    }

    /**
     * Confirms a tier without its own VIP level gives VIP characters the normal level.
     */
    public function test_tier_without_vip_level_uses_the_normal_level_for_vip(): void
    {
        $settings = $this->tieredSettings(tiers: [new ResetLevelTier(0, 350)]);

        $this->assertSame(350, $settings->requiredLevelFor(true, 10));
    }

    /**
     * Confirms stored rows are rebuilt in ascending order and malformed rows are skipped.
     */
    public function test_stored_rows_are_rebuilt_in_ascending_order(): void
    {
        $tiers = ResetLevelTier::listFrom([
            ['fromResets' => 20, 'level' => 380, 'vipLevel' => 330],
            ['level' => 1],
            ['fromResets' => 0, 'level' => 350, 'vipLevel' => null],
        ]);

        $this->assertSame([
            ['fromResets' => 0, 'level' => 350, 'vipLevel' => null],
            ['fromResets' => 20, 'level' => 380, 'vipLevel' => 330],
        ], array_map(static fn (ResetLevelTier $tier): array => $tier->toArray(), $tiers));
        $this->assertSame([], ResetLevelTier::listFrom(null));
    }

    /**
     * Builds the server's three reset tiers on top of single levels of 370 and VIP 320.
     *
     * @param  list<ResetLevelTier>|null  $tiers
     */
    private function tieredSettings(int $maximumResets = 999, ?array $tiers = null): ResetProfileSettings
    {
        return new ResetProfileSettings(
            enabled: true,
            requiredLevel: 370,
            maximumResets: $maximumResets,
            maximumStat: 32_767,
            grandResetRequiredResets: 1_000,
            baseZenCost: 0,
            multiplyCostByReset: false,
            clearStats: false,
            pointsMode: PointsMode::Cumulative,
            pointsPerReset: 0,
            inventoryPolicy: InventoryPolicy::KeepAll,
            vipRequiredLevel: 320,
            resetLevelTiers: $tiers ?? [
                new ResetLevelTier(0, 350, 300),
                new ResetLevelTier(20, 380, 330),
                new ResetLevelTier(40, 400, 360),
            ],
        );
    }

    /**
     * Creates one offline character with enough zen for any reset.
     */
    private function character(int $level, int $resets, bool $vipActive = false): AccountCharacter
    {
        return new AccountCharacter(
            name: 'TierHero',
            className: 'Blade Knight',
            classCode: 17,
            image: '/images/characters/muonline-web-dark-knight.png',
            level: $level,
            masterLevel: null,
            resets: $resets,
            grandResets: 0,
            zen: 2_000_000_000,
            points: 0,
            strength: 100,
            agility: 100,
            vitality: 100,
            energy: 100,
            map: 'Lorencia',
            online: false,
            vipActive: $vipActive,
        );
    }
}
