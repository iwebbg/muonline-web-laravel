{{-- Credits the hosting company of the server; administrators switch it off in the website settings. --}}
@props(['enabled'])

@if ($enabled)
    <div {{ $attributes->class(['hosting-banner-wrap']) }}>
        <a
            href="{{ app()->getLocale() === 'bg' ? 'https://muhosting.net/bg' : 'https://muhosting.net' }}"
            class="hosting-banner"
            target="_blank"
            rel="noopener sponsored"
        >
            <img src="{{ asset('images/hosting/muhosting-mark.png') }}" alt="" width="150" height="192" class="hosting-banner-logo">
            <span class="hosting-banner-text">
                {{ __('ui.hosting_banner.hosted_by') }}
                <strong>MuHosting.net</strong>
            </span>
            <span class="sr-only">({{ __('ui.hosting_banner.new_window') }})</span>
            <svg viewBox="0 0 24 24" class="hosting-banner-arrow" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M8 16 16 8M9 8h7v7" />
            </svg>
        </a>
    </div>
@endif
