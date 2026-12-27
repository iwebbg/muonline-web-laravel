<?php

namespace Tests\Feature;

use App\CharacterEdit\CharacterEditChanges;
use App\CharacterServices\PurchasedResetPolicy;
use App\Game\Contracts\AccountReadRepository;
use App\Game\Contracts\CharacterEditRepository;
use App\Game\Contracts\CharacterGrandResetRepository;
use App\Game\Contracts\CharacterResetRepository;
use App\Game\Contracts\CharacterServiceRepository;
use App\Game\Contracts\CharacterStatAllocationRepository;
use App\Game\Contracts\CharacterStatResetRepository;
use App\Game\Data\AccountCharacter;
use App\Game\Repositories\SqlServer1_0MCharacterServiceRepository;
use App\Game\Repositories\SqlServer97d99iCharacterServiceRepository;
use App\Game\Repositories\SqlServerMuEmuSeason6CharacterServiceRepository;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\Interweb97d99i\Interweb97d99iProfile;
use App\Game\Versions\MuDevsSeason21\MuDevsSeason21Profile;
use App\Game\Versions\MuEmuSeason6\MuEmuSeason6Profile;
use App\Game\Versions\Version1_0M\Version1_0MProfile;
use App\Game\Versions\Version97d99i\Version97d99iProfile;
use App\GrandReset\Actions\PreviewCharacterGrandReset;
use App\GrandReset\Exceptions\CharacterGrandResetRejected;
use App\GrandReset\GrandResetPointsMode;
use App\Reset\Actions\PreviewCharacterReset;
use App\Reset\Exceptions\CharacterResetRejected;
use App\Reset\InventoryPolicy;
use App\Reset\PointsMode;
use App\Reset\ResetBlockReason;
use App\Reset\ResetProfileSettings;
use App\Stats\StatAllocation;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Verifies the lasting grand-reset bonus and the VIP rules against every game adapter.
 *
 * Each case compares the preview the player sees with the row the same adapter writes.
 */
final class ResetBonusAndVipRulesTest extends TestCase
{
    private const ACCOUNT = 'owner';

    private const HERO = 'Hero';

    private const TARKAN_MAP = 8;

    /**
     * Creates one disposable table set holding the columns of every supported schema.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
        $connection = $this->game();
        $connection->statement('CREATE TABLE MEMB_STAT (memb___id TEXT PRIMARY KEY, ConnectStat INTEGER NULL)');
        $connection->statement('CREATE TABLE MEMB_INFO (memb___id TEXT PRIMARY KEY, AccountLevel INTEGER NULL, AccountExpireDate TEXT NULL)');
        $connection->statement('CREATE TABLE MasterSkillTree (CharacterIndex INTEGER PRIMARY KEY, MasterLevel INTEGER NULL)');
        $connection->statement(<<<'SQL'
            CREATE TABLE Character (
                AccountID TEXT NOT NULL, Name TEXT PRIMARY KEY, CharacterIndex INTEGER NULL,
                Class INTEGER NULL, cLevel INTEGER NULL, Experience INTEGER NULL, LevelUpPoint INTEGER NULL,
                Strength INTEGER NULL, Dexterity INTEGER NULL, Vitality INTEGER NULL, Energy INTEGER NULL,
                Leadership INTEGER NULL, Money INTEGER NULL, MapNumber INTEGER NULL, MapPosX INTEGER NULL, MapPosY INTEGER NULL,
                PkLevel INTEGER NULL, PkCount INTEGER NULL, PkTime INTEGER NULL,
                Resets INTEGER NULL, GrandResets INTEGER NULL, ResetCount INTEGER NULL, MasterResetCount INTEGER NULL,
                IsVip INTEGER NOT NULL DEFAULT 0, VipExpirationTime INTEGER NOT NULL DEFAULT 0
            )
        SQL);
        $connection->table('MEMB_STAT')->insert(['memb___id' => self::ACCOUNT, 'ConnectStat' => 0]);
        $connection->table('MEMB_INFO')->insert(['memb___id' => self::ACCOUNT, 'AccountLevel' => 0, 'AccountExpireDate' => '1900-01-01 00:00:00']);
    }

    /**
     * Confirms the bonus counts the grand resets the hero has, and the written points match the preview.
     */
    #[DataProvider('resetPointCases')]
    public function test_reset_writes_the_previewed_points(
        string $profileClass,
        PointsMode $pointsMode,
        int $bonus,
        int $resets,
        int $grandResets,
        int $expectedPoints,
    ): void {
        $this->useProfile($profileClass);
        $this->insertHero(resets: $resets, grandResets: $grandResets);
        $settings = $this->settings(['pointsMode' => $pointsMode, 'resetPointsPerGrandReset' => $bonus]);

        $preview = (new PreviewCharacterReset)->handle($this->readHero(), $settings);
        $result = $this->app->make(CharacterResetRepository::class)->reset(self::ACCOUNT, self::HERO, $settings);
        $hero = $this->readHero();

        $this->assertSame($expectedPoints, $preview->resultingPoints);
        $this->assertSame($bonus * $grandResets, $preview->grandResetBonusPoints);
        $this->assertSame($expectedPoints, $result->afterSnapshot['points']);
        $this->assertSame(
            [$preview->resultingPoints, $preview->resultingResets, $preview->resultingZen, $grandResets],
            [$hero->points, $hero->resets, $hero->zen, $hero->grandResets],
        );
    }

