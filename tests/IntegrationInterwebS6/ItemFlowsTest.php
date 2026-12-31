<?php

namespace Tests\IntegrationInterwebS6;

use App\Game\Contracts\ItemCodec;
use App\Game\Contracts\ZenBankRepository;
use App\Game\Operations\CharacterOperationStatus;
use App\ItemGrants\Actions\GrantItemToWarehouse;
use App\ItemGrants\Exceptions\ItemGrantRejected;
use App\ItemGrants\ItemGrantBlockReason;
use App\Market\Actions\CreateMarketListing;
use App\Market\Exceptions\MarketListingRejected;
use App\Market\MarketListingBlockReason;
use App\Market\MarketListingStatus;
use App\Models\AccountZenBalance;
use App\Models\Administrator;
use App\Models\ItemGrantOperation;
use App\Models\MarketListing;
use App\Models\WebStorageItem;
use App\Models\ZenBankOperation;
use App\WebStorage\Actions\StoreWebStorageItem;
use App\WebStorage\Actions\WithdrawWebStorageItem;
use App\WebStorage\ItemStorageLocation;
use App\WebStorage\WebStorageItemStatus;
use App\ZenBank\Actions\CreateZenBankOperation;
use App\ZenBank\Exceptions\ZenBankRejected;
use App\ZenBank\ZenBankBlockReason;
use App\ZenBank\ZenBankOperationStatus;
use App\ZenBank\ZenBankOperationType;
use App\ZenBank\ZenProjectionResult;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Proves the website's item and Zen features from start to end against the Season 6 tables.
 */
final class ItemFlowsTest extends TestCase
{
    private const int WAREHOUSE_BYTES = 3_840;

    /**
     * Brings the website's tables up to date and seeds one offline account.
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
        MarketListing::query()->delete();
        WebStorageItem::query()->delete();
        ZenBankOperation::query()->delete();
        AccountZenBalance::query()->delete();
        $this->seedAccount('Owner01', 'x');
        $this->seedRow('Character', ['AccountID' => 'Owner01', 'Name' => 'Hero', 'Class' => 0, 'cLevel' => 10]);
        $this->seedRow('AccountCharacter', ['Id' => 'Owner01', 'ExtWarehouse' => 1]);
        $this->seedRow('Warehouse', ['AccountID' => 'Owner01', 'Money' => 1_000]);
        $this->seedRow('ExtWarehouse', ['AccountID' => 'Owner01', 'Number' => 1, 'Money' => 7]);
    }

    /**
     * Confirms a grant into a vault without bytes creates a complete vault with one item and a new serial.
     */
    public function test_grant_lands_in_the_open_vault(): void
    {
        $this->grant(['group' => 8, 'index' => 1]);

        $operation = ItemGrantOperation::query()->sole();
        $this->assertSame(CharacterOperationStatus::Completed, $operation->status);
        $this->assertGreaterThan(0, $operation->serial);
        $this->assertSame(16, strlen($operation->item_binary));
        $this->assertSame(
            $operation->item_binary.str_repeat("\xFF", self::WAREHOUSE_BYTES - 16),
            $this->warehouse(),
        );
    }

    /**
     * Confirms items and ancient sets the server does not have are refused before a serial is taken.
     */
    public function test_grant_of_something_the_server_does_not_have_is_refused(): void
    {
        foreach ([
            'custom wings' => ['group' => 12, 'index' => 200],
            'second set of an item with one set' => ['group' => 2, 'index' => 1, 'ancient_option' => 10],
        ] as $options) {
            try {
                $this->grant($options);
                $this->fail('The grant must be refused.');
            } catch (ItemGrantRejected $exception) {
                $this->assertSame(ItemGrantBlockReason::UnknownItem, $exception->reason);
            }
        }

        $this->assertSame(0, ItemGrantOperation::query()->count());
        $this->assertSame('', $this->warehouse());
    }

    /**
     * Confirms an item travels from the vault to the web vault and into the bag with the same bytes.
     */
    public function test_item_travels_through_the_web_vault_unchanged(): void
    {
        $item = $this->storeItem();

        $stored = $this->app->make(StoreWebStorageItem::class)->execute(
            accountId: 'Owner01', characterName: 'Hero', vault: 0, slot: 0, idempotencyKey: (string) Str::uuid(),
        );
        $this->assertSame(WebStorageItemStatus::Available, $stored->status);
        $this->assertSame(str_repeat("\xFF", self::WAREHOUSE_BYTES), $this->warehouse());

        $withdrawn = $this->app->make(WithdrawWebStorageItem::class)->execute(
            accountId: 'Owner01', itemId: (int) $stored->getKey(),
            destinationLocation: ItemStorageLocation::Inventory, destinationCharacterName: 'Hero',
        );

        $this->assertSame(WebStorageItemStatus::Withdrawn, $withdrawn->status);
        $inventory = (string) hex2bin((string) $this->owner()
            ->query('SELECT encode("Inventory", \'hex\') FROM public."Character"')->fetchColumn());
        $this->assertSame(3_776, strlen($inventory));
        $this->assertSame($item, substr($inventory, 12 * 16, 16));
    }

