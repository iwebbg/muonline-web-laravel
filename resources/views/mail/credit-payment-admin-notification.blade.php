<x-mail::message :mail-branding="$mailBranding">
# {{ __('ui.credit_admin_mail.headings.'.$event->value) }}

{{ __('ui.credit_admin_mail.intros.'.$event->value) }}

<x-mail::table>
| | |
|:--|:--|
| {{ __('ui.credit_admin_mail.account') }} | {{ $account }} |
| {{ __('ui.credit_admin_mail.package') }} | {{ $packageTitle }} |
| {{ __('ui.credit_admin_mail.credits') }} | {{ $credits }} |
| {{ __('ui.credit_admin_mail.price') }} | {{ $price }} |
| {{ __('ui.credit_admin_mail.provider') }} | {{ $provider }} |
| {{ __('ui.credit_admin_mail.status') }} | {{ $status }} |
| {{ __('ui.credit_admin_mail.created_at') }} | {{ $createdAt }} |
| {{ __('ui.credit_admin_mail.payment_id') }} | {{ $paymentId }} |
</x-mail::table>

<x-mail::button :url="$adminUrl">
{{ __('ui.credit_admin_mail.open') }}
</x-mail::button>

{{ $mailBranding->senderName }}
</x-mail::message>
