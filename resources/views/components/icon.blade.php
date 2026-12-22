{{--
    Simple SVG icon (outline style, 24x24). The shapes live in app/Support/Icons.php.
    Usage: <x-icon name="home" />   or   <x-icon name="home" class="icon icon-sm" />
--}}
@props(['name'])

<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"
     aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'icon']) }}>
    <path stroke-linecap="round" stroke-linejoin="round" d="{{ \App\Support\Icons::path($name) }}" />
</svg>
