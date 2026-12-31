<?php

namespace Tests\IntegrationInterwebS6;

use App\CharacterEdit\CharacterEditBlockReason;
use App\CharacterEdit\CharacterEditChanges;
use App\CharacterEdit\Exceptions\CharacterEditRejected;
use App\CharacterMove\CharacterMoveBlockReason;
use App\CharacterMove\Exceptions\CharacterMoveRejected;
use App\CharacterServices\CharacterServiceBlockReason;
use App\CharacterServices\Exceptions\CharacterServiceRejected;
use App\CharacterServices\PurchasedResetPolicy;
use App\Game\Contracts\AccountReadRepository;
use App\Game\Contracts\CharacterEditRepository;
use App\Game\Contracts\CharacterGrandResetRepository;
use App\Game\Contracts\CharacterMoveRepository;
use App\Game\Contracts\CharacterPkClearRepository;
use App\Game\Contracts\CharacterResetRepository;
use App\Game\Contracts\CharacterServiceRepository;
use App\Game\Contracts\CharacterStatAllocationRepository;
use App\Game\Contracts\CharacterStatResetRepository;
use App\GrandReset\Exceptions\CharacterGrandResetRejected;
use App\GrandReset\GrandResetBlockReason;
use App\GrandReset\GrandResetPointsMode;
use App\PkClear\Exceptions\CharacterPkClearRejected;
use App\PkClear\PkClearBlockReason;
use App\Reset\Exceptions\CharacterResetRejected;
use App\Reset\InventoryPolicy;
use App\Reset\PointsMode;
use App\Reset\ResetBlockReason;
use App\Reset\ResetProfileSettings;
use App\StatReset\Exceptions\CharacterStatResetRejected;
use App\StatReset\StatResetBlockReason;
use App\Stats\Exceptions\CharacterStatAllocationRejected;
use App\Stats\StatAllocation;
use App\Stats\StatAllocationBlockReason;
use Illuminate\Support\Facades\DB;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Proves every character write against the real Season 6 columns with only the website's rights.
 */
final class CharacterWritesTest extends TestCase
{
    private const int DARK_LORD = 64;

    private const int BLADE_KNIGHT = 17;

