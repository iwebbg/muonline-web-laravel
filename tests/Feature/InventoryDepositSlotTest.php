<?php

namespace Tests\Feature;

use App\Game\Contracts\CharacterInventoryEscrowRepository;
use App\Game\Contracts\ItemCodec;
use App\Game\Repositories\SqlServer1_0MCharacterInventoryEscrowRepository;
use App\Game\Repositories\SqlServer97d99iCharacterInventoryEscrowRepository;
use App\Game\Repositories\SqlServerMuEmuSeason6CharacterInventoryEscrowRepository;
use App\Game\Versions\MuEmuSeason6\ItemCatalogMuEmuSeason6;
use App\Game\Versions\MuEmuSeason6\ItemCodecMuEmuSeason6;
use App\Game\Versions\Version1_0M\ItemCatalog1_0M;
use App\Game\Versions\Version1_0M\ItemCodec1_0M;
use App\Game\Versions\Version97d99i\ItemCatalog97d99i;
use App\Game\Versions\Version97d99i\ItemCodec97d99i;
use App\Market\MarketEscrowResult;
use Illuminate\Database\DatabaseManager;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies that consecutive deposits into one character bag fill consecutive free cells.
 *
 * The bag slots were decoded with their index in the whole inventory, which counts the twelve
 * equipment slots first. The occupied grid was then shifted by twelve cells, bag slot 0 always
 * looked free and every 1x1 deposit overwrote the item already there.
 */
final class InventoryDepositSlotTest extends TestCase
{
    private const string ACCOUNT_ID = 'bagowner1';

    private const string CHARACTER_NAME = 'BagHero';

    private const int DEPOSITS = 20;

    /**
     * Lists the inventory adapters that decode the bag from the whole inventory blob.
     *
     * @return array<string, array{string, int}>
     */
    public static function inventoryAdapters(): array
    {
        return [
            '97d+99i' => ['97d99i', ItemCodec97d99i::SLOT_BYTES],
            '1.0M' => ['1_0m', ItemCodec1_0M::SLOT_BYTES],
            'MuEMU Season 6' => ['muemu_season_6', ItemCodecMuEmuSeason6::SLOT_BYTES],
        ];
    }

    /**
     * Confirms twenty 1x1 deposits land in bag slots 0 to 19 and none overwrites another.
     */
    #[DataProvider('inventoryAdapters')]
    public function test_consecutive_deposits_fill_consecutive_bag_slots(string $adapter, int $slotBytes): void
    {
        $database = $this->configureGameSchema();
        [$repository, $codec] = $this->adapter($adapter, $database);
        $items = [];

        for ($deposit = 0; $deposit < self::DEPOSITS; $deposit++) {
            $items[$deposit] = $codec->create(
                group: 14,
                index: 13,
                level: 0,
                durability: 1,
                optionLevel: 0,
                hasSkill: false,
                hasLuck: false,
                excellentMask: 0,
                ancientOption: 0,
                serial: 0x0008AA00 + $deposit,
            );

            $this->assertSame(
                MarketEscrowResult::Deposited,
                $repository->deposit(self::ACCOUNT_ID, self::CHARACTER_NAME, $items[$deposit], 1, 1),
            );
        }

        $inventory = (string) $database->connection('game')->table('Character')->value('Inventory');
        $emptySlot = str_repeat("\xFF", $slotBytes);

        foreach ($items as $bagSlot => $item) {
            $this->assertSame($item, substr($inventory, (12 + $bagSlot) * $slotBytes, $slotBytes), "Bag slot {$bagSlot} lost its item.");
        }

        $this->assertSame(
            str_repeat($emptySlot, 12),
            substr($inventory, 0, 12 * $slotBytes),
            'An equipment slot was written.',
        );
        $this->assertSame($emptySlot, substr($inventory, (12 + self::DEPOSITS) * $slotBytes, $slotBytes));
    }

    /**
     * Creates the repository and codec for one game version.
     *
     * @return array{CharacterInventoryEscrowRepository, ItemCodec}
     */
    private function adapter(string $adapter, DatabaseManager $database): array
    {
        return match ($adapter) {
            '97d99i' => [
                new SqlServer97d99iCharacterInventoryEscrowRepository($database, new ItemCodec97d99i, $this->app->make(ItemCatalog97d99i::class)),
                new ItemCodec97d99i,
            ],
            '1_0m' => [
                new SqlServer1_0MCharacterInventoryEscrowRepository($database, new ItemCodec1_0M, $this->app->make(ItemCatalog1_0M::class)),
                new ItemCodec1_0M,
            ],
            'muemu_season_6' => [
                new SqlServerMuEmuSeason6CharacterInventoryEscrowRepository($database, new ItemCodecMuEmuSeason6, new ItemCatalogMuEmuSeason6),
                new ItemCodecMuEmuSeason6,
            ],
        };
    }

    /**
     * Creates an isolated offline account with one character whose inventory is still empty.
     */
    private function configureGameSchema(): DatabaseManager
    {
        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
            'readonly' => false,
        ]);
        $database = $this->app->make(DatabaseManager::class);
        $database->purge('game');
        $connection = $database->connection('game');
        $connection->statement('CREATE TABLE MEMB_STAT (memb___id TEXT PRIMARY KEY, ConnectStat INTEGER NULL)');
        $connection->statement('CREATE TABLE Character (AccountID TEXT NOT NULL, Name TEXT PRIMARY KEY, Inventory BLOB NULL, ExtInventory INTEGER NOT NULL DEFAULT 0)');
        $connection->table('MEMB_STAT')->insert(['memb___id' => self::ACCOUNT_ID, 'ConnectStat' => 0]);
        $connection->table('Character')->insert([
            'AccountID' => self::ACCOUNT_ID,
            'Name' => self::CHARACTER_NAME,
            'Inventory' => null,
        ]);

        return $database;
    }
}
