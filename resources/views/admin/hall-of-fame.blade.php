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
                <label class="field-group">
                    <span>{{ __('ui.admin.hall_of_fame_heroes') }}</span>
                    <textarea name="heroes" rows="6" required>{{ old('heroes') }}</textarea>
                    <small class="text-steel">{{ __('ui.admin.hall_of_fame_heroes_help') }}</small>
                </label>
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
                        <label class="field-group">
                            <span>{{ __('ui.admin.hall_of_fame_heroes') }}</span>
                            <textarea name="heroes" rows="6" required>{{ $period->entries->pluck('character_name')->implode("\n") }}</textarea>
                        </label>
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
