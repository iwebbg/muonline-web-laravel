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
        <meta name="theme-color" content="#08090c">
        <meta name="robots" content="noindex, nofollow">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <title>{{ $pageTitle }}</title>

        @vite('resources/css/app.css')
    </head>
    <body class="min-h-screen bg-void text-mist antialiased">
        <div class="site-background" aria-hidden="true"></div>
        <div class="site-vignette" aria-hidden="true"></div>

        <div class="relative z-10 flex min-h-screen flex-col">
            <header class="border-b border-white/8 bg-void/82 backdrop-blur-xl">
                <div class="shell flex h-18 items-center justify-between gap-6">
                    <a href="{{ url('/') }}" class="group flex items-center gap-3" aria-label="{{ __('ui.navigation.brand_home') }}">
                        <span class="brand-mark overflow-hidden" aria-hidden="true">
                            @if ($websiteLogoUrl !== null)
                                <img src="{{ $websiteLogoUrl }}" alt="" class="size-full object-cover">
                            @else
                                MU
                            @endif
                        </span>
                        <span>
                            <span class="block font-display text-sm tracking-[0.22em] text-white">{{ $websiteSettings->brandTitle }}</span>
                            <span class="block text-[0.62rem] font-semibold uppercase tracking-[0.28em] text-gold">{{ $websiteSettings->brandSubtitle }}</span>
                        </span>
                    </a>
                    <span class="status-pill">{{ __('ui.errors.system_status') }}</span>
                </div>
            </header>

            <main class="shell grid flex-1 place-items-center py-16 sm:py-24">
                @include('errors.content')
            </main>

            <footer class="border-t border-white/8 bg-void/75">
                <div class="shell py-6 text-sm text-steel">
                    &copy; {{ now()->year }} {{ $websiteSettings->resolvedCopyrightHolder() }}.
                    {{ __('ui.footer.created_by') }}
                    <a href="https://interweb.bg" class="font-semibold text-silver transition hover:text-gold" target="_blank" rel="noopener noreferrer">InterWeb Ltd.</a>
                </div>
            </footer>
        </div>
    </body>
</html>
