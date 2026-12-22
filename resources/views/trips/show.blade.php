@extends('layouts.app')

@section('title', $trip->title)

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <section class="page-head">
        <div class="container">
            <a href="{{ route('trips.index') }}" class="back-link plain">
                <x-icon name="chevron" class="icon icon-sm flip-rtl" /> {{ __('My trips') }}
            </a>
            <h1>{{ $trip->title }}</h1>
            <p>{{ __('Saved :date', ['date' => $trip->created_at->translatedFormat('j F Y')]) }}</p>
        </div>
    </section>

    <div class="container plan-result">
        {{-- ===== Manage this trip (no JavaScript needed) ===== --}}
        <section class="card trip-manage" aria-label="{{ __('Manage trip') }}">
            <div class="trip-manage-row">
                <a href="{{ $planAgainUrl }}" class="btn btn-sm btn-primary">
                    <x-icon name="refresh" class="icon icon-xs" /> {{ __('Plan again') }}
                </a>

                {{-- Rename: a small form that opens in place --}}
                <details class="inline-panel" @if ($errors->has('title')) open @endif>
                    <summary class="btn btn-sm btn-outline"><x-icon name="pencil" class="icon icon-xs" /> {{ __('Rename') }}</summary>
                    <form method="POST" action="{{ route('trips.update', $trip) }}" class="inline-panel-body" data-once>
                        @csrf
                        @method('PATCH')
                        <x-input name="title" :label="__('Trip name')" :value="old('title', $trip->title)" maxlength="120" required />
                        <button type="submit" class="btn btn-sm btn-primary">{{ __('Save name') }}</button>
                    </form>
                </details>

                {{-- Delete: a confirm step instead of a JavaScript alert --}}
                <details class="inline-panel">
                    <summary class="btn btn-sm btn-danger-outline">{{ __('Delete') }}</summary>
                    <form method="POST" action="{{ route('trips.destroy', $trip) }}" class="inline-panel-body confirm-box">
                        @csrf
                        @method('DELETE')
                        <p>{{ __('Delete this trip? This cannot be undone.') }}</p>
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('Yes, delete it') }}</button>
                    </form>
                </details>
            </div>

            {{-- Share switch --}}
            <div class="share-box">
                <form method="POST" action="{{ route('trips.share', $trip) }}" class="share-form">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="shared" value="{{ $trip->is_shared ? 0 : 1 }}">
                    <button type="submit" class="switch" role="switch" aria-checked="{{ $trip->is_shared ? 'true' : 'false' }}">
                        <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                        <span>{{ __('Share with a link') }}</span>
                    </button>
                </form>

                @if ($trip->publicUrl())
                    <div class="share-link">
                        <label for="share-url" class="visually-hidden">{{ __('Public link') }}</label>
                        <input id="share-url" type="text" class="input" value="{{ $trip->publicUrl() }}" readonly dir="ltr">
                        <button type="button" class="btn btn-sm btn-outline" data-copy-text="{{ $trip->publicUrl() }}" data-copied-text="{{ __('Link copied') }}">
                            <x-icon name="copy" class="icon icon-xs" /> <span>{{ __('Copy') }}</span>
                        </button>
                    </div>
                    <p class="field-hint">{{ __('Anyone with this link can see the trip (not your name or email). Turn sharing off to stop the link.') }}</p>
                @else
                    <p class="field-hint">{{ __('Only you can see this trip.') }}</p>
                @endif
            </div>
        </section>

        <x-trip-timeline :snapshot="$trip->plan" />

        <p class="honesty-note">
            <x-icon name="info" class="icon icon-xs" />
            {{ __('This is the plan as it was when you saved it. Press “Plan again” for a fresh plan with today’s data.') }}
        </p>
    </div>
@endsection
