@props(['events'])

<section id="weekly-contest" class="shell scroll-mt-28 py-10" aria-labelledby="weekly-contest-heading">
    <div class="panel-card p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-4">
            <div>
                <h2 id="weekly-contest-heading" class="font-display text-3xl leading-tight text-white">{{ __('ui.contest.home.heading') }}</h2>
                <p class="mt-2 text-silver">{{ __('ui.contest.prizes') }}</p>
            </div>
            <a href="{{ route('rankings.contest') }}" class="button button-ghost">{{ __('ui.contest.home.open') }}</a>
        </div>

        <dl class="mt-6 grid gap-x-10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($events as $event)
                <div class="flex items-baseline justify-between gap-4 border-t border-white/8 py-3">
                    <dt class="text-silver">{{ $event['event'] }}</dt>
                    <dd class="min-w-0 text-right">
                        @if ($event['leader'] !== null)
                            <x-contest-character :name="$event['leader']['name']" :profile-url="$event['leader']['profileUrl']" />
                            <span class="ml-2 whitespace-nowrap text-sm tabular-nums text-steel">{{ trans_choice('ui.contest.points', $event['leader']['points'], ['points' => number_format($event['leader']['points'])]) }}</span>
                        @else
                            <span class="text-steel">{{ __('ui.contest.home.no_leader') }}</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>
