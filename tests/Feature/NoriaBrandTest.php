<?php

namespace Tests\Feature;

use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies how the Noria layout presents the server name and an uploaded logo.
 */
final class NoriaBrandTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms an uploaded logo replaces both the crest and the written name in the header and the footer.
     */
    public function test_uploaded_logo_replaces_the_crest_and_the_written_name(): void
    {
        WebsiteSetting::query()->create([
            'theme_slug' => 'noria',
            'logo_path' => 'website/server-logo.png',
        ]);

        $page = (string) $this->get('/news')->assertOk()->getContent();
        $header = (string) strstr($page, '</header>', true);
        $footer = (string) strstr($page, '<footer');

        $this->assertStringContainsString('noria-crest-logo', $header);
        $this->assertStringNotContainsString('crest.svg', $header);
        $this->assertStringNotContainsString('noria-brand-name', $header);
        $this->assertStringContainsString('/storage/website/server-logo.png', $footer);
        $this->assertStringNotContainsString('noria-brand-title', $footer);
    }

    /**
     * Confirms the crest and the written name remain while no logo is uploaded.
     */
    public function test_crest_and_written_name_remain_without_a_logo(): void
    {
        WebsiteSetting::query()->create(['theme_slug' => 'noria']);

        $this->get('/news')
            ->assertOk()
            ->assertSee('themes/noria/crest.svg', false)
            ->assertSee('noria-brand-name', false)
            ->assertSee('noria-brand-title', false)
            ->assertDontSee('noria-crest-logo', false);
    }
}
