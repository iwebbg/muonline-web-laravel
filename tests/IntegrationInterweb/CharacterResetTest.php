<?php

namespace Tests\IntegrationInterweb;

use App\CharacterEdit\CharacterEditChanges;
use App\Game\Contracts\CharacterEditRepository;
use App\Game\Contracts\CharacterGrandResetRepository;
use App\Game\Contracts\CharacterResetRepository;
use App\Game\Contracts\CharacterStatAllocationRepository;
use App\Game\Contracts\CharacterStatResetRepository;
use App\GrandReset\GrandResetPointsMode;
use App\Reset\Exceptions\CharacterResetRejected;
use App\Reset\InventoryPolicy;
use App\Reset\PointsMode;
use App\Reset\ResetBlockReason;
use App\Reset\ResetProfileSettings;
use App\Stats\StatAllocation;
use Illuminate\Support\Facades\DB;

/**
 * Proves resets and point spending against the real PostgreSQL columns with only the live website rights.
 */
final class CharacterResetTest extends TestCase
{
    /**
     * Takes away the MEMB_STAT right the live server does not grant and seeds one account.
     */
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $this->owner()->exec('REVOKE UPDATE ("ServerName") ON public."MEMB_STAT" FROM mu_web_game');
        $this->cleanGameTables();
        $this->seedAccount('Owner01', 'x');
    }

    /**
     * Restores the right the website's own installer grants, which other tests assert.
     */
    protected function tearDown(): void
    {
        $this->owner()->exec('GRANT UPDATE ("ServerName") ON public."MEMB_STAT" TO mu_web_game');
        parent::tearDown();
    }

    /**
     * Confirms the hundredth reset stores 100000 points and the next cycle keeps the grand-reset bonus.
     */
    public function test_full_cycle_stores_the_same_points_as_the_game(): void
    {
        $this->insertCharacter(level: 350, resets: 99);

        $this->reset();
        $this->assertCharacter(['LevelUpPoint' => 100_000, 'Resets' => 100, 'GrandResets' => 0, 'Money' => 95_000_000]);

        $this->owner()->exec('UPDATE public."Character" SET "cLevel" = 350, "Resets" = 103');
        $this->app->make(CharacterGrandResetRepository::class)->grandReset('Owner01', 'Hero', $this->settings());
        $this->assertCharacter(['LevelUpPoint' => 10_000, 'Resets' => 3, 'GrandResets' => 1, 'Money' => 90_000_000]);

        $this->owner()->exec('UPDATE public."Character" SET "cLevel" = 350, "Resets" = 49');
        $this->reset();
        $this->assertCharacter(['LevelUpPoint' => 60_000, 'Resets' => 50, 'GrandResets' => 1, 'Money' => 85_000_000]);
    }

    /**
     * Confirms active VIP resets at its own level and price, and the same level is refused once it has expired.
     */
    public function test_vip_is_read_from_the_locked_character(): void
    {
        $this->insertCharacter(level: 300, resets: 0);
        $this->owner()->exec('UPDATE public."Character" SET "IsVip" = 1, "VipExpirationTime" = '.(time() + 600));

        $this->reset();
        $this->assertCharacter(['LevelUpPoint' => 1_000, 'Resets' => 1, 'GrandResets' => 0, 'Money' => 96_000_000]);

        $this->owner()->exec('UPDATE public."Character" SET "cLevel" = 300, "VipExpirationTime" = '.(time() - 1));

        try {
            $this->reset();
            $this->fail('An expired VIP must need the ordinary level.');
        } catch (CharacterResetRejected $exception) {
            $this->assertSame(ResetBlockReason::LevelTooLow, $exception->reason);
        }
    }

    /**
     * Confirms more than 65535 points can be spent, refunded and edited.
     */
    public function test_large_point_totals_can_be_spent_refunded_and_edited(): void
    {
        $this->insertCharacter(level: 350, resets: 5, points: 100_000);

        $this->app->make(CharacterStatAllocationRepository::class)
            ->allocate('Owner01', 'Hero', new StatAllocation(30_000, 0, 0, 0), $this->settings());
        $this->assertSame(70_000, $this->character()['LevelUpPoint']);

        $this->app->make(CharacterStatResetRepository::class)->resetStats('Owner01', 'Hero', $this->settings());
        $this->assertGreaterThan(100_000, $this->character()['LevelUpPoint']);

        $this->app->make(CharacterEditRepository::class)->apply('Hero', new CharacterEditChanges(levelUpPoints: 2_147_483_647));
        $this->assertSame(2_147_483_647, $this->character()['LevelUpPoint']);
    }

    /**
     * Confirms an online account is still refused although its row cannot be locked.
     */
    public function test_online_account_is_refused(): void
    {
        $this->insertCharacter(level: 350, resets: 0);
        $this->owner()->exec('UPDATE public."MEMB_STAT" SET "ConnectStat" = 1');

        try {
            $this->reset();
            $this->fail('An online account must not be reset.');
        } catch (CharacterResetRejected $exception) {
            $this->assertSame(ResetBlockReason::CharacterOnline, $exception->reason);
        }
    }

    /**
     * Runs one reset through the bound Interweb adapter.
     */
    private function reset(): void
    {
        $this->app->make(CharacterResetRepository::class)->reset('Owner01', 'Hero', $this->settings());
    }

    /**
     * Returns the values the owner plans to enter, with a maximum that allows a whole cycle.
     */
    private function settings(): ResetProfileSettings
    {
        return new ResetProfileSettings(
            enabled: true,
            requiredLevel: 350,
            maximumResets: 200,
            maximumStat: 32_767,
            grandResetRequiredResets: 100,
            baseZenCost: 5_000_000,
            multiplyCostByReset: false,
            clearStats: true,
            pointsMode: PointsMode::Cumulative,
            pointsPerReset: 1_000,
            inventoryPolicy: InventoryPolicy::KeepAll,
            grandResetClearStats: true,
            grandResetPointsMode: GrandResetPointsMode::FixedCumulative,
            grandResetPoints: 10_000,
            resetPointsPerGrandReset: 10_000,
            vipRequiredLevel: 300,
            vipBaseZenCost: 4_000_000,
        );
    }

    /**
     * Inserts one offline Blade Knight as the database owner.
     */
    private function insertCharacter(int $level, int $resets, int $points = 0): void
    {
        $this->owner()->prepare(
            'INSERT INTO public."Character" ("AccountID", "Name", "Class", "cLevel", "LevelUpPoint", "Strength", '
            .'"Dexterity", "Vitality", "Energy", "Money", "MapNumber", "Resets", "DbVersion") '
            ."VALUES ('Owner01', 'Hero', 17, ?, ?, 100, 100, 120, 100, 100000000, 0, ?, 1)",
        )->execute([$level, $points, $resets]);
    }

    /**
     * Asserts the stored progression of the seeded character.
     *
     * @param  array<string, int>  $expected
     */
    private function assertCharacter(array $expected): void
    {
        $this->assertSame($expected, array_intersect_key($this->character(), $expected));
    }

    /**
     * Reads the seeded character as the database owner.
     *
     * @return array<string, int>
     */
    private function character(): array
    {
        return $this->owner()
            ->query('select "LevelUpPoint", "Resets", "GrandResets", "Money" from public."Character"')
            ->fetch(\PDO::FETCH_ASSOC);
    }
}
