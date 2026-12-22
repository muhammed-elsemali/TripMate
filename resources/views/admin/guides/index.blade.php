@extends('admin.layout')

@section('title', 'Guides')

@section('content')
    <div class="admin-head">
        <h1>Guides <small>({{ $guides->count() }})</small></h1>
        <a href="{{ route('admin.guides.create') }}" class="btn btn-primary btn-sm">+ {{ __('New guide') }}</a>
    </div>
    <p class="admin-muted">{{ __('Every item needs a source link, or "Needs check". Items without a check date show "Not checked yet" to visitors.') }}</p>

    <table class="admin-table">
        <thead><tr><th>{{ __('Title') }}</th><th>{{ __('Audience') }}</th><th>{{ __('Items') }}</th><th>{{ __('Not checked / needs check') }}</th><th></th></tr></thead>
        <tbody>
            @forelse ($guides as $guide)
                <tr @class(['admin-needs-check' => $guide->unchecked_count > 0])>
                    <td><strong>{{ $guide->title_en }}</strong><br><span dir="rtl" lang="ar">{{ $guide->title_ar }}</span> · <span lang="tr">{{ $guide->title_tr }}</span><br><code class="admin-muted">{{ $guide->slug }}</code></td>
                    <td>{{ $guide->audience->value }} · {{ $guide->sort }}</td>
                    <td>{{ $guide->items_count }}</td>
                    <td>{{ $guide->unchecked_count ? '⚠ '.$guide->unchecked_count : '—' }}</td>
                    <td><a href="{{ route('admin.guides.edit', $guide) }}">{{ __('Edit') }}</a> · <a href="{{ route('guides.show', $guide) }}">{{ __('View') }} ↗</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="admin-muted">{{ __('No guides yet.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
