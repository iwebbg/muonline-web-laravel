<?php

namespace Tests\IntegrationInterweb;

use App\Game\Contracts\CharacterInventoryEscrowRepository;
use App\Game\Contracts\MarketItemEscrowRepository;
use App\Game\Versions\Version97d99i\ItemCodec97d99i;
use App\Market\Exceptions\MarketListingRejected;
use App\Market\MarketEscrowResult;
use App\Market\MarketListingBlockReason;

/**
 * Proves item escrow moves exact bytea bytes in the real tables, only for offline accounts, as the restricted role.
 *
 * The updates fire the server's mu_runtime triggers. If the restricted role lacks rights on that private
 * schema these tests fail on purpose: the answer is a server-side SECURITY DEFINER trigger, not a wide grant.
 */
final class ItemEscrowTest extends TestCase
{
    private const INVENTORY_BYTES = 760;

    private const WAREHOUSE_BYTES = 1200;

    private int $serial = 1_000_000;

    /**
     * Seeds one account with an empty bag and an empty warehouse.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanGameTables();
        $this->seedAccount('Seller01', 'x');
        $this->owner()->prepare(
            'INSERT INTO public."Character" ("AccountID", "Name", "Inventory", "DbVersion") VALUES (?, ?, decode(?, \'hex\'), 1)',
        )->execute(['Seller01', 'Mule', bin2hex(str_repeat("\xFF", self::INVENTORY_BYTES))]);
        $this->owner()->prepare(
            'INSERT INTO public.warehouse ("AccountID", "Items", "DbVersion", "MultiVault") VALUES (?, decode(?, \'hex\'), 1, 1)',
        )->execute(['Seller01', bin2hex(str_repeat("\xFF", self::WAREHOUSE_BYTES))]);
    }

    /**
     * Confirms a warehouse item is extracted byte-exactly and returned again by a deposit.
     */
    public function test_warehouse_item_round_trips_through_escrow(): void
    {
        $item = $this->newItem();
        $this->writeWarehouse(substr_replace(str_repeat("\xFF", self::WAREHOUSE_BYTES), $item, 0, 10));
        $escrow = $this->app->make(MarketItemEscrowRepository::class);

        $this->assertSame(MarketEscrowResult::Extracted, $escrow->extract('Seller01', 1, 0, $item));
        $this->assertSame(str_repeat("\xFF", self::WAREHOUSE_BYTES), $this->readWarehouse());
        $this->assertSame(MarketEscrowResult::AlreadyExtracted, $escrow->extract('Seller01', 1, 0, $item));

        $this->assertSame(MarketEscrowResult::Deposited, $escrow->deposit('Seller01', $item, 1, 1));
        $this->assertSame($item, substr($this->readWarehouse(), 0, 10));
        $this->assertSame(MarketEscrowResult::AlreadyDeposited, $escrow->deposit('Seller01', $item, 1, 1));
    }

    /**
     * Confirms a character bag item is extracted and deposited through the same bytea path.
     */
    public function test_inventory_item_round_trips_through_escrow(): void
    {
        $item = $this->newItem();
        $this->owner()->prepare('UPDATE public."Character" SET "Inventory" = decode(?, \'hex\') WHERE "Name" = ?')
            ->execute([bin2hex(substr_replace(str_repeat("\xFF", self::INVENTORY_BYTES), $item, 12 * 10, 10)), 'Mule']);
        $escrow = $this->app->make(CharacterInventoryEscrowRepository::class);

        $this->assertSame(MarketEscrowResult::Extracted, $escrow->extract('Seller01', 'Mule', 0, $item));
        $this->assertSame(str_repeat("\xFF", self::INVENTORY_BYTES), $this->readInventory());

        $this->assertSame(MarketEscrowResult::Deposited, $escrow->deposit('Seller01', 'Mule', $item, 1, 1));
        $this->assertStringContainsString($item, $this->readInventory());
    }

