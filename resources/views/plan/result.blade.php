@extends('layouts.app')

@section('title', __('Your plan'))

@php
    /** @var \App\Services\Trips\TripOptions $options */
    /** @var \App\Services\Trips\TripPlan|null $plan */
    /** @var array|null $snapshot */
    $mood = __("plan.moods.{$options->mood}.title");
@endphp

@section('content')
    <section class="page-head">
        <div class="container">
            <a href="{{ route('plan.create', $options->toQuery(['exclude' => null])) }}" class="back-link plain">
                <x-icon name="chevron" class="icon icon-sm flip-rtl" /> {{ __('Change plan') }}
            </a>
            <h1>{{ __('Your :mood day', ['mood' => $mood]) }}</h1>
            <p>
                {{ __('From :start', ['start' => $options->start->name()]) }} ·
                {{ __("plan.durations.{$options->duration}") }} ·
                {{ $options->preference->label() }}
            </p>
        </div>
    </section>

    <div class="container plan-result">
        @if (! $plan)
            {{-- Friendly message when no plan is possible --}}
            <div class="empty-state">
                <svg viewBox="0 0 120 120" class="empty-art" aria-hidden="true">
                    <circle cx="60" cy="60" r="56" fill="var(--green-100)"/>
                    <circle cx="60" cy="60" r="40" fill="none" stroke="var(--green-700)" stroke-width="2" stroke-dasharray="4 6"/>
                    <path d="M40 72h40M46 64l6-14 8 10 6-8 8 12" fill="none" stroke="var(--green-900)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <h2>{{ __('We could not build a plan this time') }}</h2>
                <p>{{ __('There are not enough matching places close enough to fit your time.') }}</p>
                <ul class="tips">
                    @if ($options->duration === 'half')
                        <li>{{ __('Try a full day.') }}</li>
                    @endif
                    <li>{{ __('Try another mood.') }}</li>
                    <li>{{ __('Start from a more central place, for example Sultanahmet or Karaköy.') }}</li>
                </ul>
                <div class="hero-actions">
                    @if ($options->duration === 'half')
                        <a href="{{ route('plan.result', $options->toQuery(['time' => 'full'])) }}" class="btn btn-primary">{{ __('Try a full day') }}</a>
                    @endif
                    <a href="{{ route('plan.create', $options->toQuery(['exclude' => null])) }}" class="btn btn-outline">{{ __('Change plan') }}</a>
                </div>
            </div>
        @else
            <x-trip-timeline :snapshot="$snapshot"
                :another-idea="fn ($slug) => route('plan.result', $options->toQuery(['exclude' => implode(',', [...$options->exclude, $slug])]))" />

            {{-- ===== Actions ===== --}}
            <div class="plan-actions">
                {{-- Save: works for guests too (they log in first, then the trip is saved automatically) --}}
                <form method="POST" action="{{ route('trips.store') }}" class="inline-form" data-once>
                    @csrf
                    @foreach ($options->toQuery() as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <button type="submit" class="btn btn-accent">
                        <x-icon name="bookmark" class="icon icon-sm" /> {{ __('Save trip') }}
                    </button>
                </form>
                <button type="button" class="btn btn-outline" data-copy-link data-copied-text="{{ __('Link copied') }}">
                    <x-icon name="copy" class="icon icon-sm" /> <span>{{ __('Copy link') }}</span>
                </button>
                @guest
                    <span class="soon-tag">{{ __('You will be asked to log in or create an account to save.') }}</span>
                @endguest
            </div>
        @endif
    </div>
@endsection
