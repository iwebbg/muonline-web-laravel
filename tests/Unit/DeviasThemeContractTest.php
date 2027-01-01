<?php

namespace Tests\Unit;

use App\Themes\ThemeManager;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that the shipped Devias theme is discoverable and only overrides views the default theme defines.
 */
final class DeviasThemeContractTest extends TestCase
{
    /**
     * Discovers the Devias directory beside the default theme with its configured label.
     */
    public function test_devias_theme_is_discovered_with_its_label(): void
    {
        $manager = new ThemeManager(
            themesPath: dirname(__DIR__, 2).'/resources/views/themes',
            defaultTheme: 'muonline',
            labels: ['devias' => 'Devias First Light'],
        );

        $this->assertArrayHasKey('devias', $manager->available());
        $this->assertSame('Devias First Light', $manager->available()['devias']['name']);
    }

    /**
     * Prevents a Devias override from drifting away from the default view names that routes render.
     */
    public function test_every_devias_view_overrides_an_existing_default_view(): void
    {
        $themesPath = dirname(__DIR__, 2).'/resources/views/themes';
        $overrides = glob($themesPath.'/devias/{,*/}*.blade.php', GLOB_BRACE) ?: [];

        $this->assertNotEmpty($overrides);

        foreach ($overrides as $override) {
            $relativePath = substr($override, strlen($themesPath.'/devias/'));

            // The default look of the error pages is a core view, so it also works without any theme.
            $defaultViewsPath = str_starts_with($relativePath, 'errors/')
                ? dirname($themesPath)
                : $themesPath.'/muonline';

            $this->assertFileExists(
                $defaultViewsPath.'/'.$relativePath,
                "Devias view {$relativePath} has no default counterpart.",
            );
        }
    }
}
