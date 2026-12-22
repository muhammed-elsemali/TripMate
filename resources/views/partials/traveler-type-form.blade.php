{{-- "Who are you?" choice. Only for logged-in users; it changes defaults and the order on Home, nothing is hidden. --}}
<form method="POST" action="{{ route('account.traveler') }}" class="traveler-form">
    @csrf
    @method('PATCH')
    <p class="field-hint">{{ __('This only changes what we show first and your default route choice. Everything stays open to everybody.') }}</p>
    <div class="choice-grid three">
        @foreach (\App\Enums\TravelerType::cases() as $type)
            <label class="choice-card compact">
                <input type="radio" name="traveler_type" value="{{ $type->value }}" required @checked($current === $type)>
                <span class="choice-body">
                    <span class="choice-icon"><x-icon :name="$type->icon()" /></span>
                    <strong>{{ $type->label() }}</strong>
                </span>
            </label>
        @endforeach
    </div>
    @error('traveler_type') <p class="field-error">{{ $message }}</p> @enderror
    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
</form>
