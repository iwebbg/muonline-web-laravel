@props(['places', 'emptyMessage'])

<div class="overflow-x-auto">
    <table class="min-w-full text-left text-sm">
        <thead class="border-y border-white/8 text-xs text-steel">
            <tr>
                <th scope="col" class="w-12 py-3 pl-5 pr-2 sm:pl-7"><span class="sr-only">{{ __('ui.rankings.rank') }}</span>#</th>
                <th scope="col" class="px-2 py-3">{{ __('ui.rankings.character') }}</th>
                <th scope="col" class="px-2 py-3 text-right">{{ __('ui.rankings.points') }}</th>
                <th scope="col" class="py-3 pl-2 pr-5 text-right sm:pr-2">{{ __('ui.rankings.wins') }}</th>
                <th scope="col" class="hidden py-3 pl-2 pr-7 text-right sm:table-cell">{{ __('ui.rankings.plays') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/6">
            @forelse ($places as $place)
                <tr>
                    <td class="py-3 pl-5 pr-2 font-display text-lg sm:pl-7 {{ $place['rank'] <= 3 ? 'text-gold' : 'text-steel' }}">{{ $place['rank'] }}</td>
                    <td class="px-2 py-3"><x-contest-character :name="$place['name']" :profile-url="$place['profileUrl']" /></td>
                    <td class="px-2 py-3 text-right font-semibold tabular-nums text-white">{{ number_format($place['points']) }}</td>
                    <td class="py-3 pl-2 pr-5 text-right tabular-nums text-silver sm:pr-2">{{ number_format($place['wins']) }}</td>
                    <td class="hidden py-3 pl-2 pr-7 text-right tabular-nums text-silver sm:table-cell">{{ number_format($place['plays']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-5 py-10 text-center text-steel">{{ $emptyMessage }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
