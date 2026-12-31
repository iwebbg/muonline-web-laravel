@props([
    'active' => null,
    'resetRevision' => null,
])

@inject('versionProfile', 'App\Game\Versions\Contracts\GameVersionProfile')
@inject('moduleManager', 'App\Modules\ModuleManager')

@php
    $gameCapabilities = $versionProfile->capabilities();
    $active ??= match (true) {
        request()->routeIs('admin.dashboard') => 'overview',
        request()->routeIs('admin.character-rules.*') => 'character-rules-'.request()->route('profile'),
        request()->routeIs('admin.event-schedules.*') => 'event-schedules',
        request()->routeIs('admin.s21-warehouse') => 's21-warehouse',
        request()->routeIs('admin.moderation*') => 'moderation',
        request()->routeIs('admin.character-edit*') => 'character-edit',
        request()->routeIs('admin.item-grants.*') => 'item-grants',
        request()->routeIs('admin.game-masters.*') => 'game-masters',
        request()->routeIs('admin.economy-settings.*', 'admin.credit-exchange-offers.*') => 'economy-settings',
        request()->routeIs('admin.wallet.*') => 'economy',
        request()->routeIs('admin.credit-packages.*') => 'credit-packages',
        request()->routeIs('admin.credit-payments.*') => 'credit-payments',
        request()->routeIs('admin.vip-plans.*') => 'vip-plans',
        request()->routeIs('admin.market.*') => 'market',
        request()->routeIs('admin.shop-offers.*') => 'shop-offers',
        request()->routeIs('admin.economy-recovery.*') => 'economy-recovery',
        request()->routeIs('admin.vote-sites.*') => 'vote-links',
        request()->routeIs('admin.vote-claims.*') => 'vote-history',
        request()->routeIs('admin.invite-settings.*') => 'invite-settings',
        request()->routeIs('admin.invites.*') => 'invites',
        request()->routeIs('admin.game-servers.*') => 'game-servers',
        request()->routeIs('admin.website-settings.*') => 'website-settings',
        request()->routeIs('admin.modules.*') => 'modules',
        request()->routeIs('admin.news-posts.*') => 'content',
        request()->routeIs('admin.downloads.*') => 'downloads',
        request()->routeIs('admin.hall-of-fame.*') => 'hall-of-fame',
        request()->routeIs('admin.polls.*') => 'polls',
        request()->routeIs('admin.marketing-campaigns.*') => 'marketing',
        request()->routeIs('admin.audit-log') => 'audit-log',
        request()->routeIs('admin.support') => 'support',
        default => 'overview',
    };
@endphp

