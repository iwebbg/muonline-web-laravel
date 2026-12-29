<?php

namespace Tests\IntegrationInterweb;

use App\Game\Contracts\ItemCatalog;
use App\Game\Contracts\MarketItemEscrowRepository;
use App\Game\Data\ItemDefinition;
use App\Game\Operations\CharacterOperationStatus;
use App\ItemGrants\Actions\GrantItemToWarehouse;
use App\Market\Exceptions\MarketListingRejected;
use App\Market\MarketListingBlockReason;
use App\Models\Administrator;
use App\Models\ItemGrantOperation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Proves an administrator item grant writes exactly one ten-byte item into a real 1200-byte warehouse.
 *
 * The website reads the grant's item bytes back from PostgreSQL as a stream. A second read of that
 * stream used to return an empty string, the warehouse shrank to 1190 bytes and the server's trigger
 * refused it.
 */
final class ItemGrantTest extends TestCase
{
    private const int WAREHOUSE_BYTES = 1200;

    /**
     * Brings the website's tables up to date and seeds one offline account with an empty warehouse.
     */
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--force' => true]);
        config()->set('game.writes_enabled', true);
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $this->cleanGameTables();
        ItemGrantOperation::query()->delete();
        $this->seedAccount('Granted01', 'x');
        $this->owner()->prepare(
            'INSERT INTO public.warehouse ("AccountID", "Items", "DbVersion", "MultiVault") VALUES (?, decode(?, \'hex\'), 1, 1)',
        )->execute(['Granted01', bin2hex(str_repeat("\xFF", self::WAREHOUSE_BYTES))]);
    }

    /**
     * Confirms a 1x2 item lands in the first free slot and the warehouse keeps its exact size.
     */
    public function test_grant_of_a_one_by_two_item_fills_the_first_slot_of_an_empty_warehouse(): void
    {
        $definition = collect($this->app->make(ItemCatalog::class)->allDefinitions())
            ->first(fn (ItemDefinition $item): bool => $item->width === 1 && $item->height === 2);
        $this->assertNotNull($definition);

        $result = $this->app->make(GrantItemToWarehouse::class)->execute(
            administrator: Administrator::factory()->create(),
            accountId: 'Granted01',
            options: [
                'group' => $definition->group,
                'index' => $definition->index,
                'level' => 0,
                'durability' => 20,
                'option_level' => 0,
                'has_skill' => false,
                'has_luck' => false,
                'excellent_mask' => 0,
                'ancient_option' => 0,
            ],
            reason: 'Integration grant',
            idempotencyKey: (string) Str::uuid(),
        );

        $operation = ItemGrantOperation::query()->sole();
        $warehouse = $this->warehouseBytes();

        $this->assertSame(CharacterOperationStatus::Completed, $operation->status);
        $this->assertSame((int) $operation->getKey(), $result->operationId);
        $this->assertSame(self::WAREHOUSE_BYTES, strlen($warehouse));
        $this->assertSame(10, strlen($operation->item_binary));
        $this->assertSame($operation->item_binary, substr($warehouse, 0, 10));
        $this->assertSame(str_repeat("\xFF", self::WAREHOUSE_BYTES - 10), substr($warehouse, 10));
    }

    /**
     * Confirms an empty item is refused with a clear reason and the warehouse is left untouched.
     */
    public function test_empty_item_bytes_are_refused_without_a_write(): void
    {
        try {
            $this->app->make(MarketItemEscrowRepository::class)->deposit('Granted01', '', 1, 2);
            $this->fail('An empty item was deposited.');
        } catch (MarketListingRejected $exception) {
            $this->assertSame(MarketListingBlockReason::InvalidItemBytes, $exception->reason);
        }

        $this->assertSame(str_repeat("\xFF", self::WAREHOUSE_BYTES), $this->warehouseBytes());
    }

    /**
     * Reads the warehouse blob of the test account as raw bytes.
     */
    private function warehouseBytes(): string
    {
        $statement = $this->owner()->prepare('SELECT encode("Items", \'hex\') FROM public.warehouse WHERE "AccountID" = ?');
        $statement->execute(['Granted01']);

        return (string) hex2bin((string) $statement->fetchColumn());
    }
}
