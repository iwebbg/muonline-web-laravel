<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\WebsiteSetting;
use App\Models\WebsiteSettingRevision;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Verifies the hosting company banner on the home page and its administrator switch.
 */
final class HostingBannerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms a fresh website shows the banner although nobody saved settings yet.
     */
    public function test_banner_is_shown_by_default(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('This server is hosted by')
            ->assertSee('rel="noopener sponsored"', false);
    }

    /**
     * Confirms every theme shows the banner in the visitor's language and with its own link.
     */
    #[DataProvider('themesAndLanguages')]
    public function test_banner_follows_the_theme_and_language(
        string $themeSlug,
        string $locale,
        string $expectedText,
        string $expectedUrl,
    ): void {
        WebsiteSetting::query()->create(['theme_slug' => $themeSlug]);

        $this->withSession(['locale' => $locale])
            ->get('/')
            ->assertOk()
            ->assertSee($themeSlug === 'muonline' ? 'site-background' : 'theme-'.$themeSlug, false)
            ->assertSee($expectedText)
            ->assertSee('href="'.$expectedUrl.'"', false)
            ->assertSee('images/hosting/muhosting-mark.png', false);
        $this->assertFileExists(public_path('images/hosting/muhosting-mark.png'));
    }

    /**
     * Confirms a switched off banner leaves nothing in the HTML of any theme.
     */
    #[TestWith(['muonline'])]
    #[TestWith(['aether'])]
    #[TestWith(['devias'])]
    #[TestWith(['noria'])]
    public function test_disabled_banner_leaves_no_html(string $themeSlug): void
    {
        WebsiteSetting::query()->create([
            'theme_slug' => $themeSlug,
            'hosting_banner_enabled' => false,
        ]);

        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsStringIgnoringCase('muhosting', (string) $content);
        $this->assertStringNotContainsString('hosting-banner', (string) $content);
    }

    /**
     * Lists every public theme with both website languages.
     *
     * @return array<string, array{string, string, string, string}>
     */
    public static function themesAndLanguages(): array
    {
        return [
            'default theme in English' => ['muonline', 'en', 'This server is hosted by', 'https://muhosting.net'],
            'default theme in Bulgarian' => ['muonline', 'bg', 'Този сървър се хоства от', 'https://muhosting.net/bg'],
            'Aether in English' => ['aether', 'en', 'This server is hosted by', 'https://muhosting.net'],
            'Aether in Bulgarian' => ['aether', 'bg', 'Този сървър се хоства от', 'https://muhosting.net/bg'],
            'Devias in English' => ['devias', 'en', 'This server is hosted by', 'https://muhosting.net'],
            'Devias in Bulgarian' => ['devias', 'bg', 'Този сървър се хоства от', 'https://muhosting.net/bg'],
            'Noria in English' => ['noria', 'en', 'This server is hosted by', 'https://muhosting.net'],
            'Noria in Bulgarian' => ['noria', 'bg', 'Този сървър се хоства от', 'https://muhosting.net/bg'],
        ];
    }

    /**
     * Confirms the administrator switch is saved, recorded and kept when a request omits it.
     */
    public function test_administrator_can_switch_the_banner_off(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->get(route('admin.website-settings.edit'))
            ->assertOk()
            ->assertSee('name="hosting_banner_enabled"', false);
        $this->put(route('admin.website-settings.update'), [
            'revision' => 0,
            'theme_slug' => 'muonline',
            'hosting_banner_enabled' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertFalse(WebsiteSetting::query()->sole()->hosting_banner_enabled);
        $revision = WebsiteSettingRevision::query()->sole();
        $this->assertTrue($revision->before_snapshot['hosting_banner_enabled']);
        $this->assertFalse($revision->after_snapshot['hosting_banner_enabled']);

        $this->put(route('admin.website-settings.update'), [
            'revision' => 1,
            'theme_slug' => 'muonline',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertFalse(WebsiteSetting::query()->sole()->hosting_banner_enabled);
    }
}
