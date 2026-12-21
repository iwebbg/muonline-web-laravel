@extends('layouts.app')

@section('title', __('ui.contest.hall_of_fame.title'))

@section('content')
    <x-contest-page :heading="__('ui.contest.hall_of_fame.heading')" :intro="__('ui.contest.hall_of_fame.intro')">
        <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
            <section class="panel-card overflow-hidden" aria-labelledby="server-firsts-heading">
                <h2 id="server-firsts-heading" class="p-5 font-display text-2xl text-white sm:px-7">{{ __('ui.contest.hall_of_fame.server_firsts') }}</h2>
                <ul class="divide-y divide-white/6 border-t border-white/8">
                    @forelse ($serverFirsts as $serverFirst)
                        <li class="flex items-start justify-between gap-4 px-5 py-4 sm:px-7">
                            <div class="min-w-0">
                                <p class="text-sm text-silver">{{ $serverFirst['title'] }}</p>
                                <x-contest-character :name="$serverFirst['name']" :profile-url="$serverFirst['profileUrl']" class="mt-1 inline-block text-lg" />
                            </div>
                            <div class="shrink-0 text-right text-sm">
                                <p class="text-gold">{{ trans_choice('ui.contest.credits', $serverFirst['credits'], ['credits' => number_format($serverFirst['credits'])]) }}</p>
                                <time class="mt-1 block text-steel" datetime="{{ $serverFirst['achievedAt']->toAtomString() }}">{{ $serverFirst['achievedAt']->format('d.m.Y H:i') }}</time>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-steel">{{ __('ui.contest.hall_of_fame.no_firsts') }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="panel-card overflow-hidden" aria-labelledby="recent-winners-heading">
                <h2 id="recent-winners-heading" class="p-5 font-display text-2xl text-white sm:px-7">{{ __('ui.contest.hall_of_fame.recent_winners') }}</h2>
                <ul class="divide-y divide-white/6 border-t border-white/8">
                    @forelse ($recentWinners as $recentWinner)
                        <li class="flex items-start justify-between gap-4 px-5 py-4 sm:px-7">
                            <div class="min-w-0">
                                <a href="{{ route('rankings.weeks.show', $recentWinner['id']) }}" class="block text-sm text-silver underline-offset-4 hover:text-gold hover:underline">{{ $recentWinner['event'] }}</a>
                                <x-contest-character :name="$recentWinner['name']" :profile-url="$recentWinner['profileUrl']" class="mt-1 inline-block text-lg" />
                            </div>
                            <div class="shrink-0 text-right text-sm">
                                <p class="text-gold">{{ trans_choice('ui.contest.credits', $recentWinner['credits'], ['credits' => number_format($recentWinner['credits'])]) }}</p>
                                <time class="mt-1 block text-steel" datetime="{{ $recentWinner['endedAt']->toAtomString() }}">{{ $recentWinner['endedAt']->format('d.m.Y') }}</time>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-steel">{{ __('ui.contest.weeks.empty') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </x-contest-page>
@endsection
