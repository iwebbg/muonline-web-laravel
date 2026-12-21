@props([
    'standings',
    'contest' => null,
    'heading' => 'h3',
])

@php
    $prizes = $contest['prizes'] ?? [];
    $visiblePlaces = max(count($standings), count($prizes));
@endphp

<div {{ $attributes }}>
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <{{ $heading }} class="text-xl font-semibold text-white">{{ __('ui.invites.standings.heading') }}</{{ $heading }}>
        @if ($contest !== null && $contest['endsOn'] !== null)
            <p class="text-sm text-gold">
                {{ __($contest['finished'] ? 'ui.invites.standings.ended_on' : 'ui.invites.standings.ends_on', ['date' => $contest['endsOn']]) }}
            </p>
        @endif
    </div>

    @if ($visiblePlaces === 0)
        <p class="mt-4 text-silver">{{ __('ui.invites.standings.empty') }}</p>
    @else
        <table class="mt-4 w-full text-left text-sm">
            <thead class="text-xs text-steel">
                <tr>
                    <th scope="col" class="w-10 py-2 pr-3 font-semibold"><span class="sr-only">{{ __('ui.invites.standings.place') }}</span>#</th>
                    <th scope="col" class="py-2 pr-3 font-semibold">{{ __('ui.invites.standings.player') }}</th>
                    <th scope="col" class="py-2 text-right font-semibold">{{ __('ui.invites.standings.friends') }}</th>
                    @if ($prizes !== [])
                        <th scope="col" class="py-2 pl-5 font-semibold">{{ __('ui.invites.standings.prize') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @for ($placeIndex = 0; $placeIndex < $visiblePlaces; $placeIndex++)
                    <tr>
                        <td class="py-2.5 pr-3 font-display text-lg text-gold">{{ $placeIndex + 1 }}</td>
                        <td class="py-2.5 pr-3 font-semibold text-white">
                            @isset($standings[$placeIndex])
                                {{ $standings[$placeIndex]['name'] }}
                            @else
                                <span class="font-normal text-steel">{{ __('ui.invites.standings.free_place') }}</span>
                            @endisset
                        </td>
                        <td class="py-2.5 text-right tabular-nums text-silver">{{ $standings[$placeIndex]['friends'] ?? '–' }}</td>
                        @if ($prizes !== [])
                            <td class="break-words py-2.5 pl-5 text-silver">{{ $prizes[$placeIndex]['reward'] ?? '' }}</td>
                        @endif
                    </tr>
                @endfor
            </tbody>
        </table>
    @endif
</div>
