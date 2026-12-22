@php
    $locales = config('app.available_locales');
    $current = app()->getLocale();
    $dir = $locales[$current]['dir'] ?? 'ltr';

    // The app's main sections. 'tab' = also in the phone tab bar (room for 5; the rest is in the
    // desktop menu, the account menu and on Home). 'short' = a shorter word for the narrow tab.
    $nav = [
        ['label' => 'Home',           'icon' => 'home',     'route' => 'home', 'tab' => true],
        ['label' => 'Places',         'icon' => 'map-pin',  'route' => 'places.index', 'active' => 'places.*', 'tab' => true],
        ['label' => 'Plan a Trip',    'icon' => 'calendar', 'route' => 'plan.create', 'active' => 'plan.*', 'tab' => true],
        ['label' => 'Route',          'icon' => 'route',    'route' => 'route.show', 'active' => 'route.*', 'tab' => true],
        ['label' => 'My Trips',       'icon' => 'suitcase', 'route' => 'trips.index', 'active' => 'trips.*', 'auth' => true],
        ['label' => 'Travel Phrases', 'icon' => 'chat',     'route' => 'phrases.index', 'tab' => true, 'short' => 'Phrases'],
        ['label' => 'Guides',         'icon' => 'book',     'route' => 'guides.index', 'active' => 'guides.*'],
        ['label' => 'AI Assistant',   'icon' => 'sparkles', 'route' => 'assistant.show', 'active' => 'assistant.*'],
    ];
    // "My Trips" only for logged-in users.
    $nav = array_values(array_filter($nav, fn ($item) => ! ($item['auth'] ?? false) || auth()->check()));
    $tabs = array_values(array_filter($nav, fn ($item) => $item['tab'] ?? false));

    $url = fn ($item) => $item['route'] ? route($item['route']) : '#';
    // 'active' lets a tab stay highlighted on its sub-pages (e.g. places.* covers a single place too).
    $isActive = fn ($item) => $item['route'] && request()->routeIs($item['active'] ?? $item['route']);
@endphp
<!DOCTYPE html>
<html lang="{{ $current }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', __('Home')) · TripMate</title>

    {{-- Fonts: Inter (Latin) + IBM Plex Sans Arabic --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">

    {{-- PWA: lets the phone install TripMate as an app --}}
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#0f5c45">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="TripMate">

    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>

    {{-- Extra tags from a page, e.g. <meta name="robots" content="noindex"> --}}
    @stack('head')
</head>
<body>
    <a href="#main" class="visually-hidden">{{ __('Skip to content') }}</a>

    {{-- ===== Top bar ===== --}}
    <header class="site-header">
        <div class="container header-row">
            <a href="{{ route('home') }}" class="logo">
                <img src="{{ asset('icons/icon-192.png') }}" alt="">
                <span>TripMate</span>
            </a>

            {{-- Desktop menu (phones use the bottom tab bar) --}}
            <nav class="main-nav" aria-label="{{ __('Main menu') }}">
                @foreach ($nav as $item)
                    <a href="{{ $url($item) }}" @if ($isActive($item)) aria-current="page" @endif>{{ __($item['label']) }}</a>
                @endforeach
            </nav>

            <div class="header-actions">
                {{-- Language menu --}}
                <details class="menu">
                    <summary aria-label="{{ __('Language') }}">
                        <x-icon name="language" class="icon icon-sm" />
                        <span>{{ $locales[$current]['name'] }}</span>
                    </summary>
                    <div class="menu-panel">
                        @foreach ($locales as $code => $info)
                            <a href="{{ route('lang.switch', $code) }}" lang="{{ $code }}" dir="{{ $info['dir'] }}"
                               @if ($code === $current) aria-current="true" @endif>{{ $info['name'] }}</a>
                        @endforeach
                    </div>
                </details>

                @auth
                    {{-- Logged in: user menu --}}
                    <details class="menu">
                        <summary aria-label="{{ __('Account') }}">
                            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="user-name">{{ auth()->user()->name }}</span>
                        </summary>
                        <div class="menu-panel">
                            <p class="menu-note" dir="ltr">{{ auth()->user()->email }}</p>
                            <a href="{{ route('account.show') }}">{{ __('My account') }}</a>
                            <a href="{{ route('trips.index') }}">{{ __('My trips') }}</a>
                            <a href="{{ route('assistant.show') }}">{{ __('AI Assistant') }}</a>
                            @can('access-admin')
                                <a href="{{ route('admin.dashboard') }}">{{ __('Admin') }}</a>
                            @endcan
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="danger">{{ __('Log out') }}</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-outline auth-link">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-sm btn-primary auth-link">{{ __('Register') }}</a>
                    <a href="{{ route('login') }}" class="icon-btn auth-icon" aria-label="{{ __('Log in') }}">
                        <x-icon name="user" />
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- ===== Page content ===== --}}
    <main id="main">
        @if (session('error'))
            <div class="container">
                <div class="flash flash-error" role="alert">
                    <x-icon name="warning" />
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="container">
                <div class="flash" role="status" data-flash>
                    <x-icon name="check" />
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-row">
            <div class="footer-brand">
                <span class="logo">TripMate</span>
                <p>{{ __('Istanbul, in your language.') }}</p>
            </div>
            <div>
                <nav class="footer-nav" aria-label="{{ __('Footer menu') }}">
                    <a href="{{ route('guides.index') }}">{{ __('Guides') }}</a>
                    <a href="{{ route('airport.guide') }}">{{ __('Arrival guide') }}</a>
                    <a href="{{ route('assistant.show') }}">{{ __('AI Assistant') }}</a>
                    <a href="{{ route('phrases.index') }}">{{ __('Travel Phrases') }}</a>
                </nav>
                <p>TripMate © {{ date('Y') }} · {{ __('Graduation project') }}</p>
            </div>
        </div>
    </footer>

    {{-- ===== Phone bottom tab bar ===== --}}
    <nav class="tabbar" aria-label="{{ __('Main menu') }}" style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr))">
        @foreach ($tabs as $item)
            <a href="{{ $url($item) }}" @if ($isActive($item)) aria-current="page" @endif>
                <x-icon :name="$item['icon']" />
                <span>{{ __($item['short'] ?? $item['label']) }}</span>
            </a>
        @endforeach
    </nav>
</body>
</html>
