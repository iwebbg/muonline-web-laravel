<x-mail::message :mail-branding="$mailBranding">
@foreach (['en', 'bg'] as $mailLocale)
# {{ __('ui.credit_receipt.mail_heading', [], $mailLocale) }}

{{ __('ui.credit_receipt.mail_intro', [], $mailLocale) }}

<x-mail::table>
| | |
|:--|:--|
| {{ __('ui.credit_receipt.package', [], $mailLocale) }} | {{ $packageTitles[$mailLocale] }} |
| {{ __('ui.credit_receipt.credits', [], $mailLocale) }} | {{ $credits }} |
| {{ __('ui.credit_receipt.price', [], $mailLocale) }} | {{ $price }} |
| {{ __('ui.credit_receipt.date', [], $mailLocale) }} | {{ $creditedAt }} |
| {{ __('ui.credit_receipt.payment_id', [], $mailLocale) }} | {{ $paymentId }} |
</x-mail::table>

@if ($consentSentence !== null)
{{ __('ui.credit_receipt.consent_intro', [], $mailLocale) }}

> {{ $consentSentence }}
@endif

@if ($termsOfSaleUrl !== null)
{{ __('ui.credit_receipt.terms_link', [], $mailLocale) }} {{ $termsOfSaleUrl }}
@endif

@if ($mailLocale === 'en')
---

@endif
@endforeach
{{ $mailBranding->senderName }}
</x-mail::message>
