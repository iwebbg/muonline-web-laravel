@props(['analytics'])

@if ($analytics->isConfigured())
    <div {{ $attributes->class('flex shrink-0 flex-wrap gap-3') }}>
        <button type="button" class="button button-ghost flex-1 whitespace-nowrap" x-on:click="declineAnalytics">
            {{ __('ui.cookies.decline') }}
        </button>
        <button type="button" class="button button-primary flex-1 whitespace-nowrap" x-on:click="acceptAnalytics">
            {{ __('ui.cookies.accept') }}
        </button>
    </div>
@else
    <button type="button" {{ $attributes->class('button button-primary shrink-0') }} x-on:click="acknowledgeCookieNotice">
        {{ __('ui.cookies.acknowledge') }}
    </button>
@endif
