@props(['status'])

@php
    $visibleStatus = $status === \App\Referrals\InviteRewardStatus::Paying
        ? \App\Referrals\InviteRewardStatus::Pending
        : $status;
@endphp

<span {{ $attributes->class([
    'inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold',
    'border-amber-300/25 bg-amber-300/8 text-amber-100' => $visibleStatus === \App\Referrals\InviteRewardStatus::Pending,
    'border-emerald-300/25 bg-emerald-300/8 text-emerald-100' => $visibleStatus === \App\Referrals\InviteRewardStatus::Paid,
    'border-red-300/25 bg-red-300/8 text-red-100' => $visibleStatus === \App\Referrals\InviteRewardStatus::Rejected,
]) }}>{{ __('ui.invites.statuses.'.$visibleStatus->value) }}</span>
