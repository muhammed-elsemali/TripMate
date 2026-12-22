@extends('admin.layout')

@section('title', 'Phrases')

@section('content')
    <div class="admin-head">
        <h1>Phrases <small>({{ $phrases->count() }})</small></h1>
        <a href="{{ route('admin.phrases.create') }}" class="btn btn-primary btn-sm">+ {{ __('New phrase') }}</a>
    </div>

    <form method="GET" class="admin-search" role="search">
        <input type="search" name="q" value="{{ $q }}" class="input" aria-label="{{ __('Search in any language…') }}" placeholder="{{ __('Search in any language…') }}">
        <select name="category" class="input" aria-label="{{ __('Category') }}">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $c)
                <option value="{{ $c->value }}" @selected($category === $c)>{{ $c->value }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-outline btn-sm">{{ __('Filter') }}</button>
    </form>

    <table class="admin-table">
        <thead><tr><th>{{ __('Turkish') }}</th><th>{{ __('Arabic') }}</th><th>{{ __('English') }}</th><th>{{ __('Category') }}</th><th></th></tr></thead>
        <tbody>
            @forelse ($phrases as $phrase)
                <tr>
                    <td lang="tr"><strong>{{ $phrase->text_tr }}</strong><br><code class="admin-muted">{{ $phrase->slug }}</code></td>
                    <td dir="rtl" lang="ar">{{ $phrase->text_ar }}</td>
                    <td>{{ $phrase->text_en }}</td>
                    <td>{{ $phrase->category->value }} · {{ $phrase->sort }}</td>
                    <td><a href="{{ route('admin.phrases.edit', $phrase) }}">{{ __('Edit') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="admin-muted">{{ __('No phrases found.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
