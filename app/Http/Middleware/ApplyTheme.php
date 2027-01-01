<?php

namespace App\Http\Middleware;

use App\Themes\ThemeViewPaths;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies public Blade overrides without exposing administration to themes.
 */
final readonly class ApplyTheme
{
    /**
     * Creates the middleware with the service that selects the theme's views.
     */
    public function __construct(
        private ThemeViewPaths $themeViewPaths,
    ) {}

    /**
     * Activates the configured theme before Laravel resolves a public view.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->themeViewPaths->applyTo($request);

        return $next($request);
    }
}
