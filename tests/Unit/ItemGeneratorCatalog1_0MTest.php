<?php

namespace Tests\Unit;

use App\Game\Versions\Version1_0M\ItemCatalog1_0M;
use App\Game\Versions\Version1_0M\ItemGeneratorCatalog1_0M;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the audited DarksTeam 1.0M item generator contract.
 */
final class ItemGeneratorCatalog1_0MTest extends TestCase
{
    /**
     * Confirms the generator exposes only the audited 1.0M equipment subset.
     */
    public function test_lists_audited_items_with_dark_lord_equipment(): void
    {
        $items = $this->catalog()->items();
        $itemsByCode = array_column($items, null, 'code');

        $this->assertCount(258, $items);
        $this->assertSame('Battle Scepter', $itemsByCode['2:8']['name']);
        $this->assertSame(54, $itemsByCode['2:8']['basePrice']);
        $this->assertSame('Cape of Lord', $itemsByCode['13:30']['name']);
        $this->assertSame(13, $itemsByCode['13:30']['maxLevel']);
        $this->assertSame(7, $itemsByCode['13:30']['maxOption']);
        $this->assertArrayNotHasKey('14:0', $itemsByCode);
    }

    /**
     * Confirms a maximum Cape of Lord quote uses the supplied webshop formula.
     */
    public function test_quotes_level_thirteen_and_option_stage_seven(): void
    {
        $quote = $this->catalog()->quote($this->capeOptions());

        $this->assertNotNull($quote);
        $this->assertSame(372, $quote->priceCredits);
        $this->assertSame([
            'base' => 180,
            'level' => 52,
            'additional_option' => 35,
            'skill' => 0,
            'luck' => 15,
            'excellent_options' => 90,
        ], $quote->priceBreakdown);
        $this->assertSame(13, $quote->itemSnapshot['level']);
        $this->assertSame(7, $quote->itemSnapshot['option_level']);
    }

    /**
     * Confirms values outside the 10-byte 1.0M format are rejected.
     *
     * @param  array{level?: int, option_level?: int, has_skill?: bool}  $overrides
     */
    #[DataProvider('unsupportedCapeOptions')]
    public function test_rejects_unsupported_cape_options(array $overrides): void
    {
        $options = array_replace($this->capeOptions(), $overrides);

        $this->assertNull($this->catalog()->quote($options));
    }

    /**
     * Confirms every generator ring and pendant offers item levels up to +13.
     *
     * Players reported that rings rejected a level; the audited set is the two
     * rings and two pendants sold by the 1.0M generator.
     */
    #[DataProvider('ringAndPendantCodes')]
    public function test_every_ring_and_pendant_allows_levels_up_to_thirteen(int $group, int $index): void
    {
        $catalog = $this->catalog();
        $itemsByCode = array_column($catalog->items(), null, 'code');
        $code = $group.':'.$index;

        $this->assertArrayHasKey($code, $itemsByCode);
        $this->assertTrue($itemsByCode[$code]['allowsLevel']);
        $this->assertSame(13, $itemsByCode[$code]['maxLevel']);

        foreach ([1, 13] as $level) {
            $options = array_replace($this->capeOptions(), [
                'group' => $group,
                'index' => $index,
                'level' => $level,
                'has_luck' => false,
            ]);
            $quote = $catalog->quote($options);

            $this->assertNotNull($quote, $code.' at +'.$level.' must be accepted.');
            $this->assertSame($level, $quote->itemSnapshot['level']);
        }

        $tooHigh = array_replace($this->capeOptions(), [
            'group' => $group,
            'index' => $index,
            'level' => 14,
            'has_luck' => false,
        ]);

        $this->assertNull($catalog->quote($tooHigh));
    }

    /**
     * Lists the rings and pendants that the 1.0M generator sells.
     *
     * @return array<string, array{int, int}>
     */
    public static function ringAndPendantCodes(): array
    {
        return [
            'ring of ice' => [13, 8],
            'ring of poison' => [13, 9],
            'pendant of lighting' => [13, 12],
            'pendant of fire' => [13, 13],
        ];
    }

    /**
     * Confirms pendants can be quoted at +13 and shields can include their skill.
     */
    #[DataProvider('supportedPendantAndShieldOptions')]
    public function test_quotes_supported_pendant_levels_and_shield_skills(int $group, int $index, int $level, bool $hasSkill): void
    {
        $options = array_replace($this->capeOptions(), [
            'group' => $group,
            'index' => $index,
            'level' => $level,
            'has_skill' => $hasSkill,
            'has_luck' => false,
        ]);

        $catalog = $this->catalog();
        $itemsByCode = array_column($catalog->items(), null, 'code');

        $quote = $catalog->quote($options);

        $this->assertSame(true, $itemsByCode[$group.':'.$index]['allowsLevel']);
        $this->assertSame(13, $itemsByCode[$group.':'.$index]['maxLevel']);
        $this->assertSame($hasSkill, $itemsByCode[$group.':'.$index]['allowsSkill']);
        $this->assertNotNull($quote);
        $this->assertSame($level, $quote->itemSnapshot['level']);
        $this->assertSame($hasSkill, $quote->itemSnapshot['has_skill']);
        $this->assertSame($level * 4, $quote->priceBreakdown['level']);
        $this->assertSame($hasSkill ? 13 : 0, $quote->priceBreakdown['skill']);
    }

    /**
     * Provides the shop pendants and every 1.0M shield supporting Defense skill.
     *
     * @return array<string, array{int, int, int, bool}>
     */
    public static function supportedPendantAndShieldOptions(): array
    {
        $cases = [
            'pendant of lighting at +13' => [13, 12, 13, false],
            'pendant of fire at +13' => [13, 13, 13, false],
        ];

        foreach (range(0, 16) as $index) {
            $cases['shield '.$index.' with skill'] = [6, $index, 0, true];
        }

        return $cases;
    }

    /**
     * Confirms Season 6-only bytes remain unavailable in the 1.0M generator.
     */
    public function test_rejects_season_six_advanced_options(): void
    {
        $options = $this->capeOptions();
        $options['has_380_option'] = true;

        $this->assertNull($this->catalog()->quote($options));
    }

    /**
     * Provides configurations that cannot be represented by the audited item.
     *
     * @return array<string, array{array{level?: int, option_level?: int, has_skill?: bool}}>
     */
    public static function unsupportedCapeOptions(): array
    {
        return [
            'level above thirteen' => [['level' => 14]],
            'option stage above seven' => [['option_level' => 8]],
            'skill unsupported by cape' => [['has_skill' => true]],
        ];
    }

    /**
     * Creates the catalog against the committed 1.0M fixtures.
     */
    private function catalog(): ItemGeneratorCatalog1_0M
    {
        $projectRoot = dirname(__DIR__, 2);
        $itemCatalog = new ItemCatalog1_0M($projectRoot.'/resources/game/1_0m/items.json');

        return new ItemGeneratorCatalog1_0M(
            $itemCatalog,
            $projectRoot.'/resources/game/1_0m/item-generator-pricing.json',
        );
    }

    /**
     * Returns one maximum-option Cape of Lord configuration.
     *
     * @return array{group: int, index: int, level: int, durability: int, option_level: int, has_skill: bool, has_luck: bool, excellent_mask: int, ancient_option: int}
     */
    private function capeOptions(): array
    {
        return [
            'group' => 13,
            'index' => 30,
            'level' => 13,
            'durability' => 255,
            'option_level' => 7,
            'has_skill' => false,
            'has_luck' => true,
            'excellent_mask' => 63,
            'ancient_option' => 0,
        ];
    }
}
