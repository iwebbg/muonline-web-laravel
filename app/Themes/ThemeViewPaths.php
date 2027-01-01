<?php

namespace App\Themes;

use App\Website\WebsiteSettingsManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\View\FileViewFinder;
use LogicException;

/**
 * Points Blade at the selected public theme, its parent and the default theme, in that order.
 */
final readonly class ThemeViewPaths
{
    /**
     * Creates the service with theme and website settings dependencies.
     */
    public function __construct(
        private ThemeManager $themes,
        private WebsiteSettingsManager $websiteSettings,
    ) {}

    /**
     * Applies the selected theme to a public request and only the core views to every other one.
     */
    public function applyTo(Request $request): void
    {
        $this->restoreCore();

        if ($this->usesCoreViews($request)) {
            return;
        }

        $theme = $this->themes->activate($this->websiteSettings->current()->themeSlug);
        $defaultTheme = $this->themes->activate($this->themes->defaultSlug());

        if (is_dir($defaultTheme['views_path'])) {
            $this->viewFinder()->prependLocation($defaultTheme['views_path']);
        }

        $this->themes->activate($theme['slug']);
        $parentViewsPath = $this->themes->parentViewsPath();

        if ($parentViewsPath !== null && is_dir($parentViewsPath)) {
            $this->viewFinder()->prependLocation($parentViewsPath);
        }

        if ($theme['slug'] !== $defaultTheme['slug'] && is_dir($theme['views_path'])) {
            $this->viewFinder()->prependLocation($theme['views_path']);
        }

        View::share('activeTheme', $theme);
    }

    /**
     * Removes the theme paths and every view already found through them.
     */
    public function restoreCore(): void
    {
        $themePathPrefix = $this->themes->themesPath().DIRECTORY_SEPARATOR;
        $corePaths = array_values(array_filter(
            $this->viewFinder()->getPaths(),
            fn (string $path): bool => ! str_starts_with(
                rtrim($path, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR,
                $themePathPrefix,
            ),
        ));

        $this->viewFinder()->setPaths($corePaths);
        $this->viewFinder()->flush();
    }

    /**
     * Returns the finder instance used by the active Blade view factory.
     */
    private function viewFinder(): FileViewFinder
    {
        $viewFinder = View::getFinder();

        if (! $viewFinder instanceof FileViewFinder) {
            throw new LogicException('The configured Blade finder does not support theme locations.');
        }

        return $viewFinder;
    }

    /**
     * Identifies requests that must remain independent from public themes.
     */
    private function usesCoreViews(Request $request): bool
    {
        return $request->routeIs(
            'admin.*',
            'ready',
            'server.status',
            'payments.webhooks',
        ) || $request->is('admin', 'admin/*');
    }
}
