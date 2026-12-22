<?php

namespace App\Services\Routing;

use App\Enums\TransportMode;
use App\Models\Hub;
use App\Models\Link;
use App\Models\Place;
use App\Models\PlaceHub;
use App\Models\PlaceLink;

/**
 * The transport network as a "graph": nodes (places and hubs) and edges (ways to move between them).
 *
 * Node keys are strings: "place:12" or "hub:5".
 * Every edge goes ONE way. A two-way link is simply stored as two edges.
 *
 * The graph lives in memory, so RoutePlanner can search it very fast.
 * Build it from the database with Graph::fromDatabase(), or by hand in tests.
 */
class Graph
{
    /** @var array<string, array{names: array<string, string>, slug: string, transit: bool}> */
    private array $nodes = [];

    /** @var array<string, list<array{to: string, mode: TransportMode, line: ?string, minutes: int, fare: float}>> */
    private array $edges = [];

    /**
     * $transit = false: a route may START or END here, but never pass THROUGH it.
     * Used for places with special access (İstiklal Avenue, islands): otherwise "Taksim → İstiklal
     * (2 min) → Tünel (2 min)" would look like a 4-minute shortcut along a 1.4 km street.
     */
    public function addNode(string $key, array $names, ?string $slug = null, bool $transit = true): self
    {
        $this->nodes[$key] = ['names' => $names, 'slug' => $slug ?? $key, 'transit' => $transit];
        $this->edges[$key] ??= [];

        return $this;
    }

    /**
     * $reverseMinutes: time for the way back when it differs (e.g. walking up a hill). Null = same.
     * $needsCheck: a less certain connection (show "Check the timetable before you go").
     */
    public function addEdge(string $from, string $to, TransportMode $mode, ?string $line, int $minutes, float $fare = 0, bool $bothWays = true, ?int $reverseMinutes = null, bool $needsCheck = false): self
    {
        $this->edges[$from][] = ['to' => $to, 'mode' => $mode, 'line' => $line, 'minutes' => $minutes, 'fare' => $fare, 'check' => $needsCheck];

        if ($bothWays) {
            $this->edges[$to][] = ['to' => $from, 'mode' => $mode, 'line' => $line, 'minutes' => $reverseMinutes ?? $minutes, 'fare' => $fare, 'check' => $needsCheck];
        }

        return $this;
    }

    public function isTransit(string $key): bool
    {
        return $this->nodes[$key]['transit'] ?? true;
    }

    public function hasNode(string $key): bool
    {
        return isset($this->nodes[$key]);
    }

    /** @return list<array{to: string, mode: TransportMode, line: ?string, minutes: int, fare: float}> */
    public function edgesFrom(string $key): array
    {
        return $this->edges[$key] ?? [];
    }

    /** @return array<string, string> ['ar' => ..., 'tr' => ..., 'en' => ...] */
    public function names(string $key): array
    {
        return $this->nodes[$key]['names'] ?? [];
    }

    public function slug(string $key): string
    {
        return $this->nodes[$key]['slug'] ?? $key;
    }

    public static function placeKey(Place|int $place): string
    {
        return 'place:'.($place instanceof Place ? $place->id : $place);
    }

    public static function hubKey(Hub|int $hub): string
    {
        return 'hub:'.($hub instanceof Hub ? $hub->id : $hub);
    }

    /** Load the whole graph from the database (hubs, links, place_hubs, place_links). */
    public static function fromDatabase(): self
    {
        $graph = new self;
        $names = fn ($model) => ['ar' => $model->name_ar, 'tr' => $model->name_tr, 'en' => $model->name_en];

        // Places without direct walks to other places have special access (see TransportSeeder):
        // they are only start or end points.
        $walkable = PlaceLink::query()->pluck('from_place_id')->merge(PlaceLink::query()->pluck('to_place_id'))->flip();
        foreach (Place::all() as $place) {
            $graph->addNode(self::placeKey($place), $names($place), $place->slug, $walkable->has($place->id));
        }
        foreach (Hub::all() as $hub) {
            // Airports are start or end points only: no route passes THROUGH an airport.
            $graph->addNode(self::hubKey($hub), $names($hub), $hub->slug, ! $hub->isAirport());
        }
        foreach (Link::all() as $link) {
            $graph->addEdge(self::hubKey($link->from_hub_id), self::hubKey($link->to_hub_id),
                $link->mode, $link->line_label, $link->minutes, $link->fare_units, $link->bidirectional,
                $link->reverse_minutes, (bool) $link->needs_check);
        }
        foreach (PlaceHub::all() as $access) {
            $graph->addEdge(self::placeKey($access->place_id), self::hubKey($access->hub_id),
                $access->mode, $access->mode === TransportMode::Boat ? 'Kız Kulesi' : null, $access->minutes, $access->fare_units,
                true, $access->reverse_minutes, (bool) $access->needs_check);
        }
        foreach (PlaceLink::all() as $walk) {
            $graph->addEdge(self::placeKey($walk->from_place_id), self::placeKey($walk->to_place_id),
                TransportMode::Walk, null, $walk->minutes, 0, true, $walk->reverse_minutes);
        }

        return $graph;
    }
}
