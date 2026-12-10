@props([
    'noindex' => false,
])

@php
    $id = $analytics['measurement_id'] ?? null;
    $validId = is_string($id) && preg_match('/^G-[A-Z0-9]{6,14}$/', $id) === 1;
    $isStaff = auth()->check();
    $track = $analytics['enabled'] && $validId && ! $noindex && ! ($analytics['skip_staff'] && $isStaff);
@endphp

{{-- Google Search Console ownership proof (admin → Settings → Analytics & SEO). --}}
@if ($analytics['search_console_token'])
    <meta name="google-site-verification" content="{{ $analytics['search_console_token'] }}">
@endif

{{-- Google Analytics 4: only when switched on with a valid Measurement ID; never for signed-in staff. --}}
@if ($track)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', '{{ $id }}');
    </script>
@endif
