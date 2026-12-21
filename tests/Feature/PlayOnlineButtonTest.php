<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\WebsiteSetting;
use App\Models\WebsiteSettingRevision;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Verifies the button that opens the browser game and the address that enables it.
 */
final class PlayOnlineButtonTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const WEB_CLIENT_URL = 'https://play.example.com/';

    /**
     * Confirms no button exists anywhere while the address is empty.
     */
    #[TestWith(['muonline'])]
    #[TestWith(['aether'])]
    #[TestWith(['devias'])]
    #[TestWith(['noria'])]
    public function test_button_is_absent_without_an_address(string $themeSlug): void
    {
        WebsiteSetting::query()->create(['theme_slug' => $themeSlug]);

        foreach (['/', '/news'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('button-play', false)
                ->assertDontSee('Play on web');
        }
    }

    /**
     * Confirms the top menu, the mobile menu and the hero offer the game in both languages.
     */
    #[TestWith(['muonline', 'en', 'Play on web'])]
    #[TestWith(['muonline', 'bg', 'Играй в браузъра'])]
    #[TestWith(['aether', 'en', 'Play on web'])]
    #[TestWith(['aether', 'bg', 'Играй в браузъра'])]
    #[TestWith(['devias', 'en', 'Play on web'])]
    #[TestWith(['devias', 'bg', 'Играй в браузъра'])]
    #[TestWith(['noria', 'en', 'Play on web'])]
    #[TestWith(['noria', 'bg', 'Играй в браузъра'])]
    public function test_button_opens_the_configured_address(
        string $themeSlug,
        string $locale,
        string $expectedLabel,
    ): void {
        WebsiteSetting::query()->create([
            'theme_slug' => $themeSlug,
            'web_client_url' => self::WEB_CLIENT_URL,
        ]);
        $this->withSession(['locale' => $locale]);

        $homePage = (string) $this->get('/')->assertOk()->assertSee($expectedLabel)->getContent();
        $header = (string) strstr($homePage, '</header>', true);
        $mobileNavigationStart = (int) strrpos($header, '<nav');
        $topMenu = substr($header, 0, $mobileNavigationStart);
        $mobileNavigation = substr($header, $mobileNavigationStart);
        $hero = (string) strstr((string) strstr($homePage, '<h1'), '</section>', true);
        $link = 'href="'.self::WEB_CLIENT_URL.'"';

        $this->assertStringContainsString($link, $topMenu);
        $this->assertStringContainsString($link, $mobileNavigation);
        $this->assertStringContainsString($link, $hero);
        $this->get('/news')->assertOk()->assertSee($link, false);
    }

    /**
     * Confirms an administrator publishes, keeps and clears the address with revision history.
     */
    public function test_administrator_can_manage_the_address(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->get(route('admin.website-settings.edit'))
            ->assertOk()
            ->assertSee('name="web_client_url"', false);

        $this->updateSettings(0, ['web_client_url' => self::WEB_CLIENT_URL])->assertSessionHasNoErrors();
        $this->assertSame(self::WEB_CLIENT_URL, WebsiteSetting::query()->sole()->web_client_url);
        $revision = WebsiteSettingRevision::query()->sole();
        $this->assertNull($revision->before_snapshot['web_client_url']);
        $this->assertSame(self::WEB_CLIENT_URL, $revision->after_snapshot['web_client_url']);

        $this->updateSettings(1, [])->assertSessionHasNoErrors();
        $this->assertSame(self::WEB_CLIENT_URL, WebsiteSetting::query()->sole()->web_client_url);

        $this->updateSettings(2, ['web_client_url' => ''])->assertSessionHasNoErrors();
        $this->assertNull(WebsiteSetting::query()->sole()->web_client_url);
    }

    /**
     * Confirms only secure web addresses are accepted.
     */
    #[TestWith(['http://play.example.com'])]
    #[TestWith(['javascript:alert(1)'])]
    #[TestWith(['play.example.com'])]
    public function test_insecure_address_is_rejected(string $address): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->updateSettings(0, ['web_client_url' => $address])->assertSessionHasErrors('web_client_url');

        $this->assertSame(0, WebsiteSetting::query()->count());
    }

    /**
     * Submits the website settings form with the given values.
     *
     * @param  array<string, string>  $values
     */
    private function updateSettings(int $revision, array $values): TestResponse
    {
        return $this->put(route('admin.website-settings.update'), [
            'revision' => $revision,
            'theme_slug' => 'muonline',
            ...$values,
        ])->assertRedirect();
    }
}
