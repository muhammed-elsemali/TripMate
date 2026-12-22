{{-- Under a start box: "My base: X · Change", or a link to set it. Nothing for guests. --}}
@auth
    <p class="base-hint">
        @if ($baseStart = auth()->user()->baseStart())
            <x-icon name="home" class="icon icon-xs" /> {{ __('My base: :place', ['place' => $baseStart->name()]) }}
            · <a href="{{ route('account.show') }}#base">{{ __('Change') }}</a>
        @else
            <a href="{{ route('account.show') }}#base">{{ __('Save your base so it is filled in for you') }}</a>
        @endif
    </p>
@endauth
