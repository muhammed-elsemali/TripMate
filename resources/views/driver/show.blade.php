@extends('layouts.driver')

@section('title', $card->nameTr)

{{--
    The driver card. Everything in Turkish is plain HTML (works without JavaScript).
    lang="tr" on Turkish text helps screen readers and fonts; dir="ltr" keeps it left-to-right
    even when the app is in Arabic.
--}}
@section('content')
    <main class="driver" id="top">
        <p class="driver-hint">
            <x-icon :name="$card->isAskMode() ? 'walk' : 'car'" class="icon icon-sm" />
            {{ $card->isAskMode() ? __('Show this to someone nearby') : __('Show this screen to the driver') }}
        </p>

        <section class="driver-card" lang="tr" dir="ltr">
            <h1 class="driver-name">{{ $card->nameTr }}</h1>
            @if ($card->districtTr)
                <p class="driver-district">{{ $card->districtTr }}</p>
            @endif
            <p class="driver-main" data-main-sentence>{{ $card->main }}</p>
        </section>
        @if ($card->mainTranslation)
            <p class="driver-translation">{{ $card->mainTranslation }}</p>
        @endif

        {{-- Ready sentences: tap one to show it in big letters (pure CSS, uses #anchor + :target) --}}
        @if ($card->sentences)
            <ul class="say-list">
                @foreach ($card->sentences as $sentence)
                    <li>
                        <a href="#say-{{ $sentence['id'] }}" class="say-card" data-sentence="{{ $sentence['id'] }}">
                            <strong lang="tr" dir="ltr">{{ $sentence['tr'] }}</strong>
                            @if ($sentence['translation'])
                                <span>{{ $sentence['translation'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="driver-tip">{{ __('Tap a sentence to show it in big letters.') }}</p>
        @endif

        <div class="driver-actions">
            <a href="{{ $card->mapsUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-light-on-dark">
                <x-icon name="map" class="icon icon-sm" /> {{ __('Open in Google Maps') }}
            </a>
            <button type="button" class="btn btn-ghost-light" data-fullscreen hidden
                    data-label-exit="{{ __('Exit full screen') }}">
                <x-icon name="sparkles" class="icon icon-sm" /> <span>{{ __('Full screen') }}</span>
            </button>
            <a href="{{ $backUrl }}" class="btn btn-ghost-light">
                <x-icon name="chevron" class="icon icon-sm flip-rtl" /> {{ __('Back') }}
            </a>
        </div>

        {{-- Shown only when the service worker served this page from the offline cache --}}
        <p class="offline-note">
            <x-icon name="check" class="icon icon-xs" /> {{ __('Saved for offline') }}
        </p>
    </main>

    {{-- Big versions of the ready sentences --}}
    @foreach ($card->sentences as $sentence)
        <section id="say-{{ $sentence['id'] }}" class="say-big" aria-label="{{ $sentence['translation'] ?? $sentence['tr'] }}">
            <p lang="tr" dir="ltr">{{ $sentence['tr'] }}</p>
            @if ($sentence['translation'])
                <span>{{ $sentence['translation'] }}</span>
            @endif
            <a href="#top" class="btn btn-light-on-dark">{{ __('Close') }}</a>
        </section>
    @endforeach
@endsection
