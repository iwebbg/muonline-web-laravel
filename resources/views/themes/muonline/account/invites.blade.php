@extends('layouts.app')

@section('title', __('ui.invites.title'))

@section('content')
    <div class="shell py-10 lg:py-14">
        <x-account-feature-header
            :kicker="__('ui.navigation.account_panel')"
            :heading="__('ui.invites.navigation')"
            :intro="__('ui.invites.intro', [
                'credits' => number_format($settings->referrerCredits),
                'condition' => $condition,
            ])"
            :show-back="false"
        />

        <x-account-navigation class="mt-6" />

        @if ($welcomeBonus !== null)
            <section class="panel-card mt-6 flex flex-wrap items-center justify-between gap-4 p-5 sm:px-7">
                <div>
                    <h2 class="text-lg font-semibold text-white">{{ __('ui.invites.welcome.heading', ['credits' => number_format($welcomeBonus['credits'])]) }}</h2>
                    @if ($welcomeBonus['detail'] !== null)
                        <p class="mt-1 text-sm text-silver">{{ $welcomeBonus['detail'] }}</p>
                    @endif
                </div>
                <x-invite-status :status="$welcomeBonus['status']" />
            </section>
        @endif

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="panel-card p-5 sm:p-7">
                <h2 class="text-xl font-semibold text-white">{{ __('ui.invites.link_heading') }}</h2>
                @if ($inviteUrl === null)
                    <p class="mt-4 text-silver">{{ __('ui.invites.paused') }}</p>
                @else
                    <div class="mt-4 flex flex-col gap-3 sm:flex-row" x-data="inviteLink()">
                        <label class="field-group min-w-0 flex-1">
                            <span class="sr-only">{{ __('ui.invites.link_heading') }}</span>
                            <input type="text" value="{{ $inviteUrl }}" readonly class="w-full" x-ref="link" x-on:focus="$el.select()">
                        </label>
                        <button type="button" class="button button-primary shrink-0" x-on:click="copy()">
                            <span aria-live="polite" x-text="copied ? @js(__('ui.invites.copied')) : @js(__('ui.invites.copy'))">{{ __('ui.invites.copy') }}</span>
                        </button>
                    </div>
                    <h3 class="mt-7 font-semibold text-white">{{ __('ui.invites.rules_heading') }}</h3>
                    <ul class="mt-3 grid list-disc gap-2 pl-5 text-sm leading-6 text-silver">
                        @foreach ($rules as $rule)
                            <li>{{ $rule }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="grid content-start gap-6">
                <section class="panel-card p-5 sm:p-7">
                    <h2 class="text-xl font-semibold text-white">{{ __('ui.invites.earnings_heading') }}</h2>
                    <div class="mt-3">
                        <div class="stat-line"><span>{{ __('ui.invites.totals.invited') }}</span><strong>{{ number_format($totals['invited']) }}</strong></div>
                        <div class="stat-line"><span>{{ __('ui.invites.totals.paid') }}</span><strong>{{ number_format($totals['paid']) }}</strong></div>
                        <div class="stat-line"><span>{{ __('ui.invites.totals.credits') }}</span><strong>{{ number_format($totals['credits']) }}</strong></div>
                    </div>
                </section>

                @if ($settings->referralEnabled)
                    <section class="panel-card p-5 sm:p-7">
                        <x-invite-standings :standings="$standings" :contest="$contest" heading="h2" />
                        <p class="mt-4 border-t border-white/8 pt-4 text-sm text-silver">
                            {{ trans_choice('ui.invites.standings.own', $ownFriends, ['count' => $ownFriends]) }}
                        </p>
                    </section>
                @endif
            </div>
        </div>

        <section class="panel-card mt-6 overflow-hidden">
            <h2 class="p-5 text-xl font-semibold text-white sm:px-7">{{ __('ui.invites.friends_heading') }}</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-y border-white/8 text-xs text-steel">
                        <tr>
                            <th scope="col" class="px-3 py-3 sm:px-7">{{ __('ui.invites.columns.friend') }}</th>
                            <th scope="col" class="px-3 py-3 sm:px-5">{{ __('ui.invites.columns.status') }}</th>
                            <th scope="col" class="px-3 py-3 text-right sm:px-5">{{ __('ui.invites.columns.credits') }}</th>
                            <th scope="col" class="px-3 py-3 sm:px-5 sm:pr-7">{{ __('ui.invites.columns.date') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/6">
                        @forelse ($invites as $invite)
                            <tr>
                                <td class="px-3 py-4 font-semibold text-white sm:px-7">{{ $invite['name'] }}</td>
                                <td class="min-w-36 px-3 py-4 sm:px-5">
                                    <x-invite-status :status="$invite['status']" />
                                    @if ($invite['detail'] !== null)
                                        <span class="mt-1.5 block text-steel">{{ $invite['detail'] }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 text-right sm:px-5 tabular-nums text-white">{{ $invite['credits'] === null ? '–' : '+'.number_format($invite['credits']) }}</td>
                                <td class="px-3 py-4 sm:px-5 text-steel sm:pr-7">{{ $invite['date']->setTimezone(config('game.event_timezone'))->format('d.m.Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-steel">{{ __('ui.invites.no_friends') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($invites->hasPages())
                <div class="border-t border-white/8 p-5">{{ $invites->links() }}</div>
            @endif
        </section>
    </div>
@endsection