    /**
     * Returns the owner's formula examples for every adapter.
     *
     * @return iterable<string, array{class-string, PointsMode, int, int, int, int}>
     */
    public static function resetPointCases(): iterable
    {
        foreach (self::profiles() as $name => [$profileClass]) {
            yield "{$name}: no grand reset" => [$profileClass, PointsMode::Cumulative, 10_000, 49, 0, 50_000];
            yield "{$name}: one grand reset" => [$profileClass, PointsMode::Cumulative, 10_000, 49, 1, 60_000];
            yield "{$name}: three grand resets" => [$profileClass, PointsMode::Cumulative, 10_000, 49, 3, 80_000];
            yield "{$name}: bonus off" => [$profileClass, PointsMode::Cumulative, 0, 49, 3, 50_000];
            yield "{$name}: fixed points with bonus" => [$profileClass, PointsMode::Fixed, 10_000, 49, 3, 80_000];
            yield "{$name}: hundredth reset" => [$profileClass, PointsMode::Cumulative, 10_000, 99, 0, 100_000];
        }
    }

    /**
     * Confirms a grand reset drops the old points, takes exactly the required resets and keeps the rest.
     */
    #[DataProvider('grandResetCases')]
    public function test_grand_reset_writes_the_previewed_outcome(
        string $profileClass,
        int $grandResets,
        int $expectedPoints,
        int $expectedLastingBonus,
    ): void {
        $this->useProfile($profileClass);
        $this->insertHero(resets: 103, grandResets: $grandResets, points: 100_000);
        $settings = $this->settings();

        $preview = $this->app->make(PreviewCharacterGrandReset::class)->handle($this->readHero(), $settings);
        $this->app->make(CharacterGrandResetRepository::class)->grandReset(self::ACCOUNT, self::HERO, $settings);
        $hero = $this->readHero();

        $this->assertSame($expectedPoints, $preview->resultingPoints);
        $this->assertSame($expectedLastingBonus, $preview->lastingBonusPoints);
        $this->assertSame(
            [$expectedPoints, 3, $grandResets + 1, $preview->resultingZen],
            [$hero->points, $hero->resets, $hero->grandResets, $hero->zen],
        );
    }

    /**
     * Returns the first and second grand reset for every adapter.
     *
     * @return iterable<string, array{class-string, int, int, int}>
     */
    public static function grandResetCases(): iterable
    {
        foreach (self::profiles() as $name => [$profileClass]) {
            yield "{$name}: first grand reset" => [$profileClass, 0, 10_000, 10_000];
            yield "{$name}: second grand reset" => [$profileClass, 1, 20_000, 20_000];
        }
    }

    /**
     * Confirms only active VIP lowers the level and price, at the exact level boundaries.
     */
    #[DataProvider('vipCases')]
    public function test_vip_state_selects_the_level_and_price(
        string $profileClass,
        string $vipState,
        int $level,
        ?int $expectedCost,
    ): void {
        $this->useProfile($profileClass);
        $this->insertHero(level: $level);
        $this->setVip($vipState);
        $settings = $this->settings();

        $preview = (new PreviewCharacterReset)->handle($this->readHero(), $settings);

        $this->assertSame($expectedCost !== null, $preview->eligible);
        $this->assertSame($vipState === 'active', $preview->vipActive);
        $this->assertSame([350, 300], [$preview->normalRequiredLevel, $preview->vipRequiredLevel]);

        try {
            $this->app->make(CharacterResetRepository::class)->reset(self::ACCOUNT, self::HERO, $settings);
        } catch (CharacterResetRejected $exception) {
            $this->assertNull($expectedCost);
            $this->assertSame(ResetBlockReason::LevelTooLow, $exception->reason);

            return;
        }

        $this->assertSame($expectedCost, $preview->zenCost);
        $this->assertSame(100_000_000 - $expectedCost, $this->readHero()->zen);
    }

