@inject('moduleManager', 'App\Modules\ModuleManager')
@php
    $pageTitle = $websiteSettings->documentTitle(
        trim($__env->yieldContent('title', config('app.name'))),
        request()->routeIs('home'),
        app()->getLocale(),
    );
    $metaDescription = trim($__env->yieldContent(
        'meta_description',
        $websiteSettings->localizedDescription(app()->getLocale()) ?? '',
    ));
    $metaKeywords = trim($__env->yieldContent(
        'meta_keywords',
        $websiteSettings->localizedKeywords(app()->getLocale()) ?? '',
    ));

    /*
     * One navigation definition feeds both the desktop rail and the mobile
     * drawer, so the two can never drift apart. `icon` is the inner markup of a
     * 24px stroke SVG; `active` lists the route patterns that light the entry.
     */
    $navigationItems = [
        [
            'route' => route('home'),
            'label' => __('ui.navigation.realm'),
            'active' => ['home'],
            'icon' => '<circle cx="12" cy="12" r="8.5" /><path d="M12 3.5v17M3.5 12h17" />',
        ],
        [
            'route' => route('rankings'),
            'label' => __('ui.navigation.rankings'),
            'active' => ['rankings', 'rankings.*', 'characters.*', 'guilds.*'],
            'icon' => '<path d="M5 20V10M12 20V4M19 20v-7" />',
        ],
        [
            'route' => route('news.index'),
            'label' => __('ui.navigation.news'),
            'active' => ['news.*'],
            'icon' => '<path d="M5 4h11v16H7a2 2 0 0 1-2-2V4Z" /><path d="M16 8h3v10a2 2 0 0 1-2 2M8 8h5M8 12h5" />',
        ],
        [
            'route' => route('guides.index'),
            'label' => __('ui.navigation.guides'),
            'active' => ['guides.*'],
            'icon' => '<path d="M4 5.5C6 4 9 4 12 6c3-2 6-2 8-.5V19c-2-1.5-5-1.5-8 .5-3-2-6-2-8-.5V5.5ZM12 6v13.5" />',
        ],
        [
            'route' => route('downloads.index'),
            'label' => __('ui.navigation.downloads'),
            'active' => ['downloads.*'],
            'icon' => '<path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14" />',
        ],
    ];

    if ($moduleManager->enabled(\App\Modules\ServerModule::Market)) {
        $navigationItems[] = [
            'route' => route('market.index'),
            'label' => __('ui.navigation.market'),
            'active' => ['market.*'],
            'icon' => '<path d="M4 9h16l-1.5 10h-13L4 9ZM8 9a4 4 0 0 1 8 0" />',
        ];
    }

    $navigationItems[] = [
        'route' => route('events.index'),
        'label' => __('ui.navigation.events'),
        'active' => ['events.*'],
        'icon' => '<rect x="4" y="5" width="16" height="15" rx="1" /><path d="M4 10h16M9 3v4M15 3v4" />',
    ];
    $navigationItems[] = [
        'route' => route('account.dashboard'),
        'label' => __('ui.navigation.account'),
        'active' => ['account.*', 'shop.*'],
        'icon' => '<circle cx="12" cy="8" r="3.5" /><path d="M5 20a7 7 0 0 1 14 0" />',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#10233a">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <title>{{ $pageTitle }}</title>
        @if ($metaDescription !== '')
            <meta name="description" content="{{ $metaDescription }}">
        @endif
        @if ($metaKeywords !== '')
            <meta name="keywords" content="{{ $metaKeywords }}">
        @endif
        <meta property="og:title" content="{{ $pageTitle }}">
        @if ($metaDescription !== '')
            <meta property="og:description" content="{{ $metaDescription }}">
        @endif
        <meta property="og:type" content="website">
        @if ($websiteOgImageUrl !== null)
            <meta property="og:image" content="{{ $websiteOgImageUrl }}">
        @endif

        <x-visitor-analytics :analytics="$visitorAnalytics" />

        @vite(['resources/css/app.css', 'resources/css/themes/devias.css', 'resources/js/app.js'])
    </head>
    <body
        class="theme-devias min-h-screen bg-void text-mist antialiased"
        x-data="applicationNavigation"
        x-on:keydown.escape.window="closeMobileMenu"
    >
        @php
            $registrationEnabled = $moduleManager->enabled(\App\Modules\ServerModule::Registration);
            $playRoute = $registrationEnabled && ! auth('web')->check() ? route('register') : route('account.dashboard');
        @endphp

        <header class="devias-topbar">
            <div class="devias-topbar-row">
                <a href="{{ route('home') }}" class="devias-brand" aria-label="{{ __('ui.navigation.brand_home') }}">
                    @if ($websiteLogoUrl !== null)
                        <img src="{{ $websiteLogoUrl }}" alt="" class="devias-brand-logo">
                    @else
                        <span class="devias-brand-mark" aria-hidden="true">MU</span>
                    @endif
                    <span @class(['min-w-0', 'sr-only' => $websiteLogoUrl !== null])>
                        <span class="devias-brand-title">{{ $websiteSettings->brandTitle }}</span>
                        <span class="devias-brand-subtitle">{{ $websiteSettings->brandSubtitle }}</span>
                    </span>
                </a>

                <div class="devias-topbar-actions">
                    <x-play-online-button :url="$websiteSettings->webClientUrl" />
                    <x-language-selector />
                    @if (auth('admin')->check())
                        <a href="{{ route('admin.dashboard') }}" class="devias-topbar-link">{{ auth('admin')->user()->name }}</a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="button button-ghost">{{ __('ui.navigation.logout') }}</button>
                        </form>
                    @elseif (auth('web')->check())
                        <a href="{{ route('account.dashboard') }}" class="devias-topbar-link">{{ auth('web')->user()->username }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="button button-ghost">{{ __('ui.navigation.logout') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="devias-topbar-link">{{ __('ui.navigation.enter_account') }}</a>
                        @if ($registrationEnabled)
                            <a href="{{ route('register') }}" class="button button-primary">{{ __('ui.navigation.register') }}</a>
                        @endif
                    @endif
                </div>

                <x-play-online-button :url="$websiteSettings->webClientUrl" class="devias-play-compact" />

                <button
                    type="button"
                    class="icon-button devias-burger"
                    aria-label="{{ __('ui.navigation.toggle') }}"
                    aria-controls="devias-drawer"
                    :aria-expanded="mobileMenuOpen"
                    @click="toggleMobileMenu"
                >
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path x-show="!mobileMenuOpen" d="M4 7h16M4 12h16M4 17h16" />
                        <path x-show="mobileMenuOpen" x-cloak d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <nav
                id="devias-drawer"
                class="devias-drawer"
                aria-label="{{ __('ui.navigation.mobile') }}"
                x-show="mobileMenuOpen"
                x-transition.opacity
                x-cloak
            >
                @foreach ($navigationItems as $navigationItem)
                    <a
                        href="{{ $navigationItem['route'] }}"
                        class="devias-drawer-link"
                        @if (request()->routeIs(...$navigationItem['active'])) aria-current="page" @endif
                        @click="closeMobileMenu"
                    >
                        <svg viewBox="0 0 24 24" class="devias-rail-icon" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $navigationItem['icon'] !!}</svg>
                        <span>{{ $navigationItem['label'] }}</span>
                    </a>
                @endforeach

                <div class="mt-3 grid gap-2 border-t border-white/10 pt-4">
                    <x-play-online-button :url="$websiteSettings->webClientUrl" />
                    @if (auth('admin')->check())
                        <a href="{{ route('admin.dashboard') }}" class="button button-ghost">{{ auth('admin')->user()->name }}</a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="button button-primary w-full">{{ __('ui.navigation.logout') }}</button>
                        </form>
                    @elseif (auth('web')->check())
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="button button-primary w-full">{{ __('ui.navigation.logout') }}</button>
                        </form>
                    @else
                        <a href="{{ $playRoute }}" class="button button-primary">{{ __('ui.home.start') }}</a>
                        <a href="{{ route('login') }}" class="button button-ghost">{{ __('ui.navigation.enter_account') }}</a>
                    @endif
                    <x-language-selector align="left" class="w-fit" />
                </div>
            </nav>
        </header>

        <nav class="devias-rail" aria-label="{{ __('ui.navigation.primary') }}">
            @foreach ($navigationItems as $navigationItem)
                <a
                    href="{{ $navigationItem['route'] }}"
                    class="devias-rail-link"
                    @if (request()->routeIs(...$navigationItem['active'])) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" class="devias-rail-icon" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $navigationItem['icon'] !!}</svg>
                    <span>{{ $navigationItem['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="devias-page">
            <main>
                @yield('content')
            </main>

            <footer class="devias-footer">
                <div class="shell devias-footer-row">
                    <p>
                        &copy; {{ now()->year }} {{ $websiteSettings->resolvedCopyrightHolder() }}.
                        {{ __('ui.footer.created_by') }}
                        <a href="https://interweb.bg" class="font-semibold text-white" target="_blank" rel="noopener noreferrer">InterWeb Ltd.</a>
                    </p>
                    <nav class="flex flex-wrap gap-x-6 gap-y-2" aria-label="{{ __('ui.footer.legal_navigation') }}">
                        <a href="{{ route('pages.show', 'cookies') }}">{{ __('ui.footer.cookies') }}</a>
                        <a href="{{ route('pages.show', 'privacy-policy') }}">{{ __('ui.footer.privacy') }}</a>
                        <a href="{{ route('pages.show', 'terms-of-use') }}">{{ __('ui.footer.terms') }}</a>
                        @if ($termsOfSaleUrl ?? null)
                            <a href="{{ $termsOfSaleUrl }}">{{ __('ui.footer.terms_of_sale') }}</a>
                        @endif
                        @if ($visitorAnalytics->isConfigured())
                            <button type="button" class="text-left" x-on:click="openCookieNotice">{{ __('ui.footer.cookie_settings') }}</button>
                        @endif
                    </nav>
                </div>
            </footer>
        </div>

        <aside
            x-cloak
            x-show="cookieNoticeVisible"
            x-transition.opacity
            class="devias-cookie"
            role="dialog"
            aria-live="polite"
            aria-labelledby="cookie-notice-title"
        >
            <h2 id="cookie-notice-title" class="font-semibold">{{ __($visitorAnalytics->isConfigured() ? 'ui.cookies.analytics_title' : 'ui.cookies.title') }}</h2>
            <p class="mt-2 text-sm leading-6 text-silver">
                {{ __($visitorAnalytics->isConfigured() ? 'ui.cookies.analytics_message' : 'ui.cookies.message') }}
                <a href="{{ route('pages.show', 'cookies') }}" class="font-semibold text-gold underline">{{ __('ui.cookies.learn_more') }}</a>
            </p>
            <x-cookie-notice-actions :analytics="$visitorAnalytics" class="mt-4 w-full" />
        </aside>
    </body>
</html>
