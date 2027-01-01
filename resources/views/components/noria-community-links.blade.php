@props(['socialLinks', 'serverName', 'headingId'])

{{-- The community links of the Noria themes, shown under the hero buttons and again at the end of the home page. --}}
<section {{ $attributes->class('flex flex-wrap items-center gap-4') }} aria-labelledby="{{ $headingId }}">
    <h2 id="{{ $headingId }}" class="text-silver">
        <span aria-hidden="true">{{ __('ui.social.join') }}</span>
        <span class="sr-only">{{ __('ui.social.server_on', ['server' => $serverName]) }}</span>
    </h2>
    <div class="flex flex-wrap gap-2">
        @foreach ($socialLinks as $socialLink)
            <a
                href="{{ $socialLink->url }}"
                target="_blank"
                rel="noopener noreferrer"
                class="noria-social"
                title="{{ $socialLink->type->label() }}{{ $socialLink->label ? ' · '.$socialLink->label : '' }}"
            >
                <img src="{{ asset('images/social/'.$socialLink->type->value.'.svg') }}" alt="">
                <span class="sr-only">{{ $socialLink->type->label() }}@if ($socialLink->label) · {{ $socialLink->label }}@endif {{ __('ui.social.new_tab') }}</span>
            </a>
        @endforeach
    </div>
</section>
