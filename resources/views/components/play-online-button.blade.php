{{-- Opens the browser game; without a configured address nothing is rendered. --}}
@props(['url'])

@if ($url !== null)
    <a href="{{ $url }}" target="_blank" rel="noopener" {{ $attributes->class(['button', 'button-play']) }}>
        <span class="button-play-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.2v13.6a.8.8 0 0 0 1.2.7l11-6.8a.8.8 0 0 0 0-1.4l-11-6.8A.8.8 0 0 0 8 5.2Z" /></svg>
        </span>
        <span class="button-play-label">{{ __('ui.navigation.play_online') }}</span>
    </a>
@endif
