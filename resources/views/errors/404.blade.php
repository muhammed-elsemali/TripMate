@extends('layouts.app')

@section('title', __('Page not found'))

@section('content')
    <section class="container empty-state">
        <svg viewBox="0 0 120 120" class="empty-art" aria-hidden="true">
            <circle cx="60" cy="60" r="56" fill="var(--green-100)"/>
            <circle cx="60" cy="60" r="40" fill="none" stroke="var(--orange-500)" stroke-width="2" stroke-dasharray="4 6"/>
            <path d="M60 34c-9 0-16 7-16 16 0 12 16 28 16 28s16-16 16-28c0-9-7-16-16-16z" fill="var(--green-900)"/>
            <path d="M55 45l10 10M65 45L55 55" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <p class="error-code">404</p>
        <h1>{{ __('Page not found') }}</h1>
        <p>{{ __('This page does not exist, or it was moved. Let\'s get you back on the map.') }}</p>
        <div class="hero-actions">
            <a href="{{ route('places.index') }}" class="btn btn-primary">{{ __('Browse places') }}</a>
            <a href="{{ route('home') }}" class="btn btn-outline">{{ __('Home') }}</a>
        </div>
    </section>
@endsection
