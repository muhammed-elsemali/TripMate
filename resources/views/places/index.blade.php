@extends('layouts.app')

@section('title', __('Places'))

@php
    // Build chip links: each chip turns one filter on or off, keeping the others.
    $toggle = fn (string $key) => request()->query($key) ? request()->fullUrlWithoutQuery([$key]) : request()->fullUrlWithQuery([$key => 1]);
    $categoryUrl = fn (?\App\Enums\Category $c) => $c ? request()->fullUrlWithQuery(['category' => $c->value]) : request()->fullUrlWithoutQuery(['category']);
@endphp

@include('partials.fx')

@section('content')
    <section class="page-head">
        <div class="container">
            <h1>{{ __('Places in Istanbul') }}</h1>
            <p>{{ __('Mosques, palaces, museums, markets and parks — chosen for first-time visitors.') }}</p>

            {{-- Search (GET form, so the result has its own shareable URL) --}}
            <form method="GET" action="{{ route('places.index') }}" class="search" role="search">
                <label for="q" class="visually-hidden">{{ __('Search places') }}</label>
                <x-icon name="search" class="icon search-icon" />
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" class="input search-input"
                       placeholder="{{ __('Search in Arabic, Turkish or English') }}" maxlength="100" autocomplete="off">
                {{-- keep the active chips when searching --}}
                @foreach (['category', 'family', 'free', 'indoor'] as $key)
                    @if (request()->filled($key))
                        <input type="hidden" name="{{ $key }}" value="{{ request()->query($key) }}">
                    @endif
                @endforeach
                <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
            </form>
        </div>
    </section>

    <section class="container section-tight">
        {{-- Filter chips --}}
        <div class="chips" role="group" aria-label="{{ __('Category') }}">
            <a href="{{ $categoryUrl(null) }}" class="chip" @if (! $filters['category']) aria-current="true" @endif>{{ __('All') }}</a>
            @foreach ($categories as $category)
                <a href="{{ $categoryUrl($category) }}" class="chip" @if ($filters['category'] === $category) aria-current="true" @endif>
                    <x-icon :name="$category->icon()" class="icon icon-xs" />
                    {{ $category->label() }}
                </a>
            @endforeach
        </div>

        <div class="chips chips-secondary" role="group" aria-label="{{ __('Filters') }}">
            <a href="{{ $toggle('family') }}" class="chip chip-toggle" @if ($filters['family']) aria-pressed="true" @else aria-pressed="false" @endif>
                <x-icon name="family" class="icon icon-xs" /> {{ __('Family-friendly') }}
            </a>
            <a href="{{ $toggle('free') }}" class="chip chip-toggle" @if ($filters['free']) aria-pressed="true" @else aria-pressed="false" @endif>
                <x-icon name="wallet" class="icon icon-xs" /> {{ __('Free') }}
            </a>
            <a href="{{ $toggle('indoor') }}" class="chip chip-toggle" @if ($filters['indoor']) aria-pressed="true" @else aria-pressed="false" @endif>
                <x-icon name="home" class="icon icon-xs" /> {{ __('Indoor') }}
            </a>
        </div>

        {{-- Result counter --}}
        <div class="results-bar">
            <p class="results-count" role="status">{{ trans_choice(':count places', $places->count()) }}</p>
            @if ($hasFilters)
                <a href="{{ route('places.index') }}" class="link-clear">
                    <x-icon name="x" class="icon icon-xs" /> {{ __('Clear all') }}
                </a>
            @endif
        </div>

        @if ($places->isEmpty())
            {{-- Empty state --}}
            <div class="empty-state">
                <svg viewBox="0 0 120 120" class="empty-art" aria-hidden="true">
                    <circle cx="60" cy="60" r="56" fill="var(--green-100)"/>
                    <circle cx="60" cy="60" r="40" fill="none" stroke="var(--green-700)" stroke-width="2" stroke-dasharray="4 6"/>
                    <path d="M60 34c-9 0-16 7-16 16 0 12 16 28 16 28s16-16 16-28c0-9-7-16-16-16z" fill="var(--green-900)"/>
                    <circle cx="60" cy="50" r="6" fill="var(--orange-500)"/>
                </svg>
                <h2>{{ __('No places found') }}</h2>
                <p>{{ __('Try another word or remove some filters.') }}</p>
                <a href="{{ route('places.index') }}" class="btn btn-primary">{{ __('Show all places') }}</a>
            </div>
        @else
            <div class="place-grid">
                @foreach ($places as $place)
                    <x-place-card :place="$place" data-reveal />
                @endforeach
            </div>
        @endif

        <p class="honesty-note">
            <x-icon name="info" class="icon icon-xs" />
            {{ __('Price levels and visit times are approximate. Check opening hours before you go.') }}
        </p>
    </section>
@endsection
