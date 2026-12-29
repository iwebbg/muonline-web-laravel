@extends('layouts.admin')

@inject('publicationTime', 'App\Content\PublicationTime')

@section('title', __('ui.admin.poll_edit_title'))

@section('content')
    <div class="admin-shell py-10 lg:py-14">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="eyebrow mb-4">{{ __('ui.admin.eyebrow') }}</div>
                <h1 class="font-display text-4xl text-white sm:text-5xl">{{ __('ui.admin.poll_edit_title') }}</h1>
                <p class="mt-3 text-xs font-semibold uppercase tracking-[0.12em] text-gold">
                    {{ __('ui.admin.poll_states.'.$state->value) }} · {{ __('ui.admin.poll_votes_total', ['count' => number_format($poll->votes_count)]) }}
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.polls.index') }}" class="button button-ghost">{{ __('ui.admin.polls_back') }}</a>
                <a href="{{ route('admin.polls.results', $poll) }}" class="button button-ghost">{{ __('ui.admin.poll_results') }}</a>
            </div>
        </div>

        <main class="mt-8 grid min-w-0 content-start gap-6">
            @include('admin.polls.status-messages')

            @if ($state === \App\Polls\PollState::Closed)
                <p class="panel-card p-5 text-sm text-silver">{{ __('ui.admin.poll_closed_locked') }}</p>
            @else
                <section class="panel-card p-5 sm:p-7">
                    <form method="POST" action="{{ route('admin.polls.update', $poll) }}" class="grid gap-5">
                        @csrf
                        @method('PUT')
                        @include('admin.polls.fields', ['poll' => $poll])
                        <div class="flex justify-end">
                            <button type="submit" class="button button-primary">{{ __('ui.admin.poll_save') }}</button>
                        </div>
                    </form>
                </section>

                <section class="panel-card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
                    <p class="text-sm text-silver">{{ __('ui.admin.poll_close_help') }}</p>
                    <form method="POST" action="{{ route('admin.polls.close', $poll) }}" onsubmit="return confirm(@js(__('ui.admin.poll_close_confirm')))">
                        @csrf
                        <button type="submit" class="button button-ghost text-red-200">{{ __('ui.admin.poll_close') }}</button>
                    </form>
                </section>
            @endif

            <section class="panel-card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
                <p class="text-sm text-silver">{{ __('ui.admin.poll_delete_help') }}</p>
                <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm(@js(__('ui.admin.poll_delete_confirm', ['count' => number_format($poll->votes_count)])))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button button-ghost text-red-200">{{ __('ui.admin.poll_delete') }}</button>
                </form>
            </section>
        </main>
    </div>
@endsection