    /**
     * Returns every VIP state at levels 299, 300, 349 and 350 for the adapters that store VIP.
     *
     * @return iterable<string, array{class-string, string, int, int|null}>
     */
    public static function vipCases(): iterable
    {
        foreach (self::vipProfiles() as $name => [$profileClass]) {
            foreach (['none', 'expired'] as $vipState) {
                yield "{$name}: {$vipState} at 300" => [$profileClass, $vipState, 300, null];
                yield "{$name}: {$vipState} at 349" => [$profileClass, $vipState, 349, null];
                yield "{$name}: {$vipState} at 350" => [$profileClass, $vipState, 350, 5_000_000];
            }

            yield "{$name}: active at 299" => [$profileClass, 'active', 299, null];
            yield "{$name}: active at 300" => [$profileClass, 'active', 300, 4_000_000];
            yield "{$name}: active at 350" => [$profileClass, 'active', 350, 4_000_000];
        }
    }

    /**
     * Confirms VIP that ends after the preview no longer opens the lower level when the reset is written.
     */
    #[DataProvider('vipProfiles')]
    public function test_vip_ending_after_the_preview_is_decided_by_the_locked_row(string $profileClass): void
    {
        $this->useProfile($profileClass);
        $this->insertHero(level: 300, resets: 100);
        $this->setVip('active');
        $settings = $this->settings();
        $hero = $this->readHero();
        $this->assertTrue((new PreviewCharacterReset)->handle($hero, $settings)->eligible);
        $this->assertTrue($this->app->make(PreviewCharacterGrandReset::class)->handle($hero, $settings)->eligible);

        $this->setVip('expired');

        try {
            $this->app->make(CharacterResetRepository::class)->reset(self::ACCOUNT, self::HERO, $settings);
            $this->fail('An expired VIP must not reset at the VIP level.');
        } catch (CharacterResetRejected $exception) {
            $this->assertSame(ResetBlockReason::LevelTooLow, $exception->reason);
        }

        try {
            $this->app->make(CharacterGrandResetRepository::class)->grandReset(self::ACCOUNT, self::HERO, $settings);
            $this->fail('An expired VIP must not grand reset at the VIP level.');
        } catch (CharacterGrandResetRejected $exception) {
            $this->assertSame('level_too_low', $exception->reason->value);
        }

        $this->assertEquals([100, 0, 100_000_000], [$this->readHero()->resets, $this->readHero()->grandResets, $this->readHero()->zen]);
    }

    /**
     * Confirms active VIP uses its own grand-reset level and price in the write.
     */
    #[DataProvider('vipProfiles')]
    public function test_active_vip_grand_resets_at_its_own_level_and_price(string $profileClass): void
    {
        $this->useProfile($profileClass);
        $this->insertHero(level: 300, resets: 100);
        $this->setVip('active');

        $this->app->make(CharacterGrandResetRepository::class)->grandReset(self::ACCOUNT, self::HERO, $this->settings());

        $this->assertSame([1, 96_000_000], [$this->readHero()->grandResets, $this->readHero()->zen]);
    }

    /**
     * Confirms blank VIP values leave an active VIP on the ordinary level and price.
     */
    #[DataProvider('vipProfiles')]
    public function test_blank_vip_values_change_nothing(string $profileClass): void
    {
        $this->useProfile($profileClass);
        $this->insertHero(level: 349);
        $this->setVip('active');
        $settings = $this->settings(['vipRequiredLevel' => null, 'vipBaseZenCost' => null]);

        $tooLow = (new PreviewCharacterReset)->handle($this->readHero(), $settings);
        $this->game()->table('Character')->update(['cLevel' => 350]);
        $this->app->make(CharacterResetRepository::class)->reset(self::ACCOUNT, self::HERO, $settings);

        $this->assertSame([ResetBlockReason::LevelTooLow], $tooLow->blockReasons);
        $this->assertSame(95_000_000, $this->readHero()->zen);
    }

