<?php

namespace Tests\IntegrationInterweb;

use App\Auth\GameAccount;
use App\Game\Versions\Version97d99i\ItemCodec97d99i;
use App\Models\AccountReward;
use App\Models\ItemGrantOperation;
use App\Models\MarketListing;
use App\Models\WebStorageItem;
use App\WebStorage\WebStorageItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Proves item bytes that are not valid UTF-8 reach the website's PostgreSQL bytea columns unchanged.
 *
 * PostgreSQL refuses such bytes when they travel as a text parameter, which made storing an item fail.
 */
final class BinaryItemColumnsTest extends TestCase
{
    private const string INVALID_UTF8_ITEM = "\xF6\x05\x69\x00\xFF\x80\x01\x02\x03\x04";

    private const int WAREHOUSE_BYTES = 1200;

    /**
     * Brings the website's tables up to date and empties the game tables.
     */
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--force' => true]);
        $this->cleanGameTables();

        foreach ([WebStorageItem::class, MarketListing::class, AccountReward::class, ItemGrantOperation::class] as $modelClass) {
            $modelClass::query()->delete();
        }
    }

    /**
     * Confirms every model with item bytes stores and reads back all ten bytes, also after an update.
     *
     * @param  class-string<Model>  $modelClass
     */
    #[DataProvider('modelsWithItemBytes')]
    public function test_item_bytes_round_trip(string $modelClass): void
    {
        $this->assertFalse(mb_check_encoding(self::INVALID_UTF8_ITEM, 'UTF-8'));

        $model = $modelClass::factory()->create(['item_binary' => self::INVALID_UTF8_ITEM]);

        $this->assertSame(self::INVALID_UTF8_ITEM, $model->item_binary);
        $this->assertSame(self::INVALID_UTF8_ITEM, $model->fresh()->item_binary);
        $this->assertSame(bin2hex(self::INVALID_UTF8_ITEM), $this->storedHex($model));

        $changedItem = strrev(self::INVALID_UTF8_ITEM);
        $model->update(['item_binary' => $changedItem]);

        $this->assertSame($changedItem, $model->fresh()->item_binary);
    }

    /**
     * Lists every model whose item bytes go through the binary cast.
     *
     * @return array<string, array{class-string<Model>}>
     */
    public static function modelsWithItemBytes(): array
    {
        return [
            'web storage item' => [WebStorageItem::class],
            'market listing' => [MarketListing::class],
            'account reward' => [AccountReward::class],
            'item grant operation' => [ItemGrantOperation::class],
        ];
    }

    /**
     * Confirms a warehouse item whose bytes are not valid UTF-8 can be stored on the website and withdrawn again.
     */
    public function test_warehouse_item_is_stored_and_withdrawn(): void
    {
        config()->set('game.writes_enabled', true);
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $item = $this->app->make(ItemCodec97d99i::class)->create(
            group: 0, index: 1, level: 0, durability: 20, optionLevel: 0, hasSkill: false, hasLuck: false,
            excellentMask: 0, ancientOption: 0, serial: 0x76FF8005,
        );
        $this->assertFalse(mb_check_encoding($item, 'UTF-8'));
        $this->seedAccount('Keeper01', 'x');
        $this->owner()->prepare(
            'INSERT INTO public."Character" ("AccountID", "Name", "Inventory", "DbVersion") VALUES (?, ?, decode(?, \'hex\'), 1)',
        )->execute(['Keeper01', 'Keeper', bin2hex(str_repeat("\xFF", 760))]);
        $this->owner()->prepare(
            'INSERT INTO public.warehouse ("AccountID", "Items", "DbVersion", "MultiVault") VALUES (?, decode(?, \'hex\'), 1, 1)',
        )->execute(['Keeper01', bin2hex(substr_replace(str_repeat("\xFF", self::WAREHOUSE_BYTES), $item, 0, 10))]);
        $account = new GameAccount(
            guid: 1,
            username: 'Keeper01',
            displayName: 'Keeper01',
            email: null,
            blocked: false,
            vip: false,
            password: 'x',
        );

        $this->actingAs($account, 'web')
            ->post(route('account.web-storage.store'), [
                'character_name' => 'Keeper',
                'vault' => 1,
                'slot' => 0,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $storedItem = WebStorageItem::query()->sole();

        $this->assertSame(WebStorageItemStatus::Available, $storedItem->status);
        $this->assertSame($item, $storedItem->item_binary);
        $this->assertSame(str_repeat("\xFF", self::WAREHOUSE_BYTES), $this->warehouseBytes());

        $this->actingAs($account, 'web')
            ->delete(route('account.web-storage.destroy', $storedItem))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(WebStorageItemStatus::Withdrawn, $storedItem->fresh()->status);
        $this->assertSame($item, substr($this->warehouseBytes(), 0, 10));
    }

    /**
     * Reads the stored column as hexadecimal text, independent of the cast.
     */
    private function storedHex(Model $model): string
    {
        return (string) $model->getConnection()
            ->table($model->getTable())
            ->where($model->getKeyName(), $model->getKey())
            ->selectRaw("encode(item_binary, 'hex') as item_hex")
            ->value('item_hex');
    }

    /**
     * Reads the warehouse blob of the test account as raw bytes.
     */
    private function warehouseBytes(): string
    {
        $statement = $this->owner()->prepare('SELECT encode("Items", \'hex\') FROM public.warehouse WHERE "AccountID" = ?');
        $statement->execute(['Keeper01']);

        return (string) hex2bin((string) $statement->fetchColumn());
    }
}
