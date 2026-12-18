{{-- Colored label for the state of one campaign. --}}
@php
    $statusClasses = match ($status) {
        \App\Marketing\MarketingCampaignStatus::Sent => 'border-emerald-300/25 bg-emerald-300/8 text-emerald-200',
        \App\Marketing\MarketingCampaignStatus::Partial, \App\Marketing\MarketingCampaignStatus::Cancelled => 'border-amber-300/25 bg-amber-300/8 text-amber-200',
        \App\Marketing\MarketingCampaignStatus::Draft => 'border-white/15 bg-white/5 text-silver',
        default => 'border-sky-300/25 bg-sky-300/8 text-sky-200',
    };
@endphp

<span class="rounded-full border px-2.5 py-1 text-[0.65rem] font-bold uppercase tracking-[0.12em] {{ $statusClasses }}">{{ __('ui.admin.marketing_statuses.'.$status->value) }}</span>
