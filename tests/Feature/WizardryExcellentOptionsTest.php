<?php

namespace Tests\Feature;

use App\CreditEarning\CreditExchangeOfferPresenter;
use App\Game\Versions\MuEmuSeason6\ItemCatalogMuEmuSeason6;
use App\Game\Versions\Version1_0M\ItemCatalog1_0M;
use App\Game\Versions\Version97d99i\ItemCatalog97d99i;
use App\Http\AccountPanelConfiguration;
use App\Models\CreditExchangeOffer;
use App\Models\MarketListing;
use App\Models\WebStorageItem;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies that staffs and the Lightning Pendant show wizardry damage for their +2% and +level/20 options.
 */
final class WizardryExcellentOptionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms the catalogs mark staffs and the Lightning Pendant, and keep the Fire Pendant and swords physical.
     */
    public function test_catalogs_mark_staffs_and_the_lightning_pendant_as_wizardry_weapons(): void
    {
        foreach ([new ItemCatalog97d99i, new ItemCatalog1_0M] as $catalog) {
            $this->assertSame(2, $catalog->definitionFor(13, 12)?->excellentType);
            $this->assertSame(0, $catalog->definitionFor(13, 13)?->excellentType);
            $this->assertSame(0, $catalog->definitionFor(0, 0)?->excellentType);

            foreach ($catalog->allDefinitions() as $definition) {
                if ($definition->group === 5) {
                    $this->assertSame(2, $definition->excellentType, $definition->name.' is not a wizardry weapon.');
                }
            }
        }

        $this->assertSame(2, (new ItemCatalogMuEmuSeason6)->definitionFor(5, 0)?->excellentType);
    }

    /**
     * Confirms bits 0x08 and 0x10 read as wizardry damage on wizardry weapons and as damage on the others.
     */
    public function test_damage_options_depend_on_the_weapon_family(): void
    {
        $labels = $this->app->make(AccountPanelConfiguration::class)->itemOptionLabels()['excellent'];

        $this->assertSame('Increase wizardry damage +2%', $labels['wizardry'][3]);
        $this->assertSame('Increase wizardry damage +level/20', $labels['wizardry'][4]);
        $this->assertSame('Increase damage +2%', $labels['weapon'][3]);
        $this->assertSame('Increase damage +level/20', $labels['weapon'][4]);

        $presenter = $this->app->make(CreditExchangeOfferPresenter::class);
        $lightning = CreditExchangeOffer::factory()->make([
            'item_group' => 13, 'item_index' => 12, 'excellent_type' => 0, 'excellent_mask' => 0x18, 'has_luck' => false,
        ]);
        $fire = CreditExchangeOffer::factory()->make([
            'item_group' => 13, 'item_index' => 13, 'excellent_type' => 0, 'excellent_mask' => 0x18, 'has_luck' => false,
        ]);

        $this->assertContains('Increase wizardry damage +level/20', $presenter->present($lightning)['options']);
        $this->assertContains('Increase wizardry damage +2%', $presenter->present($lightning)['options']);
        $this->assertContains('Increase damage +level/20', $presenter->present($fire)['options']);
        $this->assertContains('Increase damage +2%', $presenter->present($fire)['options']);
    }

    /**
     * Confirms the migration gives stored Lightning Pendant snapshots the wizardry type and leaves others alone.
     */
    public function test_migration_marks_stored_wizardry_weapon_snapshots(): void
    {
        $pendant = MarketListing::factory()->create([
            'item_snapshot' => ['code' => '13:12', 'name' => 'Lightning Pendant', 'excellentType' => 0, 'excellentMask' => 24],
        ]);
        $sword = MarketListing::factory()->create([
            'item_snapshot' => ['code' => '0:0', 'name' => 'Kris', 'excellentType' => 0, 'excellentMask' => 24],
        ]);
        $staff = WebStorageItem::factory()->create([
            'item_snapshot' => ['code' => '5:0', 'name' => 'Skull Staff', 'excellentType' => 0],
        ]);
        $offer = CreditExchangeOffer::factory()->create(['item_group' => 13, 'item_index' => 12, 'excellent_type' => 0]);

        (require database_path('migrations/2026_12_30_092901_mark_wizardry_weapon_item_snapshots.php'))->up();

        $this->assertSame(2, $pendant->refresh()->item_snapshot['excellentType']);
        $this->assertSame('Lightning Pendant', $pendant->item_snapshot['name']);
        $this->assertSame(0, $sword->refresh()->item_snapshot['excellentType']);
        $this->assertSame(2, $staff->refresh()->item_snapshot['excellentType']);
        $this->assertSame(2, $offer->refresh()->excellent_type);
    }
}
