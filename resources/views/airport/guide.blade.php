@extends('layouts.app')

@section('title', __('Arrival guide'))

{{--
    Short arrival guide. Every airport-specific fact here comes from an official page listed in
    docs/airports-sources.md. General steps are kept general on purpose ("follow the signs").
    The service worker keeps a copy, so it works offline once opened (public/sw.js).
--}}
@section('content')
    <section class="page-head">
        <div class="container">
            <h1><x-icon name="plane" class="icon" /> {{ __('Arrival guide') }}</h1>
            <p>{{ __('A short checklist for your first hour in Istanbul. Works offline once opened.') }}</p>
        </div>
    </section>

    <div class="container guide-page">
        <section class="card guide-section" aria-labelledby="g-steps">
            <h2 id="g-steps">{{ __('After you land') }}</h2>
            <ol class="guide-steps">
                <li><strong>{{ __('Passport control') }}</strong> — {{ __('Have your passport (and visa, if you need one) ready.') }}</li>
                <li><strong>{{ __('Baggage') }}</strong> — {{ __('Collect your bags.') }}</li>
                <li><strong>{{ __('Customs') }}</strong> — {{ __('Then walk out to the arrivals hall.') }}</li>
                <li><strong>{{ __('Getting into the city') }}</strong> — {{ __('Follow the signs for the metro, the airport buses or taxis. If you are unsure, ask at an information point.') }}</li>
            </ol>
        </section>

        <section class="card guide-section" aria-labelledby="g-ist">
            <h2 id="g-ist">{{ __('Istanbul Airport (IST)') }}</h2>
            <ul class="tips">
                <li>{{ __('Metro M11 goes from the airport to Gayrettepe, where you can change to the M2 metro (towards Taksim).') }}</li>
                <li>{{ __('Havaist airport buses and İETT city buses leave from the transportation floor −2.') }}</li>
                <li>{{ __('Havaist has lines to Taksim (via Beşiktaş) and to Kadıköy, among others.') }}</li>
            </ul>
        </section>

        <section class="card guide-section" aria-labelledby="g-saw">
            <h2 id="g-saw">{{ __('Sabiha Gökçen Airport (SAW)') }}</h2>
            <ul class="tips">
                <li>{{ __('Metro M4 starts at the airport and goes to Kadıköy (about 52 minutes).') }}</li>
                <li>{{ __('Havabüs airport buses go to Taksim and to Kadıköy.') }}</li>
            </ul>
        </section>

        <section class="card guide-section guide-emergency" aria-labelledby="g-112">
            <h2 id="g-112">{{ __('Emergency') }}</h2>
            <p class="guide-112"><a href="tel:112" dir="ltr">112</a></p>
            <p>{{ __('112 is the single emergency number in Türkiye (ambulance, police, fire). The call is free.') }}</p>
        </section>

        <p class="honesty-note"><x-icon name="info" class="icon icon-xs" /> {{ __('Times are approximate. Lines and timetables can change: check the signs at the airport.') }}</p>

        <div class="guide-actions">
            <a href="{{ route('airport.arrive') }}" class="btn btn-accent btn-block"><x-icon name="plane" class="icon icon-sm" /> {{ __('I just landed: show me the ways') }}</a>
            <a href="{{ route('phrases.index') }}#cat-airport" class="btn btn-outline btn-block"><x-icon name="chat" class="icon icon-sm" /> {{ __('Airport phrases') }}</a>
        </div>
    </div>
@endsection
