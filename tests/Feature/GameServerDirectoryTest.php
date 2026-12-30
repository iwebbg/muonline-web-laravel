<?php

namespace Tests\Feature;

use App\Models\GameServer;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Verifies database-managed server metadata and the public destination selector.
 */
final class GameServerDirectoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms current metadata overrides environment defaults on the home page.
     */
    public function test_home_uses_current_database_server_and_lists_external_destination(): void
    {
        Cache::flush();
        Http::fake([
            'https://hard.dreammu.example/server/status' => Http::response([
                'online' => true,
                'online_users' => 184,
                'generated_at' => now()->toAtomString(),
            ]),
        ]);
        GameServer::factory()->current()->create([
            'name' => 'DreamMu 97d+99i Easy',
            'version' => '97d Easy',
            'experience' => '5000x',
            'drop' => '55%',
            'capacity' => 750,
        ]);
        GameServer::factory()->create([
            'name' => 'DreamMu 1.0M Hard',
            'version' => '1.0M',
            'experience' => '100x',
            'drop' => '35%',
            'website_url' => 'https://hard.dreammu.example',
        ]);

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('DreamMu 97d+99i Easy')
            ->assertSee('97d Easy')
            ->assertSee('5000x')
            ->assertSee('55%')
            ->assertSee('DreamMu 1.0M Hard')
            ->assertSee('https://hard.dreammu.example', false)
            ->assertSee('184');
    }

    /**
     * Confirms hidden destinations never appear in the player selector.
     */
    public function test_home_hides_disabled_server_destinations(): void
    {
        Http::fake();
        GameServer::factory()->current()->create();
        GameServer::factory()->create([
            'name' => 'Hidden development server',
            'is_visible' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Hidden development server');
    }

    /**
     * Confirms visibility flags suppress remote status fields in the selector.
     */
    public function test_home_honors_status_and_user_visibility_flags(): void
    {
        Cache::flush();
        Http::fake([
            'https://private.dreammu.example/server/status' => Http::response([
                'online' => true,
                'online_users' => 321,
                'generated_at' => now()->toAtomString(),
            ]),
        ]);
        GameServer::factory()->current()->create();
        GameServer::factory()->create([
            'name' => 'Private counters server',
            'website_url' => 'https://private.dreammu.example',
            'show_online_status' => false,
            'show_online_users' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Private counters server')
            ->assertDontSee('321');

        Http::assertNothingSent();
    }

    /**
     * Confirms every theme lists both servers with their counts without any interaction.
     */
    #[TestWith(['muonline'])]
    #[TestWith(['aether'])]
    #[TestWith(['devias'])]
    public function test_home_lists_every_server_without_a_dropdown(string $themeSlug): void
    {
        Cache::flush();
        Http::fake([
            'https://x60.dreammu.example/server/status' => Http::response([
                'online' => true,
                'online_users' => 1234,
                'generated_at' => now()->toAtomString(),
            ]),
        ]);
        WebsiteSetting::query()->create(['theme_slug' => $themeSlug]);
        GameServer::factory()->current()->create([
            'name' => 'MU97d Europe x300',
            'version' => '97d + 99i',
            'experience' => '300x',
            'drop' => '40%',
        ]);
        GameServer::factory()->create([
            'name' => 'MU97d Europe x60',
            'version' => '97d + 99i',
            'experience' => '60x',
            'drop' => '60%',
            'website_url' => 'https://x60.dreammu.example',
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('All servers (2)', $content);
        $this->assertSame(2, substr_count($content, 'data-server-tab="'));
        $this->assertMatchesRegularExpression('/data-server-tab="0".*?aria-selected="true".*?MU97d Europe x300/s', $content);
        $this->assertMatchesRegularExpression('/data-server-tab="1".*?aria-selected="false".*?MU97d Europe x60/s', $content);
        $this->assertStringContainsString('href="https://x60.dreammu.example"', $content);
        $this->assertStringContainsString('Visit the MU97d Europe x60 website', $content);
        $this->assertStringContainsString('MU97d Europe x60', $content);
        $this->assertStringContainsString('97d + 99i · 60x · 60%', $content);
        $this->assertStringContainsString('1,234', $content);
        $this->assertStringContainsString('role="tabpanel"', $content);
        $this->assertStringNotContainsString('server-directory-menu', $content);
        $this->assertStringNotContainsString('aria-expanded', $this->serverCard($content));
    }

    /**
     * Confirms the Noria gate keeps one card and slides between servers, each with its count and website.
     */
    public function test_noria_slides_between_servers_in_one_card(): void
    {
        Cache::flush();
        Http::fake([
            'https://x60.dreammu.example/server/status' => Http::response([
                'online' => true,
                'online_users' => 1234,
                'generated_at' => now()->toAtomString(),
            ]),
        ]);
        WebsiteSetting::query()->create(['theme_slug' => 'noria']);
        GameServer::factory()->current()->create([
            'name' => 'MU97d Europe x300',
            'version' => '97d + 99i',
            'experience' => '300x',
            'drop' => '40%',
            'capacity' => 500,
        ]);
        GameServer::factory()->create([
            'name' => 'MU97d Europe x60',
            'version' => '97d + 99i',
            'experience' => '60x',
            'drop' => '60%',
            'capacity' => 1500,
            'website_url' => 'https://x60.dreammu.example',
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('aria-roledescription="carousel"', $content);
        $this->assertStringContainsString('aria-label="All servers (2)"', $content);
        $this->assertSame(2, substr_count($content, 'aria-roledescription="slide"'));
        $this->assertMatchesRegularExpression('/aria-label="MU97d Europe x300"\s+x-show="isSelected\(0\)".*?This server/s', $content);
        $this->assertMatchesRegularExpression('/aria-label="MU97d Europe x60"\s+x-cloak\s+x-show="isSelected\(1\)"/s', $content);
        $this->assertStringContainsString('<strong class="text-gold">1,234</strong> of 1500 characters online', $content);
        $this->assertStringContainsString('href="https://x60.dreammu.example" rel="external" class="noria-server-visit"', $content);
        $this->assertStringContainsString('aria-label="Next server"', $content);
        $this->assertStringContainsString('aria-label="Previous server"', $content);
        $this->assertStringNotContainsString('server-directory-menu', $content);
    }

    /**
     * Confirms the Bulgarian home page names the server list.
     */
    public function test_home_server_list_is_labelled_in_bulgarian(): void
    {
        Http::fake();
        GameServer::factory()->current()->create();
        GameServer::factory()->create(['name' => 'Second realm']);

        $this->withSession(['locale' => 'bg'])
            ->get('/')
            ->assertOk()
            ->assertSee('Всички сървъри (2)');
    }

    /**
     * Confirms a single server keeps the simple status card with no list or toggle.
     */
    #[TestWith(['muonline'])]
    #[TestWith(['aether'])]
    #[TestWith(['devias'])]
    #[TestWith(['noria'])]
    public function test_home_with_one_server_shows_no_server_list(string $themeSlug): void
    {
        Http::fake();
        WebsiteSetting::query()->create(['theme_slug' => $themeSlug]);
        GameServer::factory()->current()->create(['name' => 'MU97d Europe x300']);

        $content = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('MU97d Europe x300', $content);
        $this->assertStringNotContainsString('All servers', $content);
        $this->assertStringNotContainsString('data-server-tab=', $content);
        $this->assertStringNotContainsString('id="server-status-panel"', $content);
        $this->assertStringNotContainsString('aria-roledescription="carousel"', $content);
        $this->assertStringNotContainsString('server-directory-menu', $content);
    }

    /**
     * Returns the HTML of the home page server status card.
     */
    private function serverCard(string $content): string
    {
        $cardStart = strpos($content, 'serverStatusBoard(');
        $this->assertNotFalse($cardStart);

        return substr($content, $cardStart, 12000);
    }
}
