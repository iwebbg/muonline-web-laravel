@extends('layouts.app')

@section('title', __('ui.contest.current.title'))

@section('content')
    <x-contest-page :heading="__('ui.contest.current.heading')" :intro="__('ui.contest.prizes')">
        @if ($tables === [])
            <p class="panel-card mt-6 p-10 text-center text-lg text-silver">{{ __('ui.contest.current.not_chosen') }}</p>
        @else
            <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
                @foreach ($tables as $table)
                    <section class="panel-card overflow-hidden" aria-labelledby="contest-event-{{ $loop->index }}">
                        <div class="p-5 sm:px-7">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                                <h2 id="contest-event-{{ $loop->index }}" class="font-display text-2xl text-white">{{ $table['event'] }}</h2>
                                <p class="text-sm text-steel">{{ __('ui.contest.current.since', ['date' => $table['startedAt']->format('d.m.Y H:i')]) }}</p>
                            </div>
                            @if ($table['rules'] !== null)
                                <p class="mt-2 text-sm leading-6 text-silver">{{ $table['rules'] }}</p>
                            @endif
                        </div>
                        <x-contest-table :places="$table['places']" :empty-message="__('ui.contest.current.no_results')" />
                    </section>
                @endforeach
            </div>
        @endif
    </x-contest-page>
@endsection
