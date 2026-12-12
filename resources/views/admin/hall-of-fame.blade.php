@extends('layouts.admin')

@section('title', __('ui.admin.hall_of_fame_title'))

@section('content')
    <div class="admin-shell py-10 lg:py-14">
        <div>
            <div class="eyebrow mb-4">{{ __('ui.admin.eyebrow') }}</div>
            <h1 class="font-display text-4xl text-white sm:text-5xl">{{ __('ui.hall_of_fame.name') }}</h1>
            <p class="mt-3 max-w-3xl text-silver">{{ __('ui.admin.hall_of_fame_intro') }}</p>
        </div>

        <main class="mt-8 grid min-w-0 content-start gap-6">
            @if (session('status'))
                <div class="rounded-2xl border border-emerald-300/25 bg-emerald-300/8 p-4 text-sm text-emerald-100" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl border border-red-300/25 bg-red-300/8 p-4 text-sm text-red-100" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.hall-of-fame.store') }}" class="panel-card grid gap-4">
                @csrf
                <h2 class="text-xl font-semibold text-white">{{ __('ui.admin.hall_of_fame_add') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="field-group">
                        <span>{{ __('ui.admin.hall_of_fame_date_from') }}</span>
                        <input type="date" name="dateFrom" value="{{ old('dateFrom') }}" required>
                    </label>
                    <label class="field-group">
                        <span>{{ __('ui.admin.hall_of_fame_date_to') }}</span>
                        <input type="date" name="dateTo" value="{{ old('dateTo') }}" required>
                    </label>
                </div>
                <div class="field-group">
                    <span>{{ __('ui.admin.hall_of_fame_heroes') }}</span>
<div class="grid gap-2" x-data="hallOfFamePicker(@js(array_values((array) old('heroes', []))), @js(route('admin.hall-of-fame.characters')))">
                        <template x-for="(row, index) in rows" x-bind:key="row.key">
                            <div class="relative flex items-center gap-2">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl border border-gold/30 bg-gold/[0.06] font-display text-gold" x-text="index + 1"></span>
                                <input
                                    type="text"
                                    name="heroes[]"
                                    class="min-w-0 flex-1"
                                    maxlength="10"
                                    autocomplete="off"
                                    placeholder="{{ __('ui.admin.hall_of_fame_hero_search') }}"
                                    x-model="row.query"
                                    x-on:input="search(row)"
                                    x-on:keydown.escape="row.open = false"
                                    x-on:blur="window.setTimeout(() => row.open = false, 150)"
                                    required
                                >
                                <button type="button" class="button button-ghost px-3" x-on:click="moveRow(index, -1)" x-bind:disabled="index === 0" title="{{ __('ui.admin.hall_of_fame_move_up') }}" aria-label="{{ __('ui.admin.hall_of_fame_move_up') }}">↑</button>
                                <button type="button" class="button button-ghost px-3" x-on:click="moveRow(index, 1)" x-bind:disabled="index === rows.length - 1" title="{{ __('ui.admin.hall_of_fame_move_down') }}" aria-label="{{ __('ui.admin.hall_of_fame_move_down') }}">↓</button>
                                <button type="button" class="button button-ghost px-3" x-on:click="removeRow(index)" title="{{ __('ui.admin.hall_of_fame_remove_hero') }}" aria-label="{{ __('ui.admin.hall_of_fame_remove_hero') }}">✕</button>
                                <ul class="absolute left-12 top-11 z-20 max-h-56 w-64 overflow-auto rounded-xl border border-white/10 bg-[#0e1117] p-1 shadow-2xl" x-cloak x-show="row.open">
                                    <template x-for="name in row.suggestions" x-bind:key="name">
                                        <li><button type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-white hover:bg-white/10" x-on:mousedown.prevent="pick(row, name)" x-text="name"></button></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <div><button type="button" class="button button-ghost" x-on:click="addRow()">+ {{ __('ui.admin.hall_of_fame_add_hero') }}</button></div>
                    </div>
                    <small class="text-steel">{{ __('ui.admin.hall_of_fame_heroes_help') }}</small>
                </div>
                <div><button type="submit" class="button button-primary">{{ __('ui.admin.hall_of_fame_save') }}</button></div>
            </form>

            @forelse ($periods as $period)
                <details class="panel-card">
                    <summary class="cursor-pointer text-lg font-semibold text-white">
                        {{ $hallOfFameBoard->periodLabel($period) }}
                        <span class="ml-2 text-sm font-normal text-steel">{{ trans_choice('ui.admin.hall_of_fame_hero_count', $period->entries->count(), ['count' => $period->entries->count()]) }}</span>
                    </summary>
                    <form method="POST" action="{{ route('admin.hall-of-fame.update', $period) }}" class="mt-4 grid gap-4">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="field-group">
                                <span>{{ __('ui.admin.hall_of_fame_date_from') }}</span>
                                <input type="date" name="dateFrom" value="{{ $period->date_from->toDateString() }}" required>
                            </label>
                            <label class="field-group">
                                <span>{{ __('ui.admin.hall_of_fame_date_to') }}</span>
                                <input type="date" name="dateTo" value="{{ $period->date_to->toDateString() }}" required>
                            </label>
                        </div>
                        <div class="field-group">
                            <span>{{ __('ui.admin.hall_of_fame_heroes') }}</span>
<div class="grid gap-2" x-data="hallOfFamePicker(@js($period->entries->pluck('character_name')->all()), @js(route('admin.hall-of-fame.characters')))">
                        <template x-for="(row, index) in rows" x-bind:key="row.key">
                            <div class="relative flex items-center gap-2">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl border border-gold/30 bg-gold/[0.06] font-display text-gold" x-text="index + 1"></span>
                                <input
                                    type="text"
                                    name="heroes[]"
                                    class="min-w-0 flex-1"
                                    maxlength="10"
                                    autocomplete="off"
                                    placeholder="{{ __('ui.admin.hall_of_fame_hero_search') }}"
                                    x-model="row.query"
                                    x-on:input="search(row)"
                                    x-on:keydown.escape="row.open = false"
                                    x-on:blur="window.setTimeout(() => row.open = false, 150)"
                                    required
                                >
                                <button type="button" class="button button-ghost px-3" x-on:click="moveRow(index, -1)" x-bind:disabled="index === 0" title="{{ __('ui.admin.hall_of_fame_move_up') }}" aria-label="{{ __('ui.admin.hall_of_fame_move_up') }}">↑</button>
                                <button type="button" class="button button-ghost px-3" x-on:click="moveRow(index, 1)" x-bind:disabled="index === rows.length - 1" title="{{ __('ui.admin.hall_of_fame_move_down') }}" aria-label="{{ __('ui.admin.hall_of_fame_move_down') }}">↓</button>
                                <button type="button" class="button button-ghost px-3" x-on:click="removeRow(index)" title="{{ __('ui.admin.hall_of_fame_remove_hero') }}" aria-label="{{ __('ui.admin.hall_of_fame_remove_hero') }}">✕</button>
                                <ul class="absolute left-12 top-11 z-20 max-h-56 w-64 overflow-auto rounded-xl border border-white/10 bg-[#0e1117] p-1 shadow-2xl" x-cloak x-show="row.open">
                                    <template x-for="name in row.suggestions" x-bind:key="name">
                                        <li><button type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-white hover:bg-white/10" x-on:mousedown.prevent="pick(row, name)" x-text="name"></button></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <div><button type="button" class="button button-ghost" x-on:click="addRow()">+ {{ __('ui.admin.hall_of_fame_add_hero') }}</button></div>
                    </div>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <button type="submit" class="button button-primary">{{ __('ui.admin.hall_of_fame_save') }}</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.hall-of-fame.destroy', $period) }}" class="mt-3" onsubmit="return confirm(@js(__('ui.admin.hall_of_fame_delete_confirm')))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button-ghost">{{ __('ui.admin.hall_of_fame_delete') }}</button>
                    </form>
                </details>
            @empty
                <div class="panel-card text-silver">{{ __('ui.admin.hall_of_fame_empty') }}</div>
            @endforelse
        </main>
    </div>
@endsection