    /**
     * Opens the game connection for writes and seeds one offline account.
     */
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $this->cleanGameTables();
        $this->seedAccount('Owner01', 'x');
    }

    /**
     * Confirms a reset takes the price, clears the stats and moves the character home.
     */
    public function test_reset_writes_the_progress_and_the_home_town(): void
    {
        $this->insertCharacter(self::BLADE_KNIGHT, ['ResetCount' => 2]);

        $this->reset();

        $this->assertCharacter([
            'cLevel' => 1, 'Experience' => 0, 'ResetCount' => 3, 'LevelUpPoint' => 4_500, 'Money' => 190_000_000,
            'Strength' => 28, 'Dexterity' => 20, 'Vitality' => 25, 'Energy' => 10,
            'MapNumber' => 0, 'MapPosX' => 137, 'MapPosY' => 125,
        ]);
    }

    /**
     * Confirms a reset that clears the stats stores more points than the game client can show.
     */
    public function test_reset_gives_every_earned_point_above_the_client_display(): void
    {
        $this->insertCharacter(self::BLADE_KNIGHT, ['ResetCount' => 39, 'MasterResetCount' => 3]);

        $this->reset();

        $this->assertCharacter(['ResetCount' => 40, 'LevelUpPoint' => 75_000]);
    }

    /**
     * Confirms a reset that keeps the stats takes no unspent points, up to the most the game server saves.
     */
    #[DataProvider('unspentPointsBeforeReset')]
    public function test_reset_with_kept_stats_adds_to_the_unspent_points(int $pointsBefore, int $pointsAfter): void
    {
        $this->insertCharacter(self::BLADE_KNIGHT, ['LevelUpPoint' => $pointsBefore]);

        $this->app->make(CharacterResetRepository::class)
            ->reset('Owner01', 'Hero', $this->settings(clearStats: false));

        $this->assertCharacter(['ResetCount' => 1, 'LevelUpPoint' => $pointsAfter, 'Strength' => 1_000]);
    }

    /**
     * Returns unspent points and what one reset worth 1500 points leaves.
     *
     * @return array<string, array{int, int}>
     */
    public static function unspentPointsBeforeReset(): array
    {
        return [
            'above the client display' => [100_000, 101_500],
            'at the limit of the game server' => [1_999_999_000, 2_000_000_000],
        ];
    }

    /**
     * Confirms account VIP resets at its own level and price, and loses both once it has expired.
     */
    public function test_active_vip_uses_its_own_rules_until_it_expires(): void
    {
        $this->insertCharacter(self::BLADE_KNIGHT, ['cLevel' => 380]);
        $this->setVip('1 hour');

        $this->assertTrue($this->app->make(AccountReadRepository::class)->characterFor('Owner01', 'Hero')->vipActive);
        $this->reset();
        $this->assertCharacter(['ResetCount' => 1, 'Money' => 195_000_000]);

        $this->owner()->exec('UPDATE public."Character" SET "cLevel" = 380');
        $this->setVip('-1 second');
        $this->assertResetRefused(ResetBlockReason::LevelTooLow);
    }

    /**
     * Confirms a grand reset returns a Dark Lord's Leadership to its start value and reports it.
     */
    public function test_grand_reset_clears_the_leadership_of_a_dark_lord(): void
    {
        $this->insertCharacter(self::DARK_LORD, ['ResetCount' => 40, 'Leadership' => 9_000]);

        $result = $this->app->make(CharacterGrandResetRepository::class)
            ->grandReset('Owner01', 'Hero', $this->settings());

        $this->assertSame(9_000, $result->beforeStats->toArray()['command']);
        $this->assertSame(25, $result->afterStats->toArray()['command']);
        $this->assertCharacter([
            'cLevel' => 1, 'ResetCount' => 0, 'MasterResetCount' => 1, 'LevelUpPoint' => 5_000,
            'Money' => 100_000_000, 'Strength' => 26, 'Dexterity' => 20, 'Vitality' => 20, 'Energy' => 15,
            'Leadership' => 25,
        ]);
    }

    /**
     * Confirms a grand reset that keeps the stats also keeps Leadership.
     */
    public function test_grand_reset_can_keep_every_stat(): void
    {
        $this->insertCharacter(self::DARK_LORD, ['ResetCount' => 40, 'Leadership' => 9_000]);

        $this->app->make(CharacterGrandResetRepository::class)
            ->grandReset('Owner01', 'Hero', $this->settings(clearStats: false));

        $this->assertCharacter(['MasterResetCount' => 1, 'Strength' => 1_000, 'Leadership' => 9_000]);
    }

    /**
     * Confirms a grand reset whose mode adds to the current points takes none of them.
     */
    public function test_grand_reset_that_adds_points_keeps_the_unspent_ones(): void
    {
        $this->insertCharacter(self::BLADE_KNIGHT, ['ResetCount' => 40, 'LevelUpPoint' => 100_000]);
        $settings = $this->settings(clearStats: false, grandResetPointsMode: GrandResetPointsMode::AddFixed);

        $this->app->make(CharacterGrandResetRepository::class)->grandReset('Owner01', 'Hero', $settings);

        $this->assertCharacter(['MasterResetCount' => 1, 'LevelUpPoint' => 105_000]);
    }

    /**
     * Confirms the VIP level of a grand reset, and that another class keeps its unused Leadership value.
     */
    public function test_grand_reset_follows_the_vip_level(): void
    {
        $this->insertCharacter(self::BLADE_KNIGHT, ['cLevel' => 380, 'ResetCount' => 40, 'Leadership' => 7]);
        $repository = $this->app->make(CharacterGrandResetRepository::class);

        try {
            $repository->grandReset('Owner01', 'Hero', $this->settings());
            $this->fail('An account without VIP must need the ordinary level.');
        } catch (CharacterGrandResetRejected $exception) {
            $this->assertSame(GrandResetBlockReason::LevelTooLow, $exception->reason);
        }

        $this->setVip('1 hour');
        $repository->grandReset('Owner01', 'Hero', $this->settings());

        $this->assertCharacter(['MasterResetCount' => 1, 'Leadership' => 7]);
    }

    /**
     * Confirms points above the old 16-bit limit can be spent on Leadership and returned.
     */
    public function test_points_can_be_spent_and_refunded(): void
    {
        $this->insertCharacter(self::DARK_LORD, ['LevelUpPoint' => 40_000, 'Leadership' => 25]);

        $this->app->make(CharacterStatAllocationRepository::class)
            ->allocate('Owner01', 'Hero', new StatAllocation(0, 0, 0, 0, ['command' => 39_000]), $this->settings());
        $this->assertCharacter(['LevelUpPoint' => 1_000, 'Leadership' => 39_025]);

        $this->owner()->exec('UPDATE public."Character" SET "Strength" = 26, "Dexterity" = 20, "Vitality" = 20, "Energy" = 15');
        $this->app->make(CharacterStatResetRepository::class)->resetStats('Owner01', 'Hero', $this->settings());
        $this->assertCharacter(['LevelUpPoint' => 40_000, 'Leadership' => 25]);
    }

    /**
     * Confirms a refund is refused when points would be lost above the limit of the game server.
     */
    public function test_refund_above_the_point_limit_is_refused(): void
    {
        $this->insertCharacter(self::DARK_LORD, ['LevelUpPoint' => 1_999_990_000, 'Leadership' => 20_000]);

        try {
            $this->app->make(CharacterStatResetRepository::class)->resetStats('Owner01', 'Hero', $this->settings());
            $this->fail('A refund above 2000000000 points must be refused.');
        } catch (CharacterStatResetRejected $exception) {
            $this->assertSame(StatResetBlockReason::PointLimitExceeded, $exception->reason);
        }

        $this->assertCharacter(['LevelUpPoint' => 1_999_990_000, 'Leadership' => 20_000]);
    }

    /**
     * Confirms the move to town and the PK clear write only their own columns.
     */
    public function test_move_and_pk_clear_write_the_character(): void
    {
        $this->insertCharacter(self::BLADE_KNIGHT, [
            'MapNumber' => 7, 'MapPosX' => 20, 'MapPosY' => 30, 'PkLevel' => 6, 'PkCount' => 4, 'PkTime' => 9_000,
        ]);

        $this->app->make(CharacterMoveRepository::class)->moveToTown('Owner01', 'Hero', $this->settings());
        $this->app->make(CharacterPkClearRepository::class)->clearPk('Owner01', 'Hero', $this->settings());

        $this->assertCharacter([
            'MapNumber' => 0, 'MapPosX' => 137, 'MapPosY' => 125, 'PkLevel' => 3, 'PkCount' => 0, 'PkTime' => 0,
            'Money' => 199_900_000, 'cLevel' => 400,
        ]);
    }

    /**
     * Confirms bought resets and points work, while a purchase above the point limit is refused.
     */
    public function test_bought_resets_and_points_respect_the_point_limit(): void
    {
        $this->insertCharacter(self::DARK_LORD, ['Leadership' => 500]);
        $repository = $this->app->make(CharacterServiceRepository::class);
        $policy = new PurchasedResetPolicy(40, true, PointsMode::Cumulative, 1_500, InventoryPolicy::KeepAll);

        $repository->purchaseResets('Owner01', 'Hero', 2, $policy);
        $repository->purchaseLevelUpPoints('Owner01', 'Hero', 500);
        $this->assertCharacter(['ResetCount' => 2, 'LevelUpPoint' => 3_500, 'Leadership' => 25]);

        $repository->purchaseLevelUpPoints('Owner01', 'Hero', 100_000);
        $this->assertCharacter(['LevelUpPoint' => 103_500]);

        try {
            $repository->purchaseLevelUpPoints('Owner01', 'Hero', 1_999_896_501);
            $this->fail('A purchase above 2000000000 points must be refused.');
        } catch (CharacterServiceRejected $exception) {
            $this->assertSame(CharacterServiceBlockReason::PointLimitExceeded, $exception->reason);
        }

        $this->assertCharacter(['LevelUpPoint' => 103_500]);
    }

    /**
     * Confirms the administrator's editor works although the role may not write Class.
     */
    public function test_editor_writes_everything_except_the_class(): void
    {
        $this->insertCharacter(self::DARK_LORD);
        $repository = $this->app->make(CharacterEditRepository::class);

        $repository->apply('Hero', new CharacterEditChanges(
            level: 250,
            levelUpPoints: 2_000_000_000,
            stats: ['command' => 60_000],
            pkLevel: 5,
            pkCount: 2,
            pkTime: 100,
            zen: 5,
            resets: 7,
            grandResets: 1,
        ));

        $this->assertCharacter([
            'cLevel' => 250, 'LevelUpPoint' => 2_000_000_000, 'Leadership' => 60_000, 'PkLevel' => 5, 'PkCount' => 2,
            'PkTime' => 100, 'Money' => 5, 'ResetCount' => 7, 'MasterResetCount' => 1, 'Class' => self::DARK_LORD,
        ]);
    }

    /**
     * Confirms the editor refuses what the role or the game server does not accept, and changes nothing.
     */
    #[DataProvider('refusedEdits')]
    public function test_editor_refuses_values_the_server_does_not_accept(
        CharacterEditChanges $changes,
        CharacterEditBlockReason $expectedReason,
    ): void {
        $this->insertCharacter(self::DARK_LORD);
        $before = $this->character();

        try {
            $this->app->make(CharacterEditRepository::class)->apply('Hero', $changes);
            $this->fail('The edit must be refused.');
        } catch (CharacterEditRejected $exception) {
            $this->assertSame($expectedReason, $exception->reason);
        }

        $this->assertSame($before, $this->character());
    }

    /**
     * Returns edits outside the server's rules.
     *
     * @return array<string, array{CharacterEditChanges, CharacterEditBlockReason}>
     */
    public static function refusedEdits(): array
    {
        return [
            'another class' => [new CharacterEditChanges(classCode: 66, level: 10), CharacterEditBlockReason::ClassChangeUnavailable],
            'too many points' => [new CharacterEditChanges(levelUpPoints: 2_000_000_001), CharacterEditBlockReason::InvalidValue],
            'no PK level' => [new CharacterEditChanges(pkLevel: 0), CharacterEditBlockReason::InvalidValue],
            'PK time too long' => [new CharacterEditChanges(pkTime: 100_000_001), CharacterEditBlockReason::InvalidValue],
        ];
    }

    /**
     * Confirms no character write happens while the account is online, unknown or has no status row.
     */
    #[DataProvider('blockingConnectionStates')]
    public function test_every_write_is_refused_unless_the_account_is_offline(string $statement): void
    {
        $this->insertCharacter(self::DARK_LORD, ['ResetCount' => 40, 'PkLevel' => 6, 'MapNumber' => 7]);
        $this->owner()->exec($statement);
        $before = $this->character();
        $settings = $this->settings();
        $policy = new PurchasedResetPolicy(99, true, PointsMode::Cumulative, 1_500, InventoryPolicy::KeepAll);
        $allocation = new StatAllocation(1, 0, 0, 0);

        $writes = [
            [fn () => $this->app->make(CharacterResetRepository::class)->reset('Owner01', 'Hero', $this->settings(maximumResets: 99)), CharacterResetRejected::class, ResetBlockReason::CharacterOnline],
            [fn () => $this->app->make(CharacterGrandResetRepository::class)->grandReset('Owner01', 'Hero', $settings), CharacterGrandResetRejected::class, GrandResetBlockReason::CharacterOnline],
            [fn () => $this->app->make(CharacterStatAllocationRepository::class)->allocate('Owner01', 'Hero', $allocation, $settings), CharacterStatAllocationRejected::class, StatAllocationBlockReason::CharacterOnline],
            [fn () => $this->app->make(CharacterStatResetRepository::class)->resetStats('Owner01', 'Hero', $settings), CharacterStatResetRejected::class, StatResetBlockReason::CharacterOnline],
            [fn () => $this->app->make(CharacterMoveRepository::class)->moveToTown('Owner01', 'Hero', $settings), CharacterMoveRejected::class, CharacterMoveBlockReason::CharacterOnline],
            [fn () => $this->app->make(CharacterPkClearRepository::class)->clearPk('Owner01', 'Hero', $settings), CharacterPkClearRejected::class, PkClearBlockReason::CharacterOnline],
            [fn () => $this->app->make(CharacterServiceRepository::class)->purchaseResets('Owner01', 'Hero', 1, $policy), CharacterServiceRejected::class, CharacterServiceBlockReason::CharacterOnline],
            [fn () => $this->app->make(CharacterServiceRepository::class)->purchaseLevelUpPoints('Owner01', 'Hero', 1), CharacterServiceRejected::class, CharacterServiceBlockReason::CharacterOnline],
            [fn () => $this->app->make(CharacterEditRepository::class)->apply('Hero', new CharacterEditChanges(level: 5)), CharacterEditRejected::class, CharacterEditBlockReason::CharacterOnline],
        ];

        foreach ($writes as [$write, $exceptionClass, $expectedReason]) {
            try {
                $write();
                $this->fail($exceptionClass.' was expected.');
            } catch (CharacterResetRejected|CharacterGrandResetRejected|CharacterStatAllocationRejected|CharacterStatResetRejected|CharacterMoveRejected|CharacterPkClearRejected|CharacterServiceRejected|CharacterEditRejected $exception) {
                $this->assertInstanceOf($exceptionClass, $exception);
                $this->assertSame($expectedReason, $exception->reason);
            }
        }

        $this->assertSame($before, $this->character());
    }

    /**
     * Returns the statements that leave the account in a state other than offline.
     *
     * @return array<string, array{string}>
     */
    public static function blockingConnectionStates(): array
    {
        return [
            'online' => ['UPDATE public."MEMB_STAT" SET "ConnectStat" = 1'],
            'unknown value' => ['UPDATE public."MEMB_STAT" SET "ConnectStat" = 2'],
            'empty value' => ['UPDATE public."MEMB_STAT" SET "ConnectStat" = NULL'],
            'no row' => ['DELETE FROM public."MEMB_STAT"'],
        ];
    }

    /**
     * Runs one reset through the bound adapter.
     */
    private function reset(): void
    {
        $this->app->make(CharacterResetRepository::class)->reset('Owner01', 'Hero', $this->settings());
    }

    /**
     * Asserts a reset is refused for the given reason.
     */
    private function assertResetRefused(ResetBlockReason $expectedReason): void
    {
        try {
            $this->reset();
            $this->fail('The reset must be refused.');
        } catch (CharacterResetRejected $exception) {
            $this->assertSame($expectedReason, $exception->reason);
        }
    }

    /**
     * Returns the server's own reset rules, with a lower VIP level and price to tell the two apart.
     */
    private function settings(
        bool $clearStats = true,
        int $maximumResets = 40,
        GrandResetPointsMode $grandResetPointsMode = GrandResetPointsMode::FixedCumulative,
    ): ResetProfileSettings {
        return new ResetProfileSettings(
            enabled: true,
            requiredLevel: 400,
            maximumResets: $maximumResets,
            maximumStat: 65_535,
            grandResetRequiredResets: 40,
            baseZenCost: 10_000_000,
            multiplyCostByReset: false,
            clearStats: $clearStats,
            pointsMode: PointsMode::Cumulative,
            pointsPerReset: 1_500,
            inventoryPolicy: InventoryPolicy::KeepAll,
            grandResetRequiredLevel: 400,
            grandResetBaseZenCost: 100_000_000,
            grandResetClearStats: $clearStats,
            grandResetPointsMode: $grandResetPointsMode,
            grandResetPoints: 5_000,
            statResetRequiredResets: 0,
            resetPointsPerGrandReset: 5_000,
            vipRequiredLevel: 380,
            vipBaseZenCost: 5_000_000,
            grandResetVipRequiredLevel: 380,
        );
    }

    /**
     * Gives the account VIP that ends after the interval, in the UTC time the server stores.
     */
    private function setVip(string $interval): void
    {
        $this->owner()
            ->prepare('UPDATE public."MEMB_INFO" SET "AccountLevel" = 1, "AccountExpireDate" = LOCALTIMESTAMP + ?::interval')
            ->execute([$interval]);
    }

    /**
     * Inserts one level 400 character as the database owner.
     *
     * @param  array<string, int>  $overrides
     */
    private function insertCharacter(int $classCode, array $overrides = []): void
    {
        $this->seedRow('Character', [
            'AccountID' => 'Owner01', 'Name' => 'Hero', 'Class' => $classCode, 'cLevel' => 400, 'Experience' => 9_000,
            'LevelUpPoint' => 0, 'Strength' => 1_000, 'Dexterity' => 1_000, 'Vitality' => 1_000, 'Energy' => 1_000,
            'Leadership' => 25, 'Money' => 200_000_000, 'MapNumber' => 0, 'MapPosX' => 10, 'MapPosY' => 10,
            ...$overrides,
        ]);
    }

    /**
     * Asserts the stored values of the seeded character.
     *
     * @param  array<string, int>  $expected
     */
    private function assertCharacter(array $expected): void
    {
        $actual = array_intersect_key($this->character(), $expected);

        $this->assertEqualsCanonicalizing(array_keys($expected), array_keys($actual));

        foreach ($expected as $column => $value) {
            $this->assertSame($value, $actual[$column], $column);
        }
    }

    /**
     * Reads the seeded character as the database owner, without its binary columns.
     *
     * @return array<string, int|string|null>
     */
    private function character(): array
    {
        return $this->owner()->query(
            'SELECT "cLevel", "Experience", "LevelUpPoint", "Class", "Strength", "Dexterity", "Vitality", "Energy", '
            .'"Leadership", "Money", "MapNumber", "MapPosX", "MapPosY", "PkLevel", "PkCount", "PkTime", "ResetCount", '
            .'"MasterResetCount" FROM public."Character"',
        )->fetch(PDO::FETCH_ASSOC);
    }
}
