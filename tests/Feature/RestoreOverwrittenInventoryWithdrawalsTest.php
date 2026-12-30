<?php

namespace Tests\Feature;

use App\Game\Versions\Version97d99i\ItemCodec97d99i;
use App\Models\WebStorageItem;
use App\WebStorage\ItemStorageLocation;
use App\WebStorage\WebStorageItemStatus;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies that items lost by the bag slot 0 overwrite are found and returned to the website.
 */
final class RestoreOverwrittenInventoryWithdrawalsTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms only older batch items missing from the game are restored, and only with --apply.
     */
    public function test_restores_only_older_batch_items_that_never_reached_the_game(): void
    {
        $game = $this->configureGameSchema();
        $codec = new ItemCodec97d99i;
        $lostFirst = $this->withdrawal($codec, 0x1001, '2026-12-30 08:13:24');
        $lostSecond = $this->withdrawal($codec, 0x1002, '2026-12-30 08:13:24');
        $arrived = $this->withdrawal($codec, 0x1003, '2026-12-30 08:13:25');
        $inWarehouse = $this->withdrawal($codec, 0x2001, '2026-12-30 10:00:00');
        $newestMissing = $this->withdrawal($codec, 0x2002, '2026-12-30 10:00:01');
        $game->table('Character')->insert([
            'AccountID' => 'lostacc1',
            'Name' => 'LostHero',
            'Inventory' => substr_replace(str_repeat("\xFF", 760), $arrived->item_binary, 120, 10),
        ]);
        $game->table('warehouse')->insert([
            'AccountID' => 'lostacc1',
            'Items' => substr_replace(str_repeat("\xFF", 1200), $inWarehouse->item_binary, 0, 10),
        ]);

        $this->artisan('web-storage:restore-overwritten-inventory-withdrawals')
            ->expectsOutputToContain('2 items can be restored')
            ->assertSuccessful();

        $this->assertSame(WebStorageItemStatus::Withdrawn, $lostFirst->refresh()->status);

        $this->artisan('web-storage:restore-overwritten-inventory-withdrawals', ['--apply' => true])
            ->expectsOutputToContain('Restored 2 items')
            ->assertSuccessful();

        foreach ([$lostFirst, $lostSecond] as $restored) {
            $restored->refresh();
            $this->assertSame(WebStorageItemStatus::Available, $restored->status);
            $this->assertSame($restored->item_fingerprint, $restored->escrow_key);
            $this->assertNull($restored->withdrawal_location);
            $this->assertNull($restored->withdrawn_at);
        }

        foreach ([$arrived, $inWarehouse, $newestMissing] as $kept) {
            $this->assertSame(WebStorageItemStatus::Withdrawn, $kept->refresh()->status);
        }
    }

    /**
     * Creates one Jewel Bank record withdrawn into the test character's inventory.
     */
    private function withdrawal(ItemCodec97d99i $codec, int $serial, string $withdrawnAt): WebStorageItem
    {
        $binary = $codec->create(
            group: 14,
            index: 13,
            level: 0,
            durability: 1,
            optionLevel: 0,
            hasSkill: false,
            hasLuck: false,
            excellentMask: 0,
            ancientOption: 0,
            serial: $serial,
        );

        return WebStorageItem::factory()->jewelBank()->create([
            'account_id' => 'lostacc1',
            'item_binary' => $binary,
            'item_fingerprint' => hash('sha256', $binary),
            'escrow_key' => null,
            'status' => WebStorageItemStatus::Withdrawn,
            'withdrawal_location' => ItemStorageLocation::Inventory,
            'withdrawal_character_name' => 'LostHero',
            'withdrawn_at' => $withdrawnAt,
        ]);
    }

    /**
     * Creates an isolated game database with character inventories and warehouses.
     */
    private function configureGameSchema(): Connection
    {
        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $database = $this->app->make(DatabaseManager::class);
        $database->purge('game');
        $connection = $database->connection('game');
        $connection->statement('CREATE TABLE Character (AccountID TEXT NOT NULL, Name TEXT PRIMARY KEY, Inventory BLOB NULL)');
        $connection->statement('CREATE TABLE warehouse (AccountID TEXT PRIMARY KEY, Items BLOB NULL)');

        return $connection;
    }
}
