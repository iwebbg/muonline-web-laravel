@extends('layouts.admin')

@inject('publicationTime', 'App\Content\PublicationTime')

@section('title', __('ui.admin.polls_title'))

@section('content')
    <div class="admin-shell py-10 lg:py-14">
        <div>
            <div class="eyebrow mb-4">{{ __('ui.admin.eyebrow') }}</div>
            <h1 class="font-display text-4xl text-white sm:text-5xl">{{ __('ui.admin.polls_heading') }}</h1>
            <p class="mt-3 max-w-3xl text-silver">{{ __('ui.admin.polls_intro') }}</p>
        </div>

        <main class="mt-8 grid min-w-0 content-start gap-6">
            @include('admin.polls.status-messages')

            <section class="panel-card p-5 sm:p-7">
                <p class="kicker">{{ __('ui.admin.poll_new') }}</p>
                <form method="POST" action="{{ route('admin.polls.store') }}" class="mt-5 grid gap-5">
                    @csrf
                    @include('admin.polls.fields', ['poll' => null])
                    <div class="flex justify-end">
                        <button type="submit" class="button button-primary">{{ __('ui.admin.poll_create') }}</button>
                    </div>
                </form>
            </section>

            <section class="grid gap-4">
                @forelse ($polls as $poll)
                    @php($pollState = $poll->stateAt($now))
                    <article class="panel-card flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-7">
                        <div>
                            <h2 class="text-xl font-semibold text-white">{{ $poll->question_en }}</h2>
                            <p class="mt-2 text-sm text-silver">
                                {{ $publicationTime->forAdministratorInput($poll->starts_at) }} → {{ $publicationTime->forAdministratorInput($poll->ends_at) }}
                                · {{ __('ui.admin.poll_votes_total', ['count' => number_format($poll->votes_count)]) }}
                            </p>
                            <p class="mt-2 text-xs font-semibold uppercase tracking-[0.12em] text-gold">{{ __('ui.admin.poll_states.'.$pollState->value) }}</p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('admin.polls.results', $poll) }}" class="button button-ghost">{{ __('ui.admin.poll_results') }}</a>
                            <a href="{{ route('admin.polls.edit', $poll) }}" class="button button-ghost">{{ __('ui.admin.poll_edit') }}</a>
                            <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm(@js(__('ui.admin.poll_delete_confirm', ['count' => number_format($poll->votes_count)])))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button button-ghost text-red-200">{{ __('ui.admin.poll_delete') }}</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="panel-card p-8 text-center text-steel">{{ __('ui.admin.polls_empty') }}</div>
                @endforelse

                {{ $polls->links() }}
            </section>
        </main>
    </div>
@endsection
