@extends('layouts.admin')

@section('title', __('ui.invites.admin.settings_heading'))

@php
    $values = $settings->toArray();
    $prizeLines = [
        'contestPrizesEn' => array_column($settings->contestPrizes, 'en'),
        'contestPrizesBg' => array_column($settings->contestPrizes, 'bg'),
    ];
    $numberGroups = [
        'welcome' => [
            'welcomeCredits' => [1, 1000000],
            'welcomeLevel' => [1, 1000],
            'welcomeMaximumPerAddress' => [1, 1000],
        ],
        'referral' => [
            'referrerCredits' => [0, 1000000],
            'invitedCredits' => [0, 1000000],
            'requiredResets' => [0, 10000],
            'requiredLevel' => [0, 1000],
            'minimumAccountAgeDays' => [0, 365],
            'cookieDays' => [1, 365],
            'maximumPaidInvites' => [1, 100000],
            'dailyPaidInvites' => [1, 100000],
        ],
    ];
@endphp

@section('content')
    <div class="admin-shell py-10 lg:py-14">
        <h1 class="font-display text-4xl text-white sm:text-5xl">{{ __('ui.invites.admin.settings_heading') }}</h1>
        <p class="mt-3 max-w-3xl text-silver">{{ __('ui.invites.admin.settings_intro') }}</p>

        <div class="mt-8 grid gap-6">
            @if (session('status'))
                <div class="rounded-2xl border border-emerald-300/25 bg-emerald-300/8 p-4 text-sm text-emerald-100" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl border border-red-300/25 bg-red-300/8 p-4 text-sm text-red-100" role="alert">{{ $errors->first() }}</div>
            @endif
            @unless ($emailVerificationRequired)
                <div class="rounded-2xl border border-amber-300/25 bg-amber-300/8 p-4 text-sm text-amber-100" role="alert">
                    {{ __('ui.invites.admin.verification_off') }}
                </div>
            @endunless
            @unless ($visitorAddressIsPublic)
                <div class="rounded-2xl border border-amber-300/25 bg-amber-300/8 p-4 text-sm text-amber-100" role="alert">
                    {{ __('ui.invites.admin.private_address', ['address' => $visitorAddress]) }}
                </div>
            @endunless

            <form method="POST" action="{{ route('admin.invite-settings.update') }}" class="panel-card p-5 sm:p-7">
                @csrf
                @method('PUT')

                <section>
                    <h2 class="text-xl font-semibold text-white">{{ __('ui.invites.admin.welcome_section') }}</h2>
                    <label class="toggle-control mt-5">
                        <input type="hidden" name="welcomeEnabled" value="0">
                        <input type="checkbox" name="welcomeEnabled" value="1" @checked(old('welcomeEnabled', $values['welcomeEnabled']))>
                        <span aria-hidden="true"></span><span>{{ __('ui.invites.admin.fields.welcomeEnabled') }}</span>
                    </label>
                    <div class="mt-5 grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                        <label class="field-group">
                            <span>{{ __('ui.invites.admin.fields.welcomeTrigger') }}</span>
                            <select name="welcomeTrigger">
                                @foreach (\App\Referrals\WelcomeBonusTrigger::cases() as $trigger)
                                    <option value="{{ $trigger->value }}" @selected(old('welcomeTrigger', $values['welcomeTrigger']) === $trigger->value)>{{ __('ui.invites.admin.triggers.'.$trigger->value) }}</option>
                                @endforeach
                            </select>
                        </label>
                        @foreach ($numberGroups['welcome'] as $field => [$minimum, $maximum])
                            <label class="field-group">
                                <span>{{ __('ui.invites.admin.fields.'.$field) }}</span>
                                <input type="number" name="{{ $field }}" value="{{ old($field, $values[$field]) }}" min="{{ $minimum }}" max="{{ $maximum }}" required>
                            </label>
                        @endforeach
                    </div>
                    <label class="field-group mt-5">
                        <span>{{ __('ui.invites.admin.fields.blockedEmailDomains') }}</span>
                        <textarea name="blockedEmailDomains" rows="6" class="font-mono text-sm">{{ implode("\n", (array) old('blockedEmailDomains', $values['blockedEmailDomains'])) }}</textarea>
                        <small>{{ __('ui.invites.admin.domains_help') }}</small>
                    </label>
                </section>

                <section class="mt-8 border-t border-white/8 pt-7">
                    <h2 class="text-xl font-semibold text-white">{{ __('ui.invites.admin.referral_section') }}</h2>
                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        @foreach (['referralEnabled', 'rejectSameAddress'] as $field)
                            <label class="toggle-control">
                                <input type="hidden" name="{{ $field }}" value="0">
                                <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $values[$field]))>
                                <span aria-hidden="true"></span><span>{{ __('ui.invites.admin.fields.'.$field) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="mt-5 grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                        @foreach ($numberGroups['referral'] as $field => [$minimum, $maximum])
                            <label class="field-group">
                                <span>{{ __('ui.invites.admin.fields.'.$field) }}</span>
                                <input type="number" name="{{ $field }}" value="{{ old($field, $values[$field]) }}" min="{{ $minimum }}" max="{{ $maximum }}" required>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-4 max-w-3xl text-sm leading-6 text-steel">{{ __('ui.invites.admin.requirements_help') }}</p>
                </section>

                <section class="mt-8 border-t border-white/8 pt-7">
                    <h2 class="text-xl font-semibold text-white">{{ __('ui.invites.admin.contest_section') }}</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-steel">{{ __('ui.invites.admin.contest_help') }}</p>
                    <label class="toggle-control mt-5">
                        <input type="hidden" name="contestEnabled" value="0">
                        <input type="checkbox" name="contestEnabled" value="1" @checked(old('contestEnabled', $values['contestEnabled']))>
                        <span aria-hidden="true"></span><span>{{ __('ui.invites.admin.fields.contestEnabled') }}</span>
                    </label>
                    <div class="mt-5 grid gap-5 md:grid-cols-2">
                        @foreach (['contestStartsOn', 'contestEndsOn'] as $field)
                            <label class="field-group">
                                <span>{{ __('ui.invites.admin.fields.'.$field) }}</span>
                                <input type="date" name="{{ $field }}" value="{{ old($field, $values[$field]) }}">
                            </label>
                        @endforeach
                        @foreach ($prizeLines as $field => $lines)
                            <label class="field-group">
                                <span>{{ __('ui.invites.admin.'.$field) }}</span>
                                <textarea name="{{ $field }}" rows="5">{{ implode("\n", (array) old($field, $lines)) }}</textarea>
                                <small>{{ __('ui.invites.admin.prizes_help') }}</small>
                            </label>
                        @endforeach
                    </div>
                </section>

                <div class="mt-8 flex flex-col gap-3 border-t border-white/8 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-steel">{{ __('ui.admin.current_revision', ['revision' => $revision]) }}</p>
                    <button type="submit" class="button button-primary">{{ __('ui.admin.save_and_apply') }}</button>
                </div>
            </form>

            <x-admin-revision-history
                :revisions="$recentRevisions"
                :title="__('ui.admin.revision_history')"
                :empty-message="__('ui.admin.no_revisions')"
                wide
            />
        </div>
    </div>
@endsection
