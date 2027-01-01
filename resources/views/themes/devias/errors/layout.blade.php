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
        <meta name="theme-color" content="#10233a">
        <meta name="robots" content="noindex, nofollow">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <title>{{ $pageTitle }}</title>

        @vite(['resources/css/app.css', 'resources/css/themes/devias.css'])
    </head>
    <body class="theme-devias min-h-screen bg-void text-mist antialiased">
        <div class="flex min-h-screen flex-col">
            <header class="devias-topbar">
                <div class="devias-topbar-row">
                    <a href="{{ url('/') }}" class="devias-brand" aria-label="{{ __('ui.navigation.brand_home') }}">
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
                    <span class="status-pill">{{ __('ui.errors.system_status') }}</span>
                </div>
            </header>

            <main class="shell grid flex-1 place-items-center py-16 sm:py-24">
                @include('errors.content')
            </main>

            <footer class="devias-footer">
                <p class="shell devias-footer-row">
                    <span>
                        &copy; {{ now()->year }} {{ $websiteSettings->resolvedCopyrightHolder() }}.
                        {{ __('ui.footer.created_by') }}
                        <a href="https://interweb.bg" class="font-semibold text-white" target="_blank" rel="noopener noreferrer">InterWeb Ltd.</a>
                    </span>
                </p>
            </footer>
        </div>
    </body>
</html>
