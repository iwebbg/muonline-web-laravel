@extends('layouts.app')

@section('title', $gameServerOnline
    ? __('ui.home.title_online', ['server' => $server['name']])
    : __('ui.home.title_offline', ['server' => $server['name']]))

@section('content')
    @php
        $meterTickCount = 28;
        $realmCapacity = max(1, (int) $server['capacity']);
        $occupancyRatio = min(1, ((int) $server['online']) / $realmCapacity);
        $litTickCount = (int) ceil($occupancyRatio * $meterTickCount);
    @endphp

    <section class="aether-hero">
        <div
            class="aether-hero-art"
            style="--hero-art: url('{{ asset('images/backgrounds/default.jpg') }}')"
            aria-hidden="true"
        ></div>
        <div class="shell aether-hero-grid">
        <div class="aether-hero-copy">
            <div class="eyebrow mb-7">
                <span @class(['status-dot', 'status-dot-server-offline' => ! $gameServerOnline])></span>
                {{ $websiteSettings->brandTitle }} · {{ $websiteSettings->brandSubtitle }}
            </div>

            <h1 class="aether-hero-title">
                <span class="block">{{ __('ui.home.hero_line_one') }}</span>
                <span class="text-gradient block">{{ __('ui.home.hero_line_two') }}</span>
            </h1>

            <p class="mt-8 max-w-xl text-lg leading-8 text-silver">
                {{ __('ui.home.intro') }}
            </p>

            <div class="mt-10 flex flex-wrap gap-3">
                <a href="{{ route('account.dashboard') }}" class="button button-primary button-large">{{ __('ui.home.start') }}</a>
                <a href="{{ route('rankings') }}" class="button button-ghost button-large">{{ __('ui.home.explore_rankings') }}</a>
            </div>
        </div>

        <div class="aether-hero-console relative mx-auto w-full max-w-xl lg:max-w-none">
            <div class="hero-orbit" aria-hidden="true"></div>
            <div class="realm-card" x-data="serverSwitcher()" x-on:keydown.escape.window="close()">
                <div class="relative mb-6">
                    <button
                        type="button"
                        class="flex w-full items-center justify-between gap-4 rounded-2xl border border-white/10 bg-black/25 px-4 py-3 text-left transition hover:border-gold/30"
                        x-on:click="toggle()"
                        x-bind:aria-expanded="open"
                        aria-controls="server-directory-menu"
                    >
                        <span class="min-w-0">
                            <span class="block text-[0.62rem] font-bold uppercase tracking-[0.18em] text-steel">{{ __('ui.home.selected_server') }}</span>
                            <span class="mt-1 block truncate font-semibold text-white">{{ $server['name'] }}</span>
                        </span>
                        <span class="text-gold transition" x-bind:class="open && 'rotate-180'" aria-hidden="true">⌄</span>
                    </button>

                    <div
                        id="server-directory-menu"
                        class="absolute left-0 right-0 top-full z-40 mt-2 overflow-hidden rounded-2xl border border-white/10 bg-[#0d1016]/95 p-2 shadow-2xl backdrop-blur-xl"
                        x-cloak
                        x-show="open"
                        x-transition.origin.top
                        x-on:click.outside="close()"
                    >
                        @foreach ($serverDirectory as $directoryServer)
                            <a
                                href="{{ $directoryServer['url'] }}"
                                @if (! $directoryServer['is_current']) rel="external" @endif
                                class="group flex items-center justify-between gap-4 rounded-xl px-3 py-3 transition hover:bg-white/[0.06]"
                            >
                                <span class="flex min-w-0 items-center gap-3">
                                    @if ($directoryServer['show_online_status'])
                                        <span @class([
                                            'size-2.5 shrink-0 rounded-full',
                                            'bg-steel/60' => ! $directoryServer['status_reachable'],
                                            'bg-emerald-300 shadow-[0_0_12px_rgba(110,231,183,.65)]' => $directoryServer['status_reachable'] && $directoryServer['is_online'],
                                            'bg-red-400 shadow-[0_0_12px_rgba(248,113,113,.5)]' => $directoryServer['status_reachable'] && ! $directoryServer['is_online'],
                                        ])></span>
                                    @endif
                                    <span class="min-w-0">
                                        <strong class="block truncate text-sm text-white group-hover:text-gold">{{ $directoryServer['name'] }}</strong>
                                        <span class="mt-0.5 block text-xs text-steel">{{ $directoryServer['version'] }} · {{ $directoryServer['experience'] }} · {{ $directoryServer['drop'] }}</span>
                                    </span>
                                </span>
                                @if ($directoryServer['show_online_users'])
                                    <span class="shrink-0 text-right">
                                        <strong class="block text-sm text-white">{{ $directoryServer['status_reachable'] ? number_format($directoryServer['online']) : '—' }}</strong>
                                        <span class="text-[0.58rem] uppercase tracking-widest text-steel">{{ $directoryServer['status_reachable'] ? __('ui.home.online_short') : __('ui.home.status_unavailable') }}</span>
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="kicker">{{ __('ui.home.live_realm') }}</p>
                        <h2 class="mt-2 font-display text-3xl font-bold text-white">{{ $server['name'] }}</h2>
                    </div>
                    <div @class(['online-badge', 'online-badge-offline' => ! $gameServerOnline])>
                        {{ $gameServerOnline ? __('ui.home.online') : __('ui.home.offline') }}
                    </div>
                </div>

                <div class="mt-10 flex items-end justify-between gap-6">
                    <div>
                        <p class="aether-readout">{{ $server['online'] }}</p>
                        <p class="mt-1 text-sm uppercase tracking-[0.2em] text-steel">{{ __('ui.home.characters_online') }}</p>
                    </div>
                    <p class="text-sm text-steel">{{ __('ui.home.of_capacity', ['capacity' => $server['capacity']]) }}</p>
                </div>

                <div class="aether-meter mt-5" role="img" aria-label="{{ $server['online'] }} / {{ $server['capacity'] }}">
                    @for ($tick = 0; $tick < $meterTickCount; $tick++)
                        <span @class(['aether-meter-tick', 'aether-meter-tick-on' => $tick < $litTickCount])></span>
                    @endfor
                </div>
            </div>

            @if ($socialLinks->count() > 1)
                <section class="relative mt-5 flex flex-wrap items-center justify-between gap-x-5 gap-y-3 px-2" aria-labelledby="community-heading">
                    <h3 id="community-heading" class="text-base font-medium text-silver">
                        <span aria-hidden="true">{{ __('ui.social.join') }}</span>
                        <span class="sr-only">{{ __('ui.social.server_on', ['server' => $server['name']]) }}</span>
                    </h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($socialLinks as $socialLink)
                            <a
                                href="{{ $socialLink->url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="group grid size-12 place-items-center rounded-xl border border-white/12 bg-white/[0.04] transition-colors hover:border-gold/35 hover:bg-gold/10 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold motion-reduce:transition-none"
                            >
                                <img src="{{ asset('images/social/'.$socialLink->type->value.'.svg') }}" alt="" class="size-6 opacity-90 brightness-0 invert transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 motion-reduce:transition-none">
                                <span class="sr-only">{{ $socialLink->type->label() }}@if ($socialLink->label) · {{ $socialLink->label }}@endif {{ __('ui.social.new_tab') }}</span>
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full right-0 z-50 mb-3 max-w-full break-words rounded-lg border border-white/10 bg-[#11141b] px-3 py-2 text-xs text-white opacity-0 shadow-xl transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 motion-reduce:transition-none">
                                    {{ $socialLink->type->label() }}@if ($socialLink->label) <span class="text-steel">· {{ $socialLink->label }}</span>@endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
        </div>
    </section>

    <section class="shell aether-telemetry-wrap" aria-label="{{ __('ui.home.live_realm') }}">
        <dl class="aether-telemetry">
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
    </section>

    <section class="shell aether-heroes" aria-hidden="true">
        @foreach (['dark-knight', 'dark-wizard', 'elf', 'dark-lord', 'slayer', 'summoner'] as $heroSlug)
            <div class="aether-hero-tile">
                <img src="{{ asset('themes/aether/heroes/'.$heroSlug.'.webp') }}" alt="" loading="lazy" width="560" height="840">
            </div>
        @endforeach
    </section>

    <section
        id="events"
        class="shell scroll-mt-28 py-14"
        x-data="eventSchedule({{ Js::from($events) }}, {{ Js::from($eventServerNow) }})"
    >
        <div class="section-heading">
            <div>
                <p class="kicker">{{ __('ui.home.events_kicker') }}</p>
                <h2>{{ __('ui.home.upcoming_events') }}</h2>
            </div>
            <a href="{{ route('events.index') }}" class="button button-ghost">
                {{ $additionalEventCount > 0
                    ? __('ui.home.view_more_events', ['count' => $additionalEventCount])
                    : __('ui.home.full_schedule') }}
            </a>
        </div>
        <x-event-cards :events="$events" />
    </section>

    <section id="rankings" class="shell scroll-mt-28 py-14" x-data="rankingBoard('players')">
        <div class="section-heading">
            <div>
                <p class="kicker">{{ __('ui.home.rankings_kicker') }}</p>
                <h2>{{ __('ui.home.realm_rankings') }}</h2>
            </div>
            <div class="segmented-control" role="tablist" aria-label="{{ __('ui.home.ranking_category') }}">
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

        <div class="mt-8">
            <div class="aether-podium" x-show="activeTab === 'players'" x-transition.opacity>
                @foreach (array_slice($rankings['players'], 0, 3) as $index => $player)
                    <article
                        @class([
                            'ranking-showcase-card',
                            'ranking-showcase-card-champion' => $index === 0,
                            'aether-podium-place-'.($index + 1),
                        ])
                    >
                        <a href="{{ route('characters.show', $player['name']) }}" aria-label="{{ $player['name'] }}" class="ranking-showcase-media block">
                            <img src="{{ $player['image'] }}" alt="{{ $player['class'] }}" loading="lazy">
                            <div class="ranking-medal">
                                <div>
                                    <span>{{ __('ui.home.rank') }}</span>
                                    <strong>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</strong>
                                </div>
                            </div>
                            @if ($player['online'])
                                <span class="ranking-showcase-online">
                                    <span class="status-dot status-dot-small"></span>
                                    {{ __('ui.home.online_status') }}
                                </span>
                            @endif
                        </a>
                        <div class="ranking-showcase-body">
                            <p class="kicker">{{ $player['class'] }}</p>
                            <h3 class="mt-2 truncate font-display text-3xl text-white"><a href="{{ route('characters.show', $player['name']) }}" class="transition hover:text-gold">{{ $player['name'] }}</a></h3>
                            <div class="ranking-showcase-metrics">
                                @if (isset($player['masterLevel']))
                                    <div x-data="{ entry: @js($player) }">
                                        <x-ranking-level />
                                    </div>
                                @else
                                    <div class="ranking-showcase-metric">
                                        <strong>{{ $player['level'] }}</strong>
                                        <span>{{ __('ui.home.level') }}</span>
                                    </div>
                                @endif
                                <div class="ranking-showcase-metric">
                                    <strong>{{ $player['resets'] }}</strong>
                                    <span>{{ __('ui.home.resets') }}</span>
                                </div>
                                <div class="ranking-showcase-metric">
                                    <strong>{{ $player['grand_resets'] }}</strong>
                                    <span>{{ __('ui.home.grand') }}</span>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="aether-podium" x-show="activeTab === 'guilds'" x-transition.opacity x-cloak>
                @foreach (array_slice($rankings['guilds'], 0, 3) as $index => $guild)
                    <a
                        href="{{ route('guilds.show', $guild['name']) }}"
                        @class([
                            'ranking-showcase-card ranking-showcase-guild',
                            'ranking-showcase-card-champion' => $index === 0,
                            'aether-podium-place-'.($index + 1),
                        ])
                    >
                        <div class="ranking-showcase-media">
                            <div class="ranking-medal">
                                <div>
                                    <span>{{ __('ui.home.rank') }}</span>
                                    <strong>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</strong>
                                </div>
                            </div>
                            <x-guild-mark :pixels="$guild['mark_colors']" :label="$guild['name']" />
                        </div>
                        <div class="ranking-showcase-body">
                            <p class="kicker">{{ __('ui.home.master', ['name' => $guild['master']]) }}</p>
                            <h3 class="mt-2 truncate font-display text-3xl text-white">{{ $guild['name'] }}</h3>
                            <div class="ranking-showcase-metrics ranking-showcase-metrics-two">
                                <div class="ranking-showcase-metric">
                                    <strong>{{ number_format($guild['score']) }}</strong>
                                    <span>{{ __('ui.home.score') }}</span>
                                </div>
                                <div class="ranking-showcase-metric">
                                    <strong>{{ $guild['members'] }}</strong>
                                    <span>{{ __('ui.home.members') }}</span>
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-7 text-center">
                <a href="{{ route('rankings') }}" class="button button-ghost button-large">
                    {{ __('ui.home.explore_rankings') }}
                </a>
            </div>
        </div>
    </section>

    @if ($latestNews->isNotEmpty())
        <section class="shell py-14 lg:pb-20">
            <div class="section-heading">
                <div>
                    <p class="kicker">{{ __('ui.home.news_kicker') }}</p>
                    <h2>{{ __('ui.home.latest_news') }}</h2>
                </div>
                <a href="{{ route('news.index') }}" class="button button-ghost">
                    {{ __('ui.home.view_all_news') }}
                </a>
            </div>

            <div class="aether-news-grid mt-8">
                @foreach ($latestNews as $newsIndex => $post)
                    <article @class(['panel-card flex flex-col', 'aether-news-lead p-7 sm:p-9' => $newsIndex === 0, 'p-6' => $newsIndex > 0])>
                        <time class="kicker" datetime="{{ $post->published_at?->toAtomString() }}">
                            {{ $post->published_at?->translatedFormat('d M Y') }}
                        </time>
                        <h3 @class(['mt-4 font-display font-bold text-white', 'text-4xl sm:text-5xl' => $newsIndex === 0, 'text-2xl' => $newsIndex > 0])>
                            {{ $post->localizedTitle(app()->getLocale()) }}
                        </h3>
                        <p class="mt-4 flex-1 leading-7 text-silver">
                            {{ $post->localizedExcerpt(app()->getLocale()) }}
                        </p>
                        <a href="{{ route('news.show', $post->slug) }}" class="mt-6 inline-flex items-center gap-2 font-semibold text-gold hover:text-amber-200">
                            {{ __('ui.news.read_more') }} <span aria-hidden="true">→</span>
                        </a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="shell">
        <div class="aether-cta">
            <div class="aether-cta-art" style="--cta-art: url('{{ asset('images/backgrounds/default.jpg') }}')" aria-hidden="true"></div>
            <div class="relative max-w-2xl">
                <h2 class="aether-cta-title">
                    {{ __('ui.home.hero_line_one') }}
                    <span class="text-gradient">{{ __('ui.home.hero_line_two') }}</span>
                </h2>
                <p class="mt-4 text-lg leading-8 text-silver">{{ __('ui.home.intro') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('account.dashboard') }}" class="button button-primary button-large">{{ __('ui.home.start') }}</a>
                    <a href="{{ route('downloads.index') }}" class="button button-ghost button-large">{{ __('ui.navigation.downloads') }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
