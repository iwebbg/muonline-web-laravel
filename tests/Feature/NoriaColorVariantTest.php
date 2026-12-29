<?php

namespace Tests\Feature;

use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies that the Noria colour variants render the Noria layout with their own palette and art.
 */
final class NoriaColorVariantTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Lists the Noria colour variant slugs.
     *
     * @return array<string, array{string}>
     */
    public static function variants(): array
    {
        return [
            'blue' => ['noria-blue'],
            'red' => ['noria-red'],
            'orange' => ['noria-orange'],
        ];
    }

    /**
     * Confirms a variant keeps the Noria layout, adds its palette class and uses its recoloured crest.
     */
    #[DataProvider('variants')]
    public function test_variant_renders_the_noria_layout_with_its_palette_and_crest(string $variant): void
    {
        WebsiteSetting::query()->create(['theme_slug' => $variant]);

        $this->get('/news')
            ->assertOk()
            ->assertSee('noria-header', false)
            ->assertSee("theme-noria min-h-screen bg-void text-mist antialiased theme-{$variant}", false)
            ->assertSee("themes/{$variant}/crest.svg", false)
            ->assertDontSee('themes/noria/crest.svg', false);
    }

    /**
     * Confirms the green Noria theme keeps its own crest and adds no variant class.
     */
    public function test_noria_keeps_its_green_crest_without_a_variant_class(): void
    {
        WebsiteSetting::query()->create(['theme_slug' => 'noria']);

        $this->get('/news')
            ->assertOk()
            ->assertSee('themes/noria/crest.svg', false)
            ->assertDontSee('theme-noria-', false);
    }
}