    /**
     * Confirms a changed slot is refused instead of overwritten.
     */
    public function test_changed_item_is_refused(): void
    {
        $item = $this->newItem();
        $this->writeWarehouse(substr_replace(str_repeat("\xFF", self::WAREHOUSE_BYTES), $item, 0, 10));

        try {
            $this->app->make(MarketItemEscrowRepository::class)->extract('Seller01', 1, 0, $this->newItem());
            $this->fail('A different item was extracted.');
        } catch (MarketListingRejected $exception) {
            $this->assertSame(MarketListingBlockReason::ItemChanged, $exception->reason);
        }
    }

    /**
     * Confirms any connected account blocks both escrow paths without touching a byte.
     */
    public function test_online_account_is_refused_and_nothing_is_written(): void
    {
        $item = $this->newItem();
        $before = substr_replace(str_repeat("\xFF", self::WAREHOUSE_BYTES), $item, 0, 10);
        $this->writeWarehouse($before);
        $this->owner()->exec("UPDATE public.\"MEMB_STAT\" SET \"ConnectStat\" = 1 WHERE memb___id = 'Seller01'");

        try {
            $this->app->make(MarketItemEscrowRepository::class)->extract('Seller01', 1, 0, $item);
            $this->fail('An online account was changed.');
        } catch (MarketListingRejected $exception) {
            $this->assertSame(MarketListingBlockReason::CharacterOnline, $exception->reason);
        }

        $this->assertSame($before, $this->readWarehouse());
        $this->expectException(MarketListingRejected::class);
        $this->app->make(CharacterInventoryEscrowRepository::class)->deposit('Seller01', 'Mule', $item, 1, 1);
    }

    /**
     * Confirms the check holds the MEMB_STAT row lock until the transaction ends, so the game cannot log in mid-write.
     */
    public function test_escrow_holds_the_connect_status_row_lock_until_commit(): void
    {
        $item = $this->newItem();
        $this->writeWarehouse(substr_replace(str_repeat("\xFF", self::WAREHOUSE_BYTES), $item, 0, 10));
        $observedLock = null;

        $this->game()->listen(function ($query) use (&$observedLock): void {
            if (str_starts_with($query->sql, 'UPDATE')) {
                $probe = $this->owner('MuOnline')->query(
                    "select memb___id from public.\"MEMB_STAT\" where memb___id = 'Seller01' for update skip locked",
                );
                $observedLock = $probe->fetchAll() === [];
            }
        });

        $this->app->make(MarketItemEscrowRepository::class)->extract('Seller01', 1, 0, $item);

        $this->assertTrue($observedLock, 'The MEMB_STAT row was not locked while the warehouse was being written.');
    }

    /**
     * Builds one valid ten-byte item with a distinct fixed serial; the server's serial function has its own test.
     */
    private function newItem(): string
    {
        return $this->app->make(ItemCodec97d99i::class)->create(
            group: 0, index: 1, level: 0, durability: 20, optionLevel: 0, hasSkill: false, hasLuck: false,
            excellentMask: 0, ancientOption: 0, serial: ++$this->serial,
        );
    }

    /**
     * Writes the whole warehouse blob through the owner connection.
     */
    private function writeWarehouse(string $bytes): void
    {
        $this->owner()->prepare('UPDATE public.warehouse SET "Items" = decode(?, \'hex\') WHERE "AccountID" = ?')
            ->execute([bin2hex($bytes), 'Seller01']);
    }

    /**
     * Reads the warehouse blob back as raw bytes.
     */
    private function readWarehouse(): string
    {
        return $this->readBytes('select encode("Items", \'hex\') from public.warehouse');
    }

    /**
     * Reads the character bag blob back as raw bytes.
     */
    private function readInventory(): string
    {
        return $this->readBytes('select encode("Inventory", \'hex\') from public."Character"');
    }

    /**
     * Returns one hex-encoded column as binary through the owner connection.
     */
    private function readBytes(string $sql): string
    {
        return hex2bin((string) $this->owner()->query($sql)->fetchColumn());
    }
}
