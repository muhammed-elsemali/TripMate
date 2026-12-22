@extends('layouts.app')

@section('title', $trip->title)

@push('head')
    {{-- Shared links are private-ish: keep them out of search engines --}}
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <section class="page-head">
        <div class="container">
            <span class="badge"><x-icon name="link" class="icon icon-xs" /> {{ __('Shared trip') }}</span>
            <h1>{{ $trip->title }}</h1>
            <p>{{ __('Someone shared this TripMate plan with you.') }}</p>
        </div>
    </section>

    <div class="container plan-result">
        <x-trip-timeline :snapshot="$trip->plan" />

        <div class="plan-actions">
            <a href="{{ route('plan.create') }}" class="btn btn-accent">
                <x-icon name="calendar" class="icon icon-sm" /> {{ __('Plan your own trip') }}
            </a>
            <a href="{{ route('plan.result', $trip->query) }}" class="btn btn-outline">
                <x-icon name="refresh" class="icon icon-sm" /> {{ __('Plan this day again') }}
            </a>
        </div>
    </div>
@endsection
