@extends('layouts.app')

@section('title', __('Home'))

@include('partials.fx')

@section('content')
    <section class="hero">
        {{-- Background photo (decoration, so alt is empty): a wide cut for big screens, a tall cut for phones.
             Source and licence: docs/photo-sources.md --}}
        @if (is_file(public_path('images/hero.jpg')))
            @php
                $heroVersion = '?v='.filemtime(public_path('images/hero.jpg'));
                [$heroW, $heroH] = getimagesize(public_path('images/hero.jpg'));
                [$heroSmW, $heroSmH] = getimagesize(public_path('images/hero-sm.jpg'));
            @endphp
            <picture class="hero-media">
                <source media="(max-width: 700px)" srcset="{{ asset('images/hero-sm.jpg').$heroVersion }}" width="{{ $heroSmW }}" height="{{ $heroSmH }}">
                <img class="hero-photo" src="{{ asset('images/hero.jpg').$heroVersion }}"
                     width="{{ $heroW }}" height="{{ $heroH }}" alt="" fetchpriority="high" decoding="async">
            </picture>
        @endif

        <div class="container hero-inner">
            <h1 class="tm-rise">{{ __('Istanbul, in your language.') }}</h1>
            <p class="hero-lead tm-rise" style="--i: 1">{{ __('Discover places, plan your day and get around with confidence.') }}</p>

            <div class="hero-actions tm-rise" style="--i: 2">
                <a href="{{ route('plan.create') }}" class="btn btn-accent btn-lg">
                    <x-icon name="calendar" class="icon icon-sm" /> {{ __('Plan my day') }}
                </a>
                <a href="{{ route('places.index') }}" class="btn btn-ghost-light btn-lg">{{ __('Explore places') }}</a>
            </div>

            <ul class="hero-pills tm-rise" style="--i: 3">
                <li><a href="{{ route('route.show') }}" class="glass-pill"><x-icon name="route" class="icon icon-xs" /> {{ __('From A to B') }}</a></li>
                <li><a href="{{ route('assistant.show') }}" class="glass-pill"><x-icon name="sparkles" class="icon icon-xs" /> {{ __('Ask the assistant') }}</a></li>
                <li><a href="{{ route('phrases.index') }}" class="glass-pill"><x-icon name="chat" class="icon icon-xs" /> {{ __('Travel phrases') }}</a></li>
            </ul>

            {{-- Real numbers from the database. JavaScript only animates them; the HTML already has the final number. --}}
            <div class="hero-stats tm-rise" style="--i: 4">
                <div class="stat-chip"><strong data-count-up="{{ $placeCount }}" dir="ltr">{{ $placeCount }}</strong><span>{{ __('Places') }}</span></div>
                <div class="stat-chip"><strong data-count-up="{{ $phraseCount }}" dir="ltr">{{ $phraseCount }}</strong><span>{{ __('Travel phrases') }}</span></div>
            </div>
        </div>
    </section>

    {{-- Logged in without a base: a small nudge (guests see nothing) --}}
    @if ($showBaseNudge)
        <section class="section base-nudge-wrap">
            <div class="container">
                <a href="{{ route('account.show') }}#base" class="card base-nudge">
                    <x-icon name="home" class="icon" />
                    <span><strong>{{ __('Set your base') }}</strong><br><small>{{ __('Your hotel area, dorm, university or office. We fill it in as your start.') }}</small></span>
                    <x-icon name="chevron" class="icon icon-xs flip-ltr" />
                </a>
            </div>
        </section>
    @endif

    {{-- Start here: the order follows "who are you?" (nothing is hidden) --}}
    <section class="section start-here">
        <div class="container">
            <h2 class="section-title">{{ __('Start here') }}</h2>
            <div class="audience-grid">
                @foreach ($startCards as $card)
                    <a href="{{ $card['url'] }}" @class(['card', 'audience-card', 'is-mine' => $type === $card['key']]) data-reveal>
                        <span class="choice-icon"><x-icon :name="$card['icon']" /></span>
                        <span class="audience-text">
                            @if ($type === $card['key'])
                                <span class="badge badge-accent">{{ __('For you') }}</span>
                            @endif
                            <strong>{{ $card['title'] }}</strong>
                            <small>{{ $card['text'] }}</small>
                        </span>
                        <x-icon name="chevron" class="icon icon-xs flip-ltr" />
                    </a>
                @endforeach
            </div>
            <p class="start-here-more">
                <a href="{{ route('guides.index') }}" class="link-more"><x-icon name="book" class="icon icon-xs" /> {{ __('All guides') }}</a>
                @auth
                    @unless ($askType)
                        <a href="{{ route('account.show') }}#who" class="link-more">{{ __('Change who you are') }}</a>
                    @endunless
                @endauth
            </p>
            @if ($askType)
                <div class="card who-card">
                    <h3>{{ __('Who are you?') }}</h3>
                    @include('partials.traveler-type-form', ['current' => null])
                </div>
            @endif
        </div>
    </section>

    {{-- Airports: the first thing a visitor needs --}}
    <section class="section airport-strip">
        <div class="container">
            <div class="airport-strip-card" data-reveal>
                <div>
                    <h2>{{ __('Just landed in Istanbul?') }}</h2>
                    <p>{{ __('From IST or SAW airport to your place: metro, airport bus or taxi.') }}</p>
                </div>
                <div class="airport-strip-actions">
                    <a href="{{ route('airport.arrive') }}" class="btn btn-light-on-dark"><x-icon name="plane" class="icon icon-sm" /> {{ __('I just landed') }}</a>
                    <a href="{{ route('airport.depart') }}" class="btn btn-ghost-light">{{ __('Going to the airport') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Featured places --}}
    @if ($featured->isNotEmpty())
        <section class="section section-alt">
            <div class="container">
                <div class="section-head">
                    <h2 class="section-title">{{ __('Must-see places') }}</h2>
                    <a href="{{ route('places.index') }}" class="link-more">
                        {{ __('See all places') }}
                        <x-icon name="chevron" class="icon icon-xs flip-ltr" />
                    </a>
                </div>
                <div class="place-grid">
                    @foreach ($featured as $place)
                        <x-place-card :place="$place" data-reveal />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @php
        $features = [
            ['icon' => 'map-pin',  'title' => 'Places',         'text' => 'Mosques, museums, markets and more', 'url' => route('places.index')],
            ['icon' => 'calendar', 'title' => 'Plan a Trip',    'text' => 'Build your day-by-day itinerary', 'url' => route('plan.create')],
            ['icon' => 'route',    'title' => 'Route',          'text' => 'From A to B, with "arrive by"', 'url' => route('route.show')],
            ['icon' => 'book',     'title' => 'Guides',         'text' => 'For students, business travellers and visitors', 'url' => route('guides.index')],
            ['icon' => 'suitcase', 'title' => 'My Trips',       'text' => 'All your saved trips in one place', 'url' => auth()->check() ? route('trips.index') : route('login')],
            ['icon' => 'chat',     'title' => 'Travel Phrases', 'text' => 'Useful Turkish phrases with audio', 'url' => route('phrases.index')],
            ['icon' => 'sparkles', 'title' => 'AI Assistant',   'text' => 'Ask anything about Istanbul', 'url' => route('assistant.show')],
        ];
    @endphp

    <section class="section">
        <div class="container">
            <h2 class="section-title">{{ __('What can TripMate do?') }}</h2>
            <ul class="feature-list">
                @foreach ($features as $feature)
                    <li data-reveal>
                        <a href="{{ $feature['url'] }}" class="feature-row">
                            <span class="feature-icon"><x-icon :name="$feature['icon']" /></span>
                            <div>
                                <h3>{{ __($feature['title']) }}</h3>
                                <p>{{ __($feature['text']) }}</p>
                            </div>
                            <x-icon name="chevron" class="icon icon-xs flip-ltr" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Shown only when the browser can install the app (see public/js/app.js) --}}
    <section class="container install-wrap">
        <div id="install-banner" class="install-banner" hidden>
            <x-icon name="download" />
            <div class="grow">
                <strong>{{ __('Install TripMate') }}</strong>
                <p>{{ __('Add it to your home screen and use it like an app.') }}</p>
            </div>
            <button id="install-button" type="button" class="btn btn-sm btn-accent">{{ __('Install') }}</button>
        </div>
    </section>
@endsection
