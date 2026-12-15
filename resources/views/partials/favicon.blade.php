@php
    $siteLogoUrl = \App\Models\Setting::siteLogoUrl();
@endphp
@if ($siteLogoUrl)
    <link rel="icon" href="{{ $siteLogoUrl }}">
@else
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
@endif
