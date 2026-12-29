<?php

namespace Tests\Feature;

use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\Version1_0M\Version1_0MProfile;
use App\Models\Administrator;
use App\Models\ResetProfile;
use App\Models\ResetProfileRevision;
use App\Models\ShopOffer;
use App\Reset\ResetProfileReader;
use App\Reset\ResetProfileRevisionPresenter;
use App\Reset\ResetProfileSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies focused, immediate and audited character-rule profile updates.
 */
final class AdminResetProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms guests cannot view or update a character-rule profile.
     */
    public function test_guest_cannot_access_character_rule_profiles(): void
    {
        $this->get('/admin/character-rules/reset')->assertRedirect('/admin/login');
        $this->putWithCsrf('/admin/character-rules/reset', $this->resetPayload())->assertRedirect('/admin/login');

        $this->assertDatabaseCount('reset_profiles', 0);
    }

    /**
     * Confirms every focused editor is reachable from the character-rules navigation.
     */
    public function test_administrator_can_open_each_character_rule_profile(): void
    {
        $administrator = Administrator::factory()->create();
        $this->actingAs($administrator, 'admin');

        foreach (['reset', 'grand-reset', 'stat-reset', 'pk-clear', 'move-to-town'] as $profile) {
            $this->get('/admin/character-rules/'.$profile)
                ->assertOk()
                ->assertSee('aria-modal="true"', false)
                ->assertSee(__('ui.admin.revision_changes'))
                ->assertSee(route('admin.character-rules.edit', ['profile' => $profile]));
        }
    }

    /**
     * Confirms a reset update is active immediately and leaves other profile defaults intact.
     */
    public function test_reset_profile_update_changes_only_reset_settings(): void
    {
        $administrator = Administrator::factory()->create();
        $this->actingAs($administrator, 'admin');

        $response = $this->putJsonWithCsrf('/admin/character-rules/reset', $this->resetPayload());

        $response
            ->assertOk()
            ->assertJsonPath('revision', 1)
            ->assertJsonPath('settings.requiredLevel', 400)
            ->assertJsonPath('settings.grandResetRequiredLevel', 350);
        $profile = ResetProfile::query()->sole();
        $revision = ResetProfileRevision::query()->sole();

        $this->assertSame(400, $profile->required_level);
        $this->assertSame(350, $profile->grand_reset_required_level);
        $this->assertSame(1, $revision->revision);
        $this->assertSame($administrator->id, $revision->changed_by_administrator_id);
    }

    /**
     * Confirms Grand Reset settings are merged without overwriting a saved normal Reset profile.
     */
    public function test_grand_reset_profile_update_preserves_reset_settings(): void
    {
        $administrator = Administrator::factory()->create();
        $this->actingAs($administrator, 'admin');
        $this->putJsonWithCsrf('/admin/character-rules/reset', $this->resetPayload())->assertOk();

        $response = $this->putJsonWithCsrf('/admin/character-rules/grand-reset', $this->grandResetPayload());

        $response
            ->assertOk()
            ->assertJsonPath('revision', 2)
            ->assertJsonPath('settings.grandResetRequiredLevel', 400)
            ->assertJsonPath('settings.requiredLevel', 400);
        $profile = ResetProfile::query()->sole();

        $this->assertSame(400, $profile->required_level);
        $this->assertSame(400, $profile->grand_reset_required_level);
        $this->assertSame(2, $profile->revision);
        $this->assertDatabaseCount('reset_profile_revisions', 2);
    }

    /**
     * Confirms Stats Reset settings can be applied without changing another section.
     */
    public function test_stat_reset_profile_update_changes_only_stat_reset_settings(): void
    {
        $profile = $this->createDefaultProfile();
        $administrator = Administrator::factory()->create();
        $this->actingAs($administrator, 'admin');

        $this->putJsonWithCsrf('/admin/character-rules/stat-reset', [
            'statResetEnabled' => false,
            'statResetRequiredLevel' => 200,
            'statResetRequiredResets' => 25,
            'statResetZenCost' => 7_000_000,
            'statResetPointsFromResets' => true,
            'levelUpPointsPerLevel' => 7,
        ])->assertOk();

        $profile->refresh();
        $this->assertFalse($profile->stat_reset_enabled);
        $this->assertSame(7_000_000, $profile->stat_reset_zen_cost);
        $this->assertTrue($profile->stat_reset_points_from_resets);
        $this->assertSame(7, $profile->level_up_points_per_level);
        $this->assertSame(100, $profile->pk_clear_required_level);
    }

    /**
     * Confirms PK Clear settings can be applied without changing another section.
     */
    public function test_pk_clear_profile_update_changes_only_pk_clear_settings(): void
    {
        $profile = $this->createDefaultProfile();
        $administrator = Administrator::factory()->create();
        $this->actingAs($administrator, 'admin');

        $this->putJsonWithCsrf('/admin/character-rules/pk-clear', [
            'pkClearEnabled' => true,
            'pkClearRequiredLevel' => 250,
            'pkClearBaseZenCost' => 900_000,
            'pkClearPriceMode' => 'by_pk_count',
        ])->assertOk();

        $profile->refresh();
        $this->assertSame(250, $profile->pk_clear_required_level);
        $this->assertSame('by_pk_count', $profile->pk_clear_price_mode->value);
        $this->assertSame(0, $profile->move_to_town_map);
    }

    /**
     * Confirms Move to Town settings can be applied without changing another section.
     */
    public function test_move_to_town_profile_update_changes_only_move_settings(): void
    {
        $profile = $this->createDefaultProfile();
        $administrator = Administrator::factory()->create();
        $this->actingAs($administrator, 'admin');

        $this->putJsonWithCsrf('/admin/character-rules/move-to-town', [
            'moveToTownEnabled' => true,
            'moveToTownMap' => 3,
            'moveToTownX' => 10,
            'moveToTownY' => 20,
            'moveToTownZenCost' => 50_000,
        ])->assertOk();

        $profile->refresh();
        $this->assertSame(3, $profile->move_to_town_map);
        $this->assertSame(10, $profile->move_to_town_x);
        $this->assertSame(100, $profile->pk_clear_required_level);
    }

    /**
     * Confirms invalid input cannot create a partial profile or audit revision.
     */
    public function test_invalid_focused_profile_is_rejected_without_database_writes(): void
    {
        $administrator = Administrator::factory()->create();
        $this->actingAs($administrator, 'admin');

        $this->putJsonWithCsrf('/admin/character-rules/pk-clear', [
            'pkClearEnabled' => true,
            'pkClearRequiredLevel' => 401,
            'pkClearBaseZenCost' => -1,
            'pkClearPriceMode' => 'unsafe',
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'pkClearRequiredLevel',
            'pkClearBaseZenCost',
            'pkClearPriceMode',
        ]);

        $this->assertDatabaseCount('reset_profiles', 0);
        $this->assertDatabaseCount('reset_profile_revisions', 0);
    }

    /**
     * Confirms profile identifiers outside the fixed navigation set return not found.
     */
    public function test_unknown_character_rule_profile_returns_not_found(): void
    {
        $administrator = Administrator::factory()->create();

        $this->actingAs($administrator, 'admin')
            ->get('/admin/character-rules/not-real')
            ->assertNotFound();
    }

    /**
     * Validates reward inputs only for the selected completion reward type.
     */
    #[DataProvider('completionRewardInputs')]
    public function test_completion_reward_fields_follow_the_selected_type(
        string $section,
        string $rewardType,
        ?int $credits,
        bool $provideBox,
        ?string $invalidSuffix,
    ): void {
        $administrator = Administrator::factory()->create();
        $this->actingAs($administrator, 'admin');
        $prefix = $section === 'reset' ? 'resetReward' : 'grandResetReward';
        $payload = $section === 'reset' ? $this->resetPayload() : $this->grandResetPayload();
        $box = $provideBox ? ShopOffer::factory()->mysteryBox()->create() : null;
        $payload[$prefix.'Type'] = $rewardType;
        $payload[$prefix.'Credits'] = $credits;
        $payload[$prefix.'ShopOfferId'] = $box?->getKey();

        if ($rewardType === 'none') {
            $payload[$prefix.'ShopOfferId'] = 999999;
        }

        $response = $this->putJsonWithCsrf('/admin/character-rules/'.$section, $payload);

        if ($invalidSuffix !== null) {
            $response->assertUnprocessable()->assertJsonValidationErrors($prefix.$invalidSuffix);
            $this->assertDatabaseCount('reset_profiles', 0);
            $this->assertDatabaseCount('reset_profile_revisions', 0);

            return;
        }

        $response->assertOk()
            ->assertJsonPath('settings.'.$prefix.'Type', $rewardType)
            ->assertJsonPath('settings.'.$prefix.'Credits', $rewardType === 'credits' ? $credits : 0)
            ->assertJsonPath('settings.'.$prefix.'ShopOfferId', $box?->getKey());
        $columnPrefix = $section === 'reset' ? 'reset_reward' : 'grand_reset_reward';
        $this->assertDatabaseHas('reset_profiles', [
            $columnPrefix.'_type' => $rewardType,
            $columnPrefix.'_credits' => $rewardType === 'credits' ? $credits : 0,
            $columnPrefix.'_shop_offer_id' => $box?->getKey(),
        ]);
        $this->assertDatabaseCount('reset_profile_revisions', 1);
    }

    /**
     * Covers absent rewards, positive Credits and required Mystery Box selection.
     *
     * @return array<string, array{string, string, ?int, bool, ?string}>
     */
    public static function completionRewardInputs(): array
    {
        $cases = [];

        foreach (['reset', 'grand-reset'] as $section) {
            $cases[$section.' no reward with zero'] = [$section, 'none', 0, false, null];
            $cases[$section.' no reward with blank credits'] = [$section, 'none', null, false, null];
            $cases[$section.' Credits cannot be zero'] = [$section, 'credits', 0, false, 'Credits'];
            $cases[$section.' Credits cannot be blank'] = [$section, 'credits', null, false, 'Credits'];
            $cases[$section.' positive Credits'] = [$section, 'credits', 100, false, null];
            $cases[$section.' Mystery Box with zero credits'] = [$section, 'mystery_box', 0, true, null];
            $cases[$section.' Mystery Box must be selected'] = [$section, 'mystery_box', 0, false, 'ShopOfferId'];
        }

        return $cases;
    }

    /**
     * Confirms the owner's planned values can be saved, with more required resets than the current maximum.
     */
    public function test_bonus_and_vip_values_are_saved_with_a_low_reset_maximum(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->putJsonWithCsrf('/admin/character-rules/grand-reset', [
            ...$this->grandResetPayload(),
            'grandResetRequiredResets' => 100,
            'grandResetVipRequiredLevel' => 320,
            'grandResetVipBaseZenCost' => 4_000_000,
        ])->assertOk();
        $this->putJsonWithCsrf('/admin/character-rules/reset', [
            ...$this->resetPayload(),
            'maximumResets' => 20,
            'resetPointsPerGrandReset' => 10_000,
            'vipRequiredLevel' => 300,
            'vipBaseZenCost' => 4_000_000,
        ])->assertOk();

        $settings = $this->app->make(ResetProfileReader::class)->current();
        $this->assertSame(
            [20, 100, 10_000, 300, 4_000_000, 320, 4_000_000],
            [
                $settings->maximumResets,
                $settings->grandResetRequiredResets,
                $settings->resetPointsPerGrandReset,
                $settings->vipRequiredLevel,
                $settings->vipBaseZenCost,
                $settings->grandResetVipRequiredLevel,
                $settings->grandResetVipBaseZenCost,
            ],
        );
        $this->assertSame(300, ResetProfileRevision::query()->latest('revision')->firstOrFail()->after_snapshot['vipRequiredLevel']);

        $this->putJsonWithCsrf('/admin/character-rules/reset', [...$this->resetPayload(), 'vipRequiredLevel' => ''])->assertOk();
        $settings = $this->app->make(ResetProfileReader::class)->current();
        $this->assertNull($settings->vipRequiredLevel);
        $this->assertSame([4_000_000, 10_000], [$settings->vipBaseZenCost, $settings->resetPointsPerGrandReset]);
    }

    /**
     * Confirms out-of-range bonus and VIP values are refused.
     */
    public function test_out_of_range_bonus_and_vip_values_are_rejected(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->putJsonWithCsrf('/admin/character-rules/reset', [
            ...$this->resetPayload(),
            'resetPointsPerGrandReset' => 1_000_001,
            'vipRequiredLevel' => 401,
            'vipBaseZenCost' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'resetPointsPerGrandReset', 'vipRequiredLevel', 'vipBaseZenCost',
        ]);

        $this->assertDatabaseCount('reset_profiles', 0);
    }

    /**
     * Confirms the VIP fields appear only for a game version that stores VIP time.
     */
    public function test_vip_fields_follow_the_game_version(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->get('/admin/character-rules/reset')
            ->assertOk()
            ->assertSee('name="resetPointsPerGrandReset"', false)
            ->assertSee('name="vipRequiredLevel"', false);
        $this->get('/admin/character-rules/grand-reset')->assertSee('name="grandResetVipBaseZenCost"', false);

        $this->app->instance(GameVersionProfile::class, new Version1_0MProfile);
        $this->get('/admin/character-rules/reset')
            ->assertSee('name="resetPointsPerGrandReset"', false)
            ->assertDontSee('name="vipRequiredLevel"', false);
    }

    /**
     * Confirms tier rows are saved with the profile revision, blank rows dropped, and read back.
     */
    public function test_reset_level_tiers_are_saved_with_the_revision(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->putJsonWithCsrf('/admin/character-rules/reset', [
            ...$this->resetPayload(),
            'resetLevelTiers' => [
                ['fromResets' => '0', 'level' => '350', 'vipLevel' => '300'],
                ['fromResets' => '20', 'level' => '380', 'vipLevel' => '330'],
                ['fromResets' => '40', 'level' => '400', 'vipLevel' => ''],
                ['fromResets' => '', 'level' => '', 'vipLevel' => ''],
            ],
        ])->assertOk()->assertJsonPath('settings.resetLevelTiers.1.level', 380);

        $settings = $this->app->make(ResetProfileReader::class)->current();
        $revision = ResetProfileRevision::query()->sole();

        $this->assertSame([350, 380, 400], [
            $settings->requiredLevelFor(false, 19),
            $settings->requiredLevelFor(false, 20),
            $settings->requiredLevelFor(true, 40),
        ]);
        $this->assertSame(300, $settings->requiredLevelFor(true, 0));
        $this->assertCount(3, $revision->after_snapshot['resetLevelTiers']);
        $this->assertSame([], $revision->before_snapshot['resetLevelTiers']);

        $this->get('/admin/character-rules/reset')
            ->assertOk()
            ->assertSee('name="resetLevelTiers[0][fromResets]"', false)
            ->assertSee('value="380"', false);
        $tierChange = collect($this->app->make(ResetProfileRevisionPresenter::class)->present(ResetProfileRevision::query()->get())[0]['changes'])
            ->firstWhere('label', __('ui.admin.reset_level_tiers'));
        $this->assertSame([__('ui.admin.revision_value_not_set'), '0+: 350 / VIP 300; 20+: 380 / VIP 330; 40+: 400 / VIP —'], [
            $tierChange['before'],
            $tierChange['after'],
        ]);

        $this->putJsonWithCsrf('/admin/character-rules/reset', [
            ...$this->resetPayload(),
            'resetLevelTiers' => [['fromResets' => '', 'level' => '', 'vipLevel' => '']],
        ])->assertOk();

        $settings = $this->app->make(ResetProfileReader::class)->current();
        $this->assertSame([], $settings->resetLevelTiers);
        $this->assertSame(400, $settings->requiredLevelFor(false, 40));
    }

    /**
     * Confirms tiers that do not start at 0, overlap or go out of range are refused.
     *
     * @param  list<array<string, int|string|null>>  $tiers
     */
    #[DataProvider('invalidResetLevelTiers')]
    public function test_invalid_reset_level_tiers_are_rejected(array $tiers, string $errorField): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->putJsonWithCsrf('/admin/character-rules/reset', [
            ...$this->resetPayload(),
            'resetLevelTiers' => $tiers,
        ])->assertUnprocessable()->assertJsonValidationErrors([$errorField]);

        $this->assertDatabaseCount('reset_profiles', 0);
    }

    /**
     * Lists tier tables the administrator must not be able to save.
     *
     * @return array<string, array{list<array<string, int|string|null>>, string}>
     */
    public static function invalidResetLevelTiers(): array
    {
        return [
            'first row above 0' => [[['fromResets' => 1, 'level' => 350]], 'resetLevelTiers.0.fromResets'],
            'same start twice' => [[['fromResets' => 0, 'level' => 350], ['fromResets' => 0, 'level' => 380]], 'resetLevelTiers.1.fromResets'],
            'descending' => [[['fromResets' => 0, 'level' => 350], ['fromResets' => 40, 'level' => 400], ['fromResets' => 20, 'level' => 380]], 'resetLevelTiers.2.fromResets'],
            'level above 400' => [[['fromResets' => 0, 'level' => 401]], 'resetLevelTiers.0.level'],
            'level 0' => [[['fromResets' => 0, 'level' => 0]], 'resetLevelTiers.0.level'],
            'VIP level above 400' => [[['fromResets' => 0, 'level' => 350, 'vipLevel' => 401]], 'resetLevelTiers.0.vipLevel'],
            'missing level' => [[['fromResets' => 0, 'level' => '']], 'resetLevelTiers.0.level'],
        ];
    }

    /**
     * Creates the active default profile used to prove isolated updates.
     */
    private function createDefaultProfile(): ResetProfile
    {
        return ResetProfile::query()->create([
            ...ResetProfileSettings::defaults()->toPersistenceArray(),
            'revision' => 0,
            'updated_by_administrator_id' => null,
        ]);
    }

    /**
     * Returns one valid normal Reset section payload.
     *
     * @return array<string, bool|int|string>
     */
    private function resetPayload(): array
    {
        return [
            'enabled' => true,
            'requiredLevel' => 400,
            'maximumResets' => 999,
            'maximumStat' => 30_000,
            'baseZenCost' => 25_000_000,
            'multiplyCostByReset' => true,
            'clearStats' => true,
            'pointsMode' => 'cumulative',
            'pointsPerReset' => 500,
            'inventoryPolicy' => 'clear_bag',
            'resetRewardType' => 'none',
            'resetRewardCredits' => null,
            'resetRewardShopOfferId' => null,
        ];
    }

    /**
     * Returns one valid Grand Reset section payload.
     *
     * @return array<string, bool|int|string>
     */
    private function grandResetPayload(): array
    {
        return [
            'grandResetEnabled' => true,
            'grandResetRequiredLevel' => 400,
            'grandResetRequiredResets' => 200,
            'maximumGrandResets' => 500,
            'grandResetBaseZenCost' => 10_000_000,
            'grandResetMultiplyCost' => true,
            'grandResetClearStats' => true,
            'grandResetPointsMode' => 'fixed',
            'grandResetPoints' => 1_000,
            'grandResetInventoryPolicy' => 'clear_all',
            'grandResetConsumeRequiredResets' => true,
            'grandResetRewardType' => 'none',
            'grandResetRewardCredits' => null,
            'grandResetRewardShopOfferId' => null,
        ];
    }

    /**
     * Sends one form request with a matching CSRF token.
     *
     * @param  array<string, mixed>  $data
     */
    private function putWithCsrf(string $uri, array $data): TestResponse
    {
        $csrfToken = 'character-rule-form-token';

        return $this
            ->withSession(['_token' => $csrfToken])
            ->put($uri, [...$data, '_token' => $csrfToken]);
    }

    /**
     * Sends one JSON request with a matching CSRF token.
     *
     * @param  array<string, mixed>  $data
     */
    private function putJsonWithCsrf(string $uri, array $data): TestResponse
    {
        $csrfToken = 'character-rule-json-token';

        return $this
            ->withSession(['_token' => $csrfToken])
            ->putJson($uri, [...$data, '_token' => $csrfToken]);
    }
}
