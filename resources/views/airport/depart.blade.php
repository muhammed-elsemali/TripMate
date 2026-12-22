@extends('layouts.app')

@section('title', __('Going to the airport'))

@section('content')
    <section class="page-head">
        <div class="container">
            <h1><x-icon name="plane" class="icon" /> {{ __('Going to the airport') }}</h1>
            <p>{{ __('How long it takes from your place to the airport, and when to leave.') }}</p>
            <p class="page-head-links">
                <a href="{{ route('airport.arrive') }}" class="link-more"><x-icon name="plane" class="icon icon-xs" /> {{ __('I just landed') }}</a>
            </p>
        </div>
    </section>

    <div class="container airport-page">
        @include('airport._form', ['direction' => 'depart'])

        @if ($submitted)
            <section class="airport-results" aria-labelledby="results-title">
                <h2 id="results-title">{{ __('From :from to :to', ['from' => $place->name(), 'to' => $airport->t('name')]) }}</h2>

                @if ($leaveBy)
                    <div class="card leave-by" role="status">
                        <p class="leave-by-label">{{ __('Leave by') }}</p>
                        <p class="leave-by-time" dir="ltr">{{ $leaveBy['time'] }}</p>
                        @if ($leaveBy['previous_day'])
                            <p class="leave-by-day">{{ __('(the day before the flight)') }}</p>
                        @endif
                        <p class="leave-by-sum">
                            {{ __('Flight :flight − :buffer at the airport − :travel on the way − :margin margin', [
                                'flight' => $values['flight'],
                                'buffer' => \App\Support\Duration::format($bufferMinutes),
                                'travel' => \App\Support\Duration::format($options[0]['route']->totalMinutes),
                                'margin' => \App\Support\Duration::format(\App\Services\AirportTrips::MARGIN_MINUTES),
                            ]) }}
                        </p>
                    </div>
                @endif

                <p class="note note-warning"><x-icon name="warning" class="icon icon-sm" /> {{ __('Check your airline\'s advice. Times are approximate and do not include waiting.') }}</p>

                @if ($options === [])
                    <p class="note">{{ __('We could not find a way in our network. Please use a taxi.') }}</p>
                @else
                    <div class="airport-options">
                        @foreach ($options as $option)
                            @include('partials.route-option', ['option' => $option, 'luggage' => $values['luggage']])
                        @endforeach
                    </div>
                @endif

                <p class="honesty-note"><x-icon name="info" class="icon icon-xs" /> {{ __('Fare units: 1 = one normal ride with an Istanbulkart.') }}</p>

                @include('airport._taxi')

                <a href="{{ route('driver.show', 'hub:'.$airport->slug) }}" class="btn btn-primary btn-block btn-lg">
                    <x-icon name="car" class="icon icon-sm" /> {{ __('Show the driver card for :place', ['place' => $airport->t('name')]) }}
                </a>
            </section>
        @endif
    </div>
@endsection
