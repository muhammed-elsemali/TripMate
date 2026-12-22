<?php

namespace App\Services\Trips;

use App\Models\Hub;
use App\Models\Place;
use App\Services\Routing\Graph;
use Illuminate\Support\Collection;

/**
 * Where the trip starts: one of our places, or a station / pier ("an area").
 *
 * In URLs it is written as "place:ayasofya" or "hub:taksim" (readable and shareable).
 * resolve() also accepts a typed name in any of our three languages ("آيا صوفيا", "Taksim").
 */
final readonly class StartPoint
{
    public function __construct(
        public string $type,        // 'place' or 'hub'
        public string $slug,
        public string $graphKey,    // "place:12" / "hub:5" — used by RoutePlanner
        public array $names,        // ['ar' => ..., 'tr' => ..., 'en' => ...]
        public ?Place $place = null,
        public ?float $lat = null,
        public ?float $lng = null,
    ) {}

    /** Google Maps directions by public transport between two points (null if a point has no coordinates). */
    public static function mapsDirectionsUrl(self $from, self $to): ?string
    {
        if ($from->lat === null || $to->lat === null) {
            return null;
        }

        return 'https://www.google.com/maps/dir/?api=1&origin='.$from->lat.','.$from->lng
            .'&destination='.$to->lat.','.$to->lng.'&travelmode=transit';
    }

    /** "place:ayasofya" */
    public function code(): string
    {
        return $this->type.':'.$this->slug;
    }

    public function name(?string $locale = null): string
    {
        return $this->names[$locale ?? app()->getLocale()] ?? $this->names['tr'] ?? $this->slug;
    }

    public static function fromPlace(Place $place): self
    {
        return new self('place', $place->slug, Graph::placeKey($place),
            ['ar' => $place->name_ar, 'tr' => $place->name_tr, 'en' => $place->name_en], $place, $place->lat, $place->lng);
    }

    public static function fromHub(Hub $hub): self
    {
        return new self('hub', $hub->slug, Graph::hubKey($hub),
            ['ar' => $hub->name_ar, 'tr' => $hub->name_tr, 'en' => $hub->name_en], null, $hub->lat, $hub->lng);
    }

    /** Find a start point from "place:slug", "hub:slug" or a name. Null if nothing matches. */
    public static function resolve(?string $input): ?self
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }

        if (preg_match('/^(place|hub):([a-z0-9-]+)$/', $input, $m)) {
            return $m[1] === 'place'
                ? (($p = Place::where('slug', $m[2])->first()) ? self::fromPlace($p) : null)
                : (($h = Hub::where('slug', $m[2])->first()) ? self::fromHub($h) : null);
        }

        // A typed name: places first (exact name in any language), then stations / piers.
        $needle = mb_strtolower($input);
        $byName = fn ($model) => collect(['name_ar', 'name_tr', 'name_en'])
            ->contains(fn ($column) => mb_strtolower((string) $model->{$column}) === $needle);

        if ($place = Place::all()->first($byName)) {
            return self::fromPlace($place);
        }
        if ($hub = Hub::all()->first($byName)) {
            return self::fromHub($hub);
        }

        return null;
    }

    /** All choices for the form: places, then stations / piers (and airports, unless $withAirports is false), sorted by name. */
    public static function options(bool $withAirports = true): Collection
    {
        $places = Place::orderByName()->get()->map(fn ($p) => self::fromPlace($p));
        $hubs = ($withAirports ? Hub::all() : Hub::notAirports()->get())->map(fn ($h) => self::fromHub($h))->sortBy(fn ($s) => $s->name())->values();

        return $places->concat($hubs);
    }
}
