{{-- Counts down to the official opening; nothing is rendered without a future date. --}}
@props(['launchAt'])

@if ($launchAt !== null && $launchAt->isFuture())
    @php
        $localLaunchAt = $launchAt
            ->setTimezone((string) config('game.content_timezone'))
            ->locale(app()->getLocale());
        $remainingSeconds = (int) now()->diffInSeconds($launchAt, true);
        $initialUnits = [
            'days' => intdiv($remainingSeconds, 86400),
            'hours' => intdiv($remainingSeconds % 86400, 3600),
            'minutes' => intdiv($remainingSeconds % 3600, 60),
            'seconds' => $remainingSeconds % 60,
        ];
    @endphp

    <div
        {{ $attributes->class('launch-countdown') }}
        x-data="launchCountdown(@js($launchAt->toIso8601String()), @js(now()->toIso8601String()))"
    >
        <p class="launch-countdown-label">
            {{ __('ui.home.launch_countdown.label') }}
            <time datetime="{{ $launchAt->toIso8601String() }}">{{ $localLaunchAt->translatedFormat('j F Y, H:i') }} {{ $localLaunchAt->format('T') }}</time>
        </p>

        <div class="launch-countdown-units" role="timer" aria-live="off" x-show="! launched">
            @foreach ($initialUnits as $unit => $initialValue)
                <div class="launch-countdown-unit">
                    <span class="launch-countdown-value" x-text="{{ $unit }}">{{ $unit === 'days' ? $initialValue : str_pad((string) $initialValue, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="launch-countdown-unit-label">{{ __('ui.home.launch_countdown.'.$unit) }}</span>
                </div>
            @endforeach
        </div>

        <p class="launch-countdown-live" role="status" x-show="launched" x-cloak>
            {{ __('ui.home.launch_countdown.live') }}
        </p>
    </div>
@endif