    /**
     * Confirms 97d+99i VIP ends exactly at the stored second, and a set flag without time is not VIP.
     */
    #[TestWith([1, 0, false])]
    #[TestWith([1, 1, true])]
    #[TestWith([0, 1, false])]
    public function test_character_vip_boundary(int $isVip, int $secondsLeft, bool $expectedActive): void
    {
        $this->useProfile(Interweb97d99iProfile::class);
        $this->insertHero();
        $this->game()->table('Character')->update([
            'IsVip' => $isVip,
            'VipExpirationTime' => now()->getTimestamp() + $secondsLeft,
        ]);

        $this->assertSame($expectedActive, $this->readHero()->vipActive);
    }

    /**
     * Confirms 100000 points survive allocation, stat reset and an administrator edit in every adapter.
     */
    #[DataProvider('profiles')]
    public function test_large_point_totals_are_not_cut_or_refused(string $profileClass): void
    {
        $this->useProfile($profileClass);
        $this->insertHero(points: 100_000);
        $settings = $this->settings();

        $this->app->make(CharacterStatAllocationRepository::class)
            ->allocate(self::ACCOUNT, self::HERO, new StatAllocation(30_000, 0, 0, 0), $settings);
        $this->assertSame(70_000, $this->readHero()->points);

        $statReset = $this->app->make(CharacterStatResetRepository::class)->resetStats(self::ACCOUNT, self::HERO, $settings);
        $this->assertGreaterThan(100_000, $this->readHero()->points);
        $this->assertSame($this->readHero()->points, $statReset->afterPoints);

        $edit = $this->app->make(CharacterEditRepository::class)
            ->apply(self::HERO, new CharacterEditChanges(levelUpPoints: 2_147_483_647));
        $this->assertSame(2_147_483_647, $edit->after->levelUpPoints);
    }

    /**
     * Confirms a reset with kept stats adds its points to the unspent ones in every adapter.
     *
     * The stats stay as they are, so the points already spent must not be paid out again,
     * and the points not yet spent must not be lost.
     */
    #[DataProvider('profiles')]
    public function test_kept_stats_reset_adds_points_to_unspent_points(string $profileClass): void
    {
        $this->useProfile($profileClass);
        $this->insertHero(resets: 4, points: 1_234);
        $settings = $this->settings([
            'clearStats' => false,
            'pointsMode' => PointsMode::Fixed,
            'pointsPerReset' => 500,
            'resetPointsPerGrandReset' => 0,
        ]);

        $preview = (new PreviewCharacterReset)->handle($this->readHero(), $settings);
        $this->app->make(CharacterResetRepository::class)->reset(self::ACCOUNT, self::HERO, $settings);
        $hero = $this->readHero();

        $this->assertSame(1_734, $preview->resultingPoints);
        $this->assertSame([1_734, 5, 1_000], [$hero->points, $hero->resets, $hero->strength]);
    }

    /**
     * Confirms a paid package with kept stats adds the points of each reset to the unspent ones.
     */
    #[TestWith([Version97d99iProfile::class, SqlServer97d99iCharacterServiceRepository::class])]
    #[TestWith([Version1_0MProfile::class, SqlServer1_0MCharacterServiceRepository::class])]
    #[TestWith([MuEmuSeason6Profile::class, SqlServerMuEmuSeason6CharacterServiceRepository::class])]
    public function test_kept_stats_paid_resets_add_points_to_unspent_points(string $profileClass, string $repositoryClass): void
    {
        $this->useProfile($profileClass);
        $this->insertHero(resets: 4, points: 1_234);
        $settings = $this->settings(['clearStats' => false, 'pointsMode' => PointsMode::Fixed, 'pointsPerReset' => 500]);

        $this->app->make($repositoryClass)->purchaseResets(
            self::ACCOUNT,
            self::HERO,
            3,
            PurchasedResetPolicy::fromResetSettings($settings),
        );

        $this->assertSame([7, 2_734], [$this->readHero()->resets, $this->readHero()->points]);
    }

    /**
     * Confirms a paid reset package gives the same points as an ordinary reset.
     */
    #[TestWith([Version97d99iProfile::class, SqlServer97d99iCharacterServiceRepository::class])]
    #[TestWith([Version1_0MProfile::class, SqlServer1_0MCharacterServiceRepository::class])]
    #[TestWith([MuEmuSeason6Profile::class, SqlServerMuEmuSeason6CharacterServiceRepository::class])]
    public function test_paid_resets_include_the_bonus(string $profileClass, string $repositoryClass): void
    {
        $this->useProfile($profileClass);
        $this->insertHero(resets: 45, grandResets: 1);

        $this->app->make($repositoryClass)->purchaseResets(
            self::ACCOUNT,
            self::HERO,
            5,
            PurchasedResetPolicy::fromResetSettings($this->settings()),
        );

        $this->assertSame([50, 60_000], [$this->readHero()->resets, $this->readHero()->points]);
    }

