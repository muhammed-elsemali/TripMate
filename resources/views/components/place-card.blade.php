{{--
    A place in a grid: visual, name, district, category, price level, visit time.
    Usage: <x-place-card :place="$place" />
--}}
@props(['place'])

<a href="{{ route('places.show', $place) }}" class="place-card" {{ $attributes }}>
    <div class="place-card-media">
        <x-place-media :place="$place" sizes="(min-width: 960px) 360px, (min-width: 640px) 50vw, 100vw" />
        <span class="badge badge-on-media">
            <x-icon :name="$place->category->icon()" class="icon icon-xs" />
            {{ $place->category->label() }}
        </span>
    </div>

    <div class="place-card-body">
        <h3>{{ $place->t('name') }}</h3>
        <p class="place-card-area">
            <x-icon name="map-pin" class="icon icon-xs" />
            {{ $place->area->label() }}
        </p>

        <ul class="meta-chips">
            <li title="{{ __('Price level (approximate)') }}">
                <x-icon name="wallet" class="icon icon-xs" />
                @if ($place->price_level === \App\Enums\PriceLevel::Free)
                    {{ $place->price_level->label() }}
                @else
                    <span aria-hidden="true">{{ $place->price_level->symbol() }}</span>
                    <span class="visually-hidden">{{ $place->price_level->label() }}</span>
                @endif
            </li>
            <li title="{{ __('Visit time (approximate)') }}">
                <x-icon name="clock" class="icon icon-xs" />
                {{ $place->visitTimeLabel() }}
            </li>
        </ul>
    </div>
</a>
