@extends('layouts.app')

@section('title', __('Plan a Trip'))

@section('content')
    <section class="page-head">
        <div class="container">
            <h1>{{ __('Plan your day') }}</h1>
            <p>{{ __('Tell us where you are and what you feel like. We build a route between real places for you.') }}</p>
            <p class="page-head-links">
                <a href="{{ route('airport.arrive') }}" class="link-more"><x-icon name="plane" class="icon icon-xs" /> {{ __('I just landed') }}</a>
                <a href="{{ route('airport.depart') }}" class="link-more"><x-icon name="plane" class="icon icon-xs" /> {{ __('Going to the airport') }}</a>
                <a href="{{ route('route.show') }}" class="link-more"><x-icon name="route" class="icon icon-xs" /> {{ __('Just from A to B') }}</a>
            </p>
        </div>
    </section>

    <div class="container plan-form-wrap">
        @if ($errors->any())
            <div class="form-alert" role="alert">{{ __('Please check the highlighted fields.') }}</div>
        @endif

        {{-- GET form: the result gets its own URL, so it can be shared --}}
        <form method="GET" action="{{ route('plan.result') }}" class="plan-form" data-loading novalidate>

            {{-- 1. Where are you? --}}
            <section class="card form-section">
                <h2 class="form-step"><span>1</span> {{ __('Where are you?') }}</h2>
                <div class="field">
                    <label for="from" class="visually-hidden">{{ __('Where are you?') }}</label>
                    <div class="input-wrap">
                        <x-icon name="search" class="icon search-icon" />
                        <input id="from" name="from" type="search" list="start-options" required autocomplete="off"
                               value="{{ $values['from'] }}" class="input search-input"
                               placeholder="{{ __('A place or a station, e.g. Sultanahmet') }}"
                               @error('from') aria-invalid="true" aria-describedby="from-error" @else aria-describedby="from-hint" @enderror>
                    </div>
                    <datalist id="start-options">
                        @foreach ($options as $option)
                            <option value="{{ $option->name() }}">{{ $option->type === 'place' ? __('Place') : __('Station / pier') }}</option>
                        @endforeach
                    </datalist>
                    @error('from')
                        <p id="from-error" class="field-error">{{ $message }}</p>
                    @else
                        <p id="from-hint" class="field-hint">{{ $usingBase ? __('Your base is filled in for you.') : __('Start typing in Arabic, Turkish or English and pick from the list.') }}</p>
                    @enderror
                </div>
                @include('partials.base-hint')
            </section>

            {{-- 2. Mood --}}
            <fieldset class="card form-section">
                <legend class="form-step"><span>2</span> {{ __('What is your mood today?') }}</legend>
                <div class="choice-grid mood-grid">
                    @foreach ($moods as $key => $mood)
                        <label class="choice-card">
                            <input type="radio" name="mood" value="{{ $key }}" required @checked($values['mood'] === $key)>
                            <span class="choice-body">
                                <span class="choice-icon"><x-icon :name="$mood['icon']" /></span>
                                <strong>{{ __("plan.moods.{$key}.title") }}</strong>
                                <small>{{ __("plan.moods.{$key}.description") }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('mood') <p class="field-error">{{ $message }}</p> @enderror
            </fieldset>

            {{-- 3. Time --}}
            <fieldset class="card form-section">
                <legend class="form-step"><span>3</span> {{ __('How much time do you have?') }}</legend>
                <div class="choice-grid two">
                    @foreach (array_keys(config('tripmate.trip.durations')) as $key)
                        <label class="choice-card compact">
                            <input type="radio" name="time" value="{{ $key }}" @checked($values['time'] === $key)>
                            <span class="choice-body">
                                <strong>{{ __("plan.durations.{$key}") }}</strong>
                                <small>{{ __("plan.durations_hint.{$key}") }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('time') <p class="field-error">{{ $message }}</p> @enderror

                <div class="field start-time">
                    <label for="start">{{ __('Start time') }}</label>
                    <input id="start" name="start" type="time" value="{{ $values['start'] }}" class="input" required
                           @error('start') aria-invalid="true" @enderror>
                    @error('start') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </fieldset>

            {{-- 4. Preference --}}
            <fieldset class="card form-section">
                <legend class="form-step"><span>4</span> {{ __('What matters most on the way?') }}</legend>
                <div class="choice-grid four">
                    @foreach ($preferences as $preference)
                        <label class="choice-card compact">
                            <input type="radio" name="pref" value="{{ $preference->value }}" @checked($values['pref'] === $preference->value)>
                            <span class="choice-body">
                                <strong>{{ $preference->label() }}</strong>
                                <small>{{ __("plan.preference_hint.{$preference->value}") }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('pref') <p class="field-error">{{ $message }}</p> @enderror
            </fieldset>

            <button type="submit" class="btn btn-accent btn-block btn-lg" data-loading-text="{{ __('Planning your day…') }}">
                <x-icon name="sparkles" class="icon icon-sm" />
                <span>{{ __('Plan my day') }}</span>
            </button>
            <p class="honesty-note">
                <x-icon name="info" class="icon icon-xs" />
                {{ __('Plans use approximate times and do not check opening hours.') }}
            </p>
        </form>
    </div>
@endsection
