{{--
    The place / station search box (same as on /plan): a <datalist> searchable in 3 languages, no JavaScript.
    $name, $label, $value, $list (datalist id). The datalist itself is printed once by the page.
--}}
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="input-wrap">
        <x-icon name="search" class="icon search-icon" />
        <input id="{{ $name }}" name="{{ $name }}" type="search" list="{{ $list }}" required autocomplete="off"
               value="{{ $value }}" class="input search-input"
               placeholder="{{ __('A place or a station, e.g. Sultanahmet') }}"
               @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @else aria-describedby="{{ $name }}-hint" @enderror>
    </div>
    @error($name)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @else
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint ?? __('Start typing in Arabic, Turkish or English and pick from the list.') }}</p>
    @enderror
</div>