    /**
     * Confirms a reset moves the hero from Tarkan to its home town, as the in-game /reset does.
     *
     * @param  class-string<GameVersionProfile>  $profileClass
     * @param  array{int, int, int}  $expectedPosition
     */
    #[DataProvider('homeTownCases')]
    public function test_reset_moves_the_hero_to_its_home_town(
        string $profileClass,
        int $classCode,
        array $expectedPosition,
    ): void {
        $this->useProfile($profileClass);
        $this->insertHero(classCode: $classCode);

        $this->app->make(CharacterResetRepository::class)->reset(self::ACCOUNT, self::HERO, $this->settings());

        $this->assertSame($expectedPosition, $this->heroPosition());
    }

    /**
     * Confirms a grand reset moves the hero from Tarkan to its home town.
     *
     * @param  class-string<GameVersionProfile>  $profileClass
     * @param  array{int, int, int}  $expectedPosition
     */
    #[DataProvider('homeTownCases')]
    public function test_grand_reset_moves_the_hero_to_its_home_town(
        string $profileClass,
        int $classCode,
        array $expectedPosition,
    ): void {
        $this->useProfile($profileClass);
        $this->insertHero(resets: 103, classCode: $classCode);

        $this->app->make(CharacterGrandResetRepository::class)->grandReset(self::ACCOUNT, self::HERO, $this->settings());

        $this->assertSame($expectedPosition, $this->heroPosition());
    }

    /**
     * Confirms a paid reset package moves the hero from Tarkan to its home town.
     *
     * @param  class-string<GameVersionProfile>  $profileClass
     * @param  array{int, int, int}  $expectedPosition
     */
    #[DataProvider('paidHomeTownCases')]
    public function test_paid_resets_move_the_hero_to_its_home_town(
        string $profileClass,
        int $classCode,
        array $expectedPosition,
    ): void {
        $this->useProfile($profileClass);
        $this->insertHero(classCode: $classCode);

        $this->app->make(CharacterServiceRepository::class)->purchaseResets(
            self::ACCOUNT,
            self::HERO,
            1,
            PurchasedResetPolicy::fromResetSettings($this->settings()),
        );

        $this->assertSame($expectedPosition, $this->heroPosition());
    }

    /**
     * Returns elves (Noria), summoners (Elbeland) and a knight (Lorencia) for every adapter.
     *
     * @return iterable<string, array{class-string, int, array{int, int, int}}>
     */
    public static function homeTownCases(): iterable
    {
        foreach (self::profiles() as $name => [$profileClass]) {
            yield "{$name}: Fairy Elf goes to Noria" => [$profileClass, 32, [3, 175, 112]];
            yield "{$name}: Muse Elf goes to Noria" => [$profileClass, 33, [3, 175, 112]];
            yield "{$name}: Blade Knight goes to Lorencia" => [$profileClass, 17, [0, 137, 125]];
        }

        foreach (['MuEMU S6' => MuEmuSeason6Profile::class, 'MUDevs S21' => MuDevsSeason21Profile::class] as $name => $profileClass) {
            yield "{$name}: Summoner goes to Elbeland" => [$profileClass, 80, [51, 52, 225]];
            yield "{$name}: Bloody Summoner goes to Elbeland" => [$profileClass, 81, [51, 52, 225]];
            yield "{$name}: Rage Fighter goes to Lorencia" => [$profileClass, 96, [0, 137, 125]];
        }
    }

    /**
     * Returns the home town cases whose adapter sells resets without an operation journal.
     *
     * MUDevs S21 paid resets need a journaled operation and are covered by
     * MuDevsSeason21PaidProgressionTest.
     *
     * @return iterable<string, array{class-string, int, array{int, int, int}}>
     */
    public static function paidHomeTownCases(): iterable
    {
        foreach (self::homeTownCases() as $name => $case) {
            if ($case[0] === MuDevsSeason21Profile::class) {
                continue;
            }

            yield $name => $case;
        }
    }

    /**
     * Returns every supported adapter.
     *
     * @return array<string, array{class-string}>
     */
    public static function profiles(): array
    {
        return [
            ...self::vipProfiles(),
            '1.0M' => [Version1_0MProfile::class],
        ];
    }

