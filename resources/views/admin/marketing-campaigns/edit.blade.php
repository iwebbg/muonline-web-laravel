@extends('layouts.admin')

@section('title', __('ui.admin.marketing_title'))

@inject('publicationTime', 'App\Content\PublicationTime')

@section('content')
    @php
        $isEditable = $campaign->status->isEditable();
        $isActive = $campaign->status->isActive();
        $timezone = (string) config('game.content_timezone');
    @endphp

    <div class="admin-shell py-10 lg:py-14">
        <div>
            <a href="{{ route('admin.marketing-campaigns.index') }}" class="text-sm text-steel hover:text-white">← {{ __('ui.admin.marketing_back') }}</a>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                @include('admin.marketing-campaigns.status', ['status' => $campaign->status])
                <span class="text-xs uppercase text-steel">{{ $campaign->locale }}</span>
            </div>
            <h1 class="mt-3 font-display text-3xl text-white sm:text-4xl">{{ $campaign->subject }}</h1>
        </div>

        <main class="mt-8 grid min-w-0 content-start gap-6">
            @if (session('status'))
                <div class="rounded-2xl border border-emerald-300/25 bg-emerald-300/8 p-4 text-sm text-emerald-100" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl border border-red-300/25 bg-red-300/8 p-4 text-sm text-red-100" role="alert">{{ $errors->first() }}</div>
            @endif

            @if ($campaign->recipients_total > 0)
                <section class="panel-card p-5 sm:p-7">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="kicker">{{ __('ui.admin.marketing_delivery') }}</p>
                            <p class="mt-2 text-xl font-semibold text-white">{{ __('ui.admin.marketing_progress', ['sent' => $campaign->sent_count, 'total' => $campaign->recipients_total]) }}</p>
                            @if ($campaign->status === \App\Marketing\MarketingCampaignStatus::Scheduled && $campaign->scheduled_at !== null)
                                <p class="mt-1 text-sm text-silver">{{ __('ui.admin.marketing_scheduled_for', ['time' => $campaign->scheduled_at->setTimezone($timezone)->format('Y-m-d H:i'), 'timezone' => $timezone]) }}</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($isActive)
                                <a href="{{ route('admin.marketing-campaigns.edit', $campaign) }}" class="button button-ghost">{{ __('ui.admin.marketing_refresh') }}</a>
                                <form method="POST" action="{{ route('admin.marketing-campaigns.cancel', $campaign) }}" onsubmit="return confirm(@js(__('ui.admin.marketing_cancel_confirm')))">
                                    @csrf
                                    <button type="submit" class="button button-ghost text-red-200">{{ __('ui.admin.marketing_cancel') }}</button>
                                </form>
                            @endif
                            @if ($campaign->status === \App\Marketing\MarketingCampaignStatus::Partial)
                                <form method="POST" action="{{ route('admin.marketing-campaigns.retry', $campaign) }}">
                                    @csrf
                                    <button type="submit" class="button button-primary">{{ __('ui.admin.marketing_retry', ['count' => $campaign->failed_count]) }}</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 h-2 overflow-hidden rounded-full bg-white/8" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $campaign->progressPercent() }}">
                        <div class="h-full rounded-full bg-gradient-to-r from-crimson to-gold" style="width: {{ $campaign->progressPercent() }}%"></div>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                        @foreach (['sent_count' => 'marketing_count_sent', 'failed_count' => 'marketing_count_failed', 'suppressed_count' => 'marketing_count_unsubscribed', 'recipients_total' => 'marketing_count_total'] as $counter => $labelKey)
                            <div>
                                <dt class="text-steel">{{ __('ui.admin.'.$labelKey) }}</dt>
                                <dd class="mt-1 text-lg font-semibold text-white">{{ number_format($campaign->{$counter}) }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @if ($failedRecipients->isNotEmpty())
                        <div class="mt-6 overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="text-steel">
                                    <tr>
                                        <th class="py-2 pr-4">{{ __('ui.admin.marketing_recipient') }}</th>
                                        <th class="py-2">{{ __('ui.admin.marketing_error') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($failedRecipients as $failedRecipient)
                                        <tr class="border-t border-white/8">
                                            <td class="py-2 pr-4 text-white">{{ $failedRecipient->account_id }} · {{ $failedRecipient->email }}</td>
                                            <td class="py-2 text-red-200">{{ $failedRecipient->last_error }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif

            @if ($isEditable)
                <section class="panel-card p-5 sm:p-7">
                    <p class="kicker">{{ __('ui.admin.marketing_message') }}</p>
                    <form method="POST" action="{{ route('admin.marketing-campaigns.update', $campaign) }}" class="mt-5 grid gap-5">
                        @csrf
                        @method('PUT')
                        @include('admin.marketing-campaigns.fields', ['campaign' => $campaign])
                        <div class="flex flex-wrap justify-end gap-2">
                            <a href="{{ route('admin.marketing-campaigns.preview', $campaign) }}" target="_blank" rel="noopener" class="button button-ghost">{{ __('ui.admin.marketing_preview') }}</a>
                            <button type="submit" class="button button-primary">{{ __('ui.admin.marketing_save_draft') }}</button>
                        </div>
                    </form>
                </section>

                <section class="grid gap-6 lg:grid-cols-2">
                    <form method="POST" action="{{ route('admin.marketing-campaigns.test', $campaign) }}" class="panel-card grid content-start gap-4 p-5 sm:p-7">
                        @csrf
                        <p class="kicker">{{ __('ui.admin.marketing_test') }}</p>
                        <p class="text-sm text-steel">{{ __('ui.admin.marketing_test_help') }}</p>
                        <label class="field-group">
                            <span>{{ __('ui.admin.marketing_test_email') }}</span>
                            <input type="email" name="test_email" value="{{ old('test_email', auth('admin')->user()?->email) }}" required maxlength="255">
                        </label>
                        <div><button type="submit" class="button button-ghost">{{ __('ui.admin.marketing_send_test') }}</button></div>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('admin.marketing-campaigns.queue', $campaign) }}"
                        class="panel-card grid content-start gap-4 p-5 sm:p-7"
                        x-data="{ sendMode: @js(old('send_mode', 'now')) }"
                        onsubmit="return confirm(@js(__('ui.admin.marketing_send_confirm', ['count' => $audienceCount ?? '?'])))"
                    >
                        @csrf
                        <p class="kicker">{{ __('ui.admin.marketing_send') }}</p>
                        <p class="text-sm text-steel">{{ __('ui.admin.marketing_send_help', ['count' => $audienceCount ?? '—']) }}</p>
                        <label class="flex items-center gap-3 text-sm text-white">
                            <input type="radio" name="send_mode" value="now" x-model="sendMode">
                            {{ __('ui.admin.marketing_send_now') }}
                        </label>
                        <label class="flex items-center gap-3 text-sm text-white">
                            <input type="radio" name="send_mode" value="scheduled" x-model="sendMode">
                            {{ __('ui.admin.marketing_send_later') }}
                        </label>
                        <label class="field-group" x-show="sendMode === 'scheduled'" x-cloak>
                            <span>{{ __('ui.admin.marketing_scheduled_at') }}</span>
                            <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', $launchAt !== null ? $publicationTime->forAdministratorInput($launchAt) : '') }}" x-bind:required="sendMode === 'scheduled'">
                            <small>{{ __('ui.admin.marketing_scheduled_at_help', ['timezone' => $timezone]) }}</small>
                        </label>
                        <div><button type="submit" class="button button-primary">{{ __('ui.admin.marketing_queue') }}</button></div>
                    </form>
                </section>

                @if ($campaign->status === \App\Marketing\MarketingCampaignStatus::Draft)
                    <form method="POST" action="{{ route('admin.marketing-campaigns.destroy', $campaign) }}" class="flex justify-end" onsubmit="return confirm(@js(__('ui.admin.marketing_delete_confirm')))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button-ghost text-red-200">{{ __('ui.admin.marketing_delete') }}</button>
                    </form>
                @endif
            @else
                <section class="panel-card p-5 sm:p-7">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="kicker">{{ __('ui.admin.marketing_message') }}</p>
                        <a href="{{ route('admin.marketing-campaigns.preview', $campaign) }}" target="_blank" rel="noopener" class="button button-ghost">{{ __('ui.admin.marketing_preview') }}</a>
                    </div>
                    <pre class="mt-4 whitespace-pre-wrap font-mono text-sm text-silver">{{ $campaign->body_markdown }}</pre>
                </section>
            @endif
        </main>
    </div>
@endsection
