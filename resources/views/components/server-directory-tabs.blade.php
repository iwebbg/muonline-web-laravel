{{--
    Lists every visible game server at once inside the home page status card. Each server is a tab;
    choosing one shows its status in the card's status panel (see serverStatusBoard in
    resources/js/server-status-board.js, which must be the x-data of an enclosing element).
    Render it only when there are two or more servers.
--}}
@props([
    'servers',
    'panelId' => 'server-status-panel',
])

<div {{ $attributes->class(['min-w-0']) }}>
    <p id="server-directory-heading" class="text-[0.62rem] font-bold uppercase tracking-[0.18em] text-steel">
        {{ __('ui.home.all_servers', ['count' => count($servers)]) }}
    </p>
    <div
        class="mt-2 grid grid-cols-[repeat(auto-fit,minmax(11rem,1fr))] gap-2"
        role="tablist"
        aria-labelledby="server-directory-heading"
        x-on:keydown.right.prevent="selectAdjacentServer(1)"
        x-on:keydown.down.prevent="selectAdjacentServer(1)"
        x-on:keydown.left.prevent="selectAdjacentServer(-1)"
        x-on:keydown.up.prevent="selectAdjacentServer(-1)"
        x-on:keydown.home.prevent="selectEdgeServer(false)"
        x-on:keydown.end.prevent="selectEdgeServer(true)"
    >
        @foreach ($servers as $serverIndex => $directoryServer)
            <button
                type="button"
                role="tab"
                id="server-tab-{{ $serverIndex }}"
                data-server-tab="{{ $serverIndex }}"
                aria-controls="{{ $panelId }}"
                aria-selected="{{ $directoryServer['is_current'] ? 'true' : 'false' }}"
                tabindex="{{ $directoryServer['is_current'] ? '0' : '-1' }}"
                x-bind:aria-selected="isSelected({{ $serverIndex }}) ? 'true' : 'false'"
                x-bind:tabindex="isSelected({{ $serverIndex }}) ? 0 : -1"
                x-on:click="selectServer({{ $serverIndex }})"
                class="flex min-w-0 items-center justify-between gap-3 rounded-xl border border-white/10 bg-black/25 px-3 py-2.5 text-left transition hover:border-gold/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold aria-selected:border-gold aria-selected:bg-gold/10 motion-reduce:transition-none"
            >
                <span class="flex min-w-0 items-center gap-2.5">
                    @if ($directoryServer['is_current'] || $directoryServer['show_online_status'])
                        <span @class([
                            'size-2.5 shrink-0 rounded-full',
                            'bg-steel/60' => ! $directoryServer['status_reachable'],
                            'bg-emerald-300 shadow-[0_0_12px_rgba(110,231,183,.65)]' => $directoryServer['status_reachable'] && $directoryServer['is_online'],
                            'bg-red-400 shadow-[0_0_12px_rgba(248,113,113,.5)]' => $directoryServer['status_reachable'] && ! $directoryServer['is_online'],
                        ]) aria-hidden="true"></span>
                    @endif
                    <span class="min-w-0">
                        <strong class="block truncate text-sm text-white">{{ $directoryServer['name'] }}</strong>
                        <span class="mt-0.5 block truncate text-xs text-steel">{{ $directoryServer['version'] }} · {{ $directoryServer['experience'] }} · {{ $directoryServer['drop'] }}</span>
                    </span>
                </span>
                @if ($directoryServer['is_current'] || $directoryServer['show_online_users'])
                    <span class="shrink-0 text-right">
                        <strong class="block text-sm text-white">{{ $directoryServer['status_reachable'] ? number_format((int) $directoryServer['online']) : '—' }}</strong>
                        <span class="text-[0.58rem] uppercase tracking-widest text-steel">{{ $directoryServer['status_reachable'] ? __('ui.home.online_short') : __('ui.home.status_unavailable') }}</span>
                    </span>
                @endif
            </button>
        @endforeach
    </div>
</div>
