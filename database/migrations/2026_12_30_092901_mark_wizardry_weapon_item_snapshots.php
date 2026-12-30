<?php

use App\Game\Contracts\ItemCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marks stored item snapshots of wizardry weapons so their excellent options read as wizardry damage.
 *
 * Staffs and the Lightning Pendant now have excellent type 2 in the item catalogs. Items the
 * website stored before that keep type 0 in their snapshot and would still show physical damage,
 * so their snapshots take the type from the current catalog. No column is added or removed.
 */
return new class extends Migration
{
    /**
     * JSON columns holding one item snapshot.
     *
     * @var array<string, list<string>>
     */
    private const SINGLE_ITEM_COLUMNS = [
        'web_storage_items' => ['item_snapshot'],
        'market_listings' => ['item_snapshot'],
        'account_rewards' => ['selected_item_snapshot'],
    ];

    /**
     * JSON columns holding a list of item snapshots.
     *
     * @var array<string, list<string>>
     */
    private const ITEM_LIST_COLUMNS = [
        'account_rewards' => ['reward_pool_snapshot'],
        'credit_item_exchanges' => ['items_snapshot'],
    ];

    /**
     * Updates the excellent type of every stored wizardry weapon snapshot and exchange offer.
     */
    public function up(): void
    {
        $catalog = app(ItemCatalog::class);

        foreach (self::SINGLE_ITEM_COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $this->updateColumn($table, $column, fn (array $item): array => $this->markItem($catalog, $item));
            }
        }

        foreach (self::ITEM_LIST_COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $this->updateColumn($table, $column, fn (array $items): array => array_map(
                    fn (mixed $item): mixed => is_array($item) ? $this->markItem($catalog, $item) : $item,
                    $items,
                ));
            }
        }

        if (Schema::hasTable('credit_exchange_offers')) {
            DB::table('credit_exchange_offers')
                ->where('excellent_type', 0)
                ->orderBy('id')
                ->get(['id', 'item_group', 'item_index'])
                ->each(function (object $offer) use ($catalog): void {
                    if ($catalog->definitionFor((int) $offer->item_group, (int) $offer->item_index)?->excellentType === 2) {
                        DB::table('credit_exchange_offers')->where('id', $offer->id)->update(['excellent_type' => 2]);
                    }
                });
        }
    }

    /**
     * Leaves the snapshots unchanged: type 0 showed the wrong labels.
     */
    public function down(): void {}

    /**
     * Rewrites one JSON column row by row when the transformation changes it.
     *
     * @param  callable(array<mixed>): array<mixed>  $transform
     */
    private function updateColumn(string $table, string $column, callable $transform): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        DB::table($table)
            ->whereNotNull($column)
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($table, $column, $transform): void {
                foreach ($rows as $row) {
                    $decoded = json_decode((string) $row->{$column}, true);

                    if (! is_array($decoded)) {
                        continue;
                    }

                    $updated = $transform($decoded);

                    if ($updated !== $decoded) {
                        DB::table($table)->where('id', $row->id)->update([
                            $column => json_encode($updated),
                        ]);
                    }
                }
            }, 'id');
    }

    /**
     * Gives a legacy item snapshot the wizardry type when the catalog defines its item as one.
     *
     * @param  array<mixed>  $item
     * @return array<mixed>
     */
    private function markItem(ItemCatalog $catalog, array $item): array
    {
        if (! isset($item['code'], $item['excellentType'])
            || (int) $item['excellentType'] !== 0
            || isset($item['nativeOptions'])
            || isset($item['nativePresentation'])
            || preg_match('/\A(\d+):(\d+)\z/', (string) $item['code'], $code) !== 1) {
            return $item;
        }

        if ($catalog->definitionFor((int) $code[1], (int) $code[2])?->excellentType === 2) {
            $item['excellentType'] = 2;
        }

        return $item;
    }
};
