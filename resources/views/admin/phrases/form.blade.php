@extends('admin.layout')

@php $editing = $phrase->exists; @endphp

@section('title', $editing ? $phrase->text_tr : 'New phrase')

@section('content')
    <h1>{{ $editing ? $phrase->text_tr : __('New phrase') }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.phrases.update', $phrase) : route('admin.phrases.store') }}" class="admin-form" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>{{ __('Phrase') }}</legend>
            @if ($editing)
                <p class="admin-muted">Slug: <code>{{ $phrase->slug }}</code> — {{ __('cannot be changed (visitors\' favorites use it).') }}</p>
            @else
                <x-input name="slug" :label="__('Slug, e.g. thank-you')" :value="old('slug')" dir="ltr" required />
            @endif
            <div class="admin-grid-3">
                <div class="field">
                    <label for="category">{{ __('Category') }}</label>
                    <select id="category" name="category" class="input">
                        @foreach ($categories as $c)
                            <option value="{{ $c->value }}" @selected(old('category', $phrase->category?->value) === $c->value)>{{ $c->value }}</option>
                        @endforeach
                    </select>
                </div>
                <x-input name="sort" type="number" :label="__('Order in the category')" :value="old('sort', $phrase->sort)" min="0" max="999" required />
            </div>
            <x-input name="text_tr" :label="__('Turkish (what the visitor says)')" :value="old('text_tr', $phrase->text_tr)" lang="tr" required />
            <x-input name="text_ar" :label="__('Arabic meaning')" :value="old('text_ar', $phrase->text_ar)" dir="rtl" lang="ar" required />
            <x-input name="text_en" :label="__('English meaning')" :value="old('text_en', $phrase->text_en)" required />
            <x-input name="pronunciation_ar" :label="__('Pronunciation in Arabic letters (approximate)')" :value="old('pronunciation_ar', $phrase->pronunciation_ar)" dir="rtl" lang="ar" required />
            <x-input name="pronunciation_en" :label="__('Pronunciation in English sounds (approximate)')" :value="old('pronunciation_en', $phrase->pronunciation_en)" required />
        </fieldset>

        <button type="submit" class="btn btn-primary">{{ $editing ? __('Save changes') : __('Create phrase') }}</button>
    </form>

    @if ($editing)
        <section class="admin-section admin-danger">
            <h2>{{ __('Delete this phrase') }}</h2>
            <details class="inline-panel">
                <summary class="btn btn-sm btn-danger-outline">{{ __('Delete…') }}</summary>
                <form method="POST" action="{{ route('admin.phrases.destroy', $phrase) }}" class="inline-panel-body confirm-box">
                    @csrf
                    @method('DELETE')
                    <p>{{ __('Delete this phrase? This cannot be undone.') }}</p>
                    <button type="submit" class="btn btn-sm btn-danger">{{ __('Yes, delete it') }}</button>
                </form>
            </details>
        </section>
    @endif
@endsection
