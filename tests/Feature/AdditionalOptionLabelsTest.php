<?php

namespace Tests\Feature;

use App\CreditEarning\CreditExchangeOfferPresenter;
use App\Game\Versions\Version97d99i\ItemCatalog97d99i;
use App\Models\CreditExchangeOffer;
use App\Models\MarketListing;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies the additional option (+4 to +16) line of 97d+99i items matches the game client.
 */
final class AdditionalOptionLabelsTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Lists one item of each client range with its expected line at option level 2.
     *
     * @return array<string, array{int, int, int, string|null}>
     */
    public static function itemsAtOptionLevelTwo(): array
    {
        return [
            'sword' => [0, 0, 0, 'Additional damage +8'],
            'staff' => [5, 0, 0, 'Additional wizardry damage +8'],
            'shield' => [6, 0, 2, 'Additional defense rate +10'],
            'armor' => [8, 0, 5, 'Additional defense +8%'],
            'ring' => [13, 8, 1, 'Automatic HP recovery 2%'],
            'transform ring' => [13, 10, 1, 'Automatic HP recovery 2%'],
            'lightning pendant' => [13, 12, 1, 'Automatic HP recovery 2%'],
            'fire pendant' => [13, 13, 1, 'Automatic HP recovery 2%'],
            'arrows' => [4, 15, 3, null],
            'fruit' => [13, 15, 3, null],
        ];
    }

    /**
     * Confirms the catalog option type and the presented line of each client range.
     */
    #[DataProvider('itemsAtOptionLevelTwo')]
    public function test_additional_option_line_follows_the_client(int $group, int $index, int $optionType, ?string $expected): void
    {
        $this->assertSame($optionType, (new ItemCatalog97d99i)->definitionFor($group, $index)?->optionType);

        $offer = CreditExchangeOffer::factory()->make([
            'item_group' => $group,
            'item_index' => $index,
            'option_level' => 2,
            'option_type' => 0,
            'excellent_type' => 0,
            'excellent_mask' => 0,
            'has_luck' => false,
            'has_skill' => false,
        ]);
        $options = $this->app->make(CreditExchangeOfferPresenter::class)->present($offer)['options'];

        if ($expected === null) {
            $this->assertSame([], $options);
        } else {
            $this->assertSame([$expected], $options);
        }
    }

    /**
     * Confirms the migration gives stored snapshots the catalog option type and leaves matching ones alone.
     */
    public function test_migration_syncs_stored_snapshot_option_types(): void
    {
        $armor = MarketListing::factory()->create([
            'item_snapshot' => ['code' => '8:0', 'name' => 'Bronze Armor', 'excellentType' => 1, 'optionType' => 0],
        ]);
        $sword = MarketListing::factory()->create([
            'item_snapshot' => ['code' => '0:0', 'name' => 'Kris', 'excellentType' => 0, 'optionType' => 0],
        ]);
        $offer = CreditExchangeOffer::factory()->create(['item_group' => 13, 'item_index' => 15, 'option_type' => 0]);

        (require database_path('migrations/2026_12_30_095528_sync_item_snapshot_option_types.php'))->up();

        $this->assertSame(5, $armor->refresh()->item_snapshot['optionType']);
        $this->assertSame(0, $sword->refresh()->item_snapshot['optionType']);
        $this->assertSame(3, $offer->refresh()->option_type);
    }
}
