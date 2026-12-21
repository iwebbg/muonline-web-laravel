@extends('layouts.app')

@section('title', __('ui.contest.week.title', ['event' => $week['event']]))

@section('content')
    <x-contest-page
        :heading="$week['event']"
        :intro="__('ui.contest.week.period', ['start' => $week['startedAt']->format('d.m.Y H:i'), 'end' => $week['endedAt']->format('d.m.Y H:i')])"
    >
        <a href="{{ route('rankings.weeks.index') }}" class="mt-8 inline-flex items-center gap-2 text-sm font-semibold text-gold hover:text-amber-200">
            <span aria-hidden="true">←</span> {{ __('ui.contest.week.back') }}
        </a>

        <section class="mt-6" aria-labelledby="paid-places-heading">
            <h2 id="paid-places-heading" class="font-display text-3xl text-white">{{ __('ui.contest.week.paid_places') }}</h2>
            <ol class="mt-4 grid gap-4 sm:grid-cols-3">
                @foreach ($paidPlaces as $paidPlace)
                    <li class="panel-card flex items-center gap-4 p-5">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl border border-gold/40 font-display text-xl text-gold">{{ $paidPlace['rank'] }}</span>
                        <div class="min-w-0">
                            <x-contest-character :name="$paidPlace['name']" :profile-url="$paidPlace['profileUrl']" class="block truncate text-lg" />
                            <p class="text-sm text-gold">{{ trans_choice('ui.contest.credits', $paidPlace['credits'], ['credits' => number_format($paidPlace['credits'])]) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="panel-card mt-6 overflow-hidden" aria-labelledby="full-table-heading">
            <h2 id="full-table-heading" class="p-5 text-xl font-semibold text-white sm:px-7">{{ __('ui.contest.week.full_table') }}</h2>
            <x-contest-table :places="$places" :empty-message="__('ui.contest.week.no_table')" />
        </section>
    </x-contest-page>
@endsection
