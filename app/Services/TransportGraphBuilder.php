<?php

namespace App\Services;

use App\Models\Hub;
use App\Models\Link;
use App\Models\Place;
use App\Models\PlaceHub;
use App\Models\PlaceLink;
use App\Support\Geo;
use Illuminate\Support\Facades\DB;

/**
 * Builds the transport graph from database/seeders/data/transport.php.
 * Used by TransportSeeder (whole graph) AND by the admin (one place whose coordinates changed),
 * so the rules exist only once.
 *
 * 1. Hubs (stations, piers) and ride links from each line's list of stops.
 * 2. Walking links (computed from coordinates — see App\Support\Geo):
 *    - between hubs closer than 800 m (to change lines on foot),
 *    - from each place to its nearest hubs (max 3, within 1.5 km),
 *    - directly between places closer than 1.2 km.
 * 3. Steep climbs: walking UP a hill listed in the data file takes 1.6× longer.
 * 4. Places with "special access" (islands, İstiklal) get only the connections listed in the data file.
 */
class TransportGraphBuilder
{
    public const HUB_TRANSFER_MAX_METRES = 800;

    public const PLACE_TO_HUB_MAX_METRES = 1500;

    public const PLACE_TO_HUB_MAX_COUNT = 3;

    public const PLACE_TO_PLACE_MAX_METRES = 1200;

    private array $data;

    public function __construct()
    {
        $this->data = require database_path('seeders/data/transport.php');
    }

    /** Rebuild everything (hubs are kept/updated by slug; all links are recreated). */
    public function rebuildAll(): void
    {
        DB::transaction(function () {
            PlaceLink::query()->delete();
            PlaceHub::query()->delete();
            Link::query()->delete();

            $hubs = $this->seedHubs();
            $this->seedLines($hubs);
            $this->seedHubTransfers($hubs);

            foreach (Place::all() as $place) {
                $this->placeAccess($place, $hubs);
            }
            $this->placeWalks(Place::whereNotIn('slug', $this->specialSlugs())->get()->values());
        });
    }

    /**
     * Recompute only ONE place's walking links (after its coordinates changed or it was created).
     * Returns how many links it has now (place→hub, place↔place).
     */
    public function rebuildPlace(Place $place): array
    {
        return DB::transaction(function () use ($place) {
            PlaceHub::where('place_id', $place->id)->delete();
            PlaceLink::where('from_place_id', $place->id)->orWhere('to_place_id', $place->id)->delete();

            $this->placeAccess($place, Hub::all()->keyBy('slug')->all());

            $walks = 0;
            if (! in_array($place->slug, $this->specialSlugs(), true)) {
                $others = Place::whereNotIn('slug', $this->specialSlugs())->whereKeyNot($place->id)->get();
                foreach ($others as $other) {
                    $walks += $this->placeWalk($place, $other) ? 1 : 0;
                }
            }

            return ['hubs' => PlaceHub::where('place_id', $place->id)->count(), 'walks' => $walks];
        });
    }

    private function specialSlugs(): array
    {
        return array_keys($this->data['special_access'] ?? []);
    }

    /**
     * Walking minutes in both directions between two nodes ("hub:slug" / "place:slug").
     * Returns [minutes A → B, minutes B → A or null when the same].
     */
    private function walkTimes(string $a, string $b, int $flatMinutes): array
    {
        $factor = $this->data['steep']['factor'] ?? 1.0;
        foreach ($this->data['steep']['climbs'] ?? [] as $climb) {
            if (in_array($a, $climb['low'], true) && in_array($b, $climb['high'], true)) {
                return [(int) ceil($flatMinutes * $factor), $flatMinutes]; // A → B goes up
            }
            if (in_array($a, $climb['high'], true) && in_array($b, $climb['low'], true)) {
                return [$flatMinutes, (int) ceil($flatMinutes * $factor)]; // B → A goes up
            }
        }

        return [$flatMinutes, null];
    }

    /** @return array<string, Hub> hubs by slug */
    private function seedHubs(): array
    {
        $hubs = [];
        foreach ($this->data['hubs'] as $row) {
            $hubs[$row['slug']] = Hub::updateOrCreate(['slug' => $row['slug']], [
                'type' => $row['type'],
                'iata' => $row['iata'] ?? null,
                'district' => $row['district'],
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'name_ar' => $row['name']['ar'],
                'name_tr' => $row['name']['tr'],
                'name_en' => $row['name']['en'],
            ]);
        }

        Hub::whereNotIn('slug', array_keys($hubs))->delete(); // hubs removed from the data file

        return $hubs;
    }

