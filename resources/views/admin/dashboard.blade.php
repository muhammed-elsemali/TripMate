@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    <h1>{{ __('Dashboard') }}</h1>

    <ul class="admin-stats">
        @foreach ($counts as $label => $count)
            <li><strong>{{ $count }}</strong><span>{{ $label }}</span></li>
        @endforeach
    </ul>

    <section class="admin-section">
        <h2>{{ __('Places to check') }} <small>({{ __('never verified or verified more than 6 months ago') }})</small></h2>
        @if ($stalePlaces->isEmpty())
            <p class="admin-muted">{{ __('All places were verified in the last 6 months.') }}</p>
        @else
            <table class="admin-table">
                <thead><tr><th>{{ __('Place') }}</th><th>{{ __('Last verified') }}</th><th></th></tr></thead>
                <tbody>
                    @foreach ($stalePlaces as $place)
                        <tr>
                            <td><a href="{{ route('admin.places.edit', $place) }}">{{ $place->name_en }}</a> <span class="admin-muted">{{ $place->name_tr }}</span></td>
                            <td>{{ $place->last_verified_at?->format('Y-m-d') ?? __('never') }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.places.verify', $place) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline">{{ __('Mark as verified today') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="admin-section">
        <h2>{{ __('Recent changes') }}</h2>
        @if ($recent->isEmpty())
            <p class="admin-muted">{{ __('No changes yet.') }}</p>
        @else
            <table class="admin-table">
                <thead><tr><th>{{ __('When') }}</th><th>{{ __('Who') }}</th><th>{{ __('Action') }}</th><th>{{ __('What') }}</th></tr></thead>
                <tbody>
                    @foreach ($recent as $action)
                        <tr>
                            <td>{{ $action->created_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $action->user?->name ?? '—' }}</td>
                            <td><span class="badge">{{ $action->action }}</span> {{ $action->subject_type }}</td>
                            <td>{{ $action->summary }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