<aside {{ $attributes->class('admin-sidebar-scrollbar fixed inset-y-0 left-0 z-[70] w-72 max-w-[calc(100vw-2rem)] -translate-x-full data-[open=true]:translate-x-0 overflow-y-auto border-r border-white/8 bg-[#0b0d12]/98 p-4 shadow-2xl shadow-black/60 transition-transform duration-200 xl:translate-x-0 xl:shadow-none') }}>
    <a href="{{ route('admin.dashboard') }}" class="mb-4 flex items-center gap-3 border-b border-white/8 px-2 pb-5 pt-1">
        <span class="brand-mark shrink-0" aria-hidden="true">MU</span>
        <span class="min-w-0">
            <span class="block truncate text-sm font-semibold tracking-[0.12em] text-white">{{ config('app.name') }}</span>
            <span class="block text-[0.62rem] font-semibold uppercase tracking-[0.24em] text-gold">{{ __('ui.navigation.administration') }}</span>
        </span>
    </a>

    <p class="px-3 pb-3 pt-2 text-xs font-semibold uppercase tracking-[0.2em] text-steel">
        {{ __('ui.admin.control_areas') }}
    </p>
    <nav class="grid gap-1" aria-label="{{ __('ui.admin.sections_label') }}">
        @if (auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ManageSettings))
            <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ $active === 'overview' ? 'admin-nav-link-active' : '' }}">
                <span>⌁</span>{{ __('ui.admin.overview') }}
            </a>
            @if ($gameCapabilities->allowsRoute('admin.character-rules.edit'))
            <div class="mt-2 border-t border-white/8 pt-2">
                <p class="flex items-center gap-3 px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-steel">
                    <span>↻</span>{{ __('ui.admin.character_rules') }}
                </p>
                <div class="grid gap-1 pl-4">
                    @foreach ([
                        'reset' => 'reset_profile',
                        'grand-reset' => 'grand_reset_profile',
                        'stat-reset' => 'stat_reset_profile',
                        'pk-clear' => 'pk_clear_profile',
                        'move-to-town' => 'move_to_town_profile',
                    ] as $profile => $label)
                        <a href="{{ route('admin.character-rules.edit', ['profile' => $profile]) }}" class="admin-nav-link {{ $active === 'character-rules-'.$profile ? 'admin-nav-link-active' : '' }}">
                            <span>·</span>{{ __('ui.admin.'.$label) }}
                        </a>
                    @endforeach
                </div>
            </div>
            @endif
        @endif
        @if (
            auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ManageSettings)
            || auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ModerateAccounts)
            || auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ModerateCharacters)
            || auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::EditCharacters)
            || auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::GrantItems)
            || auth('admin')->user()?->role === \App\Admin\Authorization\AdministratorRole::Administrator
        )
            <div class="mt-2 border-t border-white/8 pt-2">
                <p class="flex items-center gap-3 px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-steel">
                    <span>⚙</span>{{ __('ui.admin.game_operations') }}
                </p>
                <div class="grid gap-1 pl-4">
                    @if (auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ManageSettings))
                        <a href="{{ route('admin.event-schedules.index') }}" class="admin-nav-link {{ $active === 'event-schedules' ? 'admin-nav-link-active' : '' }}">
                            <span>◷</span>{{ __('ui.admin.event_schedules_nav') }}
                        </a>
                        @if (config('game.s21_warehouse_preview_enabled'))
                            <a href="{{ route('admin.s21-warehouse') }}" class="admin-nav-link {{ $active === 's21-warehouse' ? 'admin-nav-link-active' : '' }}">
                                <span>◇</span>{{ __('ui.s21_warehouse.title') }}
                            </a>
                        @endif
                    @endif
                    @if (
                        $gameCapabilities->allowsRoute('admin.moderation') && (
                            auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ModerateAccounts)
                            || auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ModerateCharacters)
                        )
                    )
                        <a href="{{ route('admin.moderation') }}" class="admin-nav-link {{ $active === 'moderation' ? 'admin-nav-link-active' : '' }}">
                            <span>⚑</span>{{ __('ui.admin.moderation') }}
                        </a>
                    @endif
                    @if ($gameCapabilities->allowsRoute('admin.character-edit') && auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::EditCharacters))
                        <a href="{{ route('admin.character-edit') }}" class="admin-nav-link {{ $active === 'character-edit' ? 'admin-nav-link-active' : '' }}">
                            <span>✎</span>{{ __('ui.admin.character_edit_nav') }}
                        </a>
                    @endif
                    @if ($gameCapabilities->allowsRoute('admin.item-grants.index') && auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::GrantItems))
                        <a href="{{ route('admin.item-grants.index') }}" class="admin-nav-link {{ $active === 'item-grants' ? 'admin-nav-link-active' : '' }}">
                            <span>✧</span>{{ __('ui.admin.item_grants_nav') }}
                        </a>
                    @endif
                    @if ($gameCapabilities->allowsRoute('admin.game-masters.index') && auth('admin')->user()?->role === \App\Admin\Authorization\AdministratorRole::Administrator)
                        <a href="{{ route('admin.game-masters.index') }}" class="admin-nav-link {{ $active === 'game-masters' ? 'admin-nav-link-active' : '' }}">
                            <span>♜</span>{{ __('ui.admin.game_masters') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif
        @if ($gameCapabilities->allowsRoute('admin.economy-settings.edit') && auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ManageEconomy))
            <div class="mt-2 border-t border-white/8 pt-2">
                <p class="flex items-center gap-3 px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-steel">
                    <span>◈</span>{{ __('ui.admin.economy') }}
                </p>
                <div class="grid gap-1 pl-4">
                    <a href="{{ route('admin.economy-settings.edit') }}" class="admin-nav-link {{ $active === 'economy-settings' ? 'admin-nav-link-active' : '' }}">
                        <span>⚙</span>{{ __('ui.admin.economy_settings_nav') }}
                    </a>
                    <a href="{{ route('admin.wallet.index') }}" class="admin-nav-link {{ $active === 'economy' ? 'admin-nav-link-active' : '' }}">
                        <span>¤</span>{{ __('ui.admin.wallet_nav') }}
                    </a>
                    <a href="{{ route('admin.credit-packages.index') }}" class="admin-nav-link {{ $active === 'credit-packages' ? 'admin-nav-link-active' : '' }}">
                        <span>＋</span>{{ __('ui.admin.credit_packages_nav') }}
                    </a>
                    <a href="{{ route('admin.credit-payments.index') }}" class="admin-nav-link {{ $active === 'credit-payments' ? 'admin-nav-link-active' : '' }}">
                        <span>◷</span>{{ __('ui.admin.credit_purchase_history_nav') }}
                    </a>
                    @if ($gameCapabilities->gameCurrencyExchange)
                        <a href="{{ route('admin.game-currency-rates.index') }}" class="admin-nav-link {{ request()->routeIs('admin.game-currency-rates.*') ? 'admin-nav-link-active' : '' }}">
                            <span>⇄</span>{{ __('ui.native_services.exchange_heading') }}
                        </a>
                    @endif
                    @if ($moduleManager->supports(\App\Modules\ServerModule::Vip))
                    <a href="{{ route('admin.vip-plans.index') }}" class="admin-nav-link {{ $active === 'vip-plans' ? 'admin-nav-link-active' : '' }}">
                        <span>◆</span>{{ __('ui.admin.vip_plans_nav') }}
                    </a>
                    @endif
                    <a href="{{ route('admin.market.index') }}" class="admin-nav-link {{ $active === 'market' ? 'admin-nav-link-active' : '' }}">
                        <span>◇</span>{{ __('ui.admin.market_nav') }}
                    </a>
                    <a href="{{ route('admin.shop-offers.index') }}" class="admin-nav-link {{ $active === 'shop-offers' ? 'admin-nav-link-active' : '' }}">
                        <span>◈</span>{{ __('ui.admin.shop_offers_nav') }}
                    </a>
                    <a href="{{ route('admin.economy-recovery.index') }}" class="admin-nav-link {{ $active === 'economy-recovery' ? 'admin-nav-link-active' : '' }}">
                        <span>⟳</span>{{ __('ui.admin.recovery_nav') }}
                    </a>
                </div>
            </div>
            <div class="mt-2 border-t border-white/8 pt-2">
                <p class="flex items-center gap-3 px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-steel">
                    <span>✦</span>{{ __('ui.admin.vote_rewards_nav') }}
                </p>
                <div class="grid gap-1 pl-4">
                    <a href="{{ route('admin.vote-sites.index') }}" class="admin-nav-link {{ $active === 'vote-links' ? 'admin-nav-link-active' : '' }}">
                        <span>↗</span>{{ __('ui.admin.vote_links_nav') }}
                    </a>
                    <a href="{{ route('admin.vote-claims.index') }}" class="admin-nav-link {{ $active === 'vote-history' ? 'admin-nav-link-active' : '' }}">
                        <span>◷</span>{{ __('ui.admin.vote_history_nav') }}
                    </a>
                </div>
            </div>
            <div class="mt-2 border-t border-white/8 pt-2">
                <p class="flex items-center gap-3 px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-steel">
                    <span>✚</span>{{ __('ui.invites.admin.nav') }}
                </p>
                <div class="grid gap-1 pl-4">
                    <a href="{{ route('admin.invites.index') }}" class="admin-nav-link {{ $active === 'invites' ? 'admin-nav-link-active' : '' }}">
                        <span>◷</span>{{ __('ui.invites.admin.list_nav') }}
                    </a>
                    <a href="{{ route('admin.invite-settings.edit') }}" class="admin-nav-link {{ $active === 'invite-settings' ? 'admin-nav-link-active' : '' }}">
                        <span>⚙</span>{{ __('ui.invites.admin.settings_nav') }}
                    </a>
                </div>
            </div>
        @endif
        @if (
            auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ManageSettings)
            || auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ManageContent)
            || auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ViewAuditLog)
        )
            <div class="mt-2 border-t border-white/8 pt-2">
                <p class="flex items-center gap-3 px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-steel">
                    <span>▦</span>{{ __('ui.admin.web_control') }}
                </p>
                <div class="grid gap-1 pl-4">
                    @if (auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ManageSettings))
                        <a href="{{ route('admin.game-servers.index') }}" class="admin-nav-link {{ $active === 'game-servers' ? 'admin-nav-link-active' : '' }}">
                            <span>◉</span>{{ __('ui.admin.game_servers_nav') }}
                        </a>
                        <a href="{{ route('admin.website-settings.edit') }}" class="admin-nav-link {{ $active === 'website-settings' ? 'admin-nav-link-active' : '' }}">
                            <span>◆</span>{{ __('ui.admin.website_settings_nav') }}
                        </a>
                        @if ($gameCapabilities->allowsRoute('admin.modules.index'))
                        <a href="{{ route('admin.modules.index') }}" class="admin-nav-link {{ $active === 'modules' ? 'admin-nav-link-active' : '' }}">
                            <span>◫</span>{{ __('ui.admin.modules') }}
                        </a>
                        @endif
                    @endif
                    @if (auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ManageContent))
                        <a href="{{ route('admin.news-posts.index') }}" class="admin-nav-link {{ $active === 'content' ? 'admin-nav-link-active' : '' }}">
                            <span>☷</span>{{ __('ui.admin.content') }}
                        </a>
                        <a href="{{ route('admin.downloads.index') }}" class="admin-nav-link {{ $active === 'downloads' ? 'admin-nav-link-active' : '' }}">
                            <span>⇩</span>{{ __('ui.admin.downloads') }}
                        </a>
                        <a href="{{ route('admin.hall-of-fame.index') }}" class="admin-nav-link {{ $active === 'hall-of-fame' ? 'admin-nav-link-active' : '' }}">
                            <span>♛</span>{{ __('ui.admin.hall_of_fame_nav') }}
                        </a>
                        <a href="{{ route('admin.polls.index') }}" class="admin-nav-link {{ $active === 'polls' ? 'admin-nav-link-active' : '' }}">
                            <span>☑</span>{{ __('ui.admin.polls_nav') }}
                        </a>
                        @if ($gameCapabilities->allowsRoute('admin.marketing-campaigns.index'))
                        <a href="{{ route('admin.marketing-campaigns.index') }}" class="admin-nav-link {{ $active === 'marketing' ? 'admin-nav-link-active' : '' }}">
                            <span>✉</span>{{ __('ui.admin.marketing_nav') }}
                        </a>
                        @endif
                    @endif
                    @if (auth('admin')->user()?->hasPermission(\App\Admin\Authorization\AdministratorPermission::ViewAuditLog))
                        <a href="{{ route('admin.audit-log') }}" class="admin-nav-link {{ $active === 'audit-log' ? 'admin-nav-link-active' : '' }}">
                            <span>◎</span>{{ __('ui.admin.audit_log') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif
        <div class="mt-2 border-t border-white/8 pt-2">
            <a href="{{ route('admin.support') }}" class="admin-nav-link {{ $active === 'support' ? 'admin-nav-link-active' : '' }}">
                <span aria-hidden="true">?</span>{{ __('ui.support.navigation') }}
            </a>
        </div>
    </nav>

    @if ($resetRevision !== null)
        <div class="mt-4 rounded-xl border border-white/8 bg-black/20 p-3">
            <p class="text-xs uppercase tracking-[0.18em] text-steel">{{ __('ui.admin.active_profile') }}</p>
            <p class="mt-2 text-sm font-semibold text-white">{{ __('ui.admin.medium_reset', ['version' => $currentGameServerVersion]) }}</p>
            <p class="mt-1 text-xs text-steel">
                {{ __('ui.admin.current_revision', ['revision' => '']) }}
                <span x-text="revision">{{ $resetRevision }}</span>
            </p>
        </div>
    @endif
</aside>