    /** 'stops' => ['a', 4, 'b', 2, 'c'] → links a–b (4 min) and b–c (2 min). */
    private function seedLines(array $hubs): void
    {
        foreach ($this->data['lines'] as $line) {
            $stops = $line['stops'];
            for ($i = 0; $i + 2 < count($stops); $i += 2) {
                Link::create([
                    'from_hub_id' => $hubs[$stops[$i]]->id,
                    'to_hub_id' => $hubs[$stops[$i + 2]]->id,
                    'mode' => $line['mode'],
                    'line_label' => $line['label'],
                    'minutes' => $stops[$i + 1],
                    'fare_units' => $line['fare'],
                    'bidirectional' => true,
                    'needs_check' => $line['needs_check'] ?? false,
                ]);
            }
        }
    }

    /** Short walks between nearby hubs, so you can change lines on foot (e.g. Tünel ↔ Şişhane). */
    private function seedHubTransfers(array $hubs): void
    {
        $list = array_values($hubs);
        foreach ($list as $i => $a) {
            foreach (array_slice($list, $i + 1) as $b) {
                $metres = Geo::distanceMetres($a->lat, $a->lng, $b->lat, $b->lng);
                if ($metres <= self::HUB_TRANSFER_MAX_METRES && $a->district !== 'adalar' && $b->district !== 'adalar') {
                    [$there, $back] = $this->walkTimes("hub:{$a->slug}", "hub:{$b->slug}",
                        Geo::walkingMinutes($a->lat, $a->lng, $b->lat, $b->lng));
                    Link::create([
                        'from_hub_id' => $a->id, 'to_hub_id' => $b->id, 'mode' => 'walk', 'line_label' => null,
                        'minutes' => $there, 'reverse_minutes' => $back, 'fare_units' => 0, 'bidirectional' => true,
                    ]);
                }
            }
        }
    }

    /** One place → its nearest hubs (walking), or its special access (islands, İstiklal). */
    private function placeAccess(Place $place, array $hubs): void
    {
        $special = $this->data['special_access'][$place->slug] ?? null;
        if ($special !== null) {
            foreach ($special as $access) {
                if (! isset($hubs[$access['hub']])) {
                    continue;
                }
                PlaceHub::create([
                    'place_id' => $place->id,
                    'hub_id' => $hubs[$access['hub']]->id,
                    'mode' => $access['mode'],
                    'minutes' => $access['minutes'],
                    'fare_units' => $access['fare'],
                    'needs_check' => $access['needs_check'] ?? false,
                ]);
            }

            return;
        }

        collect($hubs)
            ->reject(fn (Hub $hub) => $hub->district === 'adalar') // no walking onto an island
            ->map(fn (Hub $hub) => ['hub' => $hub, 'metres' => Geo::distanceMetres($place->lat, $place->lng, $hub->lat, $hub->lng)])
            ->filter(fn ($row) => $row['metres'] <= self::PLACE_TO_HUB_MAX_METRES)
            ->sortBy('metres')
            ->take(self::PLACE_TO_HUB_MAX_COUNT)
            ->each(function ($row) use ($place) {
                [$toHub, $toPlace] = $this->walkTimes("place:{$place->slug}", "hub:{$row['hub']->slug}",
                    Geo::walkingMinutes($place->lat, $place->lng, $row['hub']->lat, $row['hub']->lng));
                PlaceHub::create([
                    'place_id' => $place->id, 'hub_id' => $row['hub']->id, 'mode' => 'walk',
                    'minutes' => $toHub, 'reverse_minutes' => $toPlace, 'fare_units' => 0,
                ]);
            });
    }

    /** Direct walks between every pair of (non-special) places closer than 1.2 km. */
    private function placeWalks($places): void
    {
        foreach ($places as $i => $a) {
            foreach ($places->slice($i + 1) as $b) {
                $this->placeWalk($a, $b);
            }
        }
    }

    private function placeWalk(Place $a, Place $b): bool
    {
        if (Geo::distanceMetres($a->lat, $a->lng, $b->lat, $b->lng) > self::PLACE_TO_PLACE_MAX_METRES) {
            return false;
        }
        [$there, $back] = $this->walkTimes("place:{$a->slug}", "place:{$b->slug}",
            Geo::walkingMinutes($a->lat, $a->lng, $b->lat, $b->lng));
        PlaceLink::create(['from_place_id' => $a->id, 'to_place_id' => $b->id, 'minutes' => $there, 'reverse_minutes' => $back]);

        return true;
    }
}
