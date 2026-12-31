<?php

namespace Tests\IntegrationInterwebS6;

use App\Auth\GameAccount;
use App\CharacterServices\Actions\ExecuteCharacterService;
use App\CharacterServices\CharacterServiceBlockReason;
use App\CharacterServices\Exceptions\CharacterServiceRejected;
use App\Game\Contracts\CharacterServiceRepository;
use App\Game\Contracts\CharacterVipRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Models\CharacterServiceOperation;
use App\Models\EconomySetting;
use App\Models\WalletTransaction;
use App\Vip\Exceptions\VipPurchaseRejected;
use Closure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Proves the services the server's role may not perform are refused before any Credits move, even when enabled.
 */
final class HiddenServicesTest extends TestCase
{
    private const string KEY = '0fb2d6ab-3f0b-4b0f-9d0a-2a1f0f1c9a55';

    /**
     * Seeds one paying account whose stored settings still enable every paid service.
     */
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('game.writes_enabled', true);
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $this->cleanGameTables();
        Artisan::call('migrate', ['--force' => true]);
        $this->cleanApplicationTables();
        EconomySetting::factory()->create([
            'character_rename_enabled' => true,
            'character_class_change_enabled' => true,
            'character_level_up_points_purchase_enabled' => true,
            'character_level_up_points_package_size' => 100,
            'character_level_up_points_price_credits' => 30,
        ]);
        $this->seedAccount('Owner01', 'x');
        $this->seedRow('Character', ['AccountID' => 'Owner01', 'Name' => 'Hero', 'Class' => 17, 'cLevel' => 400]);
        $this->app->make(NativeCreditsRepository::class)->apply('Owner01', 1_000);
    }

    /**
     * Leaves no website rows for the other tests.
     */
    protected function tearDown(): void
    {
        $this->cleanApplicationTables();
        parent::tearDown();
    }

    /**
     * Confirms rename and class change stop at the service and at the repository, without a charge.
     */
    public function test_rename_and_class_change_are_refused_without_a_charge(): void
    {
        $service = $this->app->make(ExecuteCharacterService::class);
        $repository = $this->app->make(CharacterServiceRepository::class);

        $this->assertServiceDisabled(fn () => $service->rename('Owner01', 'Hero', 'Other', self::KEY));
        $this->assertServiceDisabled(fn () => $service->changeClass('Owner01', 'Hero', 'elf', self::KEY));
        $this->assertServiceDisabled(fn () => $repository->rename('Owner01', 'Hero', 'Other'));
        $this->assertServiceDisabled(fn () => $repository->changeClass('Owner01', 'Hero', 32));

        $this->assertSame(1_000, $this->app->make(NativeCreditsRepository::class)->balance('Owner01'));
        $this->assertSame(0, CharacterServiceOperation::query()->count());
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    /**
     * Confirms VIP cannot be bought by request, nor written by the repository.
     */
    public function test_vip_purchase_is_refused(): void
    {
        $account = new GameAccount(1, 'Owner01', 'Owner', 'owner@example.test', false, false, 'x');

        $this->actingAs($account)->post('/account/vip-purchases', [
            'character_name' => 'Hero',
            'vip_plan_id' => 1,
            'idempotency_key' => self::KEY,
        ])->assertNotFound();

        $this->expectException(VipPurchaseRejected::class);
        $this->app->make(CharacterVipRepository::class)->synchronize('Owner01', 'Hero', now()->addDay());
    }

    /**
     * Confirms bought points are charged once from the Credits shared with the game.
     */
    public function test_bought_points_are_charged_once_from_the_shared_credits(): void
    {
        $service = $this->app->make(ExecuteCharacterService::class);

        $service->purchaseLevelUpPoints('Owner01', 'Hero', 5, self::KEY);
        $service->purchaseLevelUpPoints('Owner01', 'Hero', 5, self::KEY);

        $points = $this->owner()->query('select "LevelUpPoint" from public."Character"')->fetchColumn();
        $credits = $this->owner()->query('select credits from public."MEMB_CREDITS"')->fetchColumn();

        $this->assertSame(500, (int) $points);
        $this->assertSame(850, (int) $credits);
    }

    /**
     * Expects one call to stop because the service does not exist on this server.
     */
    private function assertServiceDisabled(Closure $call): void
    {
        try {
            $call();
            $this->fail('The service must be refused.');
        } catch (CharacterServiceRejected $exception) {
            $this->assertSame(CharacterServiceBlockReason::ServiceDisabled, $exception->reason);
        }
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
