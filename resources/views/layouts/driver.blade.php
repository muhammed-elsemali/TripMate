@php
    $locales = config('app.available_locales');
    $current = app()->getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ $current }}" dir="{{ $locales[$current]['dir'] ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title') · TripMate</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#052a20">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
{{-- No header, no menus: this page is shown to a driver. --}}
<body class="driver-page" data-wake-lock>
    @yield('content')
</body>
</html>
