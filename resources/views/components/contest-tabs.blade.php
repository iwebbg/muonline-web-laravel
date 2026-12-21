{{-- Links to the contest pages, shown at the end of the ranking tabs when the game server runs a contest. --}}
@inject('contestBoard', 'App\Game\Rankings\WeeklyContestBoard')

@if ($contestBoard->isAvailable())
    @foreach ([
        'rankings.contest' => ['label' => __('ui.contest.tabs.current'), 'active' => request()->routeIs('rankings.contest')],
        'rankings.weeks.index' => ['label' => __('ui.contest.tabs.weeks'), 'active' => request()->routeIs('rankings.weeks.*')],
        'rankings.hall-of-fame' => ['label' => __('ui.contest.tabs.hall_of_fame'), 'active' => request()->routeIs('rankings.hall-of-fame')],
    ] as $routeName => $contestTab)
        <a
            href="{{ route($routeName) }}"
            @class([
                'flex-1 whitespace-nowrap rounded-xl px-5 py-3 text-center text-sm font-semibold transition sm:flex-none',
                'bg-white/10 text-white shadow-lg' => $contestTab['active'],
                'text-steel hover:text-white' => ! $contestTab['active'],
            ])
            @if ($contestTab['active']) aria-current="page" @endif
        >{{ $contestTab['label'] }}</a>
    @endforeach
@endif
