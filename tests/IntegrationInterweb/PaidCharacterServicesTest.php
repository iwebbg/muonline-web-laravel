<?php

namespace Tests\IntegrationInterweb;

use App\CharacterServices\Actions\ExecuteCharacterService;
use App\CharacterServices\CharacterServiceBlockReason;
use App\CharacterServices\Exceptions\CharacterServiceRejected;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Operations\CharacterOperationStatus;
use App\Models\CharacterServiceOperation;
use App\Models\EconomySetting;
use App\Models\WalletTransaction;
use Closure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/**
 * Proves paid name and class changes against the server's own triggers, indexes and website rights.
 */
final class PaidCharacterServicesTest extends TestCase
{
    private const KEY = '0fb2d6ab-3f0b-4b0f-9d0a-2a1f0f1c9a55';

    private const INVENTORY_BYTES = 760;

    private const ITEM = "\x00\x00\x14\x00\x00\x00\x01\x00\xFF\xFF";

    /**
     * Gives the role exactly the rights of the server's docker/web/grants.sql and seeds one Blade Knight.
     */
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('game.writes_enabled', true);
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $this->owner()->exec('GRANT UPDATE ON public."AccountCharacter", public."Guild", public."GuildMember" TO mu_web_game');
        $this->owner()->exec('REVOKE UPDATE ("ServerName") ON public."MEMB_STAT" FROM mu_web_game');
        $this->cleanGameTables();
        Artisan::call('migrate', ['--force' => true]);
        $this->cleanApplicationTables();
        EconomySetting::factory()->create([
            'character_rename_enabled' => true,
            'character_rename_price_credits' => 250,
            'character_class_change_enabled' => true,
            'character_class_change_price_credits' => 400,
        ]);
        $this->seedAccount('Owner01', 'x');
        $this->app->make(NativeCreditsRepository::class)->apply('Owner01', 400);
        $this->insertCharacter('Owner01', 'OldHero');
    }

    /**
     * Restores the rights the website's own installer grants, which other tests assert.
     */
    protected function tearDown(): void
    {
        $this->owner()->exec('REVOKE UPDATE ON public."AccountCharacter", public."Guild", public."GuildMember" FROM mu_web_game');
        $this->owner()->exec('GRANT UPDATE ("ServerName") ON public."MEMB_STAT" TO mu_web_game');
        $this->cleanApplicationTables();
        parent::tearDown();
    }

    /**
     * Confirms a rename moves the website's references, and the triggers move the rest.
     */
    public function test_rename_carries_every_reference_and_charges_once(): void
    {
        $owner = $this->owner();
        $owner->exec('INSERT INTO public."AccountCharacter" ("Id", "GameID1", "GameIDC") VALUES (\'Owner01\', \'OldHero\', \'OldHero\')');
        $owner->exec('INSERT INTO public."OptionData" ("Name") VALUES (\'OldHero\')');
        $owner->exec('INSERT INTO mu_runtime.fruit_points VALUES (\'OldHero\', 3, 0, 5)');

        $this->service()->rename('Owner01', 'OldHero', 'NewHero', self::KEY);
        $this->service()->rename('Owner01', 'OldHero', 'NewHero', self::KEY);

        $this->assertSame('NewHero', $this->ownerValue('select "Name" from public."Character"'));
        $this->assertSame('NewHero', $this->ownerValue('select "GameID1" from public."AccountCharacter"'));
        $this->assertSame('NewHero', $this->ownerValue('select "Name" from public."OptionData"'));
        $this->assertSame('NewHero', $this->ownerValue('select character_name from mu_runtime.fruit_points'));
        $this->assertSame(150, $this->balance());
        $this->assertSame([-250], $this->ledgerAmounts());
    }

    /**
     * Confirms a name differing only in letter case is found taken before the write, and the Credits return once.
     */
    public function test_name_taken_in_another_letter_case_is_refused_and_refunded(): void
    {
        $this->seedAccount('Other01', 'x');
        $this->insertCharacter('Other01', 'NEWHERO');
        $characterWasUpdated = false;
        $this->beforeCharacterUpdate('Name', function () use (&$characterWasUpdated): void {
            $characterWasUpdated = true;
        });

        $this->assertRejected(
            CharacterServiceBlockReason::NameTaken,
            fn () => $this->service()->rename('Owner01', 'OldHero', 'NewHero', self::KEY),
        );

        $this->assertFalse($characterWasUpdated, 'The name check must find the name before the unique index does.');
        $this->assertRefundedOnce(250);
    }

    /**
     * Confirms a name claimed by a concurrent request after the check reads as taken.
     */
    public function test_name_claimed_after_the_check_is_refused_and_refunded(): void
    {
        $this->seedAccount('Other01', 'x');
        $this->beforeCharacterUpdate('Name', fn () => $this->insertCharacter('Other01', 'NEWHERO'));

        $this->assertRejected(
            CharacterServiceBlockReason::NameTaken,
            fn () => $this->service()->rename('Owner01', 'OldHero', 'NewHero', self::KEY),
        );

        $this->assertRefundedOnce(250);
    }

    /**
     * Confirms an options row left by a deleted character reads as a taken name.
     */
    public function test_leftover_options_row_is_reported_as_a_taken_name(): void
    {
        $this->owner()->exec('INSERT INTO public."OptionData" ("Name") VALUES (\'OldHero\'), (\'NewHero\')');

        $this->assertRejected(
            CharacterServiceBlockReason::NameTaken,
            fn () => $this->service()->rename('Owner01', 'OldHero', 'NewHero', self::KEY),
        );

        $this->assertSame('OldHero', $this->ownerValue('select "Name" from public."Character"'));
        $this->assertRefundedOnce(250);
    }

    /**
     * Confirms the bytea inventory is checked before the charge.
     */
    public function test_equipped_item_is_refused_before_credits_are_charged(): void
    {
        $this->writeInventory(11);

        $this->assertRejected(
            CharacterServiceBlockReason::EquippedItems,
            fn () => $this->service()->changeClass('Owner01', 'OldHero', 'elf', self::KEY),
        );

        $this->assertSame(400, $this->balance());
        $this->assertSame([], $this->ledgerAmounts());
    }

    /**
     * Confirms an item put on after the first check is caught on the locked row and refunded.
     */
    public function test_item_equipped_after_the_charge_is_caught_in_the_transaction(): void
    {
        $classWasUpdated = false;
        $this->beforeCharacterUpdate('Class', function () use (&$classWasUpdated): void {
            $classWasUpdated = true;
        });
        WalletTransaction::created(fn () => $this->writeInventory(0));

        $this->assertRejected(
            CharacterServiceBlockReason::EquippedItems,
            fn () => $this->service()->changeClass('Owner01', 'OldHero', 'elf', self::KEY),
        );

        $this->assertFalse($classWasUpdated);
        $this->assertRefundedOnce(400);
    }

    /**
     * Confirms the trigger's own MU001 refusal reads as equipped items and returns the Credits.
     */
    public function test_trigger_refusal_is_reported_as_equipped_items_and_refunded(): void
    {
        $inventory = bin2hex($this->inventoryWith(0));
        $this->beforeCharacterUpdate('Class', fn () => $this->game()->update(
            'UPDATE "Character" SET "Inventory" = decode(?, \'hex\') WHERE "Name" = ?',
            [$inventory, 'OldHero'],
        ));

        $this->assertRejected(
            CharacterServiceBlockReason::EquippedItems,
            fn () => $this->service()->changeClass('Owner01', 'OldHero', 'elf', self::KEY),
        );

        $this->assertSame(17, (int) $this->ownerValue('select "Class" from public."Character"'));
        $this->assertRefundedOnce(400);
    }

    /**
     * Confirms the class changes, the old skills go, and level, points, resets and the bag stay.
     */
    public function test_class_change_replaces_skills_and_keeps_progress(): void
    {
        $this->writeInventory(12);

        $this->service()->changeClass('Owner01', 'OldHero', 'elf', self::KEY);

        $character = $this->owner()->query(
            'select "Class", "cLevel", "LevelUpPoint", "Resets", encode("MagicList", \'hex\') as skills, '
            .'encode("Inventory", \'hex\') as inventory from public."Character"',
        )->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame([
            'Class' => 33,
            'cLevel' => 200,
            'LevelUpPoint' => 9,
            'Resets' => 3,
            'skills' => str_repeat('ff0000', 20),
            'inventory' => bin2hex($this->inventoryWith(12)),
        ], $character);
        $this->assertSame(0, $this->balance());
        $this->assertSame([-400], $this->ledgerAmounts());
    }

    /**
     * Confirms the promise made to the player: a Blade Knight returning from Magic Gladiator is a plain Dark Knight.
     */
    public function test_returning_from_magic_gladiator_loses_the_second_class(): void
    {
        $this->app->make(NativeCreditsRepository::class)->apply('Owner01', 400);

        $this->service()->changeClass('Owner01', 'OldHero', 'magic-gladiator', self::KEY);
        $this->service()->changeClass('Owner01', 'OldHero', 'knight', '5d9c6a0e-31fd-4a0b-8a56-0f6f3f4b7d21');

        $this->assertSame(16, (int) $this->ownerValue('select "Class" from public."Character"'));
    }

    /**
     * Confirms an online player is still refused when the role may not lock MEMB_STAT.
     */
    public function test_online_player_is_refused_without_the_right_to_lock_the_connection_row(): void
    {
        $this->owner()->exec('UPDATE public."MEMB_STAT" SET "ConnectStat" = 1');

        $this->assertRejected(
            CharacterServiceBlockReason::CharacterOnline,
            fn () => $this->service()->changeClass('Owner01', 'OldHero', 'elf', self::KEY),
        );

        $this->assertRefundedOnce(400);
    }

    /**
     * Confirms a double click with exactly enough Credits charges once and both requests succeed.
     */
    public function test_double_click_charges_once_and_both_requests_succeed(): void
    {
        $startAt = microtime(true) + 3.0;
        $workers = [];

        for ($request = 0; $request < 2; $request++) {
            $worker = new Process([
                PHP_BINARY,
                __DIR__.'/Support/class-change-worker.php',
                'Owner01',
                'OldHero',
                'elf',
                self::KEY,
                (string) $startAt,
            ]);
            $worker->start();
            $workers[] = $worker;
        }

        foreach ($workers as $worker) {
            $worker->wait();
            $this->assertSame(0, $worker->getExitCode(), $worker->getErrorOutput().$worker->getOutput());
        }

        $this->assertSame(0, $this->balance());
        $this->assertSame([-400], $this->ledgerAmounts());
        $this->assertSame(CharacterOperationStatus::Completed, CharacterServiceOperation::query()->sole()->status);
    }

    /**
     * Returns the paid-service action bound to the restricted runtime connections.
     */
    private function service(): ExecuteCharacterService
    {
        return $this->app->make(ExecuteCharacterService::class);
    }

    /**
     * Asserts that a purchase is refused for exactly the expected reason.
     */
    private function assertRejected(CharacterServiceBlockReason $reason, Closure $purchase): void
    {
        try {
            $purchase();
        } catch (CharacterServiceRejected $exception) {
            $this->assertSame($reason, $exception->reason);

            return;
        }

        $this->fail('The purchase must be refused.');
    }

    /**
     * Asserts one charge, one matching refund and the original balance.
     */
    private function assertRefundedOnce(int $price): void
    {
        $this->assertSame([-$price, $price], $this->ledgerAmounts());
        $this->assertSame(400, $this->balance());
        $this->assertSame(CharacterOperationStatus::Failed, CharacterServiceOperation::query()->sole()->status);
    }

    /**
     * Runs a callback once, inside the purchase transaction, just before the final name or class write.
     */
    private function beforeCharacterUpdate(string $column, Closure $callback): void
    {
        $alreadyRan = false;
        $this->game()->beforeExecuting(function (string $query) use ($column, $callback, &$alreadyRan): void {
            if ($alreadyRan || ! str_starts_with($query, 'update "Character" set "'.$column.'"')) {
                return;
            }

            $alreadyRan = true;
            $callback();
        });
    }

    /**
     * Inserts one level 200 Blade Knight with an old skill and nothing equipped.
     */
    private function insertCharacter(string $accountId, string $characterName): void
    {
        $this->owner()->prepare(
            'INSERT INTO public."Character" ("AccountID", "Name", "Class", "cLevel", "LevelUpPoint", "Strength", '
            .'"Dexterity", "Vitality", "Energy", "Money", "MapNumber", "Resets", "DbVersion", "Inventory", "MagicList") '
            ."VALUES (?, ?, 17, 200, 9, 100, 100, 120, 100, 0, 0, 3, 1, decode(?, 'hex'), decode(?, 'hex'))",
        )->execute([
            $accountId,
            $characterName,
            bin2hex(str_repeat("\xFF", self::INVENTORY_BYTES)),
            '130000'.str_repeat('ff0000', 19),
        ]);
    }

    /**
     * Puts one item in the given place of the seeded character.
     */
    private function writeInventory(int $slot): void
    {
        $this->owner()->prepare('UPDATE public."Character" SET "Inventory" = decode(?, \'hex\') WHERE "Name" = \'OldHero\'')
            ->execute([bin2hex($this->inventoryWith($slot))]);
    }

    /**
     * Returns an otherwise empty inventory holding one item in the given place.
     */
    private function inventoryWith(int $slot): string
    {
        return substr_replace(str_repeat("\xFF", self::INVENTORY_BYTES), self::ITEM, $slot * 10, 10);
    }

    /**
     * Reads one value as the database owner.
     */
    private function ownerValue(string $query): mixed
    {
        return $this->owner()->query($query)->fetchColumn();
    }

    /**
     * Returns the Credits the game itself would show.
     */
    private function balance(): int
    {
        return $this->app->make(NativeCreditsRepository::class)->balance('Owner01');
    }

    /**
     * Returns every Credits movement of the website ledger in order.
     *
     * @return list<int>
     */
    private function ledgerAmounts(): array
    {
        return WalletTransaction::query()->orderBy('id')->pluck('amount')->all();
    }

    /**
     * Removes the website rows these tests create.
     */
    private function cleanApplicationTables(): void
    {
        foreach (['character_service_operations', 'wallet_transactions', 'account_wallets', 'economy_settings'] as $table) {
            DB::table($table)->delete();
        }
    }
}
