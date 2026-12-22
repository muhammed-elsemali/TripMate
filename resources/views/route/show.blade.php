@extends('layouts.app')

@section('title', __('Route'))

@php use App\Support\Duration; @endphp

@section('content')
    <section class="page-head">
        <div class="container">
            <h1><x-icon name="route" class="icon" /> {{ __('From A to B') }}</h1>
            <p>{{ __('Pick a start and a destination. We show the way on metro, tram, ferry and bus.') }}</p>
            <p class="page-head-links">
                <a href="{{ route('airport.arrive') }}" class="link-more"><x-icon name="plane" class="icon icon-xs" /> {{ __('I just landed') }}</a>
                <a href="{{ route('airport.depart') }}" class="link-more"><x-icon name="plane" class="icon icon-xs" /> {{ __('Going to the airport') }}</a>
            </p>
        </div>
    </section>

    <div class="container airport-page route-page">
        {{-- GET form: the result gets its own URL, so it can be shared --}}
        <form method="GET" action="{{ route('route.show') }}" class="plan-form airport-form" data-loading novalidate>
            @if ($errors->any())
                <div class="form-alert" role="alert">{{ __('Please check the highlighted fields.') }}</div>
            @endif

            <section class="card form-section">
                <h2 class="form-step"><span>1</span> {{ __('Where from and where to?') }}</h2>
                @include('partials.place-search', [
                    'name' => 'from', 'label' => __('From'), 'value' => $values['from'], 'list' => 'route-options',
                    'hint' => $usingBase ? __('Your base is filled in for you.') : null,
                ])
                @include('partials.base-hint')
                @include('partials.place-search', ['name' => 'to', 'label' => __('To'), 'value' => $values['to'], 'list' => 'route-options'])
                <datalist id="route-options">
                    @foreach ($options as $option)
                        <option value="{{ $option->name() }}">{{ $option->type === 'place' ? __('Place') : __('Station / pier') }}</option>
                    @endforeach
                </datalist>
            </section>

            <fieldset class="card form-section">
                <legend class="form-step"><span>2</span> {{ __('What matters most on the way?') }}</legend>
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

            <fieldset class="card form-section">
                <legend class="form-step"><span>3</span> {{ __('Must you arrive by a time? (optional)') }}</legend>
                <div class="field">
                    <label for="arrive">{{ __('Arrive by') }}</label>
                    <input id="arrive" name="arrive" type="time" class="input" value="{{ $values['arrive'] }}"
                           @error('arrive') aria-invalid="true" aria-describedby="arrive-error" @enderror>
                    @error('arrive') <p id="arrive-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <p class="field-hint">{{ __('We tell you when to leave, with 20 minutes extra.') }}</p>
            </fieldset>

            <button type="submit" class="btn btn-accent btn-block btn-lg" data-loading-text="{{ __('Finding the way…') }}">
                <x-icon name="search" class="icon icon-sm" />
                <span>{{ __('Show the way') }}</span>
            </button>
        </form>

        @if ($submitted)
            <section class="airport-results" aria-labelledby="results-title">
                <h2 id="results-title">{{ __('From :from to :to', ['from' => $from->name(), 'to' => $to->name()]) }}</h2>
                <p><a href="{{ $swapUrl }}" class="link-more"><x-icon name="route" class="icon icon-xs" /> {{ __('Swap: the way back') }}</a></p>

                @if (! $route)
                    <p class="note">{{ __('We could not find a way in our network. Please use a taxi.') }}</p>
                @else
                    @if ($leaveBy)
                        <div class="card leave-by" role="status">
                            <p class="leave-by-label">{{ __('Leave by') }}</p>
                            <p class="leave-by-time" dir="ltr">{{ $leaveBy['time'] }}</p>
                            @if ($leaveBy['previous_day'])
                                <p class="leave-by-day">{{ __('(the day before)') }}</p>
                            @endif
                            <p class="leave-by-sum">
                                {{ __('Arrive :arrive − :travel on the way − :margin margin', [
                                    'arrive' => $values['arrive'],
                                    'travel' => Duration::format($route->totalMinutes),
                                    'margin' => Duration::format(\App\Support\LeaveBy::MARGIN_MINUTES),
                                ]) }}
                            </p>
                        </div>
                    @endif

                    @include('partials.route-option', [
                        'option' => ['route' => $route, 'preferences' => [$chosenPreference], 'recommended' => false],
                        'luggage' => false,
                    ])
                @endif

                <p class="honesty-note"><x-icon name="info" class="icon icon-xs" /> {{ __('Times are approximate and do not include waiting. Fare units: 1 = one normal ride with an Istanbulkart.') }}</p>

                <div class="guide-actions">
                    <a href="{{ route('driver.show', $to->code()) }}" class="btn btn-primary btn-block btn-lg">
                        <x-icon name="car" class="icon icon-sm" /> {{ __('Show the driver card for :place', ['place' => $to->name()]) }}
                    </a>
                    @if ($mapsUrl)
                        <a href="{{ $mapsUrl }}" class="btn btn-outline btn-block" target="_blank" rel="noopener noreferrer">
                            <x-icon name="map" class="icon icon-sm" /> {{ __('Open in Google Maps') }}
                        </a>
                    @endif
                </div>
            </section>
        @endif
    </div>
@endsection
