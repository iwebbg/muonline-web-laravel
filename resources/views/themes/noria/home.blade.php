@inject('moduleManager', 'App\Modules\ModuleManager')
@inject('versionProfile', 'App\Game\Versions\Contracts\GameVersionProfile')
@extends('layouts.app')

@section('title', $gameServerOnline
    ? __('ui.home.title_online', ['server' => $server['name']])
    : __('ui.home.title_offline', ['server' => $server['name']]))

@section('content')
    @php
        $tableLength = 10;
        $realmCapacity = max(1, (int) $server['capacity']);
        $occupancyPercent = min(100, (int) round(((int) $server['online'] / $realmCapacity) * 100));
        $registrationEnabled = $moduleManager->enabled(\App\Modules\ServerModule::Registration);
        $awaitsOpening = $websiteSettings->launchAt?->isFuture() ?? false;
        $leadPost = $latestNews->first();
        $classDefinitions = collect($versionProfile->classes());
        $startingClasses = $classDefinitions->where('evolutionTier', 1)->unique('family')->values();
        $highestAttribute = 1;

        foreach ($startingClasses as $startingClass) {
            foreach ($versionProfile->statsForClass($startingClass->code) as $attribute) {
                $highestAttribute = max(
                    $highestAttribute,
                    $versionProfile->baseStatsForClass($startingClass->code)->toArray()[$attribute->key] ?? 0,
                );
            }
        }

        /* A Noria colour variant ships recoloured art under its own slug; whatever it lacks comes from Noria. */
        $noriaAsset = static function (string $file) use ($activeTheme): string {
            $variantFile = 'themes/'.$activeTheme['slug'].'/'.$file;

            return asset(is_file(public_path($variantFile)) ? $variantFile : 'themes/noria/'.$file);
        };

        /* Class art ships as cut-outs with the theme; a class without one keeps its original portrait. */
        $heroImage = static function (string $portrait): string {
            $cutout = 'themes/noria/heroes/'.str_replace('muonline-web-', '', pathinfo($portrait, PATHINFO_FILENAME)).'.webp';

            return is_file(public_path($cutout)) ? asset($cutout) : asset($portrait);
        };
    @endphp

    <section class="noria-hero">
        <div class="noria-hero-art" aria-hidden="true"></div>
        <div class="shell noria-hero-copy">
            @if ($awaitsOpening)
                <h1 class="noria-hero-title noria-hero-accent">{{ __('ui.home.grand_opening') }}</h1>
                <x-launch-countdown :launch-at="$websiteSettings->launchAt" :show-label="false" class="mx-auto mt-5" />
            @else
                <h1 class="noria-hero-title">
                    <span class="block">{{ __('ui.home.hero_line_one') }}</span>
                    <span class="noria-hero-accent block">{{ $websiteSettings->brandTitle }}</span>
                </h1>
            @endif
            <p class="mx-auto mt-5 max-w-2xl text-lg leading-8 text-mist">{{ __('ui.home.intro') }}</p>
            <div class="mt-7 flex flex-wrap justify-center gap-3">
                <a href="{{ route('account.dashboard') }}" class="button button-primary button-large">{{ __('ui.home.start') }}</a>
                <x-play-online-button :url="$websiteSettings->webClientUrl" class="button-large" />
            </div>
        </div>
    </section>

    <section class="shell noria-gates" aria-label="{{ __('ui.home.live_realm') }}">
        <a href="{{ route('downloads.index') }}" class="noria-gate noria-gate-download">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14" /></svg>
            <span>
                <strong>{{ __('ui.navigation.downloads') }}</strong>
                <span>{{ __('ui.downloads.categories.client') }}</span>
            </span>
        </a>
        @if ($registrationEnabled && ! auth('web')->check())
            <a href="{{ route('register') }}" class="noria-gate noria-gate-register">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 19 9-9M14 10l5-6-1 7-4-1ZM4 14l6 6M7 17l-3 3" /></svg>
                <span>
                    <strong>{{ __('ui.navigation.register') }}</strong>
                    <span>{{ __('ui.registration.form_heading') }}</span>
                </span>
            </a>
        @else
            <a href="{{ route('account.dashboard') }}" class="noria-gate noria-gate-register">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5" /><path d="M5 20a7 7 0 0 1 14 0" /></svg>
                <span>
                    <strong>{{ __('ui.navigation.account') }}</strong>
                    <span>{{ __('ui.navigation.account_panel') }}</span>
                </span>
            </a>
        @endif
        @if (count($serverDirectory) > 1)
            <section
                class="noria-gate noria-gate-server noria-server-slider"
                aria-roledescription="carousel"
                aria-label="{{ __('ui.home.all_servers', ['count' => count($serverDirectory)]) }}"
                x-data="serverStatusBoard(@js($serverDirectory), @js(__('ui.home.server_board')))"
                x-on:keydown.right="showAdjacentServer(1)"
                x-on:keydown.left="showAdjacentServer(-1)"
                x-on:touchstart.passive="startSwipe($event)"
                x-on:touchend="finishSwipe($event)"
            >
                <button type="button" class="noria-server-arrow" x-on:click="showAdjacentServer(-1)" aria-label="{{ __('ui.home.previous_server') }}">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12.5 5-5 5 5 5" /></svg>
                </button>
                <div class="noria-server-slides" aria-live="polite">
                    @foreach ($serverDirectory as $serverIndex => $directoryServer)
                        @php
                            $showsStatus = $directoryServer['is_current'] || $directoryServer['show_online_status'];
                            $showsCount = $directoryServer['is_current'] || ($directoryServer['show_online_users'] && $directoryServer['status_reachable']);
                            $serverCapacity = max(1, (int) $directoryServer['capacity']);
                            $serverOccupancyPercent = $showsCount ? min(100, (int) round(((int) $directoryServer['online'] / $serverCapacity) * 100)) : 0;
                            $serverBadgeKey = match (true) {
                                ! $directoryServer['status_reachable'] => 'unavailable',
                                (bool) $directoryServer['is_online'] => 'online',
                                default => 'offline',
                            };
                        @endphp
                        <div
                            class="noria-server-slide"
                            role="group"
                            aria-roledescription="slide"
                            aria-label="{{ $directoryServer['name'] }}"
                            @unless ($directoryServer['is_current']) x-cloak @endunless
                            x-show="isSelected({{ $serverIndex }})"
                            x-bind:class="slideDirection === 'next' ? 'noria-slide-from-next' : 'noria-slide-from-previous'"
                        >
                            <span class="flex items-center justify-between gap-3">
                                <span class="min-w-0">
                                    @if ($directoryServer['is_current'])
                                        <span class="noria-server-here">{{ __('ui.home.this_server') }}</span>
                                    @endif
                                    <span class="block truncate font-display text-lg text-white">{{ $directoryServer['name'] }}</span>
                                </span>
                                @if ($showsStatus)
                                    <span @class(['online-badge shrink-0', 'online-badge-offline' => $serverBadgeKey !== 'online'])>{{ __('ui.home.server_board.'.$serverBadgeKey) }}</span>
                                @endif
                            </span>
                            <span class="noria-meter" aria-hidden="true"><span style="width: {{ $serverOccupancyPercent }}%"></span></span>
                            <span class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-sm text-silver">
                                <span>
                                    @if ($showsCount)
                                        <strong class="text-gold">{{ number_format((int) $directoryServer['online']) }}</strong> {{ __('ui.home.of_capacity', ['capacity' => $directoryServer['capacity']]) }} {{ __('ui.home.characters_online') }}
                                    @else
                                        {{ $directoryServer['version'] }} · {{ $directoryServer['experience'] }} · {{ $directoryServer['drop'] }}
                                    @endif
                                </span>
                                @unless ($directoryServer['is_current'])
                                    <a href="{{ $directoryServer['url'] }}" rel="external" class="noria-server-visit">{{ __('ui.home.visit_site') }} <span aria-hidden="true">→</span></a>
                                @endunless
                            </span>
                        </div>
                    @endforeach
                </div>

                <button type="button" class="noria-server-arrow" x-on:click="showAdjacentServer(1)" aria-label="{{ __('ui.home.next_server') }}">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m7.5 5 5 5-5 5" /></svg>
                </button>
                <div class="noria-server-dots">
                    @foreach ($serverDirectory as $serverIndex => $directoryServer)
                        <button
                            type="button"
                            @class(['noria-server-dot', 'noria-server-dot-active' => $directoryServer['is_current']])
                            x-bind:class="{ 'noria-server-dot-active': isSelected({{ $serverIndex }}) }"
                            x-on:click="showServer({{ $serverIndex }})"
                            aria-label="{{ $directoryServer['name'] }}"
                            aria-current="{{ $directoryServer['is_current'] ? 'true' : 'false' }}"
                            x-bind:aria-current="isSelected({{ $serverIndex }}) ? 'true' : 'false'"
                        ></button>
                    @endforeach
                </div>
            </section>
        @else
            <div class="noria-gate noria-gate-server">
                <div class="noria-server-status">
                    <span class="flex items-center justify-between gap-3">
                        <span class="sr-only">{{ __('ui.home.live_realm') }}</span>
                        <span class="truncate font-display text-lg text-white">{{ $server['name'] }}</span>
                        <span @class(['online-badge shrink-0', 'online-badge-offline' => ! $gameServerOnline])>{{ $gameServerOnline ? __('ui.home.online') : __('ui.home.offline') }}</span>
                    </span>
                    <span class="noria-meter" aria-hidden="true"><span style="width: {{ $occupancyPercent }}%"></span></span>
                    <span class="text-sm text-silver"><strong class="text-gold">{{ $server['online'] }}</strong> {{ __('ui.home.of_capacity', ['capacity' => $server['capacity']]) }} {{ __('ui.home.characters_online') }}</span>
                </div>
            </div>
        @endif
    </section>

    <section class="shell">
        <dl class="noria-figures">
            <div><dt>{{ __('ui.home.experience') }}</dt><dd>{{ $server['experience'] }}</dd></div>
            <div><dt>{{ __('ui.home.drop') }}</dt><dd>{{ $server['drop'] }}</dd></div>
            <div><dt>{{ __('ui.home.accounts') }}</dt><dd>{{ number_format($server['accounts']) }}</dd></div>
            <div><dt>{{ __('ui.home.characters') }}</dt><dd>{{ number_format($server['characters']) }}</dd></div>
            <div><dt>{{ __('ui.home.guilds') }}</dt><dd>{{ number_format($server['guilds']) }}</dd></div>
        </dl>
    </section>

    <div class="shell noria-columns">
        @if ($leadPost !== null)
            <section class="noria-panel noria-news">
                <header class="noria-panel-heading">
                    <h2>{{ __('ui.home.latest_news') }}</h2>
                    <a href="{{ route('news.index') }}">{{ __('ui.home.view_all_news') }}</a>
                </header>
                <article class="noria-lead">
                    <time datetime="{{ $leadPost->published_at?->toAtomString() }}">{{ $leadPost->published_at?->translatedFormat('d M Y') }}</time>
                    <h3>{{ $leadPost->localizedTitle(app()->getLocale()) }}</h3>
                    <p>{{ $leadPost->localizedExcerpt(app()->getLocale()) }}</p>
                    <a href="{{ route('news.show', $leadPost->slug) }}" class="button button-primary">{{ __('ui.news.read_more') }}</a>
                </article>
                @if ($latestNews->count() > 1)
                    <ul class="noria-news-list">
                        @foreach ($latestNews->skip(1) as $post)
                            <li>
                                <time datetime="{{ $post->published_at?->toAtomString() }}">{{ $post->published_at?->translatedFormat('d M Y') }}</time>
                                <a href="{{ route('news.show', $post->slug) }}">{{ $post->localizedTitle(app()->getLocale()) }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        <section
            id="events"
            class="noria-panel scroll-mt-28"
            x-data="eventSchedule({{ Js::from($events) }}, {{ Js::from($eventServerNow) }})"
        >
            <header class="noria-panel-heading">
                <h2>{{ __('ui.home.upcoming_events') }}</h2>
            </header>
            <ul class="noria-events">
                @foreach ($events as $eventIndex => $event)
                    <li>
                        <div class="flex items-center justify-between gap-4">
                            <div class="min-w-0">
                                <h3>{{ $event['name'] }}</h3>
                                <p class="text-sm text-steel">{{ $event['location'] }}</p>
                            </div>
                            <p class="shrink-0 text-right">
                                <span class="block text-xs text-steel">{{ __('ui.home.opens_in') }}</span>
                                <strong class="noria-countdown" x-text="formattedCountdown(events[{{ $eventIndex }}])">--:--</strong>
                            </p>
                        </div>
                        <div class="noria-meter mt-3" aria-hidden="true"><span :style="`width: ${progressPercent(events[{{ $eventIndex }}])}%`"></span></div>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('events.index') }}" class="button button-ghost mt-auto w-full">
                {{ $additionalEventCount > 0
                    ? __('ui.home.view_more_events', ['count' => $additionalEventCount])
                    : __('ui.home.full_schedule') }}
            </a>
        </section>
    </div>

    <section id="rankings" class="noria-rankings scroll-mt-28" aria-labelledby="rankings-heading">
        <div class="shell">
            <h2 id="rankings-heading" class="noria-title">{{ __('ui.home.realm_rankings') }}</h2>
            <div class="noria-tables">
                <div class="noria-panel noria-ranking">
                    <img
                        src="{{ $noriaAsset('top-players.webp') }}"
                        alt=""
                        width="1440"
                        height="640"
                        class="noria-ranking-scene"
                        loading="lazy"
                    >
                    <h3 class="noria-ranking-title">{{ __('ui.home.top_players') }}</h3>
                    <table class="noria-table">
                        <thead>
                            <tr>
                                <th scope="col"><span class="sr-only">{{ __('ui.home.rank') }}</span>#</th>
                                <th scope="col">{{ __('ui.home.characters') }}</th>
                                <th scope="col">{{ __('ui.home.level') }}</th>
                                <th scope="col">{{ __('ui.home.resets') }}</th>
                                <th scope="col" class="noria-optional">{{ __('ui.home.grand') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (array_slice($rankings['players'], 0, $tableLength) as $index => $player)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <a href="{{ route('characters.show', $player['name']) }}">{{ $player['name'] }}</a>
                                        <span class="noria-class">{{ $player['class_abbreviation'] }}</span>
                                        @if ($player['online'])
                                            <span class="status-dot status-dot-small inline-block"></span><span class="sr-only">{{ __('ui.home.online_status') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (isset($player['masterLevel']))
                                            <div x-data="{ entry: @js($player) }"><x-ranking-level compact :show-label="false" /></div>
                                        @else
                                            {{ $player['level'] }}
                                        @endif
                                    </td>
                                    <td>{{ $player['resets'] }}</td>
                                    <td class="noria-optional">{{ $player['grand_resets'] }}</td>
                                </tr>
                            @empty
                                <tr class="noria-table-empty">
                                    <td colspan="5">{{ __('ui.home.no_ranked_players') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <a href="{{ route('rankings') }}" class="button button-primary mx-auto mt-auto">{{ __('ui.home.explore_rankings') }}</a>
                </div>

                <div class="noria-panel noria-ranking">
                    <img
                        src="{{ $noriaAsset('top-guilds.webp') }}"
                        alt=""
                        width="1440"
                        height="640"
                        class="noria-ranking-scene"
                        loading="lazy"
                    >
                    <h3 class="noria-ranking-title">{{ __('ui.home.top_guilds') }}</h3>
                    <table class="noria-table">
                        <thead>
                            <tr>
                                <th scope="col"><span class="sr-only">{{ __('ui.home.rank') }}</span>#</th>
                                <th scope="col">{{ __('ui.home.guilds') }}</th>
                                <th scope="col">{{ __('ui.home.score') }}</th>
                                <th scope="col">{{ __('ui.home.members') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (array_slice($rankings['guilds'], 0, $tableLength) as $index => $guild)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <span class="flex items-center gap-3">
                                            <x-guild-mark :pixels="$guild['mark_colors']" :label="$guild['name']" />
                                            <a href="{{ route('guilds.show', $guild['name']) }}">{{ $guild['name'] }}</a>
                                        </span>
                                    </td>
                                    <td>{{ number_format($guild['score']) }}</td>
                                    <td>{{ $guild['members'] }}</td>
                                </tr>
                            @empty
                                <tr class="noria-table-empty">
                                    <td colspan="4">{{ __('ui.home.no_ranked_guilds') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <a href="{{ route('rankings', ['board' => 'guilds']) }}" class="button button-primary mx-auto mt-auto">{{ __('ui.home.explore_rankings') }}</a>
                </div>
            </div>
        </div>
    </section>

    @if ($startingClasses->isNotEmpty())
        <section class="noria-classes" aria-labelledby="classes-heading" x-data="{ activeClass: @js($startingClasses->first()->key) }">
            <div class="shell">
                <h2 id="classes-heading" class="noria-title">{{ __('ui.home.classes_heading') }}</h2>
                <div class="noria-stage">
                    @foreach ($startingClasses as $startingClass)
                        @php
                            $baseAttributes = $versionProfile->baseStatsForClass($startingClass->code)->toArray();
                            $evolutions = $classDefinitions
                                ->where('family', $startingClass->family)
                                ->where('evolutionTier', '>', 1)
                                ->pluck('name');
                        @endphp
                        <article
                            id="class-{{ $startingClass->key }}"
                            role="tabpanel"
                            class="noria-class-sheet"
                            x-show="activeClass === '{{ $startingClass->key }}'"
                            x-transition.opacity.duration.300ms
                            @if (! $loop->first) x-cloak @endif
                        >
                            <img src="{{ $heroImage($startingClass->image) }}" alt="" class="noria-class-figure" loading="lazy">
                            <div class="noria-class-copy">
                                <h3>{{ $startingClass->name }}</h3>
                                @if ($evolutions->isNotEmpty())
                                    <p class="mt-2 text-silver">{{ __('ui.home.class_evolves_into') }} <strong class="text-white">{{ $evolutions->implode(', ') }}</strong></p>
                                @endif
                                <p class="mt-7 text-sm text-steel">{{ __('ui.home.class_attributes') }}</p>
                                <dl class="mt-3 grid gap-4">
                                    @foreach ($versionProfile->statsForClass($startingClass->code) as $attribute)
                                        <div>
                                            <div class="flex justify-between gap-4">
                                                <dt>{{ $attribute->localizedLabel(app()->getLocale()) }}</dt>
                                                <dd class="font-semibold text-gold">{{ $baseAttributes[$attribute->key] ?? 0 }}</dd>
                                            </div>
                                            <div class="noria-meter mt-1.5" aria-hidden="true"><span style="width: {{ round((($baseAttributes[$attribute->key] ?? 0) / $highestAttribute) * 100) }}%"></span></div>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="noria-class-tabs" role="tablist" aria-label="{{ __('ui.home.classes_heading') }}">
                    @foreach ($startingClasses as $startingClass)
                        <button
                            type="button"
                            role="tab"
                            class="noria-class-tab"
                            aria-controls="class-{{ $startingClass->key }}"
                            :aria-selected="activeClass === '{{ $startingClass->key }}'"
                            @click="activeClass = '{{ $startingClass->key }}'"
                        >
                            <span class="noria-class-face"><img src="{{ $heroImage($startingClass->image) }}" alt="" loading="lazy"></span>
                            <span>{{ $startingClass->name }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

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

    <div class="shell noria-closing">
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
                            class="noria-social"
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
@endsection