    /**
     * Returns the adapters whose schema stores VIP time.
     *
     * @return array<string, array{class-string}>
     */
    public static function vipProfiles(): array
    {
        return [
            '97d99i' => [Version97d99iProfile::class],
            'interweb' => [Interweb97d99iProfile::class],
            'MuEMU S6' => [MuEmuSeason6Profile::class],
            'MUDevs S21' => [MuDevsSeason21Profile::class],
        ];
    }

    /**
     * Binds one game version together with the SQL adapters it declares.
     *
     * @param  class-string<GameVersionProfile>  $profileClass
     */
    private function useProfile(string $profileClass): void
    {
        $this->app->singleton(GameVersionProfile::class, $profileClass);

        foreach ((new $profileClass)->repositoryBindings() as $contract => $implementation) {
            $this->app->bind($contract, $implementation);
        }
    }

    /**
     * Reads the hero through the same adapter that feeds the account page.
     */
    private function readHero(): AccountCharacter
    {
        $hero = $this->app->make(AccountReadRepository::class)->characterFor(self::ACCOUNT, self::HERO);
        $this->assertNotNull($hero);

        return $hero;
    }

    /**
     * Inserts one offline knight with its counters in both naming styles.
     */
    private function insertHero(
        int $level = 400,
        int $resets = 4,
        int $grandResets = 0,
        int $points = 9,
        int $classCode = 17,
    ): void {
        $this->game()->table('Character')->insert([
            'AccountID' => self::ACCOUNT, 'Name' => self::HERO, 'CharacterIndex' => 1, 'Class' => $classCode,
            'cLevel' => $level, 'Experience' => 5, 'LevelUpPoint' => $points,
            'Strength' => 1_000, 'Dexterity' => 1_000, 'Vitality' => 1_000, 'Energy' => 1_000, 'Leadership' => 0,
            'Money' => 100_000_000, 'MapNumber' => self::TARKAN_MAP, 'MapPosX' => 200, 'MapPosY' => 60,
            'PkLevel' => 3, 'PkCount' => 0, 'PkTime' => 0,
            'Resets' => $resets, 'GrandResets' => $grandResets,
            'ResetCount' => $resets, 'MasterResetCount' => $grandResets,
        ]);
    }

    /**
     * Reads the hero's raw map and cell as [MapNumber, MapPosX, MapPosY].
     *
     * @return array{int, int, int}
     */
    private function heroPosition(): array
    {
        $row = $this->game()->table('Character')->where('Name', self::HERO)->first();

        return [(int) $row->MapNumber, (int) $row->MapPosX, (int) $row->MapPosY];
    }

    /**
     * Stores one VIP state in the character columns and in the account columns.
     */
    private function setVip(string $state): void
    {
        $hasVipFlag = $state !== 'none';
        $expiresAt = $state === 'active' ? now()->addHour() : now()->subHour();
        $this->game()->table('Character')->update([
            'IsVip' => $hasVipFlag ? 1 : 0,
            'VipExpirationTime' => $hasVipFlag ? $expiresAt->getTimestamp() : 0,
        ]);
        $this->game()->table('MEMB_INFO')->update([
            'AccountLevel' => $hasVipFlag ? 2 : 0,
            'AccountExpireDate' => $expiresAt->utc()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Builds the values the owner plans to use, with focused overrides.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function settings(array $overrides = []): ResetProfileSettings
    {
        return new ResetProfileSettings(...array_replace([
            'enabled' => true,
            'requiredLevel' => 350,
            'maximumResets' => 200,
            'maximumStat' => 32_767,
            'grandResetRequiredResets' => 100,
            'baseZenCost' => 5_000_000,
            'multiplyCostByReset' => false,
            'clearStats' => true,
            'pointsMode' => PointsMode::Cumulative,
            'pointsPerReset' => 1_000,
            'inventoryPolicy' => InventoryPolicy::KeepAll,
            'grandResetRequiredLevel' => 350,
            'grandResetBaseZenCost' => 5_000_000,
            'grandResetClearStats' => true,
            'grandResetPointsMode' => GrandResetPointsMode::FixedCumulative,
            'grandResetPoints' => 10_000,
            'resetPointsPerGrandReset' => 10_000,
            'vipRequiredLevel' => 300,
            'vipBaseZenCost' => 4_000_000,
            'grandResetVipRequiredLevel' => 300,
            'grandResetVipBaseZenCost' => 4_000_000,
        ], $overrides));
    }

    /**
     * Returns the isolated game connection.
     */
    private function game(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }
}
