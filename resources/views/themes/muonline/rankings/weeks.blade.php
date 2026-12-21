@extends('layouts.app')

@section('title', __('ui.contest.weeks.title'))

@section('content')
    <x-contest-page :heading="__('ui.contest.weeks.heading')" :intro="__('ui.contest.weeks.intro')">
        <section class="panel-card mt-6 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-white/8 text-xs text-steel">
                        <tr>
                            <th scope="col" class="px-3 py-3 pl-5 sm:pl-7">{{ __('ui.contest.columns.event') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('ui.contest.columns.week') }}</th>
                            <th scope="col" class="px-3 py-3 pr-5 sm:pr-7">{{ __('ui.contest.columns.winner') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/6">
                        @forelse ($weeks as $week)
                            <tr>
                                <td class="px-3 py-4 pl-5 sm:pl-7"><a href="{{ route('rankings.weeks.show', $week['id']) }}" class="font-semibold text-gold underline-offset-4 hover:underline">{{ $week['event'] }}</a></td>
                                <td class="px-3 py-4 text-silver"><span class="whitespace-nowrap">{{ $week['startedAt']->format('d.m.Y') }} –</span> <span class="whitespace-nowrap">{{ $week['endedAt']->format('d.m.Y') }}</span></td>
                                <td class="px-3 py-4 pr-5 sm:pr-7"><x-contest-character :name="$week['name']" :profile-url="$week['profileUrl']" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-10 text-center text-steel">{{ __('ui.contest.weeks.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($weeks->hasPages())
                <div class="border-t border-white/8 p-5">{{ $weeks->links() }}</div>
            @endif
        </section>
    </x-contest-page>
@endsection
