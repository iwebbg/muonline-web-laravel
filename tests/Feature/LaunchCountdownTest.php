<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\WebsiteSetting;
use App\Models\WebsiteSettingRevision;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Verifies the home page countdown to the official opening and its administrator setting.
 */
final class LaunchCountdownTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Fixes the clock and the server timezone used to type the opening time.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-18 10:00:00', 'UTC'));
        config()->set('game.content_timezone', 'Europe/Sofia');
    }

    /**
     * Confirms a website without an opening date shows no countdown.
     */
    #[TestWith(['muonline'])]
    #[TestWith(['aether'])]
    #[TestWith(['devias'])]
    #[TestWith(['noria'])]
    public function test_countdown_is_absent_without_a_date(string $themeSlug): void
    {
        WebsiteSetting::query()->create(['theme_slug' => $themeSlug]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('launch-countdown', false);
    }

    /**
     * Confirms every theme counts down in the visitor's language from the server time.
     */
    #[TestWith(['muonline', 'en', 'Official opening', '20 December 2026, 20:00 EET', 'Days'])]
    #[TestWith(['muonline', 'bg', 'Официално откриване', '20 декември 2026, 20:00 EET', 'Дни'])]
    #[TestWith(['aether', 'en', 'Official opening', '20 December 2026, 20:00 EET', 'Days'])]
    #[TestWith(['aether', 'bg', 'Официално откриване', '20 декември 2026, 20:00 EET', 'Дни'])]
    #[TestWith(['devias', 'en', 'Official opening', '20 December 2026, 20:00 EET', 'Days'])]
    #[TestWith(['devias', 'bg', 'Официално откриване', '20 декември 2026, 20:00 EET', 'Дни'])]
    #[TestWith(['noria', 'en', 'Official opening', '20 December 2026, 20:00 EET', 'Days'])]
    #[TestWith(['noria', 'bg', 'Официално откриване', '20 декември 2026, 20:00 EET', 'Дни'])]
    public function test_countdown_shows_the_remaining_time(
        string $themeSlug,
        string $locale,
        string $expectedLabel,
        string $expectedDate,
        string $expectedDaysLabel,
    ): void {
        WebsiteSetting::query()->create([
            'theme_slug' => $themeSlug,
            'launch_at' => CarbonImmutable::parse('2026-12-20 18:00:00', 'UTC'),
        ]);

        $this->withSession(['locale' => $locale])
            ->get('/')
            ->assertOk()
            ->assertSee('launchCountdown(', false)
            ->assertSee('datetime="2026-12-20T18:00:00+00:00"', false)
            ->assertSeeInOrder([$expectedLabel, $expectedDate])
            ->assertSeeInOrder(['>2<', $expectedDaysLabel, '>08<', '>00<', '>00<'], false);
    }

    /**
     * Confirms every theme greets visitors with the administrator-managed server name.
     */
    #[TestWith(['muonline'])]
    #[TestWith(['aether'])]
    #[TestWith(['devias'])]
    #[TestWith(['noria'])]
    public function test_hero_shows_the_configured_server_name(string $themeSlug): void
    {
        WebsiteSetting::query()->create([
            'theme_slug' => $themeSlug,
            'brand_title' => 'Arcadia Realm',
        ]);

        $this->assertStringContainsString('Arcadia Realm', $this->heroTitle());
    }

    /**
     * Confirms Noria announces the opening until its date and then returns to the server name.
     */
    public function test_noria_titles_the_page_grand_opening_until_the_opening(): void
    {
        WebsiteSetting::query()->create([
            'theme_slug' => 'noria',
            'brand_title' => 'Arcadia Realm',
            'launch_at' => CarbonImmutable::parse('2026-12-20 18:00:00', 'UTC'),
        ]);

        $openingTitle = $this->heroTitle();
        $this->assertStringContainsString('GRAND OPENING', $openingTitle);
        $this->assertStringNotContainsString('Arcadia Realm', $openingTitle);

        $this->travelTo(CarbonImmutable::parse('2026-12-20 18:00:01', 'UTC'));

        $regularTitle = $this->heroTitle();
        $this->assertStringNotContainsString('GRAND OPENING', $regularTitle);
        $this->assertStringContainsString('Arcadia Realm', $regularTitle);
    }

    /**
     * Confirms an opening time that has passed removes the countdown.
     */
    public function test_countdown_disappears_after_the_opening(): void
    {
        WebsiteSetting::query()->create([
            'launch_at' => CarbonImmutable::parse('2026-12-18 09:59:00', 'UTC'),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('launch-countdown', false);
    }

    /**
     * Confirms the administrator types the time in the server timezone and can clear it.
     */
    public function test_administrator_sets_and_clears_the_opening_time(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->put(route('admin.website-settings.update'), [
            'revision' => 0,
            'theme_slug' => 'muonline',
            'launch_at' => '2026-12-20T20:00',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            '2026-12-20 18:00:00',
            WebsiteSetting::query()->sole()->launch_at?->utc()->format('Y-m-d H:i:s'),
        );
        $this->get(route('admin.website-settings.edit'))
            ->assertOk()
            ->assertSee('value="2026-12-20T20:00"', false)
            ->assertSee('Europe/Sofia');
        $this->assertSame('2026-12-20 18:00:00', WebsiteSettingRevision::query()->sole()->after_snapshot['launch_at']);

        $this->put(route('admin.website-settings.update'), [
            'revision' => 1,
            'theme_slug' => 'muonline',
        ])->assertSessionHasNoErrors();
        $this->assertNotNull(WebsiteSetting::query()->sole()->launch_at);

        $this->put(route('admin.website-settings.update'), [
            'revision' => 2,
            'theme_slug' => 'muonline',
            'launch_at' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull(WebsiteSetting::query()->sole()->launch_at);
    }

    /**
     * Confirms a malformed date is rejected without saving.
     */
    public function test_malformed_opening_time_is_rejected(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->put(route('admin.website-settings.update'), [
                'revision' => 0,
                'theme_slug' => 'muonline',
                'launch_at' => 'next friday',
            ])
            ->assertSessionHasErrors('launch_at');

        $this->assertSame(0, WebsiteSetting::query()->count());
    }

    /**
     * Returns the main heading of the home page.
     */
    private function heroTitle(): string
    {
        $homePage = (string) $this->get('/')->assertOk()->getContent();

        return (string) strstr((string) strstr($homePage, '<h1'), '</h1>', true);
    }
}
