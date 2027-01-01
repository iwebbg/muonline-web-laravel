@php
    $pageTitle = $websiteSettings->documentTitle(
        trim($__env->yieldContent('title', config('app.name'))),
        false,
        app()->getLocale(),
    );
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#05070d">
        <meta name="robots" content="noindex, nofollow">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <title>{{ $pageTitle }}</title>

        @vite(['resources/css/app.css', 'resources/css/themes/aether.css'])
    </head>
    <body class="theme-aether min-h-screen bg-void text-mist antialiased">
        <div class="site-background" aria-hidden="true"></div>
        <div class="site-vignette" aria-hidden="true"></div>

        <div class="relative z-10 flex min-h-screen flex-col">
            <header class="aether-header aether-header-solid">
                <div class="aether-header-bar">
                    <a href="{{ url('/') }}" class="aether-brand" aria-label="{{ __('ui.navigation.brand_home') }}">
                        <span @class(['aether-brand-mark', 'aether-brand-mark-image' => $websiteLogoUrl !== null]) aria-hidden="true">
                            @if ($websiteLogoUrl !== null)
                                <img src="{{ $websiteLogoUrl }}" alt="" class="object-contain">
                            @else
                                MU
                            @endif
                        </span>
                        <span @class(['min-w-0', 'sr-only' => $websiteLogoUrl !== null])>
                            <span class="aether-brand-title">{{ $websiteSettings->brandTitle }}</span>
                            <span class="aether-brand-subtitle">{{ $websiteSettings->brandSubtitle }}</span>
                        </span>
                    </a>
                    <span class="status-pill">{{ __('ui.errors.system_status') }}</span>
                </div>
            </header>

            <main class="shell grid flex-1 place-items-center py-16 sm:py-24">
                @include('errors.content')
            </main>

            <footer class="aether-footer">
                <p class="shell py-6 text-sm">
                    &copy; {{ now()->year }} {{ $websiteSettings->resolvedCopyrightHolder() }}.
                    {{ __('ui.footer.created_by') }}
                    <a href="https://interweb.bg" class="font-semibold text-silver transition hover:text-gold" target="_blank" rel="noopener noreferrer">InterWeb Ltd.</a>
                </p>
            </footer>
        </div>
    </body>
</html>
