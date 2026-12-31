<?php

namespace Tests\IntegrationInterweb;

use App\Database\CaseInsensitiveContains;
use App\Models\MarketListing;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Proves the market name search ignores case and treats wildcards literally on PostgreSQL,
 * where plain LIKE is case-sensitive.
 */
final class MarketSearchTest extends TestCase
{
    /**
     * Starts every test without market listings.
     */
    protected function setUp(): void
    {
        parent::setUp();
        MarketListing::query()->delete();
    }

    /**
     * Confirms a lower-case, upper-case and mixed-case term all find the listing.
     */
    #[TestWith(['sword'])]
    #[TestWith(['SWORD'])]
    #[TestWith(['Sword'])]
    public function test_name_search_ignores_case(string $searchTerm): void
    {
        MarketListing::factory()->create(['item_snapshot' => ['name' => 'Helical Sword', 'code' => '0:13']]);
        MarketListing::factory()->create(['item_snapshot' => ['name' => 'Satan Wings', 'code' => '12:5']]);

        $this->assertSame(['Helical Sword'], $this->namesMatching($searchTerm));
    }

    /**
     * Confirms %, _ and backslash match only themselves.
     */
    public function test_name_search_matches_wildcards_literally(): void
    {
        MarketListing::factory()->create(['item_snapshot' => ['name' => 'Jewel 50% Pack', 'code' => '14:13']]);
        MarketListing::factory()->create(['item_snapshot' => ['name' => 'Jewel 500 Pack', 'code' => '14:14']]);
        MarketListing::factory()->create(['item_snapshot' => ['name' => 'Box a_b c\\d', 'code' => '14:15']]);
        MarketListing::factory()->create(['item_snapshot' => ['name' => 'Box aXb cd', 'code' => '14:16']]);

        $this->assertSame(['Jewel 50% Pack'], $this->namesMatching('50%'));
        $this->assertSame(['Box a_b c\\d'], $this->namesMatching('a_b'));
        $this->assertSame(['Box a_b c\\d'], $this->namesMatching('c\\d'));
    }

    /**
     * Returns the names of the listings the market search finds for the term.
     *
     * @return list<string>
     */
    private function namesMatching(string $searchTerm): array
    {
        $query = MarketListing::query();
        CaseInsensitiveContains::apply($query, 'item_snapshot->name', $searchTerm);

        return $query->orderBy('id')->get()->map(
            fn (MarketListing $listing): string => $listing->item_snapshot['name'],
        )->all();
    }
}
