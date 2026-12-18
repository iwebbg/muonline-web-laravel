@extends('layouts.admin')

@section('title', __('ui.admin.marketing_title'))

@section('content')
    <div class="admin-shell py-10 lg:py-14">
        <div>
            <div class="eyebrow mb-4">{{ __('ui.admin.eyebrow') }}</div>
            <h1 class="font-display text-4xl text-white sm:text-5xl">{{ __('ui.admin.marketing_heading') }}</h1>
            <p class="mt-3 max-w-3xl text-silver">{{ __('ui.admin.marketing_intro') }}</p>
        </div>

        <main class="mt-8 grid min-w-0 content-start gap-6">
            @if (session('status'))
                <div class="rounded-2xl border border-emerald-300/25 bg-emerald-300/8 p-4 text-sm text-emerald-100" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl border border-red-300/25 bg-red-300/8 p-4 text-sm text-red-100" role="alert">{{ $errors->first() }}</div>
            @endif

            <section class="grid gap-4 sm:grid-cols-2">
                <div class="panel-card p-5">
                    <p class="kicker">{{ __('ui.admin.marketing_audience') }}</p>
                    <p class="mt-2 text-3xl font-semibold text-white">{{ $audienceCount === null ? '—' : number_format($audienceCount) }}</p>
                    <p class="mt-1 text-sm text-steel">{{ $audienceCount === null ? __('ui.admin.marketing_audience_unavailable') : __('ui.admin.marketing_audience_help') }}</p>
                </div>
                <div class="panel-card p-5">
                    <p class="kicker">{{ __('ui.admin.marketing_unsubscribed') }}</p>
                    <p class="mt-2 text-3xl font-semibold text-white">{{ number_format($unsubscribedCount) }}</p>
                    <p class="mt-1 text-sm text-steel">{{ __('ui.admin.marketing_unsubscribed_help') }}</p>
                </div>
            </section>

            <section class="panel-card p-5 sm:p-7">
                <p class="kicker">{{ __('ui.admin.marketing_create') }}</p>
                <form method="POST" action="{{ route('admin.marketing-campaigns.store') }}" class="mt-5 grid gap-5">
                    @csrf
                    @include('admin.marketing-campaigns.fields', ['campaign' => null])
                    <div class="flex justify-end">
                        <button type="submit" class="button button-primary">{{ __('ui.admin.marketing_save_draft') }}</button>
                    </div>
                </form>
            </section>

            <section class="grid gap-3">
                <p class="kicker">{{ __('ui.admin.marketing_campaigns') }}</p>
                @forelse ($campaigns as $campaign)
                    <a href="{{ route('admin.marketing-campaigns.edit', $campaign) }}" class="panel-card flex flex-col gap-3 p-5 transition hover:border-gold/30 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @include('admin.marketing-campaigns.status', ['status' => $campaign->status])
                                <span class="text-xs uppercase text-steel">{{ $campaign->locale }}</span>
                            </div>
                            <h2 class="mt-2 truncate text-lg font-semibold text-white">{{ $campaign->subject }}</h2>
                        </div>
                        @if ($campaign->recipients_total > 0)
                            <p class="shrink-0 text-sm text-silver">
                                {{ __('ui.admin.marketing_progress', ['sent' => $campaign->sent_count, 'total' => $campaign->recipients_total]) }}
                            </p>
                        @endif
                    </a>
                @empty
                    <article class="panel-card py-12 text-center">
                        <p class="text-silver">{{ __('ui.admin.marketing_empty') }}</p>
                    </article>
                @endforelse

                {{ $campaigns->links() }}
            </section>
        </main>
    </div>
@endsection
