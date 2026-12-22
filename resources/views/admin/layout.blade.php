{{--
    Admin layout. English labels (allowed for the admin), but CSS uses logical properties,
    so it stays correct if the admin is translated to Arabic later.
    Never cached by the service worker (see public/sw.js) and never indexed.
--}}
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · TripMate admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
</head>
<body class="admin">
    <header class="admin-bar">
        <div class="container admin-bar-row">
            <a href="{{ route('admin.dashboard') }}" class="logo"><img src="{{ asset('icons/icon-192.png') }}" alt=""> <span>TripMate admin</span></a>
            <nav class="admin-nav" aria-label="Admin">
                @foreach (['admin.dashboard' => 'Dashboard', 'admin.places.index' => 'Places', 'admin.phrases.index' => 'Phrases', 'admin.guides.index' => 'Guides', 'admin.gaps.index' => 'Questions', 'admin.transport' => 'Transport', 'admin.users' => 'Users'] as $routeName => $label)
                    <a href="{{ route($routeName) }}" @if (request()->routeIs(str_replace('.index', '.*', $routeName))) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <a href="{{ route('home') }}" class="admin-back">← {{ __('Back to the app') }}</a>
        </div>
    </header>

    <main class="container admin-main">
        @if (session('status'))
            <p class="flash" role="status"><x-icon name="check" /> <span>{{ session('status') }}</span></p>
        @endif
        @if ($errors->any())
            <div class="form-alert" role="alert">{{ __('Please fix the highlighted fields.') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
