@extends('layouts.app')

@section('title', $gameServerOnline
    ? __('ui.home.title_online', ['server' => $server['name']])
    : __('ui.home.title_offline', ['server' => $server['name']]))

@section('content')
    @php
        $ladderLength = 5;
        $realmCapacity = max(1, (int) $server['capacity']);
        $occupancyPercent = min(100, (int) round(((int) $server['online'] / $realmCapacity) * 100));
    @endphp

    <section class="devias-hero">
        <div class="devias-snowfall" aria-hidden="true"></div>
        <div class="shell">
            <div class="devias-hero-copy">
                <h1 class="devias-hero-title">
                    {{ __('ui.home.hero_line_one') }}
                    {{ $websiteSettings->brandTitle }}
                </h1>

                <p class="mt-5 max-w-lg text-lg leading-8">{{ __('ui.home.intro') }}</p>

                <x-launch-countdown :launch-at="$websiteSettings->launchAt" class="mt-6" />

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('account.dashboard') }}" class="button button-primary button-large">{{ __('ui.home.start') }}</a>
                    <x-play-online-button :url="$websiteSettings->webClientUrl" class="button-large" />
                </div>
            </div>
        </div>
    </section>

    <section class="shell devias-ledger-wrap" aria-label="{{ __('ui.home.live_realm') }}">
        <div
            class="devias-ledger"
            x-data="serverStatusBoard(@js($serverDirectory), @js(__('ui.home.server_board')))"
        >
            <div>
                <span class="block text-sm text-steel">{{ __('ui.home.live_realm') }}</span>
                <span class="mt-0.5 block truncate text-lg font-semibold" x-text="selectedServer.name">{{ $server['name'] }}</span>
                <span
                    @class(['online-badge mt-3 inline-block', 'online-badge-offline' => ! $gameServerOnline])
                    x-show="statusBadge().visible"
                    x-bind:class="{ 'online-badge-offline': statusBadge().offline }"
                    x-text="statusBadge().text"
                >
                    {{ $gameServerOnline ? __('ui.home.online') : __('ui.home.offline') }}
                </span>

                @if (count($serverDirectory) > 1)
                    <x-server-directory-tabs :servers="$serverDirectory" class="mt-4" />
                @endif
            </div>

            <div
                @if (count($serverDirectory) > 1)
                    id="server-status-panel"
                    role="tabpanel"
                    aria-live="polite"
                    x-bind:aria-labelledby="'server-tab-' + selectedIndex"
                @endif
            >
                <p class="flex items-baseline gap-2">
                    <strong class="devias-online-count" x-text="onlineCountText()">{{ $server['online'] }}</strong>
                    <span class="text-sm text-steel" x-text="capacityText()">{{ __('ui.home.of_capacity', ['capacity' => $server['capacity']]) }}</span>
                </p>
                <p class="mt-1 text-sm text-silver">{{ __('ui.home.characters_online') }}</p>
                <div class="devias-meter mt-3" aria-hidden="true">
                    <span style="width: {{ $occupancyPercent }}%" x-bind:style="{ width: occupancyPercent() + '%' }"></span>
                </div>

                @if (count($serverDirectory) > 1)
                    <x-server-website-link :servers="$serverDirectory" class="mt-4" />
                @endif
            </div>

            <dl class="devias-figures">
                <div>
                    <dt>{{ __('ui.home.experience') }}</dt>
                    <dd>{{ $server['experience'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('ui.home.drop') }}</dt>
                    <dd>{{ $server['drop'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('ui.home.accounts') }}</dt>
                    <dd>{{ number_format($server['accounts']) }}</dd>
                </div>
                <div>
                    <dt>{{ __('ui.home.characters') }}</dt>
                    <dd>{{ number_format($server['characters']) }}</dd>
                </div>
                <div>
                    <dt>{{ __('ui.home.guilds') }}</dt>
                    <dd>{{ number_format($server['guilds']) }}</dd>
                </div>
            </dl>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-5">
            <x-hosting-banner :enabled="$websiteSettings->hostingBannerEnabled" />

            @if ($socialLinks->isNotEmpty())
                <section class="flex flex-wrap items-center gap-4" aria-labelledby="community-heading">
                    <h2 id="community-heading" class="text-silver">
                        <span aria-hidden="true">{{ __('ui.social.join') }}</span>
                        <span class="sr-only">{{ __('ui.social.server_on', ['server' => $server['name']]) }}</span>
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($socialLinks as $socialLink)
                            <a
                                href="{{ $socialLink->url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="devias-social"
                                title="{{ $socialLink->type->label() }}{{ $socialLink->label ? ' · '.$socialLink->label : '' }}"
                            >
                                <img src="{{ asset('images/social/'.$socialLink->type->value.'.svg') }}" alt="">
                                <span class="sr-only">{{ $socialLink->type->label() }}@if ($socialLink->label) · {{ $socialLink->label }}@endif {{ __('ui.social.new_tab') }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </section>

    <div class="shell devias-board">
        <section id="rankings" class="scroll-mt-28" x-data="rankingBoard('players')">
            <div class="section-heading">
                <h2>{{ __('ui.home.realm_rankings') }}</h2>
                <div class="segmented-control w-fit" role="tablist" aria-label="{{ __('ui.home.ranking_category') }}">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'players'"
                        :class="activeTab === 'players' && 'segmented-control-active'"
                        @click="selectTab('players')"
                    >{{ __('ui.home.top_players') }}</button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'guilds'"
                        :class="activeTab === 'guilds' && 'segmented-control-active'"
                        @click="selectTab('guilds')"
                    >{{ __('ui.home.top_guilds') }}</button>
                </div>
            </div>

            <ol class="devias-ladder" x-show="activeTab === 'players'">
                @foreach (array_slice($rankings['players'], 0, $ladderLength) as $index => $player)
                    <li @class(['devias-ladder-row', 'devias-ladder-leader' => $index === 0])>
                        @if ($index > 0)
                            <span class="devias-rank">{{ $index + 1 }}</span>
                        @endif
                        <img src="{{ $player['image'] }}" alt="" class="devias-ladder-portrait" style="object-position: {{ $player['imagePosition'] ?? 'center top' }}" loading="lazy">
                        @if ($index === 0)
                            <span class="devias-rank">1</span>
                        @endif
                        <div @class(['contents' => $index > 0, 'min-w-0 py-4 pr-4' => $index === 0])>
                            <div class="min-w-0">
                                <h3 @class(['truncate font-semibold', 'font-display text-3xl' => $index === 0])>
                                    <a href="{{ route('characters.show', $player['name']) }}" class="hover:text-gold">{{ $player['name'] }}</a>
                                </h3>
                                <p class="flex items-center gap-2 text-sm text-steel">
                                    <span class="truncate">{{ $player['class'] }}</span>
                                    @if ($player['online'])
                                        <span class="status-dot status-dot-small"></span>
                                        <span class="sr-only">{{ __('ui.home.online_status') }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="devias-ladder-metrics">
                                @if (isset($player['masterLevel']))
                                    <div x-data="{ entry: @js($player) }">
                                        <x-ranking-level compact />
                                    </div>
                                @else
                                    <div><strong>{{ $player['level'] }}</strong><span>{{ __('ui.home.level') }}</span></div>
                                @endif
                                <div><strong>{{ $player['resets'] }}</strong><span>{{ __('ui.home.resets') }}</span></div>
                                <div class="devias-metric-optional"><strong>{{ $player['grand_resets'] }}</strong><span>{{ __('ui.home.grand') }}</span></div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>

            <ol class="devias-ladder" x-show="activeTab === 'guilds'" x-cloak>
                @foreach (array_slice($rankings['guilds'], 0, $ladderLength) as $index => $guild)
                    <li @class(['devias-ladder-row', 'devias-ladder-leader' => $index === 0])>
                        @if ($index > 0)
                            <span class="devias-rank">{{ $index + 1 }}</span>
                            <x-guild-mark :pixels="$guild['mark_colors']" :label="$guild['name']" />
                        @else
                            <div class="devias-ladder-emblem">
                                <x-guild-mark :pixels="$guild['mark_colors']" :label="$guild['name']" />
                            </div>
                            <span class="devias-rank">1</span>
                        @endif
                        <div @class(['contents' => $index > 0, 'min-w-0 py-4 pr-4' => $index === 0])>
                            <div class="min-w-0">
                                <h3 @class(['truncate font-semibold', 'font-display text-3xl' => $index === 0])>
                                    <a href="{{ route('guilds.show', $guild['name']) }}" class="hover:text-gold">{{ $guild['name'] }}</a>
                                </h3>
                                <p class="truncate text-sm text-steel">{{ __('ui.home.master', ['name' => $guild['master']]) }}</p>
                            </div>
                            <div class="devias-ladder-metrics">
                                <div><strong>{{ number_format($guild['score']) }}</strong><span>{{ __('ui.home.score') }}</span></div>
                                <div><strong>{{ $guild['members'] }}</strong><span>{{ __('ui.home.members') }}</span></div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>

            <a href="{{ route('rankings') }}" class="button button-ghost mt-4">{{ __('ui.home.explore_rankings') }}</a>
        </section>

        <section
            id="events"
            class="scroll-mt-28"
            x-data="eventSchedule({{ Js::from($events) }}, {{ Js::from($eventServerNow) }})"
        >
            <div class="section-heading">
                <h2>{{ __('ui.home.upcoming_events') }}</h2>
            </div>

            <ul class="devias-timetable">
                @foreach ($events as $eventIndex => $event)
                    <li>
                        <div class="min-w-0">
                            <h3 class="font-semibold">{{ $event['name'] }}</h3>
                            <p class="text-sm text-steel">{{ $event['location'] }}</p>
                        </div>
                        <p class="devias-timetable-count">
                            <span class="block text-xs font-normal text-steel">{{ __('ui.home.opens_in') }}</span>
                            <span x-text="formattedCountdown(events[{{ $eventIndex }}])">--:--</span>
                        </p>
                        <span
                            class="devias-timetable-progress"
                            :style="`width: ${progressPercent(events[{{ $eventIndex }}])}%`"
                            aria-hidden="true"
                        ></span>
                    </li>
                @endforeach
            </ul>

            <a href="{{ route('events.index') }}" class="button button-ghost mt-4">
                {{ $additionalEventCount > 0
                    ? __('ui.home.view_more_events', ['count' => $additionalEventCount])
                    : __('ui.home.full_schedule') }}
            </a>
        </section>
    </div>

    @if ($pollCard !== null)
        <div class="shell py-10">
            <x-poll-card :poll="$pollCard" />
        </div>
    @endif

    @if ($weeklyContest !== [])
        <x-weekly-contest-home :events="$weeklyContest" />
    @endif

    @if ($inviteProgram !== null)
        <x-invite-friend-home :program="$inviteProgram" />
    @endif

    @if ($hallOfFame !== null && $hallOfFame['heroes'] !== [])
        <x-hall-of-fame-home :hall-of-fame="$hallOfFame" />
    @endif

    @if ($latestNews->isNotEmpty())
        <section class="shell pt-12">
            <div class="section-heading">
                <h2>{{ __('ui.home.latest_news') }}</h2>
                <a href="{{ route('news.index') }}" class="button button-ghost w-fit">{{ __('ui.home.view_all_news') }}</a>
            </div>

            <ul class="devias-dispatches">
                @foreach ($latestNews as $post)
                    <li class="devias-dispatch">
                        <time class="text-sm text-steel" datetime="{{ $post->published_at?->toAtomString() }}">
                            {{ $post->published_at?->translatedFormat('d M Y') }}
                        </time>
                        <div>
                            <h3 class="font-display text-2xl">{{ $post->localizedTitle(app()->getLocale()) }}</h3>
                            <p class="mt-1 max-w-3xl leading-7 text-silver">{{ $post->localizedExcerpt(app()->getLocale()) }}</p>
                        </div>
                        <a href="{{ route('news.show', $post->slug) }}" class="font-semibold text-gold underline-offset-4 hover:underline">
                            {{ __('ui.news.read_more') }}<span class="sr-only">: {{ $post->localizedTitle(app()->getLocale()) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
