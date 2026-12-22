@extends('layouts.app')

@section('title', __('My Trips'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <section class="page-head">
        <div class="container">
            <h1>{{ __('My trips') }}</h1>
            <p>{{ trans_choice(':count saved trips', $trips->count()) }}</p>
        </div>
    </section>

    <div class="container section-tight trips-wrap">
        @if ($trips->isEmpty())
            <div class="empty-state">
                <svg viewBox="0 0 120 120" class="empty-art" aria-hidden="true">
                    <circle cx="60" cy="60" r="56" fill="var(--green-100)"/>
                    <rect x="36" y="44" width="48" height="36" rx="8" fill="none" stroke="var(--green-900)" stroke-width="3"/>
                    <path d="M50 44v-6a4 4 0 014-4h12a4 4 0 014 4v6" fill="none" stroke="var(--green-900)" stroke-width="3"/>
                    <circle cx="60" cy="62" r="5" fill="var(--orange-500)"/>
                </svg>
                <h2>{{ __('No saved trips yet') }}</h2>
                <p>{{ __('Plan a day, then press “Save trip” to keep it here.') }}</p>
                <a href="{{ route('plan.create') }}" class="btn btn-accent">
                    <x-icon name="calendar" class="icon icon-sm" /> {{ __('Plan a trip') }}
                </a>
            </div>
        @else
            <ul class="trip-list">
                @foreach ($trips as $trip)
                    @php $mood = $trip->plan['mood'] ?? null; @endphp
                    <li data-reveal>
                        <a href="{{ route('trips.show', $trip) }}" class="trip-card">
                            <span class="trip-icon"><x-icon :name="config('moods.'.$mood.'.icon', 'calendar')" /></span>
                            <span class="trip-card-body">
                                <strong>{{ $trip->title }}</strong>
                                <span class="trip-card-meta">
                                    <span>{{ trans_choice(':count stops', $trip->stopsCount()) }}</span>
                                    <span>{{ \App\Support\Duration::format($trip->totalMinutes()) }}</span>
                                    <span>{{ __('Saved :date', ['date' => $trip->created_at->translatedFormat('j F Y')]) }}</span>
                                </span>
                            </span>
                            @if ($trip->is_shared)
                                <span class="badge">{{ __('Shared') }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="honesty-note">
                <x-icon name="info" class="icon icon-xs" />
                {{ __('You can keep up to :max trips.', ['max' => config('tripmate.trips.max_per_user')]) }}
            </p>
        @endif
    </div>
@endsection
