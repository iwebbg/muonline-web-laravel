<?php

namespace Tests\Feature;

use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies that public layouts describe visitor analytics only when it is configured.
 */
final class VisitorAnalyticsTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms a site without the environment values has no trace of analytics.
     */
    #[DataProvider('themes')]
    public function test_nothing_is_added_without_configuration(string $theme): void
    {
        WebsiteSetting::query()->create(['theme_slug' => $theme]);
        config()->set('services.visitor_analytics', ['script_url' => null, 'website_key' => null]);

        $this->get('/news')
            ->assertOk()
            ->assertDontSee('visitor-analytics', false)
            ->assertDontSee('acceptAnalytics', false)
            ->assertDontSee('openCookieNotice', false)
            ->assertSee('acknowledgeCookieNotice', false);
    }

    /**
     * Confirms a configured site asks for consent and never prints the script tag itself.
     */
    #[DataProvider('themes')]
    public function test_configured_analytics_asks_for_consent(string $theme): void
    {
        WebsiteSetting::query()->create(['theme_slug' => $theme]);
        $this->configureAnalytics();

        $this->get('/news')
            ->assertOk()
            ->assertSee('content="https://stats.example.com/script.js"', false)
            ->assertSee('data-website="example.com"', false)
            ->assertSee('data-measured="true"', false)
            ->assertSee('acceptAnalytics', false)
            ->assertSee('declineAnalytics', false)
            ->assertSee('openCookieNotice', false)
            ->assertDontSee('acknowledgeCookieNotice', false)
            ->assertDontSee('src="https://stats.example.com', false);
    }

    /**
     * Confirms the password reset page, whose address holds the token, is not measured.
     */
    public function test_password_reset_page_is_not_measured(): void
    {
        $this->configureAnalytics();

        $this->get(route('password.reset', ['account' => 'player1', 'token' => str_repeat('a', 64)]))
            ->assertOk()
            ->assertSee('data-measured="false"', false);
    }

    /**
     * Provides every installed public theme.
     *
     * @return array<string, array{string}>
     */
    public static function themes(): array
    {
        return [
            'muonline' => ['muonline'],
            'aether' => ['aether'],
            'noria' => ['noria'],
            'devias' => ['devias'],
        ];
    }

    /**
     * Sets a complete analytics configuration for the current test.
     */
    private function configureAnalytics(): void
    {
        config()->set('services.visitor_analytics', [
            'script_url' => 'https://stats.example.com/script.js',
            'website_key' => 'example.com',
        ]);
    }
}
