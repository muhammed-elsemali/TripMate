@extends('layouts.app')

@section('title', __('I just landed'))

@section('content')
    <section class="page-head">
        <div class="container">
            <h1><x-icon name="plane" class="icon" /> {{ __('I just landed') }}</h1>
            <p>{{ __('From the airport to your place or area: the best ways side by side.') }}</p>
            <p class="page-head-links">
                <a href="{{ route('airport.guide') }}" class="link-more"><x-icon name="info" class="icon icon-xs" /> {{ __('Arrival guide') }}</a>
                <a href="{{ route('airport.depart') }}" class="link-more"><x-icon name="plane" class="icon icon-xs" /> {{ __('Going to the airport') }}</a>
            </p>
        </div>
    </section>

    <div class="container airport-page">
        @include('airport._form', ['direction' => 'arrive'])

        @if ($submitted)
            <section class="airport-results" aria-labelledby="results-title">
                <h2 id="results-title">{{ __('From :from to :to', ['from' => $airport->t('name'), 'to' => $place->name()]) }}</h2>

                @if ($options === [])
                    <p class="note">{{ __('We could not find a way in our network. Please use a taxi or ask at the information desk.') }}</p>
                @else
                    <div class="airport-options">
                        @foreach ($options as $option)
                            @include('partials.route-option', ['option' => $option, 'luggage' => $values['luggage']])
                        @endforeach
                    </div>
                @endif

                <p class="honesty-note"><x-icon name="info" class="icon icon-xs" /> {{ __('Times are approximate and do not include waiting. Fare units: 1 = one normal ride with an Istanbulkart.') }}</p>

                @include('airport._taxi')

                <a href="{{ route('driver.show', $place->code()) }}" class="btn btn-primary btn-block btn-lg">
                    <x-icon name="car" class="icon icon-sm" /> {{ __('Show the driver card for :place', ['place' => $place->name()]) }}
                </a>
            </section>
        @endif
    </div>
@endsection
