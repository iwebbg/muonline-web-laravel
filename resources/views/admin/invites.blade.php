@extends('layouts.admin')

@section('title', __('ui.invites.admin.list_heading'))

@php
    $listName = $showsBonuses ? 'bonuses' : 'invites';
@endphp

@section('content')
    <div class="admin-shell py-10 lg:py-14">
        <h1 class="font-display text-4xl text-white sm:text-5xl">{{ __('ui.invites.admin.list_heading') }}</h1>
        <p class="mt-3 max-w-3xl text-silver">{{ __('ui.invites.admin.list_intro') }}</p>

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-emerald-300/25 bg-emerald-300/8 p-4 text-sm text-emerald-100" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mt-6 rounded-2xl border border-red-300/25 bg-red-300/8 p-4 text-sm text-red-100" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="mt-8 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
            <section class="panel-card p-5 sm:p-6">
                <h2 class="text-lg font-semibold text-white">{{ __('ui.invites.admin.totals_heading') }}</h2>
                <div class="mt-3">
                    @foreach ($totals as $totalKey => $total)
                        <div class="stat-line"><span>{{ __('ui.invites.admin.totals.'.$totalKey) }}</span><strong>{{ number_format($total) }}</strong></div>
                    @endforeach
                </div>
            </section>

            <section class="panel-card overflow-x-auto p-5 sm:p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="text-lg font-semibold text-white">{{ __('ui.invites.standings.heading') }}</h2>
                    <p class="text-sm text-steel">
                        @if ($contest === null)
                            {{ __('ui.invites.admin.all_time') }}
                        @else
                            {{ $contest['startsOn'] ?? '…' }} – {{ $contest['endsOn'] ?? '…' }}
                        @endif
                    </p>
                </div>
                <table class="mt-3 min-w-full text-left text-sm">
                    <thead class="text-xs text-steel">
                        <tr>
                            <th scope="col" class="py-2 pr-4">#</th>
                            <th scope="col" class="py-2 pr-4">{{ __('ui.invites.admin.columns.account') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right">{{ __('ui.invites.standings.friends') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right">{{ __('ui.invites.columns.credits') }}</th>
                            <th scope="col" class="py-2">{{ __('ui.invites.standings.prize') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/6">
                        @forelse ($standings as $standing)
                            <tr>
                                <td class="py-2.5 pr-4 text-gold">{{ $standing['rank'] }}</td>
                                <td class="py-2.5 pr-4"><a class="font-semibold text-white hover:text-gold" href="{{ route('admin.invites.index', ['search' => $standing['accountId']]) }}">{{ $standing['accountId'] }}</a></td>
                                <td class="py-2.5 pr-4 text-right tabular-nums text-silver">{{ number_format($standing['friends']) }}</td>
                                <td class="py-2.5 pr-4 text-right tabular-nums text-silver">{{ number_format($standing['credits']) }}</td>
                                <td class="py-2.5 text-silver">{{ $contest['prizes'][$standing['rank'] - 1]['reward'] ?? '–' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-steel">{{ __('ui.invites.standings.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>

        <section class="panel-card mt-6 overflow-hidden">
            <div class="border-b border-white/8 p-5 sm:p-6">
                <div class="flex flex-wrap gap-2">
                    @foreach (['invites', 'bonuses'] as $list)
                        <a
                            href="{{ route('admin.invites.index', ['list' => $list]) }}"
                            class="button {{ $listName === $list ? 'button-primary' : 'button-ghost' }}"
                            @if ($listName === $list) aria-current="page" @endif
                        >{{ __('ui.invites.admin.lists.'.$list) }}</a>
                    @endforeach
                </div>
                <form method="GET" action="{{ route('admin.invites.index') }}" class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    <input type="hidden" name="list" value="{{ $listName }}">
                    <label class="field-group">
                        <span>{{ __('ui.invites.admin.columns.account') }}</span>
                        <input type="search" name="search" value="{{ $filters['search'] }}" maxlength="10">
                    </label>
                    <label class="field-group">
                        <span>{{ __('ui.invites.columns.status') }}</span>
                        <select name="status">
                            <option value="">{{ __('ui.invites.admin.all') }}</option>
                            @foreach (\App\Referrals\InviteRewardStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('ui.invites.statuses.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field-group">
                        <span>{{ __('ui.invites.admin.columns.reason') }}</span>
                        <select name="reason">
                            <option value="">{{ __('ui.invites.admin.all') }}</option>
                            @foreach (\App\Referrals\InviteRejectionReason::cases() as $reason)
                                <option value="{{ $reason->value }}" @selected($filters['reason'] === $reason->value)>{{ __('ui.invites.rejections.'.$reason->value) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field-group"><span>{{ __('ui.admin.date_from') }}</span><input type="date" name="date_from" value="{{ $filters['dateFrom'] }}"></label>
                    <label class="field-group"><span>{{ __('ui.admin.date_to') }}</span><input type="date" name="date_to" value="{{ $filters['dateTo'] }}"></label>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="button button-primary">{{ __('ui.admin.vote_claim_filter') }}</button>
                        <a href="{{ route('admin.invites.index', ['list' => $listName]) }}" class="button button-ghost">{{ __('ui.admin.vote_claim_clear') }}</a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="text-xs text-steel">
                        <tr>
                            @if ($showsBonuses)
                                <th scope="col" class="px-5 py-4">{{ __('ui.invites.admin.columns.account') }}</th>
                            @else
                                <th scope="col" class="px-5 py-4">{{ __('ui.invites.admin.columns.referrer') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('ui.invites.admin.columns.invited') }}</th>
                            @endif
                            <th scope="col" class="px-5 py-4">{{ __('ui.invites.columns.status') }}</th>
                            <th scope="col" class="px-5 py-4 text-right">{{ __('ui.invites.columns.credits') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('ui.invites.admin.columns.registered') }}</th>
                            <th scope="col" class="px-5 py-4"><span class="sr-only">{{ __('ui.invites.admin.reject') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/6">
                        @forelse ($rewards as $reward)
                            @php
                                $rewardAccount = $showsBonuses ? $reward->account_id : $reward->invited_account_id;
                                $rejectUrl = $showsBonuses
                                    ? route('admin.welcome-bonuses.reject', $reward)
                                    : route('admin.invites.reject', $reward);
                            @endphp
                            <tr x-data="{ rejecting: false }">
                                @unless ($showsBonuses)
                                    <td class="px-5 py-4 font-semibold text-white">{{ $reward->referrer_account_id }}</td>
                                @endunless
                                <td class="px-5 py-4 font-semibold text-white">{{ $rewardAccount }}</td>
                                <td class="min-w-56 px-5 py-4">
                                    <x-invite-status :status="$reward->status" />
                                    @if ($reward->rejection_reason !== null)
                                        <span class="mt-1.5 block text-silver">{{ __('ui.invites.rejections.'.$reward->rejection_reason->value) }}</span>
                                    @elseif ($reward->waiting_for !== null)
                                        <span class="mt-1.5 block text-steel">{{ __('ui.invites.admin.waiting.'.$reward->waiting_for->value) }}</span>
                                    @elseif ($reward->status === \App\Referrals\InviteRewardStatus::Paying)
                                        <span class="mt-1.5 block text-steel">{{ __('ui.invites.admin.paying') }}</span>
                                    @endif
                                    @if ($reward->review_note !== null)
                                        <span class="mt-1 block max-w-80 break-words text-xs text-steel">{{ $reward->reviewer?->name }}: {{ $reward->review_note }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums text-silver">
                                    @if ($showsBonuses)
                                        {{ $reward->credits === null ? '–' : number_format($reward->credits) }}
                                    @else
                                        {{ $reward->referrer_credits === null ? '–' : number_format($reward->referrer_credits).' + '.number_format($reward->invited_credits) }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-steel">{{ $reward->created_at->setTimezone(config('game.event_timezone'))->format('Y-m-d H:i') }}</td>
                                <td class="px-5 py-4 text-right">
                                    @if ($reward->status === \App\Referrals\InviteRewardStatus::Pending)
                                        <button type="button" class="button button-ghost text-red-200" x-on:click="rejecting = true">{{ __('ui.invites.admin.reject') }}</button>
                                        <template x-teleport="body">
                                            <div x-cloak x-show="rejecting" class="fixed inset-0 z-[120] grid place-items-center bg-black/80 p-4 backdrop-blur-sm" x-on:click.self="rejecting = false" x-on:keydown.escape.window="rejecting = false" role="dialog" aria-modal="true" aria-label="{{ __('ui.invites.admin.reject') }}">
                                                <form method="POST" action="{{ $rejectUrl }}" class="panel-card w-full max-w-lg p-6 sm:p-8">
                                                    @csrf
                                                    <h2 class="text-2xl font-semibold text-white">{{ __('ui.invites.admin.reject_heading', ['account' => $rewardAccount]) }}</h2>
                                                    <label class="field-group mt-6">
                                                        <span>{{ __('ui.invites.admin.note') }}</span>
                                                        <textarea name="note" rows="4" minlength="3" maxlength="255" required></textarea>
                                                        <small>{{ __('ui.invites.admin.note_help') }}</small>
                                                    </label>
                                                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                                        <button type="button" class="button button-ghost" x-on:click="rejecting = false">{{ __('ui.admin.cancel') }}</button>
                                                        <button type="submit" class="button button-primary">{{ __('ui.invites.admin.reject') }}</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </template>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-steel">{{ __('ui.invites.admin.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($rewards->hasPages())
                <div class="border-t border-white/8 p-5">{{ $rewards->links() }}</div>
            @endif
        </section>
    </div>
@endsection
