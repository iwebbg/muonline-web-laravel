@php
    $pageTitle = $websiteSettings->documentTitle(
        trim($__env->yieldContent('title', config('app.name'))),
        false,
        app()->getLocale(),
    );
    // A Noria colour variant adds a stylesheet that only changes the colours.
    $noriaVariantStylesheet = $activeTheme['parent'] === 'noria'
        ? 'resources/css/themes/'.$activeTheme['slug'].'.css'
        : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#060d0c">
        <meta name="robots" content="noindex, nofollow">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <title>{{ $pageTitle }}</title>

        @vite(array_values(array_filter([
            'resources/css/app.css',
            'resources/css/themes/noria.css',
            $noriaVariantStylesheet,
        ])))
    </head>
    <body
        @class([
            'theme-noria min-h-screen bg-void text-mist antialiased',
            'theme-'.$activeTheme['slug'] => $noriaVariantStylesheet !== null,
        ])
    >
        <div class="flex min-h-screen flex-col">
            <header class="noria-header">
                <div class="noria-utility">
                    <div class="shell noria-utility-row">
                        <a href="{{ url('/') }}" class="noria-brand">
                            @if ($websiteLogoUrl !== null)
                                <img src="{{ $websiteLogoUrl }}" alt="{{ $websiteSettings->brandTitle }}" class="noria-brand-logo">
                            @else
                                <span class="noria-brand-name">{{ $websiteSettings->brandTitle }}</span>
                                <span class="noria-brand-note">{{ $websiteSettings->brandSubtitle }}</span>
                            @endif
                        </a>
                        <span class="status-pill ml-auto">{{ __('ui.errors.system_status') }}</span>
                    </div>
                </div>
            </header>

            <main class="shell grid flex-1 place-items-center py-16 sm:py-24">
                @include('errors.content')
            </main>

            <footer class="noria-footer">
                <p class="shell py-6 text-sm text-steel">
                    &copy; {{ now()->year }} {{ $websiteSettings->resolvedCopyrightHolder() }}.
                    {{ __('ui.footer.created_by') }}
                    <a href="https://interweb.bg" class="font-semibold text-silver hover:text-gold" target="_blank" rel="noopener noreferrer">InterWeb Ltd.</a>
                </p>
            </footer>
        </div>
    </body>
</html>
