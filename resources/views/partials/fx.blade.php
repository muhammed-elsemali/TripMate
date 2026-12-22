{{--
    Small 3D effects for computers with a mouse (tilting cards, hero depth, magnetic buttons).
    Include it ONLY on pages that should have them: Home, /places and the place page.
    Never on the driver card, the admin, forms or the assistant chat. See docs/design.md → "Motion and 3D".
--}}
@push('head')
    <script src="{{ asset('js/fx.js') }}?v={{ filemtime(public_path('js/fx.js')) }}" defer></script>
@endpush
