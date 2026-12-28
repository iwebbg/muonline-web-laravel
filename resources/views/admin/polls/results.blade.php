@extends('layouts.admin')

@section('title', __('ui.admin.poll_results_title'))

@section('content')
    <div class="admin-shell py-10 lg:py-14">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="eyebrow mb-4">{{ __('ui.admin.poll_results_title') }}</div>
                <h1 class="font-display text-3xl text-white sm:text-4xl">{{ $poll->localizedQuestion(app()->getLocale()) }}</h1>
                <p class="mt-3 text-xs font-semibold uppercase tracking-[0.12em] text-gold">{{ __('ui.admin.poll_states.'.$state->value) }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.polls.index') }}" class="button button-ghost">{{ __('ui.admin.polls_back') }}</a>
                <a href="{{ route('admin.polls.edit', $poll) }}" class="button button-ghost">{{ __('ui.admin.poll_edit') }}</a>
            </div>
        </div>

        <section class="panel-card mt-8 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-white/8 text-xs uppercase tracking-[0.14em] text-steel">
                    <tr>
                        <th class="px-5 py-4">{{ __('ui.admin.poll_option') }}</th>
                        <th class="px-5 py-4 text-right">{{ __('ui.admin.poll_votes') }}</th>
                        <th class="px-5 py-4 text-right">%</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/6">
                    @foreach ($results['options'] as $optionResult)
                        <tr>
                            <td class="px-5 py-4 text-white">{{ $optionResult['label'] }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-silver" data-poll-option-votes="{{ $optionResult['id'] }}">{{ number_format($optionResult['votes']) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-steel">{{ $optionResult['percent'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-white/8">
                    <tr>
                        <th class="px-5 py-4 text-white">{{ __('ui.admin.poll_total') }}</th>
                        <th class="px-5 py-4 text-right tabular-nums text-gold" data-poll-total>{{ number_format($results['total']) }}</th>
                        <th class="px-5 py-4"></th>
                    </tr>
                </tfoot>
            </table>
        </section>
    </div>
@endsection
