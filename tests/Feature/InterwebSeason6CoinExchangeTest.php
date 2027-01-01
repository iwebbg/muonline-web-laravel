<?php

namespace Tests\Feature;

use App\Auth\GameAccount;
use App\Game\Contracts\AccountReadRepository;
use App\Game\Contracts\GameCurrencyBalanceRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Data\GameCurrencyBalances;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Models\Administrator;
use App\Models\GameCurrencyExchangeRate;
use App\Modules\ModuleManager;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Verifies what players and administrators see of the coin exchange on the Interweb Season 6 server.
 *
 * The exchange itself needs the server's database function and is proven in tests/IntegrationInterwebS6.
 */
final class InterwebSeason6CoinExchangeTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Selects the Season 6 profile with fixed balances instead of a game database.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->setLocale('en');
        config()->set('game.profile.key', 'interweb_season_6');
        $this->app->forgetInstance(GameVersionProfile::class);
        $this->app->forgetInstance(ModuleManager::class);
        (new AppServiceProvider($this->app))->register();
        $this->mock(GameCurrencyBalanceRepository::class, function (MockInterface $balances): void {
            $balances->shouldReceive('forAccount')->andReturn(new GameCurrencyBalances(1234, 20, 30, 0, null));
        });
        $this->mock(AccountReadRepository::class, function (MockInterface $characters): void {
            $characters->shouldReceive('charactersFor')->andReturn([]);
        });
        $this->mock(NativeCreditsRepository::class, function (MockInterface $credits): void {
            $credits->shouldReceive('balance')->andReturn(5000);
        });
    }

    /**
     * Confirms new installations sell nothing until an administrator sets and opens a rate.
     */
    public function test_all_three_coins_start_closed(): void
    {
        $rates = GameCurrencyExchangeRate::query()->where('game_profile_key', 'interweb_season_6')->orderBy('id')->get();

        $this->assertSame(
            ['wcoin_c', 'wcoin_p', 'goblin_points'],
            $rates->map(fn (GameCurrencyExchangeRate $rate): string => $rate->currency->value)->all(),
        );
        $this->assertSame([false, false, false], $rates->pluck('enabled')->all());

        $this->actingAs($this->account())
            ->get(route('account.native-services.index'))
            ->assertOk()
            ->assertSee('No exchange is open right now.');
    }

    /**
     * Confirms an open coin is offered with the in-game notice and without any VIP text, in both languages.
     */
    public function test_player_sees_the_open_coin_and_may_stay_in_the_game(): void
    {
        $this->openRate('wcoin_c');
        $this->actingAs($this->account());

        $this->get(route('account.native-services.index'))
            ->assertOk()
            ->assertSee('1,234')
            ->assertSee('value="wcoin_c"', false)
            ->assertDontSee('value="wcoin_p"', false)
            ->assertSee('You can exchange while you are in the game.')
            ->assertDontSee('Log out of the game before exchanging')
            ->assertDontSee('VIP');

        $this->withSession(['locale' => 'bg'])
            ->get(route('account.native-services.index'))
            ->assertOk()
            ->assertSee('Можеш да обменяш и докато си в играта.');
    }

    /**
     * Confirms the administrator can edit the rates of this server.
     */
    public function test_administrator_sees_the_rates(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->get(route('admin.game-currency-rates.index'))
            ->assertOk()
            ->assertSee('WCoin(C)')
            ->assertSee('WCoin(P)')
            ->assertSee('Goblin Points')
            ->assertDontSee('Ruud');
    }

    /**
     * Opens one coin at its first ratio.
     */
    private function openRate(string $currency): void
    {
        GameCurrencyExchangeRate::query()
            ->where('game_profile_key', 'interweb_season_6')
            ->where('currency', $currency)
            ->update(['enabled' => true]);
    }

    /**
     * Returns a signed-in player.
     */
    private function account(): GameAccount
    {
        return new GameAccount(1, 'owner', 'Owner', null, false, false, '');
    }
}
