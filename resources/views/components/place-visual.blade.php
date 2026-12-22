{{--
    Generated artwork for a place card — no photos (copyright-free).
    An Iznik-tile style SVG pattern in the category colour, with the category icon in the middle.

    Usage:  <x-place-visual :category="$place->category" />
            <x-place-visual :category="$place->category" :seed="$place->id" class="…" />

    $seed slightly shifts the pattern, so two places of the same category don't look identical.
--}}
@props(['category', 'seed' => 0])

@php
    /** @var \App\Enums\Category $category */
    [$main, $dark, $light] = $category->colors();
    $id = 'pv-'.$category->value.'-'.\Illuminate\Support\Str::random(6); // unique per SVG on the page
    $shift = ($seed * 7) % 40;                                           // pattern offset 0–39

    // One 40×40 tile per category, drawn with simple shapes.
    $tile = match ($category) {
        // 8-point star (two overlapping squares), a classic Ottoman/Seljuk motif
        \App\Enums\Category::Historic => '<rect x="10" y="10" width="20" height="20"/><rect x="10" y="10" width="20" height="20" transform="rotate(45 20 20)"/><circle cx="20" cy="20" r="3.5"/>',
        // row of arches
        \App\Enums\Category::Museum => '<path d="M4 40V22a16 16 0 0132 0v18" fill="none" stroke-width="2.5"/><path d="M12 40V26a8 8 0 0116 0v14" fill="none" stroke-width="1.5"/>',
        // tulip, the best-known Iznik flower
        \App\Enums\Category::Nature => '<path d="M20 7c-6 6-6 14 0 18 6-4 6-12 0-18z"/><path d="M20 25v12M20 33c-4-1-7-4-8-8M20 33c4-1 7-4 8-8" fill="none" stroke-width="2"/>',
        // pomegranates / dots
        \App\Enums\Category::Food => '<circle cx="10" cy="10" r="5.5"/><circle cx="30" cy="30" r="5.5"/><circle cx="30" cy="10" r="2"/><circle cx="10" cy="30" r="2"/>',
        // diamond lattice, like a carpet
        \App\Enums\Category::Shopping => '<path d="M20 2L38 20 20 38 2 20z" fill="none" stroke-width="2.5"/><path d="M20 12l8 8-8 8-8-8z"/>',
        // six-petal flower
        \App\Enums\Category::Family => '<circle cx="20" cy="12" r="5"/><circle cx="27" cy="16" r="5"/><circle cx="27" cy="24" r="5"/><circle cx="20" cy="28" r="5"/><circle cx="13" cy="24" r="5"/><circle cx="13" cy="16" r="5"/><circle cx="20" cy="20" r="4" fill="'.$main.'"/>',
        // rosette of rings
        \App\Enums\Category::Religious => '<g fill="none" stroke-width="1.8"><circle cx="20" cy="11" r="6"/><circle cx="29" cy="20" r="6"/><circle cx="20" cy="29" r="6"/><circle cx="11" cy="20" r="6"/></g><circle cx="20" cy="20" r="2.5"/>',
    };
@endphp

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 200" preserveAspectRatio="xMidYMid slice"
     aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'place-visual']) }}>
    <defs>
        <linearGradient id="{{ $id }}-bg" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $main }}"/>
            <stop offset="1" stop-color="{{ $dark }}"/>
        </linearGradient>
        <pattern id="{{ $id }}-p" width="40" height="40" patternUnits="userSpaceOnUse"
                 patternTransform="translate({{ $shift }} {{ $shift / 2 }})">
            <g fill="{{ $light }}" stroke="{{ $light }}">{!! $tile !!}</g>
        </pattern>
        <radialGradient id="{{ $id }}-glow" cx=".5" cy=".5" r=".6">
            <stop offset="0" stop-color="{{ $dark }}" stop-opacity=".0"/>
            <stop offset="1" stop-color="{{ $dark }}" stop-opacity=".55"/>
        </radialGradient>
    </defs>

    <rect width="320" height="200" fill="url(#{{ $id }}-bg)"/>
    <rect width="320" height="200" fill="url(#{{ $id }}-p)" opacity=".28"/>
    <rect width="320" height="200" fill="url(#{{ $id }}-glow)"/>

    {{-- Medallion with the category icon --}}
    <circle cx="160" cy="100" r="38" fill="{{ $dark }}" opacity=".55"/>
    <circle cx="160" cy="100" r="38" fill="none" stroke="{{ $light }}" stroke-width="1.5" stroke-dasharray="3 5" opacity=".9"/>
    <svg x="138" y="78" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="{{ \App\Support\Icons::path($category->icon()) }}"/>
    </svg>
</svg>
