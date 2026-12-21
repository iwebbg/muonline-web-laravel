@props(['analytics'])

{{-- Only describes the script. resources/js/visitor-analytics.js loads it after the visitor agrees. --}}
@if ($analytics->isConfigured())
    <meta
        name="visitor-analytics"
        content="{{ $analytics->scriptUrl }}"
        data-website="{{ $analytics->websiteKey }}"
        data-measured="{{ $analytics->measuresRoute(request()->route()?->getName()) ? 'true' : 'false' }}"
    >
@endif
