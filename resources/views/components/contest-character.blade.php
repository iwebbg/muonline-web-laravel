@props(['name', 'profileUrl'])

@if ($profileUrl !== null)
    <a href="{{ $profileUrl }}" {{ $attributes->class('font-semibold text-white transition hover:text-gold') }}>{{ $name }}</a>
@else
    <span {{ $attributes->class('font-semibold text-silver') }} title="{{ __('ui.hall_of_fame.character_missing') }}">{{ $name }}</span>
@endif
