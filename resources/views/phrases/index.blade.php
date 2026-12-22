@extends('layouts.app')

@section('title', __('Travel Phrases'))

{{--
    Travel phrases.
    - Without JavaScript: chips jump to a category (#anchors), search uses ?q=, "Show" uses CSS :target.
    - With JavaScript (public/js/app.js): instant search, Listen / Slow (speechSynthesis, tr-TR),
      favorites (localStorage only, nothing is sent to the server).
--}}
@section('content')
    <section class="page-head" id="phrases-top">
        <div class="container">
            <h1>{{ __('Travel phrases') }}</h1>
            <p>{{ __('Find a Turkish sentence, listen to it, or show it to someone.') }}</p>

            <form method="GET" action="{{ route('phrases.index') }}" class="search" role="search">
                <label for="phrase-q" class="visually-hidden">{{ __('Search phrases') }}</label>
                <x-icon name="search" class="icon search-icon" />
                <input id="phrase-q" name="q" type="search" value="{{ $q }}" class="input search-input" autocomplete="off"
                       placeholder="{{ __('Search: thank you, teşekkür, شكرا…') }}" data-phrase-search maxlength="100">
                <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
            </form>
        </div>
    </section>

    <div class="container section-tight phrases-wrap">
        {{-- Category chips: plain links to each section (work offline and without JavaScript) --}}
        <nav class="chips" aria-label="{{ __('Categories') }}">
            <a href="{{ route('phrases.index') }}" class="chip" @if ($q === '') aria-current="true" @endif data-chip-all>{{ __('All') }}</a>
            <button type="button" class="chip chip-toggle" data-filter-favorites aria-pressed="false" hidden>
                <x-icon name="star" class="icon icon-xs" /> {{ __('Favorites') }}
            </button>
            @foreach ($categories as $category)
                <a href="#cat-{{ $category->value }}" class="chip">
                    <x-icon :name="$category->icon()" class="icon icon-xs" /> {{ $category->label() }}
                </a>
            @endforeach
        </nav>

        {{-- Shown by JavaScript when this device cannot speak Turkish --}}
        <p class="note note-warning" data-audio-note hidden>
            <x-icon name="info" class="icon icon-sm" />
            {{ __('Audio is not available on this device (no Turkish voice). You can still use “Show”.') }}
        </p>

        @if ($q !== '')
            <p class="results-count" role="status">{{ trans_choice(':count phrases found', $total) }}</p>
        @endif

        @if ($groups->isEmpty())
            <div class="empty-state">
                <h2>{{ __('No phrase found') }}</h2>
                <p>{{ __('Try another word, in Turkish, Arabic or English.') }}</p>
                <a href="{{ route('phrases.index') }}" class="btn btn-primary">{{ __('Show all phrases') }}</a>
            </div>
        @endif

        {{-- Empty message for the instant (JavaScript) search and for an empty Favorites list --}}
        <p class="empty-inline" data-phrase-empty hidden>{{ __('No phrase found') }}</p>
        <p class="empty-inline" data-favorites-empty hidden>{{ __('No favorites yet. Tap the star on a phrase to keep it here.') }}</p>

        @foreach ($groups as $group)
            @php $category = $group['category']; @endphp
            <section class="phrase-group" id="cat-{{ $category->value }}" data-phrase-group>
                <h2 class="phrase-group-title">
                    <span class="feature-icon"><x-icon :name="$category->icon()" /></span>
                    {{ $category->label() }}
                </h2>

                @if ($category === \App\Enums\PhraseCategory::Help)
                    <p class="note note-warning emergency-note" data-emergency-note>
                        <x-icon name="warning" class="icon icon-sm" />
                        <span>
                            {{ __('Emergency in Türkiye: call') }} <strong class="emergency-number" dir="ltr">112</strong>
                            <small>{{ __('(general emergency number — check before you travel)') }}</small>
                        </span>
                    </p>
                @endif

                <ul class="phrase-list">
                    @foreach ($group['phrases'] as $phrase)
                        <li>
                            <article class="phrase-card" data-phrase="{{ $phrase->slug }}" data-search="{{ $phrase->searchText() }}">
                                <p class="phrase-tr" lang="tr" dir="ltr">{{ $phrase->text_tr }}</p>
                                <p class="phrase-meaning">{{ $phrase->meaning() }}</p>
                                <p class="phrase-pron">
                                    <span class="phrase-pron-label">{{ __('Say it (approx.):') }}</span>
                                    <span @if (app()->getLocale() === 'ar') dir="rtl" lang="ar" @else dir="ltr" @endif>{{ $phrase->pronunciation() }}</span>
                                </p>
                                <div class="phrase-actions">
                                    <button type="button" class="btn btn-sm btn-outline" data-speak="{{ $phrase->text_tr }}" data-rate="1" hidden>
                                        <x-icon name="speaker" class="icon icon-xs" /> {{ __('Listen') }}
                                    </button>
                                    <button type="button" class="btn btn-sm btn-ghost" data-speak="{{ $phrase->text_tr }}" data-rate="0.7" hidden>
                                        <x-icon name="speaker" class="icon icon-xs" /> {{ __('Slow') }}
                                    </button>
                                    <a href="#show-{{ $phrase->slug }}" class="btn btn-sm btn-ghost">
                                        <x-icon name="sparkles" class="icon icon-xs" /> {{ __('Show') }}
                                    </a>
                                    <button type="button" class="star-btn" data-fav="{{ $phrase->slug }}" aria-pressed="false"
                                            aria-label="{{ __('Add to favorites') }}" hidden>
                                        <x-icon name="star" class="icon icon-sm" />
                                    </button>
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <p class="honesty-note">
            <x-icon name="info" class="icon icon-xs" />
            {{ __('Pronunciation helpers are approximate. Audio uses the voices of your device.') }}
        </p>
        {{-- Shown only when the service worker served this page from the offline copy --}}
        <p class="offline-note">
            <x-icon name="check" class="icon icon-xs" /> {{ __('Saved for offline') }}
        </p>
    </div>

    {{-- Full-screen "Show" versions (CSS :target, no JavaScript) --}}
    @foreach ($groups as $group)
        @foreach ($group['phrases'] as $phrase)
            <section id="show-{{ $phrase->slug }}" class="say-big" aria-label="{{ $phrase->meaning() }}">
                <p lang="tr" dir="ltr">{{ $phrase->text_tr }}</p>
                <span>{{ $phrase->meaning() }}</span>
                <a href="#cat-{{ $group['category']->value }}" class="btn btn-light-on-dark">{{ __('Close') }}</a>
            </section>
        @endforeach
    @endforeach
@endsection
