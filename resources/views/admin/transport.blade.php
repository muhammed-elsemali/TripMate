@extends('admin.layout')

@section('title', 'Transport')

@section('content')
    <h1>{{ __('Transport graph') }} <small>({{ __('read-only') }})</small></h1>
    <p class="note note-warning">
        <x-icon name="info" class="icon icon-sm" />
        {{ __('Read-only on purpose. The graph comes from database/seeders/data/transport.php. Rows marked "needs check" are less certain: verify them with the official timetables.') }}
    </p>

    <section class="admin-section">
        <h2>{{ __('Airports') }} ({{ $airports->count() }})</h2>
        <p class="admin-muted">{{ __('Airports are only a start or an end of a trip: never a stop, never in places or moods. Coordinates are approximate.') }}</p>
        @foreach ($airports as $a)
            <h3>{{ $a['hub']->name_tr }} <code>{{ $a['hub']->iata }}</code> <code class="admin-muted">{{ $a['hub']->slug }}</code></h3>
            <p><a href="https://www.google.com/maps/search/?api=1&query={{ $a['hub']->lat }},{{ $a['hub']->lng }}" target="_blank" rel="noopener noreferrer">{{ $a['hub']->lat }}, {{ $a['hub']->lng }} ↗</a> · {{ $a['hub']->district }}</p>
            <table class="admin-table">
                <thead><tr><th>{{ __('Line') }}</th><th>{{ __('Mode') }}</th><th>{{ __('From → to') }}</th><th>{{ __('Minutes') }}</th><th>{{ __('Fare units') }}</th><th>{{ __('Needs check') }}</th></tr></thead>
                <tbody>
                    @foreach ($a['links'] as $l)
                        <tr @class(['admin-needs-check' => $l->needs_check])>
                            <td><strong>{{ $l->line_label ?? '—' }}</strong></td><td>{{ $l->mode->value }}</td>
                            <td>{{ $l->fromHub->name_tr }} → {{ $l->toHub->name_tr }}</td><td>{{ $l->minutes }}</td>
                            <td>{{ $l->fare_units }}</td><td>{{ $l->needs_check ? '⚠ '.__('yes') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    </section>

    <section class="admin-section">
        <h2>{{ __('Lines') }} ({{ $lines->count() }})</h2>
        <table class="admin-table">
            <thead><tr><th>{{ __('Line') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Segments (minutes, approximate)') }}</th><th>{{ __('Fare units') }}</th><th>{{ __('Needs check') }}</th></tr></thead>
            <tbody>
                @foreach ($lines as $label => $segments)
                    <tr @class(['admin-needs-check' => $segments->contains('needs_check', true)])>
                        <td><strong>{{ $label }}</strong></td>
                        <td>{{ $segments->first()->mode->value }}</td>
                        <td>
                            @foreach ($segments as $l)
                                <span class="admin-seg">{{ $l->fromHub->name_tr }} → {{ $l->toHub->name_tr }} <b>{{ $l->minutes }}′</b></span>
                            @endforeach
                        </td>
                        <td>{{ $segments->first()->fare_units }}</td>
                        <td>{{ $segments->contains('needs_check', true) ? '⚠ '.__('yes') : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="admin-section">
        <h2>{{ __('Stations and piers') }} ({{ $hubs->count() }})</h2>
        <table class="admin-table">
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('District') }}</th><th>{{ __('Coordinates') }}</th><th>{{ __('Links') }}</th></tr></thead>
            <tbody>
                @foreach ($hubs as $hub)
                    <tr>
                        <td><strong>{{ $hub->name_tr }}</strong> <code class="admin-muted">{{ $hub->slug }}</code>@if ($hub->iata) <code>{{ $hub->iata }}</code>@endif</td>
                        <td>{{ $hub->type->value }}</td>
                        <td>{{ $hub->district }}</td>
                        <td><a href="https://www.google.com/maps/search/?api=1&query={{ $hub->lat }},{{ $hub->lng }}" target="_blank" rel="noopener noreferrer">{{ $hub->lat }}, {{ $hub->lng }} ↗</a></td>
                        <td>{{ $hub->outgoing_links_count + $hub->incoming_links_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="admin-section">
        <h2>{{ __('Walking transfers between stations') }} ({{ $walks->count() }})</h2>
        <table class="admin-table">
            <thead><tr><th>{{ __('From → to') }}</th><th>{{ __('Minutes') }}</th><th>{{ __('Back (if different, e.g. uphill)') }}</th></tr></thead>
            <tbody>
                @foreach ($walks as $l)
                    <tr><td>{{ $l->fromHub->name_tr }} → {{ $l->toHub->name_tr }}</td><td>{{ $l->minutes }}</td><td>{{ $l->reverse_minutes ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="admin-section">
        <h2>{{ __('How each place connects') }} ({{ $access->count() }})</h2>
        <table class="admin-table">
            <thead><tr><th>{{ __('Place') }}</th><th>{{ __('Station / pier') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Minutes (place → station)') }}</th><th>{{ __('Back') }}</th><th>{{ __('Needs check') }}</th></tr></thead>
            <tbody>
                @foreach ($access as $a)
                    <tr @class(['admin-needs-check' => $a->needs_check])>
                        <td>{{ $a->place->name_en }}</td><td>{{ $a->hub->name_tr }}</td><td>{{ $a->mode->value }}</td>
                        <td>{{ $a->minutes }}</td><td>{{ $a->reverse_minutes ?? '—' }}</td><td>{{ $a->needs_check ? '⚠ '.__('yes') : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
