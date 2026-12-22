@extends('admin.layout')

@php $editing = $place->exists; @endphp

@section('title', $editing ? $place->name_en : 'New place')

@section('content')
    <div class="admin-head">
        <h1>{{ $editing ? $place->name_en : __('New place') }}</h1>
        @if ($editing)
            <a href="{{ route('places.show', $place) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">{{ __('View public page') }} ↗</a>
        @endif
    </div>

    @if ($editing)
        <section class="admin-section admin-verify">
            <p>
                {{ __('Last verified:') }}
                <strong>{{ $place->last_verified_at?->format('Y-m-d') ?? __('never') }}</strong>
                <span class="admin-muted">— {{ __('the public page shows this date.') }}</span>
            </p>
            <form method="POST" action="{{ route('admin.places.verify', $place) }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">{{ __('Mark as verified today') }}</button>
            </form>
        </section>
    @endif

    <form method="POST" action="{{ $editing ? route('admin.places.update', $place) : route('admin.places.store') }}" class="admin-form" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>{{ __('Identity') }}</legend>
            @if ($editing)
                <p class="admin-muted">Slug: <code>{{ $place->slug }}</code> — {{ __('cannot be changed (used in links, saved trips and driver cards).') }}</p>
            @else
                <x-input name="slug" :label="__('Slug (URL), e.g. galata-kulesi')" :value="old('slug')" dir="ltr" required />
            @endif
            <div class="admin-grid-3">
                <x-input name="name_ar" :label="__('Name (Arabic)')" :value="old('name_ar', $place->name_ar)" dir="rtl" lang="ar" required />
                <x-input name="name_tr" :label="__('Name (Turkish)')" :value="old('name_tr', $place->name_tr)" lang="tr" required />
                <x-input name="name_en" :label="__('Name (English)')" :value="old('name_en', $place->name_en)" required />
            </div>
            <div class="admin-grid-3">
                <div class="field">
                    <label for="category">{{ __('Category') }}</label>
                    <select id="category" name="category" class="input">
                        @foreach ($categories as $c)
                            <option value="{{ $c->value }}" @selected(old('category', $place->category?->value) === $c->value)>{{ $c->value }}</option>
                        @endforeach
                    </select>
                    @error('category') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="area">{{ __('District') }}</label>
                    <select id="area" name="area" class="input">
                        @foreach ($areas as $a)
                            <option value="{{ $a->value }}" @selected(old('area', $place->area?->value) === $a->value)>{{ $a->value }}</option>
                        @endforeach
                    </select>
                    @error('area') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="price_level">{{ __('Price level (approximate)') }}</label>
                    <select id="price_level" name="price_level" class="input">
                        @foreach ($priceLevels as $p)
                            <option value="{{ $p->value }}" @selected(old('price_level', $place->price_level?->value) === $p->value)>{{ $p->value }}</option>
                        @endforeach
                    </select>
                    <p class="field-hint">{{ __('"free" = free entry. Never enter exact prices.') }}</p>
                    @error('price_level') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="admin-checks">
                <x-input name="visit_minutes" type="number" :label="__('Visit time in minutes (approximate)')" :value="old('visit_minutes', $place->visit_minutes)" min="10" max="600" required />
                <label class="check"><input type="checkbox" name="family_friendly" value="1" @checked(old('family_friendly', $place->family_friendly))> {{ __('Family friendly') }}</label>
                <label class="check"><input type="checkbox" name="indoor" value="1" @checked(old('indoor', $place->indoor))> {{ __('Mostly indoor') }}</label>
                <label class="check"><input type="checkbox" name="featured" value="1" @checked(old('featured', $place->featured))> {{ __('Featured on Home') }}</label>
            </div>
        </fieldset>

        <fieldset>
            <legend>{{ __('Location') }}</legend>
            <p class="admin-muted">
                {{ __('Must be inside the Istanbul area:') }} lat {{ $bounds[0] }}–{{ $bounds[1] }}, lng {{ $bounds[2] }}–{{ $bounds[3] }}.
                {{ __('Changing them recomputes this place\'s walking links to stations and nearby places.') }}
            </p>
            <div class="admin-grid-3">
                <x-input name="lat" type="number" step="0.000001" :label="__('Latitude')" :value="old('lat', $place->lat)" dir="ltr" required />
                <x-input name="lng" type="number" step="0.000001" :label="__('Longitude')" :value="old('lng', $place->lng)" dir="ltr" required />
                @if ($editing)
                    <div class="field"><label>{{ __('Check on the map') }}</label>
                        <a href="{{ $place->googleMapsUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">{{ __('Open in Google Maps') }} ↗</a>
                    </div>
                @endif
            </div>
        </fieldset>

        @foreach (['ar' => 'Arabic', 'tr' => 'Turkish', 'en' => 'English'] as $locale => $language)
            <fieldset @if ($locale === 'ar') dir="rtl" lang="ar" @endif>
                <legend dir="ltr">{{ __('Texts') }} — {{ $language }}</legend>
                @foreach (['summary' => 2, 'description' => 4, 'tip' => 2] as $field => $rows)
                    <div class="field">
                        <label for="{{ $field }}_{{ $locale }}" dir="ltr">{{ ucfirst($field) }} ({{ $language }})</label>
                        <textarea id="{{ $field }}_{{ $locale }}" name="{{ $field }}_{{ $locale }}" rows="{{ $rows }}" class="input">{{ old("{$field}_{$locale}", $place->{"{$field}_{$locale}"}) }}</textarea>
                        @error("{$field}_{$locale}") <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </fieldset>
        @endforeach

        <button type="submit" class="btn btn-primary">{{ $editing ? __('Save changes') : __('Create place') }}</button>
    </form>

    @if ($editing)
        <section class="admin-section admin-danger">
            <h2>{{ __('Delete this place') }}</h2>
            <p>
                {{ __('This place appears in') }} <strong>{{ $tripsUsingIt }}</strong> {{ __('saved trip(s).') }}
                {{ __('Saved trips keep their own copy, so they still work, but their link to this place\'s page will show "not found". Its walking links are removed, and it disappears from plans and the assistant.') }}
            </p>
            <details class="inline-panel">
                <summary class="btn btn-sm btn-danger-outline">{{ __('Delete…') }}</summary>
                <form method="POST" action="{{ route('admin.places.destroy', $place) }}" class="inline-panel-body confirm-box">
                    @csrf
                    @method('DELETE')
                    <p>{{ __('Delete :name? This cannot be undone.', ['name' => $place->name_en]) }}</p>
                    <button type="submit" class="btn btn-sm btn-danger">{{ __('Yes, delete it') }}</button>
                </form>
            </details>
        </section>
    @endif
@endsection
