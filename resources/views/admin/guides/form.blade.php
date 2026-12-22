@extends('admin.layout')

@php
    $editing = $guide->exists;
    $languages = ['ar' => ['Arabic', 'rtl'], 'tr' => ['Turkish', 'ltr'], 'en' => ['English', 'ltr']];
    // Existing items, then 2 empty rows for new items (empty rows are ignored when saving).
    $rows = old('items') !== null
        ? array_values(old('items'))
        : [
            ...$items->map(fn ($i) => $i->only(['id', 'position', 'source_name', 'source_url', 'needs_check', 'heading_ar', 'heading_tr', 'heading_en', 'body_ar', 'body_tr', 'body_en']) + ['verified_at' => $i->verified_at?->format('Y-m-d')])->all(),
            ['position' => $items->count() + 1], ['position' => $items->count() + 2],
        ];
@endphp

@section('title', $editing ? $guide->title_en : 'New guide')

@section('content')
    <h1>{{ $editing ? $guide->title_en : __('New guide') }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.guides.update', $guide) : route('admin.guides.store') }}" class="admin-form" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>{{ __('Guide') }}</legend>
            @if ($editing)
                <p class="admin-muted">Slug: <code>{{ $guide->slug }}</code> — {{ __('cannot be changed (links use it).') }}</p>
            @else
                <x-input name="slug" :label="__('Slug, e.g. student')" :value="old('slug')" dir="ltr" required />
            @endif
            <div class="admin-grid-3">
                <div class="field">
                    <label for="audience">{{ __('Audience') }}</label>
                    <select id="audience" name="audience" class="input">
                        @foreach ($audiences as $a)
                            <option value="{{ $a->value }}" @selected(old('audience', $guide->audience?->value) === $a->value)>{{ $a->value }}</option>
                        @endforeach
                    </select>
                </div>
                <x-input name="sort" type="number" :label="__('Order')" :value="old('sort', $guide->sort)" min="0" max="999" required />
            </div>
            @foreach ($languages as $code => [$language, $dir])
                <x-input :name="'title_'.$code" :label="__('Title').' ('.$language.')'" :value="old('title_'.$code, $guide->{'title_'.$code})" :dir="$dir" :lang="$code" required />
                <div class="field">
                    <label for="summary_{{ $code }}">{{ __('Summary') }} ({{ $language }})</label>
                    <textarea id="summary_{{ $code }}" name="summary_{{ $code }}" class="input" rows="2" dir="{{ $dir }}" lang="{{ $code }}" required>{{ old('summary_'.$code, $guide->{'summary_'.$code}) }}</textarea>
                    @error('summary_'.$code) <p class="field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </fieldset>

        @foreach ($rows as $i => $row)
            <fieldset class="admin-item">
                <legend>{{ isset($row['id']) ? __('Item').' #'.($row['position'] ?? '') : __('New item (leave empty to skip)') }}</legend>
                @isset($row['id']) <input type="hidden" name="items[{{ $i }}][id]" value="{{ $row['id'] }}"> @endisset
                <div class="admin-grid-3">
                    <div class="field">
                        <label for="items-{{ $i }}-position">{{ __('Position') }}</label>
                        <input id="items-{{ $i }}-position" name="items[{{ $i }}][position]" type="number" min="0" max="999" class="input" value="{{ $row['position'] ?? $i + 1 }}">
                    </div>
                    <div class="field">
                        <label for="items-{{ $i }}-verified">{{ __('Last checked (date)') }}</label>
                        <input id="items-{{ $i }}-verified" name="items[{{ $i }}][verified_at]" type="date" class="input" value="{{ $row['verified_at'] ?? '' }}">
                        @error("items.$i.verified_at") <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="check"><input type="checkbox" name="items[{{ $i }}][needs_check]" value="1" @checked(! empty($row['needs_check']))> {{ __('Needs check') }}</label>
                </div>
                @foreach ($languages as $code => [$language, $dir])
                    <div class="field">
                        <label for="items-{{ $i }}-heading-{{ $code }}">{{ __('Heading') }} ({{ $language }})</label>
                        <input id="items-{{ $i }}-heading-{{ $code }}" name="items[{{ $i }}][heading_{{ $code }}]" class="input" dir="{{ $dir }}" lang="{{ $code }}" value="{{ $row['heading_'.$code] ?? '' }}">
                        @error("items.$i.heading_$code") <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="items-{{ $i }}-body-{{ $code }}">{{ __('Text') }} ({{ $language }})</label>
                        <textarea id="items-{{ $i }}-body-{{ $code }}" name="items[{{ $i }}][body_{{ $code }}]" class="input" rows="3" dir="{{ $dir }}" lang="{{ $code }}">{{ $row['body_'.$code] ?? '' }}</textarea>
                        @error("items.$i.body_$code") <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div class="admin-grid-3">
                    <div class="field">
                        <label for="items-{{ $i }}-source-name">{{ __('Source name') }}</label>
                        <input id="items-{{ $i }}-source-name" name="items[{{ $i }}][source_name]" class="input" dir="ltr" value="{{ $row['source_name'] ?? '' }}">
                    </div>
                    <div class="field">
                        <label for="items-{{ $i }}-source-url">{{ __('Source link (https://… or /page)') }}</label>
                        <input id="items-{{ $i }}-source-url" name="items[{{ $i }}][source_url]" class="input" dir="ltr" value="{{ $row['source_url'] ?? '' }}">
                        @error("items.$i.source_url") <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    @isset($row['id'])
                        <label class="check danger"><input type="checkbox" name="items[{{ $i }}][delete]" value="1" @checked(! empty($row['delete']))> {{ __('Delete this item') }}</label>
                    @endisset
                </div>
            </fieldset>
        @endforeach

        <button type="submit" class="btn btn-primary">{{ $editing ? __('Save changes') : __('Create guide') }}</button>
    </form>

    @if ($editing)
        <section class="admin-section admin-danger">
            <h2>{{ __('Delete this guide') }}</h2>
            <details class="inline-panel">
                <summary class="btn btn-sm btn-danger-outline">{{ __('Delete…') }}</summary>
                <form method="POST" action="{{ route('admin.guides.destroy', $guide) }}" class="inline-panel-body confirm-box">
                    @csrf
                    @method('DELETE')
                    <p>{{ __('Delete this guide and all its items? This cannot be undone.') }}</p>
                    <button type="submit" class="btn btn-sm btn-danger">{{ __('Yes, delete it') }}</button>
                </form>
            </details>
        </section>
    @endif
@endsection
