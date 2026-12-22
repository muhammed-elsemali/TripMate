{{--
    Shared form of "I just landed" and "Going to the airport".
    $direction: 'arrive' or 'depart'. GET form: the result has its own address (shareable).
--}}
@php $depart = $direction === 'depart'; @endphp
<form method="GET" action="{{ route($depart ? 'airport.depart' : 'airport.arrive') }}" class="plan-form airport-form" data-loading novalidate>
    @if ($errors->any())
        <div class="form-alert" role="alert">{{ __('Please check the highlighted fields.') }}</div>
    @endif

    <fieldset class="card form-section">
        <legend class="form-step"><span>1</span> {{ __('Which airport?') }}</legend>
        <div class="choice-grid two">
            @foreach ($airports as $airport)
                <label class="choice-card compact">
                    <input type="radio" name="airport" value="{{ $airport->iata }}" @checked($values['airport'] === $airport->iata)>
                    <span class="choice-body">
                        <span class="choice-icon"><x-icon name="plane" /></span>
                        <strong>{{ $airport->t('name') }}</strong>
                        <small lang="tr" dir="ltr">{{ $airport->name_tr }}</small>
                    </span>
                </label>
            @endforeach
        </div>
        @error('airport') <p class="field-error">{{ $message }}</p> @enderror
    </fieldset>

    <section class="card form-section">
        <h2 class="form-step"><span>2</span> {{ $depart ? __('Where do you start?') : __('Where do you want to go?') }}</h2>
        <div class="field">
            <label for="place" class="visually-hidden">{{ $depart ? __('Where do you start?') : __('Where do you want to go?') }}</label>
            <div class="input-wrap">
                <x-icon name="search" class="icon search-icon" />
                <input id="place" name="place" type="search" list="airport-places" required autocomplete="off"
                       value="{{ $values['place'] }}" class="input search-input"
                       placeholder="{{ __('A place or a station, e.g. Sultanahmet') }}"
                       @error('place') aria-invalid="true" aria-describedby="place-error" @else aria-describedby="place-hint" @enderror>
            </div>
            <datalist id="airport-places">
                @foreach ($places as $option)
                    <option value="{{ $option->name() }}">{{ $option->type === 'place' ? __('Place') : __('Station / pier') }}</option>
                @endforeach
            </datalist>
            @error('place')
                <p id="place-error" class="field-error">{{ $message }}</p>
            @else
                <p id="place-hint" class="field-hint">{{ $usingBase ? __('Your base is filled in for you.') : __('Start typing in Arabic, Turkish or English and pick from the list.') }}</p>
            @enderror
        </div>
        @include('partials.base-hint')
        <label class="check luggage-check">
            <input type="checkbox" name="luggage" value="1" @checked($values['luggage'])>
            <span><strong>{{ __('I have heavy luggage') }}</strong><br><small>{{ __('We show the way with the fewest changes first.') }}</small></span>
        </label>
    </section>

    @if ($depart)
        <fieldset class="card form-section">
            <legend class="form-step"><span>3</span> {{ __('When should I leave? (optional)') }}</legend>
            <div class="field-row">
                <div class="field">
                    <label for="flight">{{ __('Flight time') }}</label>
                    <input id="flight" name="flight" type="time" class="input" value="{{ $values['flight'] }}"
                           @error('flight') aria-invalid="true" @enderror>
                    @error('flight') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="buffer">{{ __('Hours at the airport before the flight') }}</label>
                    <input id="buffer" name="buffer" type="number" min="0.5" max="8" step="0.5" inputmode="decimal" class="input"
                           value="{{ $values['buffer'] }}" @error('buffer') aria-invalid="true" @enderror>
                    @error('buffer') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="field-hint">{{ __('We use 3 hours unless you change it. Check your airline\'s advice.') }}</p>
        </fieldset>
    @endif

    <button type="submit" class="btn btn-accent btn-block btn-lg" data-loading-text="{{ __('Finding the ways…') }}">
        <x-icon name="search" class="icon icon-sm" />
        <span>{{ __('Show the ways') }}</span>
    </button>
</form>