    /**
     * Confirms a normal item is listed, while one with a Harmony option is refused as the game refuses to trade it.
     */
    public function test_market_takes_only_items_players_may_trade(): void
    {
        $this->storeItem();
        $listing = $this->listFirstItem();
        $this->assertSame(MarketListingStatus::Active, $listing->status);
        $this->assertSame(str_repeat("\xFF", self::WAREHOUSE_BYTES), $this->warehouse());

        $this->storeItem(serial: 78, harmonyOption: 0x10);
        $before = $this->warehouse();

        try {
            $this->listFirstItem();
            $this->fail('An item with a Harmony option must not be sold.');
        } catch (MarketListingRejected $exception) {
            $this->assertSame(MarketListingBlockReason::NotTradable, $exception->reason);
        }

        $this->assertSame($before, $this->warehouse());
        $this->assertSame(1, MarketListing::query()->count());
    }

    /**
     * Confirms an item with an end date fails to list and stays in the vault.
     */
    public function test_item_with_an_end_date_stays_in_the_vault(): void
    {
        $item = $this->storeItem();
        $item[9] = chr(0x02);
        $this->writeWarehouse($item);

        $listing = $this->listFirstItem();

        $this->assertSame(MarketListingStatus::Failed, $listing->status);
        $this->assertSame(MarketListingBlockReason::UnsupportedItem->value, $listing->last_sync_error);
        $this->assertSame($item, $this->warehouse());
    }

    /**
     * Confirms Zen moves between the bank and the open vault although the vault extension is bought.
     */
    public function test_zen_bank_uses_the_open_vault(): void
    {
        $deposit = $this->zenOperation(ZenBankOperationType::Deposit, 600);
        $this->assertSame(ZenBankOperationStatus::Completed, $deposit->status);
        $this->assertSame([400, 7], $this->zen());

        $withdrawal = $this->zenOperation(ZenBankOperationType::Withdrawal, 100);
        $this->assertSame(ZenBankOperationStatus::Completed, $withdrawal->status);
        $this->assertSame([500, 7], $this->zen());
        $this->assertSame(500, (int) AccountZenBalance::query()->sole()->balance);
    }

    /**
     * Confirms the Zen projection is refused online, recognizes a repeat and reports a changed balance.
     */
    public function test_zen_projection_is_guarded(): void
    {
        $bank = $this->app->make(ZenBankRepository::class);

        $this->assertSame(ZenProjectionResult::Conflict, $bank->project('Owner01', 999, 5));
        $this->assertSame(ZenProjectionResult::Applied, $bank->project('Owner01', 1_000, 5));
        $this->assertSame(ZenProjectionResult::AlreadyApplied, $bank->project('Owner01', 1_000, 5));

        foreach (['UPDATE public."MEMB_STAT" SET "ConnectStat" = 1', 'DELETE FROM public."MEMB_STAT"'] as $statement) {
            $this->owner()->exec($statement);

            try {
                $bank->project('Owner01', 5, 6);
                $this->fail('Zen must not move unless the account is offline.');
            } catch (ZenBankRejected $exception) {
                $this->assertSame(ZenBankBlockReason::CharacterOnline, $exception->reason);
            }
        }

        $this->assertSame([5, 7], $this->zen());
    }

    /**
     * Grants one plain item with the given differences.
     *
     * @param  array<string, int>  $options
     */
    private function grant(array $options): void
    {
        $this->app->make(GrantItemToWarehouse::class)->execute(
            administrator: Administrator::factory()->create(),
            accountId: 'Owner01',
            options: [
                'level' => 0, 'durability' => 20, 'option_level' => 0, 'has_skill' => false, 'has_luck' => false,
                'excellent_mask' => 0, 'ancient_option' => 0, ...$options,
            ],
            reason: 'Integration grant',
            idempotencyKey: (string) Str::uuid(),
        );
    }

    /**
     * Puts one Kris in the first slot of the open vault and returns its bytes.
     */
    private function storeItem(int $serial = 77, int $harmonyOption = 0): string
    {
        $item = $this->app->make(ItemCodec::class)->create(
            group: 0, index: 0, level: 3, durability: 20, optionLevel: 1, hasSkill: false, hasLuck: true,
            excellentMask: 0, ancientOption: 0, serial: $serial, harmonyOption: $harmonyOption,
        );
        $this->writeWarehouse($item);

        return $item;
    }

    /**
     * Lists the item in the first slot of the open vault.
     */
    private function listFirstItem(): MarketListing
    {
        return $this->app->make(CreateMarketListing::class)->execute(
            accountId: 'Owner01', characterName: 'Hero', vault: 0, slot: 0, priceCredits: 10,
            idempotencyKey: (string) Str::uuid(),
        );
    }

    /**
     * Runs one Zen bank operation.
     */
    private function zenOperation(ZenBankOperationType $type, int $amount): ZenBankOperation
    {
        return $this->app->make(CreateZenBankOperation::class)
            ->execute('Owner01', 'Hero', $type, $amount, (string) Str::uuid());
    }

    /**
     * Returns the Zen of the open and of the closed vault.
     *
     * @return array{int, int}
     */
    private function zen(): array
    {
        return [
            (int) $this->owner()->query('SELECT "Money" FROM public."Warehouse"')->fetchColumn(),
            (int) $this->owner()->query('SELECT "Money" FROM public."ExtWarehouse"')->fetchColumn(),
        ];
    }

    /**
     * Writes the open vault as the database owner.
     */
    private function writeWarehouse(string $bytes): void
    {
        $this->owner()->prepare('UPDATE public."Warehouse" SET "Items" = decode(?, \'hex\')')->execute([bin2hex($bytes)]);
    }

    /**
     * Reads the open vault.
     */
    private function warehouse(): string
    {
        return (string) hex2bin((string) $this->owner()
            ->query('SELECT encode("Items", \'hex\') FROM public."Warehouse"')->fetchColumn());
    }
}
