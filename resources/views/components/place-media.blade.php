{{--
    The picture of a place: a real photo if we have one, otherwise the generated SVG (<x-place-visual>).

    Usage:
        <x-place-media :place="$place" />                     card or page: 640 / 1280 px, the browser picks
        <x-place-media :place="$place" size="sm" />           small boxes: always the 640 px file
        <x-place-media :slug="…" :name="…" :category="…" size="sm" />
            when there is only saved data and no Place model (trip timeline, assistant card)

    :eager="true" loads the picture at once (only for a photo at the top of the page).
    $sizes tells the browser how wide the picture is on the screen (normal HTML "sizes").
--}}
@props([
    'place' => null,
    'slug' => null,
    'name' => null,
    'category' => null,
    'seed' => null,
    'size' => 'md',
    'sizes' => '100vw',
    'eager' => false,
])

@php
    use App\Support\PlacePhoto;

    // With a Place model, everything comes from it.
    $slug ??= $place?->slug ?? '';
    $name ??= $place?->t('name');
    $category ??= $place?->category;
    $seed ??= $place?->id ?? 0;

    $sm = PlacePhoto::url($slug, 'sm');
    $md = $size === 'md' ? PlacePhoto::url($slug, 'md') : null;
    $src = $md ?? $sm;
    [$width, $height] = PlacePhoto::dimensions($slug, $md ? 'md' : 'sm') ?? [null, null];
@endphp

@if ($src && $width)
    <img src="{{ $src }}"
         @if ($md && $sm) srcset="{{ $sm }} 640w, {{ $md }} {{ $width }}w" sizes="{{ $sizes }}" @endif
         width="{{ $width }}" height="{{ $height }}" alt="{{ $name }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
         {{ $attributes->merge(['class' => 'place-visual place-photo']) }}>
@else
    <x-place-visual :category="$category" :seed="$seed" {{ $attributes->merge(['class' => 'place-visual']) }} />
@endif
