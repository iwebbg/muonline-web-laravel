<x-mail::message :mail-branding="$mailBranding">
@if ($preheader !== null)
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $preheader }}</div>
@endif
{!! $bodyHtml !!}

<x-slot:subcopy>
@if ($unsubscribeUrl !== null)
{{ __('ui.marketing.mail_reason') }} [{{ __('ui.marketing.mail_unsubscribe') }}]({{ $unsubscribeUrl }})
@else
{{ __('ui.marketing.mail_test_notice') }}
@endif
</x-slot:subcopy>
</x-mail::message>
