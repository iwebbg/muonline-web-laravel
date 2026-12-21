<?php

namespace Tests\Unit;

use App\Themes\ThemeManager;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that the shipped Noria theme is discoverable and only overrides views the default theme defines.
 */
final class NoriaThemeContractTest extends TestCase
{
    /**
     * Discovers the Noria directory beside the default theme with its configured label.
     */
    public function test_noria_theme_is_discovered_with_its_label(): void
    {
        $manager = new ThemeManager(
            themesPath: dirname(__DIR__, 2).'/resources/views/themes',
            defaultTheme: 'muonline',
            labels: ['noria' => 'Noria Emerald Legion'],
        );

        $this->assertArrayHasKey('noria', $manager->available());
        $this->assertSame('Noria Emerald Legion', $manager->available()['noria']['name']);
    }

    /**
     * Prevents a Noria override from drifting away from the default view names that routes render.
     */
    public function test_every_noria_view_overrides_an_existing_default_view(): void
    {
        $themesPath = dirname(__DIR__, 2).'/resources/views/themes';
        $overrides = glob($themesPath.'/noria/{,*/}*.blade.php', GLOB_BRACE) ?: [];

        $this->assertNotEmpty($overrides);

        foreach ($overrides as $override) {
            $relativePath = substr($override, strlen($themesPath.'/noria/'));

            $this->assertFileExists(
                $themesPath.'/muonline/'.$relativePath,
                "Noria view {$relativePath} has no default counterpart.",
            );
        }
    }

    /**
     * Keeps every class cut-out reachable through the portrait name the home view derives it from.
     */
    public function test_every_class_cutout_matches_a_shipped_portrait(): void
    {
        $publicPath = dirname(__DIR__, 2).'/public';
        $cutouts = glob($publicPath.'/themes/noria/heroes/*.webp') ?: [];

        $this->assertNotEmpty($cutouts);

        foreach ($cutouts as $cutout) {
            $heroName = basename($cutout, '.webp');

            $this->assertFileExists($publicPath."/images/characters/muonline-web-{$heroName}.png");
        }
    }
}
