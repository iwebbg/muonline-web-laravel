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

            // The default look of the error pages is a core view, so it also works without any theme.
            $defaultViewsPath = str_starts_with($relativePath, 'errors/')
                ? dirname($themesPath)
                : $themesPath.'/muonline';

            $this->assertFileExists(
                $defaultViewsPath.'/'.$relativePath,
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

    /**
     * Keeps each colour variant a Noria child that re-maps every green token and ships its own art.
     */
    public function test_every_colour_variant_remaps_every_noria_token_and_ships_its_art(): void
    {
        $root = dirname(__DIR__, 2);
        $config = require $root.'/config/themes.php';
        $noriaStylesheet = (string) file_get_contents($root.'/resources/css/themes/noria.css');
        $viteConfig = (string) file_get_contents($root.'/vite.config.js');

        preg_match_all('/^    (--noria-tone-[0-9a-f]{6}):/m', $noriaStylesheet, $toneTokens);
        $this->assertNotEmpty($toneTokens[1]);
        $this->assertDoesNotMatchRegularExpression('/#8fe04e|rgb\(143 224 78/', strstr($noriaStylesheet, '/* 2 · Base'));

        foreach (['noria-blue', 'noria-red', 'noria-orange'] as $variant) {
            $this->assertSame('noria', $config['parents'][$variant] ?? null);
            $this->assertArrayHasKey($variant, $config['labels']);
            $this->assertDirectoryExists($root.'/resources/views/themes/'.$variant);
            $this->assertStringContainsString("'resources/css/themes/{$variant}.css'", $viteConfig);

            $variantStylesheet = (string) file_get_contents($root."/resources/css/themes/{$variant}.css");
            $this->assertStringContainsString(".theme-noria.theme-{$variant} {", $variantStylesheet);

            foreach ([...$toneTokens[1], '--noria-abyss', '--noria-panel', '--noria-gem', '--noria-gem-deep'] as $token) {
                $this->assertStringContainsString("    {$token}: #", $variantStylesheet, "{$variant} does not re-map {$token}.");
            }

            foreach (['crest.svg', 'frame.svg', 'hero.webp', 'top-players.webp', 'top-guilds.webp'] as $asset) {
                $this->assertFileExists($root."/public/themes/{$variant}/{$asset}");
            }
        }
    }
}
