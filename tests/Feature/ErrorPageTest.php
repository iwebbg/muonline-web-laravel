<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\WebsiteSetting;
use App\Website\WebsiteSettingsManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies that browser failures retain the product visual language and locale.
 */
final class ErrorPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms an unknown English route renders the custom 404 experience.
     */
    public function test_unknown_route_returns_custom_404_page(): void
    {
        $response = $this->get('/this-realm-path-does-not-exist');

        $response
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('This path has vanished from the realm.')
            ->assertSee('Return home')
            ->assertSee('MUONLINE')
            ->assertDontSee('404 | Not Found');
    }

    /**
     * Confirms error pages render the active managed website identity.
     */
    public function test_unknown_route_uses_managed_header_title_logo_and_footer_identity(): void
    {
        WebsiteSetting::query()->create([
            'brand_title' => 'ERRORMU',
            'brand_subtitle' => 'Season 3',
            'logo_path' => 'website-branding/error-logo.png',
            'page_title_suffix' => 'ErrorMU Realm',
            'copyright_holder' => 'Realm Company Ltd.',
            'revision' => 1,
        ]);

        $response = $this->get('/missing-managed-identity-page');

        $response
            ->assertNotFound()
            ->assertSee('<title>Page not found - ErrorMU Realm</title>', false)
            ->assertSee('/storage/website-branding/error-logo.png', false)
            ->assertSee('ERRORMU')
            ->assertSee('Season 3')
            ->assertSee('&copy; '.now()->year.' Realm Company Ltd.', false)
            ->assertDontSee('MUONLINE');
    }

    /**
     * Confirms the custom 404 page follows the visitor's Bulgarian locale.
     */
    public function test_unknown_route_returns_localized_bulgarian_404_page(): void
    {
        $response = $this
            ->withSession(['locale' => 'bg'])
            ->get('/липсваща-страница');

        $response
            ->assertNotFound()
            ->assertSee('lang="bg"', false)
            ->assertSee('Този път е изчезнал от света.')
            ->assertSee('Към началото');
    }

    /**
     * Confirms authorization failures use the same custom status layout.
     */
    public function test_forbidden_admin_request_returns_custom_403_page(): void
    {
        $gameMaster = Administrator::factory()->gameMaster()->create();

        $response = $this
            ->actingAs($gameMaster, 'admin')
            ->get(route('admin.dashboard'));

        $response
            ->assertForbidden()
            ->assertSee('This area is beyond your permissions.')
            ->assertSee('Return home');
    }

    /**
     * Confirms an error page wears the frame of the selected public theme and its colour variant.
     */
    #[DataProvider('themeFrames')]
    public function test_error_page_uses_the_selected_theme(string $themeSlug, string $bodyClass, string $headerClass): void
    {
        WebsiteSetting::query()->create(['theme_slug' => $themeSlug, 'brand_title' => 'ERRORMU']);

        $this->get('/this-realm-path-does-not-exist')
            ->assertNotFound()
            ->assertSee($bodyClass.' min-h-screen', false)
            ->assertSee('<header class="'.$headerClass, false)
            ->assertSee('This path has vanished from the realm.')
            ->assertSee('ERRORMU')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    /**
     * Returns every bundled theme that has its own look.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function themeFrames(): array
    {
        return [
            'aether' => ['aether', 'theme-aether', 'aether-header'],
            'devias' => ['devias', 'theme-devias', 'devias-topbar'],
            'noria' => ['noria', 'theme-noria', 'noria-header'],
        ];
    }

    /**
     * Confirms a Noria colour variant also adds the class that changes the colours.
     */
    public function test_error_page_uses_the_colours_of_a_theme_variant(): void
    {
        WebsiteSetting::query()->create(['theme_slug' => 'noria-blue']);

        $this->get('/this-realm-path-does-not-exist')
            ->assertNotFound()
            ->assertSee('theme-noria min-h-screen bg-void text-mist antialiased theme-noria-blue', false);
    }

    /**
     * Confirms a failure before the theme middleware, such as maintenance, is themed too.
     */
    public function test_error_before_the_theme_middleware_uses_the_selected_theme(): void
    {
        WebsiteSetting::query()->create(['theme_slug' => 'aether']);
        $this->app->maintenanceMode()->activate([]);

        try {
            $response = $this->get('/');
        } finally {
            $this->app->maintenanceMode()->deactivate();
        }

        $response->assertServiceUnavailable()->assertSee('theme-aether', false);
    }

    /**
     * Confirms administration keeps the core error page whatever the public theme is.
     */
    public function test_administration_error_page_ignores_the_public_theme(): void
    {
        WebsiteSetting::query()->create(['theme_slug' => 'aether']);
        $gameMaster = Administrator::factory()->gameMaster()->create();

        $this->actingAs($gameMaster, 'admin')
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('This area is beyond your permissions.')
            ->assertDontSee('theme-aether', false);
    }

    /**
     * Confirms an error page still appears, in the core look, when the website database is unavailable.
     */
    public function test_error_page_survives_an_unavailable_database(): void
    {
        WebsiteSetting::query()->create(['theme_slug' => 'aether']);
        $defaultConnection = config('database.default');
        $this->app->forgetInstance(WebsiteSettingsManager::class);
        config()->set('database.default', 'unavailable');

        try {
            $html = $this->get('/this-realm-path-does-not-exist')->getContent();
        } finally {
            config()->set('database.default', $defaultConnection);
        }

        $this->assertStringContainsString('MUONLINE', $html);
        $this->assertStringContainsString('id="error-title"', $html);
        $this->assertStringNotContainsString('theme-aether', $html);
    }
}
