@extends('layouts.app')

@section('title', __('My account'))

@section('content')
    <section class="page-head">
        <div class="container">
            <h1><x-icon name="user" class="icon" /> {{ __('My account') }}</h1>
            <p dir="ltr" class="account-email">{{ $user->email }}</p>
        </div>
    </section>

    <div class="container account-page">
        {{-- My base --}}
        <section class="card form-section" id="base" aria-labelledby="base-title">
            <h2 id="base-title"><x-icon name="home" class="icon icon-sm" /> {{ __('My base') }}</h2>
            <p>{{ __('Your hotel area, dorm, university or office. We use it as the start on Plan a trip, Route and the airport screens. You can always change the start there.') }}</p>
            @if ($base)
                <p class="base-current"><strong>{{ __('Now: :place', ['place' => $base->name()]) }}</strong></p>
            @endif
            <form method="POST" action="{{ route('account.base') }}" class="stack">
                @csrf
                @method('PATCH')
                @include('partials.place-search', [
                    'name' => 'base', 'label' => __('Place or station'), 'value' => old('base', $base?->name()), 'list' => 'base-options',
                ])
                <datalist id="base-options">
                    @foreach ($options as $option)
                        <option value="{{ $option->name() }}">{{ $option->type === 'place' ? __('Place') : __('Station / pier') }}</option>
                    @endforeach
                </datalist>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ __('Save my base') }}</button>
                </div>
            </form>
            @if ($base)
                <form method="POST" action="{{ route('account.base') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="base" value="">
                    <button type="submit" class="btn btn-sm btn-outline">{{ __('Remove my base') }}</button>
                </form>
            @endif
            <p class="field-hint">{{ __('Only you can see your base. We do not need your exact address: a nearby station is enough.') }}</p>
        </section>

        {{-- Who are you? --}}
        <section class="card form-section" id="who" aria-labelledby="who-title">
            <h2 id="who-title">{{ __('Who are you?') }}</h2>
            @include('partials.traveler-type-form', ['current' => $user->traveler_type])
        </section>

        <p><a href="{{ route('trips.index') }}" class="link-more"><x-icon name="suitcase" class="icon icon-xs" /> {{ __('My trips') }}</a></p>
    </div>
@endsection
