{{--
    Links to the website of the server chosen in the home page server list, when it is not this
    website's server. Must sit inside an element whose x-data is serverStatusBoard.
--}}
@props(['servers'])

@foreach ($servers as $serverIndex => $directoryServer)
    @continue($directoryServer['is_current'])
    <a
        href="{{ $directoryServer['url'] }}"
        rel="external"
        x-cloak
        x-show="isSelected({{ $serverIndex }})"
        {{ $attributes->class(['inline-flex items-center gap-1.5 text-sm font-semibold text-gold underline-offset-4 hover:underline']) }}
    >
        <span>{{ __('ui.home.visit_server', ['server' => $directoryServer['name']]) }}</span>
        <span aria-hidden="true">→</span>
    </a>
@endforeach
