@extends('layouts.app')

@section('title', $place->t('name'))

@include('partials.fx')

@section('content')
    <article>
        {{-- Full-width photo with the name on a dark emerald layer --}}
        <header class="place-hero">
            <x-place-media :place="$place" class="place-hero-visual" :eager="true" />
            <div class="container place-hero-top">
                <a href="{{ route('places.index') }}" class="back-link">
                    <x-icon name="chevron" class="icon icon-sm flip-rtl" />
                    {{ __('All places') }}
                </a>
            </div>
            <div class="place-hero-title">
                <div class="container">
                    <span class="badge badge-on-media">
                        <x-icon :name="$place->category->icon()" class="icon icon-xs" />
                        {{ $place->category->label() }}
                    </span>

                    <h1>{{ $place->t('name') }}</h1>

                    {{-- The Turkish name helps when asking for directions --}}
                    @if (app()->getLocale() !== 'tr')
                        <p class="turkish-name">
                            <span class="turkish-name-label">{{ __('In Turkish') }}:</span>
                            <span lang="tr" dir="ltr">{{ $place->name_tr }}</span>
                        </p>
                    @endif
                </div>
            </div>
        </header>

        <div class="place-sheet">
        <div class="container place-detail">
            <section aria-label="{{ __('Summary') }}">
                <p class="place-summary">{{ $place->t('summary') }}</p>

                {{-- Facts row --}}
                <dl class="facts">
                    <div class="fact">
                        <dt><x-icon name="map-pin" class="icon icon-sm" /> {{ __('District') }}</dt>
                        <dd>{{ $place->area->label() }}</dd>
                    </div>
                    <div class="fact">
                        <dt><x-icon name="wallet" class="icon icon-sm" /> {{ __('Price level') }}</dt>
                        <dd>{{ $place->price_level->label() }} <small>{{ __('approx.') }}</small></dd>
                    </div>
                    <div class="fact">
                        <dt><x-icon name="clock" class="icon icon-sm" /> {{ __('Visit time') }}</dt>
                        <dd>{{ $place->visitTimeLabel() }}</dd>
                    </div>
                    <div class="fact">
                        <dt><x-icon name="{{ $place->indoor ? 'home' : 'sun' }}" class="icon icon-sm" /> {{ __('Setting') }}</dt>
                        <dd>{{ $place->indoor ? __('Mostly indoor') : __('Mostly outdoor') }}</dd>
                    </div>
                    <div class="fact">
                        <dt><x-icon name="family" class="icon icon-sm" /> {{ __('Families') }}</dt>
                        <dd>{{ $place->family_friendly ? __('Good for families') : __('Better for adults') }}</dd>
                    </div>
                </dl>

                {{-- Actions --}}
                <div class="place-actions">
                    <a href="{{ route('driver.show', 'place:'.$place->slug) }}" class="btn btn-accent">
                        <x-icon name="car" class="icon icon-sm" />
                        {{ __('Show the driver card') }}
                    </a>
                    <a href="{{ $place->googleMapsUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline">
                        <x-icon name="map" class="icon icon-sm" />
                        {{ __('Open in Google Maps') }}
                    </a>
                </div>
            </section>

            @if ($place->t('description'))
                <section class="prose">
                    <h2>{{ __('About this place') }}</h2>
                    <p>{{ $place->t('description') }}</p>
                </section>
            @endif

            @if ($place->t('tip'))
                <aside class="tip-box">
                    <x-icon name="bulb" />
                    <div>
                        <h2>{{ __('Local tip') }}</h2>
                        <p>{{ $place->t('tip') }}</p>
                    </div>
                </aside>
            @endif

            <p class="honesty-note">
                <x-icon name="info" class="icon icon-xs" />
                {{ __('Price level, visit time and map location are approximate.') }}
                @if ($place->last_verified_at)
                    {{ __('Last checked: :date', ['date' => $place->last_verified_at->translatedFormat('j F Y')]) }}
                @else
                    {{ __('Not checked by our team yet.') }}
                @endif
            </p>

            @if ($nearby->isNotEmpty())
                <section class="section-tight">
                    <h2 class="section-title">{{ __('Also in :area', ['area' => $place->area->label()]) }}</h2>
                    <div class="place-grid">
                        @foreach ($nearby as $other)
                            <x-place-card :place="$other" data-reveal />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
        </div>
    </article>
@endsection
