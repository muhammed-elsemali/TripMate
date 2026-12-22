{{--
    Reusable form field: label + input + error message (or hint).
    Usage:
        <x-input name="email" type="email" :label="__('Email')" autocomplete="email" />

    - Keeps what the user typed after a validation error (old()), except passwords.
    - For type="password" it adds a show/hide button (handled in public/js/app.js).
--}}
@props(['name', 'label', 'type' => 'text', 'hint' => null])

@php
    $hasError = $errors->has($name);
    $describedBy = $hasError ? "{$name}-error" : ($hint ? "{$name}-hint" : null);
    $isPassword = $type === 'password';
@endphp

<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>

    <div class="input-wrap">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
               @unless ($isPassword) value="{{ old($name, $attributes->get('value')) }}" @endunless
               @if ($hasError) aria-invalid="true" @endif
               @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
               {{ $attributes->except('value')->class(['input', 'has-toggle' => $isPassword]) }}>

        @if ($isPassword)
            <button type="button" class="toggle-password" aria-pressed="false"
                    data-toggle-password="{{ $name }}"
                    data-label-show="{{ __('Show password') }}" data-label-hide="{{ __('Hide password') }}"
                    aria-label="{{ __('Show password') }}">
                <x-icon name="eye" class="icon icon-sm icon-show" />
                <x-icon name="eye-off" class="icon icon-sm icon-hide" />
            </button>
        @endif
    </div>

    @error($name)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @elseif ($hint)
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint }}</p>
    @enderror
</div>
