<?php

namespace Tests\Feature;

use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\InterwebSeason6\InterwebSeason6Profile;
use App\Game\Versions\MuEmuSeason6\MuEmuSeason6Profile;
use App\Models\Administrator;
use App\Models\EconomySetting;
use App\Modules\ModuleManager;
use App\Modules\ServerModule;
use App\Shop\EconomySettingReader;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies the website offers no service that the Interweb Season 6 server does not let it perform.
 */
final class InterwebSeason6HiddenServicesTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms stored settings cannot switch on rename and class change here, while MuEMU keeps both.
     */
    public function test_stored_settings_cannot_enable_refused_services(): void
    {
        EconomySetting::factory()->create([
            'character_rename_enabled' => true,
            'character_class_change_enabled' => true,
            'character_reset_purchase_enabled' => true,
        ]);

        $this->useProfile(new InterwebSeason6Profile);
        $settings = $this->app->make(EconomySettingReader::class)->current();
        $this->assertFalse($settings->characterRenameEnabled);
        $this->assertFalse($settings->characterClassChangeEnabled);
        $this->assertTrue($settings->characterResetPurchaseEnabled);

        $this->useProfile(new MuEmuSeason6Profile);
        $parentSettings = $this->app->make(EconomySettingReader::class)->current();
        $this->assertTrue($parentSettings->characterRenameEnabled);
        $this->assertTrue($parentSettings->characterClassChangeEnabled);
    }

    /**
     * Confirms only the sale of VIP and game coins is missing from the modules.
     */
    public function test_only_vip_and_coin_sales_are_unsupported_modules(): void
    {
        $this->useProfile(new InterwebSeason6Profile);
        $moduleManager = $this->app->make(ModuleManager::class);
        $unsupportedModules = [];

        foreach (ServerModule::cases() as $module) {
            if (! $moduleManager->supports($module)) {
                $unsupportedModules[] = $module;
            }
        }

        $this->assertSame([ServerModule::GameCurrencyExchange, ServerModule::Vip], $unsupportedModules);
    }

    /**
     * Confirms the administrator sees no controls for the refused services and can still save the rest.
     */
    public function test_administrator_sees_no_controls_for_refused_services(): void
    {
        $this->useProfile(new InterwebSeason6Profile);
        $administrator = Administrator::factory()->create();

        $response = $this->actingAs($administrator, 'admin')->get(route('admin.economy-settings.edit'));

        $response->assertOk();
        $response->assertDontSee('type="checkbox" name="characterRenameEnabled"', false);
        $response->assertDontSee('type="checkbox" name="characterClassChangeEnabled"', false);
        $response->assertSee('type="hidden" name="characterRenamePriceCredits"', false);
        $response->assertSee('type="checkbox" name="characterResetPurchaseEnabled"', false);
        $response->assertDontSee(route('admin.vip-plans.index'));
    }

    /**
     * Activates one profile and forgets the services built for another.
     */
    private function useProfile(GameVersionProfile $profile): void
    {
        $this->app->instance(GameVersionProfile::class, $profile);
        $this->app->forgetInstance(EconomySettingReader::class);
        $this->app->forgetInstance(ModuleManager::class);
    }
}
