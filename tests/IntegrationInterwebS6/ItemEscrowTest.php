<?php

namespace Tests\IntegrationInterwebS6;

use App\Game\Contracts\CharacterInventoryEscrowRepository;
use App\Game\Contracts\ItemCodec;
use App\Game\Contracts\ItemSerialRepository;
use App\Game\Contracts\ItemStorageRepository;
use App\Game\Contracts\MarketItemEscrowRepository;
use App\Game\Data\ExpectedInventoryItem;
use App\Market\Exceptions\MarketListingRejected;
use App\Market\MarketEscrowResult;
use App\Market\MarketListingBlockReason;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Proves item moves change exactly one slot of the real bytea columns, only offline, and never lose or copy an item.
 */
final class ItemEscrowTest extends TestCase
{
    private const int ITEM_BYTES = 16;

    private const int WAREHOUSE_SLOTS = 240;

    private const int INVENTORY_SLOTS = 236;

    /** Dragon armor, 2 cells wide and 3 high. */
    private const array ARMOR = [8, 1];

    private const array KRIS = [0, 0];

    /**
     * Seeds two offline accounts, each with an empty open vault and an empty bag.
     */
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $this->cleanGameTables();

        foreach (['Seller01' => 'Mule', 'Buyer01' => 'Hero'] as $accountId => $characterName) {
            $this->seedAccount($accountId, 'x');
            $this->seedRow('Character', ['AccountID' => $accountId, 'Name' => $characterName, 'Class' => 0]);
            $this->seedRow('AccountCharacter', ['Id' => $accountId, 'ExtWarehouse' => 0]);
            $this->seedRow('Warehouse', ['AccountID' => $accountId, 'Money' => 500]);
        }
    }

    /**
     * Confirms the open vault is always "Warehouse" and every other byte survives, also when the vault is extended.
     */
    #[DataProvider('vaultExtensions')]
    public function test_vault_item_is_moved_without_touching_another_byte(int $extension, int $slot): void
    {
        $this->owner()->exec('UPDATE public."AccountCharacter" SET "ExtWarehouse" = '.$extension);
        $item = $this->item(self::KRIS, 77);
        $vault = $this->withItem($this->noise(self::WAREHOUSE_SLOTS), $slot, $item);
        $closedVault = $this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 0, $this->item(self::KRIS, 78));
        $this->seedClosedVault('Seller01', 1, $closedVault);
        $this->writeWarehouse('Seller01', $vault);

        $this->assertSame(MarketEscrowResult::Extracted, $this->vaults()->extract('Seller01', 0, $slot, $item));
        $this->assertSame(
            bin2hex($this->withItem($vault, $slot, $this->emptyStorage(1))),
            bin2hex($this->warehouse('Seller01')),
        );
        $this->assertSame(MarketEscrowResult::AlreadyExtracted, $this->vaults()->extract('Seller01', 0, $slot, $item));

        $this->assertSame(MarketEscrowResult::Deposited, $this->vaults()->deposit('Buyer01', $item, 1, 2));
        $this->assertSame($this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 0, $item), $this->warehouse('Buyer01'));
        $this->assertSame(MarketEscrowResult::AlreadyDeposited, $this->vaults()->deposit('Buyer01', $item, 1, 2));
        $this->assertSame(1, $this->copiesInGame($item));
        $this->assertSame($closedVault, $this->closedVault('Seller01', 1));
    }

    /**
     * Returns the vault extension with a slot it makes reachable.
     *
     * @return array<string, array{int, int}>
     */
    public static function vaultExtensions(): array
    {
        return [
            'first half only' => [0, 5],
            'extended, first half' => [1, 5],
            'extended, second half' => [1, 230],
        ];
    }

    /**
     * Confirms the second half is closed to accounts that have not bought it.
     */
    public function test_second_half_of_the_vault_needs_the_extension(): void
    {
        $item = $this->item(self::KRIS, 77);
        $full = $this->filledVault(120);
        $this->writeWarehouse('Buyer01', $full);

        $this->assertRefused(
            MarketListingBlockReason::StorageFull,
            fn () => $this->vaults()->deposit('Buyer01', $item, 1, 2),
        );
        $this->writeWarehouse('Seller01', $this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 120, $item));
        $this->assertRefused(
            MarketListingBlockReason::ItemNotFound,
            fn () => $this->vaults()->extract('Seller01', 0, 120, $item),
        );
        $this->writeWarehouse('Seller01', $this->emptyStorage(self::WAREHOUSE_SLOTS));

        $this->owner()->exec('UPDATE public."AccountCharacter" SET "ExtWarehouse" = 1');
        $this->vaults()->deposit('Buyer01', $item, 1, 2);
        $this->assertSame($this->withItem($full, 120, $item), $this->warehouse('Buyer01'));
    }

    /**
     * Confirms an item never crosses from the first half of the vault into the second.
     */
    public function test_item_does_not_cross_the_halves_of_the_vault(): void
    {
        $this->owner()->exec('UPDATE public."AccountCharacter" SET "ExtWarehouse" = 1');
        // Two free rows at the end of the first half are not enough for an armor of three.
        $this->writeWarehouse('Buyer01', $this->filledVault(104));
        $armor = $this->item(self::ARMOR, 77);

        $this->vaults()->deposit('Buyer01', $armor, 2, 3);

        $this->assertSame($armor, $this->slotOf($this->warehouse('Buyer01'), 120));
    }

    /**
     * Confirms a vault that has no bytes, or fewer than usual, is filled up with empty slots.
     */
    public function test_missing_or_short_vault_bytes_count_as_empty(): void
    {
        $first = $this->item(self::KRIS, 77);
        $second = $this->item(self::KRIS, 78);
        $this->vaults()->deposit('Buyer01', $first, 1, 2);
        $this->assertSame($this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 0, $first), $this->warehouse('Buyer01'));

        $this->writeWarehouse('Buyer01', $first);
        $this->vaults()->deposit('Buyer01', $second, 1, 2);
        $expected = $this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 0, $first);
        $this->assertSame($this->withItem($expected, 1, $second), $this->warehouse('Buyer01'));

        $this->owner()->exec('DELETE FROM public."Warehouse"');
        $this->assertRefused(
            MarketListingBlockReason::WarehouseNotFound,
            fn () => $this->vaults()->deposit('Buyer01', $this->item(self::KRIS, 79), 1, 2),
        );
    }

    /**
     * Confirms closed vaults are shown with their items but never written.
     */
    public function test_closed_vaults_are_shown_but_not_written(): void
    {
        $item = $this->item(self::KRIS, 77);
        $closedVault = $this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 3, $item);
        $this->seedClosedVault('Seller01', 2, $closedVault);
        $this->owner()->exec('UPDATE public."AccountCharacter" SET "ExtWarehouse" = 1');

        $storage = $this->app->make(ItemStorageRepository::class)->forAccountAndCharacter('Seller01', 'Mule');

        $this->assertSame([0, 2], array_map(static fn ($vault): int => $vault->number, $storage->vaults));
        $this->assertSame([true, false], array_map(static fn ($vault): bool => $vault->active, $storage->vaults));
        $this->assertSame(240, $storage->vaults[0]->slotCount);
        $this->assertSame(500, $storage->warehouseZen);
        $this->assertSame([], $storage->vaults[0]->items);
        $this->assertSame('Kris', $storage->vaults[1]->items[0]->name);
        $this->assertFalse($storage->vaults[1]->items[0]->transferable);
        $this->assertRefused(
            MarketListingBlockReason::UnsupportedItem,
            fn () => $this->vaults()->extract('Seller01', 2, 3, $item),
        );
        $this->assertSame($closedVault, $this->closedVault('Seller01', 2));
    }

    /**
     * Confirms the last slot of each opened extension can be used and the next one cannot.
     */
    #[DataProvider('inventoryExtensions')]
    public function test_bag_moves_respect_the_opened_extensions(int $extensions): void
    {
        $this->owner()->exec('UPDATE public."Character" SET "ExtInventory" = '.$extensions);
        $bagSlots = 64 + ($extensions * 32);
        $item = $this->item(self::KRIS, 77);
        $lastSlot = $bagSlots - 1;
        $inventory = $this->withItem($this->noise(self::INVENTORY_SLOTS), 12 + $lastSlot, $item);
        $this->writeInventory('Mule', $inventory);

        $storage = $this->app->make(ItemStorageRepository::class)->forAccountAndCharacter('Seller01', 'Mule');
        $this->assertSame($bagSlots, $storage->character->inventorySlotCount);
        $this->assertSame($lastSlot, $storage->character->inventory[array_key_last($storage->character->inventory)]->slot);

        $this->assertRefused(
            MarketListingBlockReason::ItemNotFound,
            fn () => $this->bags()->extract('Seller01', 'Mule', $bagSlots, $item),
        );
        $this->bags()->extract('Seller01', 'Mule', $lastSlot, $item);
        $this->assertSame(
            bin2hex($this->withItem($inventory, 12 + $lastSlot, $this->emptyStorage(1))),
            bin2hex($this->inventory('Mule')),
        );

        $full = $this->filledBag($bagSlots);
        $this->writeInventory('Hero', $full);
        $this->assertRefused(
            MarketListingBlockReason::StorageFull,
            fn () => $this->bags()->deposit('Buyer01', 'Hero', $item, 1, 2),
        );
        $this->assertSame($full, $this->inventory('Hero'));
    }

    /**
     * Returns every number of opened extensions.
     *
     * @return array<string, array{int}>
     */
    public static function inventoryExtensions(): array
    {
        return ['none' => [0], 'one' => [1], 'two' => [2], 'three' => [3], 'four' => [4]];
    }

    /**
     * Confirms an item crosses neither from the bag into an extension nor between two extensions.
     */
    public function test_item_does_not_cross_the_borders_of_the_bag(): void
    {
        $this->owner()->exec('UPDATE public."Character" SET "ExtInventory" = 2');
        $armor = $this->item(self::ARMOR, 77);
        $this->writeInventory('Hero', $this->filledBag(64 - 16));

        $this->bags()->deposit('Buyer01', 'Hero', $armor, 2, 3);
        $this->assertSame($armor, $this->slotOf($this->inventory('Hero'), 12 + 64));

        $this->writeInventory('Hero', $this->filledBag(64 + 32 - 16));
        $second = $this->item(self::ARMOR, 78);
        $this->bags()->deposit('Buyer01', 'Hero', $second, 2, 3);
        $this->assertSame($second, $this->slotOf($this->inventory('Hero'), 12 + 64 + 32));
    }

    /**
     * Confirms a character without inventory bytes gets a complete, otherwise empty inventory.
     */
    public function test_missing_inventory_counts_as_empty(): void
    {
        $item = $this->item(self::KRIS, 77);

        $this->assertSame([], $this->app->make(ItemStorageRepository::class)
            ->forAccountAndCharacter('Buyer01', 'Hero')->character->inventory);
        $this->bags()->deposit('Buyer01', 'Hero', $item, 1, 2);

        $this->assertSame($this->withItem($this->emptyStorage(self::INVENTORY_SLOTS), 12, $item), $this->inventory('Hero'));
    }

    /**
     * Confirms a batch leaves the bag completely or not at all.
     */
    public function test_batch_is_extracted_completely_or_not_at_all(): void
    {
        $first = $this->item(self::KRIS, 77);
        $second = $this->item(self::KRIS, 78);
        $inventory = $this->withItem($this->withItem($this->emptyStorage(self::INVENTORY_SLOTS), 12, $first), 13, $second);
        $this->writeInventory('Mule', $inventory);

        $this->assertRefused(MarketListingBlockReason::ItemChanged, fn () => $this->bags()->extractMany('Seller01', 'Mule', [
            new ExpectedInventoryItem(0, $first),
            new ExpectedInventoryItem(1, $this->item(self::KRIS, 99)),
        ]));
        $this->assertSame($inventory, $this->inventory('Mule'));

        $batch = [new ExpectedInventoryItem(0, $first), new ExpectedInventoryItem(1, $second)];
        $this->assertSame(MarketEscrowResult::Extracted, $this->bags()->extractMany('Seller01', 'Mule', $batch));
        $this->assertSame($this->emptyStorage(self::INVENTORY_SLOTS), $this->inventory('Mule'));
        $this->assertSame(MarketEscrowResult::AlreadyExtracted, $this->bags()->extractMany('Seller01', 'Mule', $batch));
    }

    /**
     * Confirms an item the player moved in the game is not taken for an extracted one, which would copy it.
     */
    public function test_item_moved_in_the_game_is_not_copied(): void
    {
        $item = $this->item(self::KRIS, 77);
        $this->writeInventory('Mule', $this->withItem($this->emptyStorage(self::INVENTORY_SLOTS), 40, $item));

        $this->assertRefused(
            MarketListingBlockReason::ItemChanged,
            fn () => $this->vaults()->extract('Seller01', 0, 0, $item),
        );
        $this->assertRefused(
            MarketListingBlockReason::ItemChanged,
            fn () => $this->vaults()->deposit('Buyer01', $item, 1, 2),
        );
        $this->assertSame(MarketEscrowResult::AlreadyDeposited, $this->vaults()->deposit('Seller01', $item, 1, 2));
        $this->assertSame(1, $this->copiesInGame($item));
    }

    /**
     * Confirms no storage is written unless the account is known to be offline.
     */
    #[DataProvider('blockingConnectionStates')]
    public function test_moves_are_refused_unless_the_account_is_offline(string $statement): void
    {
        $item = $this->item(self::KRIS, 77);
        $other = $this->item(self::KRIS, 78);
        $vault = $this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 0, $item);
        $inventory = $this->withItem($this->emptyStorage(self::INVENTORY_SLOTS), 12, $item);
        $this->writeWarehouse('Seller01', $vault);
        $this->writeInventory('Mule', $inventory);
        $this->owner()->exec($statement);

        foreach ([
            fn () => $this->vaults()->extract('Seller01', 0, 0, $item),
            fn () => $this->vaults()->deposit('Seller01', $other, 1, 2),
            fn () => $this->bags()->extract('Seller01', 'Mule', 0, $item),
            fn () => $this->bags()->deposit('Seller01', 'Mule', $other, 1, 2),
        ] as $move) {
            $this->assertRefused(MarketListingBlockReason::CharacterOnline, $move);
        }

        $this->assertSame($vault, $this->warehouse('Seller01'));
        $this->assertSame($inventory, $this->inventory('Mule'));
    }

    /**
     * Returns the statements that leave the account in a state other than offline.
     *
     * @return array<string, array{string}>
     */
    public static function blockingConnectionStates(): array
    {
        return [
            'online' => ['UPDATE public."MEMB_STAT" SET "ConnectStat" = 1'],
            'unknown value' => ['UPDATE public."MEMB_STAT" SET "ConnectStat" = 7'],
            'empty value' => ['UPDATE public."MEMB_STAT" SET "ConnectStat" = NULL'],
            'no row' => ['DELETE FROM public."MEMB_STAT"'],
        ];
    }

    /**
     * Confirms items the game does not let out of its storage are refused in both directions where it matters.
     *
     * @param  array{int, int}  $kind
     * @param  array<int, int>  $changedBytes
     */
    #[DataProvider('itemsThatMayNotMove')]
    public function test_items_that_may_not_move_are_refused(array $kind, array $changedBytes): void
    {
        $item = $this->item($kind, 77);

        foreach ($changedBytes as $offset => $value) {
            $item[$offset] = chr($value);
        }

        $vault = $this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 0, $item);
        $inventory = $this->withItem($this->emptyStorage(self::INVENTORY_SLOTS), 12, $item);
        $this->writeWarehouse('Seller01', $vault);
        $this->writeInventory('Mule', $inventory);

        $this->assertRefused(
            MarketListingBlockReason::UnsupportedItem,
            fn () => $this->vaults()->extract('Seller01', 0, 0, $item),
        );
        $this->assertRefused(
            MarketListingBlockReason::UnsupportedItem,
            fn () => $this->bags()->extract('Seller01', 'Mule', 0, $item),
        );
        $this->assertSame($vault, $this->warehouse('Seller01'));
        $this->assertSame($inventory, $this->inventory('Mule'));
    }

    /**
     * Returns items with an end date, without a serial, unknown to the server or bound to the bag.
     *
     * @return array<string, array{array{int, int}, array<int, int>}>
     */
    public static function itemsThatMayNotMove(): array
    {
        return [
            'has an end date' => [[0, 0], [9 => 0x02]],
            'is over' => [[0, 0], [9 => 0x06]],
            'has no serial' => [[0, 0], [3 => 0, 4 => 0, 5 => 0, 6 => 0]],
            'custom MuEMU wings' => [[12, 200], []],
            'number above 255' => [[0, 0], [7 => 0x80]],
            'may not be stored' => [[14, 21], []],
        ];
    }

    /**
     * Confirms malformed bytes and items with an end date never enter the game.
     */
    public function test_unacceptable_bytes_are_never_deposited(): void
    {
        $item = $this->item(self::KRIS, 77);
        $timed = $item;
        $timed[9] = chr(0x02);

        foreach (['', substr($item, 0, 15), $item.'x', $this->emptyStorage(1)] as $malformed) {
            $this->assertRefused(MarketListingBlockReason::InvalidItemBytes, fn () => $this->vaults()->deposit('Buyer01', $malformed, 1, 1));
            $this->assertRefused(MarketListingBlockReason::InvalidItemBytes, fn () => $this->bags()->deposit('Buyer01', 'Hero', $malformed, 1, 1));
        }

        $this->assertRefused(MarketListingBlockReason::UnsupportedItem, fn () => $this->vaults()->deposit('Buyer01', $timed, 1, 2));
        $this->assertRefused(MarketListingBlockReason::UnsupportedItem, fn () => $this->bags()->deposit('Buyer01', 'Hero', $timed, 1, 2));
        $this->assertNull($this->owner()->query('SELECT encode("Items", \'hex\') FROM public."Warehouse" LIMIT 1')->fetchColumn());
    }

    /**
     * Confirms bits the website does not understand come back exactly as they left.
     */
    public function test_unknown_bits_survive_a_move(): void
    {
        $item = $this->item(self::KRIS, 77);
        $item[8] = chr(0xF1);
        $item[9] = chr(0x01);
        $item[10] = chr(0xAB);
        $item[11] = chr(0xFE);
        $item[12] = chr(0x07);
        $this->writeWarehouse('Seller01', $this->withItem($this->emptyStorage(self::WAREHOUSE_SLOTS), 0, $item));

        $this->vaults()->extract('Seller01', 0, 0, $item);
        $this->bags()->deposit('Buyer01', 'Hero', $item, 1, 2);

        $this->assertSame(bin2hex($item), bin2hex($this->slotOf($this->inventory('Hero'), 12)));
    }

    /**
     * Confirms the server's function hands out a new positive serial each time.
     */
    public function test_serials_come_from_the_server(): void
    {
        $serials = $this->app->make(ItemSerialRepository::class);
        $first = $serials->nextSerial();

        $this->assertGreaterThan(0, $first);
        $this->assertGreaterThan($first, $serials->nextSerial());
    }

    /**
     * Returns the bound vault repository.
     */
    private function vaults(): MarketItemEscrowRepository
    {
        return $this->app->make(MarketItemEscrowRepository::class);
    }

    /**
     * Returns the bound bag repository.
     */
    private function bags(): CharacterInventoryEscrowRepository
    {
        return $this->app->make(CharacterInventoryEscrowRepository::class);
    }

    /**
     * Asserts the move is refused for the given reason.
     *
     * @param  callable(): mixed  $move
     */
    private function assertRefused(MarketListingBlockReason $expectedReason, callable $move): void
    {
        try {
            $move();
            $this->fail('The move must be refused.');
        } catch (MarketListingRejected $exception) {
            $this->assertSame($expectedReason, $exception->reason);
        }
    }

    /**
     * Builds one item of the given group and number.
     *
     * @param  array{int, int}  $kind
     */
    private function item(array $kind, int $serial): string
    {
        return $this->app->make(ItemCodec::class)->create(
            group: $kind[0], index: $kind[1], level: 3, durability: 20, optionLevel: 1, hasSkill: false,
            hasLuck: true, excellentMask: 5, ancientOption: 0, serial: $serial,
        );
    }

    /**
     * Returns empty slots.
     */
    private function emptyStorage(int $slots): string
    {
        return str_repeat("\xFF", $slots * self::ITEM_BYTES);
    }

    /**
     * Returns a storage where every slot holds different bytes, so any unwanted change shows.
     */
    private function noise(int $slots): string
    {
        $storage = '';

        for ($slot = 0; $slot < $slots; $slot++) {
            $storage .= $this->item(self::KRIS, 100_000 + $slot);
        }

        return $storage;
    }

    /**
     * Returns a vault whose first slots each hold one unknown item of one cell.
     */
    private function filledVault(int $takenSlots): string
    {
        return $this->filled(0, $takenSlots, self::WAREHOUSE_SLOTS);
    }

    /**
     * Returns an inventory whose first bag slots each hold one item of one cell.
     */
    private function filledBag(int $takenSlots): string
    {
        return $this->filled(12, $takenSlots, self::INVENTORY_SLOTS);
    }

    /**
     * Fills a range of slots with Jewels of Bless.
     */
    private function filled(int $firstSlot, int $takenSlots, int $slots): string
    {
        $storage = $this->emptyStorage($slots);

        for ($slot = $firstSlot; $slot < $firstSlot + $takenSlots; $slot++) {
            $storage = $this->withItem($storage, $slot, $this->item([14, 13], 200_000 + $slot));
        }

        return $storage;
    }

    /**
     * Returns the storage with one slot replaced.
     */
    private function withItem(string $storage, int $slot, string $item): string
    {
        return substr_replace($storage, $item, $slot * self::ITEM_BYTES, self::ITEM_BYTES);
    }

    /**
     * Returns the bytes of one slot.
     */
    private function slotOf(string $storage, int $slot): string
    {
        return substr($storage, $slot * self::ITEM_BYTES, self::ITEM_BYTES);
    }

    /**
     * Counts the item in every bag and vault.
     */
    private function copiesInGame(string $item): int
    {
        $blobs = $this->owner()->query(
            'SELECT encode("Inventory", \'hex\') FROM public."Character" UNION ALL '
            .'SELECT encode("Items", \'hex\') FROM public."Warehouse" UNION ALL '
            .'SELECT encode("Items", \'hex\') FROM public."ExtWarehouse"',
        )->fetchAll(\PDO::FETCH_COLUMN);

        return substr_count(implode('', $blobs), bin2hex($item));
    }

    /**
     * Writes an open vault as the database owner.
     */
    private function writeWarehouse(string $accountId, string $bytes): void
    {
        $this->owner()->prepare('UPDATE public."Warehouse" SET "Items" = decode(?, \'hex\') WHERE "AccountID" = ?')
            ->execute([bin2hex($bytes), $accountId]);
    }

    /**
     * Writes an inventory as the database owner.
     */
    private function writeInventory(string $characterName, string $bytes): void
    {
        $this->owner()->prepare('UPDATE public."Character" SET "Inventory" = decode(?, \'hex\') WHERE "Name" = ?')
            ->execute([bin2hex($bytes), $characterName]);
    }

    /**
     * Adds one closed vault.
     */
    private function seedClosedVault(string $accountId, int $number, string $bytes): void
    {
        $this->seedRow('ExtWarehouse', ['AccountID' => $accountId, 'Number' => $number, 'Money' => 9], ['Items' => $bytes]);
    }

    /**
     * Reads an open vault.
     */
    private function warehouse(string $accountId): string
    {
        return $this->bytes('SELECT encode("Items", \'hex\') FROM public."Warehouse" WHERE "AccountID" = ?', [$accountId]);
    }

    /**
     * Reads a closed vault.
     */
    private function closedVault(string $accountId, int $number): string
    {
        return $this->bytes(
            'SELECT encode("Items", \'hex\') FROM public."ExtWarehouse" WHERE "AccountID" = ? AND "Number" = ?',
            [$accountId, $number],
        );
    }

    /**
     * Reads an inventory.
     */
    private function inventory(string $characterName): string
    {
        return $this->bytes('SELECT encode("Inventory", \'hex\') FROM public."Character" WHERE "Name" = ?', [$characterName]);
    }

    /**
     * Returns one hexadecimal column as binary.
     *
     * @param  list<int|string>  $bindings
     */
    private function bytes(string $sql, array $bindings): string
    {
        $statement = $this->owner()->prepare($sql);
        $statement->execute($bindings);

        return (string) hex2bin((string) $statement->fetchColumn());
    }
}
