@extends('layouts.admin')

@section('title', __('ui.admin.character_edit_title'))

@section('content')
    @php
        $statLabelKey = app()->getLocale() === 'bg' ? 'labelBg' : 'labelEn';
        $scalarFields = $snapshot === null ? [] : [
            ['name' => 'level', 'label' => 'character_edit_level', 'value' => $snapshot->level, 'max' => $limits['maximumLevel'], 'min' => $limits['minimumLevel']],
            ['name' => 'levelUpPoints', 'label' => 'character_edit_level_up_points', 'value' => $snapshot->levelUpPoints, 'max' => $limits['maximumLevelUpPoints'], 'min' => 0],
            ['name' => 'resets', 'label' => 'character_edit_resets', 'value' => $snapshot->resets, 'max' => $limits['maximumResets'], 'min' => 0],
            ['name' => 'grandResets', 'label' => 'character_edit_grand_resets', 'value' => $snapshot->grandResets, 'max' => $limits['maximumResets'], 'min' => 0],
            ['name' => 'pkLevel', 'label' => 'character_edit_pk_level', 'value' => $snapshot->pkLevel, 'max' => $limits['maximumPkLevel'], 'min' => 0],
            ['name' => 'pkCount', 'label' => 'character_edit_pk_count', 'value' => $snapshot->pkCount, 'max' => $limits['maximumPkCount'], 'min' => 0],
            ['name' => 'pkTime', 'label' => 'character_edit_pk_time', 'value' => $snapshot->pkTime, 'max' => $limits['maximumPkTime'], 'min' => 0],
            ['name' => 'zen', 'label' => 'character_edit_zen', 'value' => $snapshot->zen, 'max' => $limits['maximumZen'], 'min' => 0],
        ];
    @endphp
    <div class="admin-shell py-10 lg:py-14">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="eyebrow mb-4">{{ __('ui.admin.eyebrow') }}</div>
                <h1 class="font-display text-4xl text-white sm:text-5xl">{{ __('ui.admin.character_edit_heading') }}</h1>
                <p class="mt-3 max-w-3xl text-silver">{{ __('ui.admin.character_edit_intro') }}</p>
            </div>
            <span @class([
                'rounded-full border px-3 py-2 text-xs font-bold uppercase tracking-[0.14em]',
                'border-emerald-300/25 bg-emerald-300/8 text-emerald-200' => $writesEnabled,
                'border-amber-300/25 bg-amber-300/8 text-amber-200' => ! $writesEnabled,
            ])>
                {{ $writesEnabled ? __('ui.admin.moderation_writes_enabled') : __('ui.admin.moderation_writes_disabled') }}
            </span>
        </div>

        <main class="mt-8 grid min-w-0 content-start gap-6">
            @if (session('status'))
                <div class="rounded-2xl border border-emerald-300/25 bg-emerald-300/8 p-4 text-sm text-emerald-100" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl border border-red-300/25 bg-red-300/8 p-4 text-sm text-red-100" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('admin.character-edit') }}" class="panel-card flex flex-col gap-4 sm:flex-row sm:items-end">
                <label class="field-group min-w-0 flex-1">
                    <span>{{ __('ui.admin.character_edit_search') }}</span>
                    <input type="search" name="name" value="{{ $searchedName }}" minlength="3" maxlength="10" required>
                </label>
                <button type="submit" class="button button-primary">{{ __('ui.admin.character_edit_search_submit') }}</button>
            </form>

            @if ($lookupFailed)
                <div class="panel-card text-silver">{{ __('ui.admin.character_edit_not_found') }}</div>
            @endif

            @if ($snapshot !== null)
                <form method="POST" action="{{ route('admin.character-edit.update') }}" class="panel-card grid gap-6">
                    @csrf
                    <input type="hidden" name="characterName" value="{{ $snapshot->characterName }}">
                    <input type="hidden" name="idempotencyKey" value="{{ old('idempotencyKey', (string) \Illuminate\Support\Str::uuid()) }}">

                    <div>
                        <h2 class="text-2xl font-semibold text-white">{{ $snapshot->characterName }}</h2>
                        <p class="mt-1 text-sm text-silver">
                            {{ __('ui.admin.character_edit_account') }}: {{ $snapshot->accountId }}
                            · {{ __('ui.admin.character_edit_class') }}: {{ $classLabel ?? $snapshot->classCode }}
                        </p>
                        @if ($snapshot->online)
                            <p class="mt-3 text-sm text-amber-200">{{ __('ui.admin.character_edit_online') }}</p>
                        @endif
                    </div>

                    @if ($classOptions !== [])
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <label class="field-group sm:col-span-2">
                                <span>{{ __('ui.admin.character_edit_class') }}</span>
                                <select name="classCode">
                                    @foreach ($classOptions as $classOption)
                                        <option value="{{ $classOption->code }}" @selected((int) old('classCode', $snapshot->classCode) === $classOption->code)>{{ $classOption->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($scalarFields as $field)
                            <label class="field-group">
                                <span>{{ __('ui.admin.'.$field['label']) }}</span>
                                <input type="number" name="{{ $field['name'] }}" value="{{ old($field['name'], $field['value']) }}" min="{{ $field['min'] }}" max="{{ $field['max'] }}" step="1">
                            </label>
                        @endforeach
                    </div>

                    <div>
                        <h3 class="mb-3 text-lg font-semibold text-white">{{ __('ui.admin.character_edit_stats') }}</h3>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($statDefinitions as $statDefinition)
                                <label class="field-group">
                                    <span>{{ $statDefinition->{$statLabelKey} }}</span>
                                    <input type="number" name="stats[{{ $statDefinition->key }}]" value="{{ old('stats.'.$statDefinition->key, $snapshot->stats[$statDefinition->key] ?? 0) }}" min="{{ $statDefinition->minimum }}" max="{{ $statDefinition->maximum }}" step="1">
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <label class="field-group">
                        <span>{{ __('ui.admin.character_edit_reason') }}</span>
                        <input type="text" name="reason" value="{{ old('reason') }}" minlength="3" maxlength="500" required>
                    </label>

                    <div>
                        <button type="submit" class="button button-primary" @disabled(! $writesEnabled || $snapshot->online)>{{ __('ui.admin.character_edit_submit') }}</button>
                    </div>
                </form>
            @endif
        </main>
    </div>
@endsection
