@extends('admin.layout')

@section('title', 'Places')

@section('content')
    <div class="admin-head">
        <h1>Places <small>({{ $places->count() }})</small></h1>
        <a href="{{ route('admin.places.create') }}" class="btn btn-primary btn-sm">+ {{ __('New place') }}</a>
    </div>

    <form method="GET" class="admin-search" role="search">
        <input type="search" name="q" value="{{ $q }}" class="input" aria-label="{{ __('Search in any language…') }}" placeholder="{{ __('Search in any language…') }}">
        <button type="submit" class="btn btn-outline btn-sm">{{ __('Search') }}</button>
    </form>

    <table class="admin-table">
        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Category') }}</th><th>{{ __('District') }}</th><th>{{ __('Price') }}</th><th>{{ __('Verified') }}</th><th></th></tr></thead>
        <tbody>
            @forelse ($places as $place)
                <tr>
                    <td>
                        <a href="{{ route('admin.places.edit', $place) }}"><strong>{{ $place->name_en }}</strong></a><br>
                        <span class="admin-muted">{{ $place->name_tr }} · <span dir="rtl" lang="ar">{{ $place->name_ar }}</span></span>
                    </td>
                    <td>{{ $place->category->value }}</td>
                    <td>{{ $place->area->value }}</td>
                    <td>{{ $place->price_level->value }}</td>
                    <td>{{ $place->last_verified_at?->format('Y-m-d') ?? '—' }}</td>
                    <td><a href="{{ route('places.show', $place) }}" target="_blank" rel="noopener">{{ __('View') }} ↗</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="admin-muted">{{ __('No places found.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
