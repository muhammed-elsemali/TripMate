<?php

namespace App\Services;

use App\Models\Place;
use App\Services\Routing\Graph;
use App\Services\Routing\Route;
use App\Services\Trips\TripOptions;
use App\Services\Trips\TripPlan;
use App\Services\Trips\TripStop;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * TripBuilder — builds a half-day or full-day plan for a mood.
 *
 * HOW IT WORKS (in simple words)
 * ------------------------------
 * 1. FILTER: keep only the places that match the mood (config/moods.php),
 *    minus the excluded ones and the place where you already are.
 * 2. DISTANCE: ask RoutePlanner how long it takes to reach each one from the start.
 *    Skip anything more than 70 minutes away.
 * 3. SHORTLIST: keep the 8 closest places.
 * 4. CHOOSE: try every group of 2 to 5 places. For each group try EVERY order
 *    (at most 5 × 4 × 3 × 2 × 1 = 120 orders) and keep the cheapest order for the preference.
 *    A group is possible only if travel + visit time fits the time budget.
 *    The winner is the group that fills your time with the MOST visiting minutes;
 *    if two groups visit equally long, the cheaper one (less travel, fare or walking) wins.
 * 5. TIMES: from the start time, add travel and visit minutes to get arrival / leaving times.
 *
 * To make step 4 fast, every route between two points is computed once and kept in
 * a small table ($matrix) — RoutePlanner is never asked the same question twice.
 *
 * Everything is approximate: no waiting times, no opening hours.
 */
class TripBuilder
{
    /** @var array<string, array<string, ?Route>> cached routes: $matrix[fromKey][toKey] */
    private array $matrix = [];

    /** How many matching places were skipped because they are too far (for the reasons). */
    private int $skippedFar = 0;

    public function __construct(private RoutePlanner $planner) {}

    public function build(TripOptions $options): ?TripPlan
    {
        $this->matrix = [];
        $this->skippedFar = 0;
        $settings = config('tripmate.trip');
        $startKey = $options->start->graphKey;

        // ---------------------------------------------------------------
        // Step 1: places that match the mood.
        // ---------------------------------------------------------------
        $candidates = $this->placesForMood($options->mood)
            ->whereNotIn('slug', $options->exclude)
            ->when($options->start->place, fn ($q, $place) => $q->whereKeyNot($place->getKey()))
            ->get();

        // ---------------------------------------------------------------
        // Steps 2 + 3: travel time from the start; skip far places; keep the closest ones.
        // ---------------------------------------------------------------
        $shortlist = $candidates
            ->map(fn (Place $place) => ['place' => $place, 'route' => $this->route($startKey, Graph::placeKey($place), $options)])
            ->filter(function ($row) use ($settings) {
                $ok = $row['route'] !== null && $row['route']->totalMinutes <= $settings['max_minutes_from_start'];
                if ($row['route'] !== null && ! $ok) {
                    $this->skippedFar++;
                }

                return $ok;
            })
            ->sortBy(fn ($row) => $row['route']->totalMinutes)
            ->take($settings['shortlist'])
            ->pluck('place')
            ->values();

        if ($shortlist->count() < $settings['min_stops']) {
            return null; // not enough matching places nearby
        }

        // ---------------------------------------------------------------
        // Step 4: the group that fills the time with the most visiting, in its best order.
        // ---------------------------------------------------------------
        $best = null;
        $maxSize = min($settings['max_stops'], $shortlist->count());

        for ($size = $settings['min_stops']; $size <= $maxSize; $size++) {
            foreach ($this->combinations($shortlist->all(), $size) as $group) {
                $candidate = $this->bestOrder($startKey, $group, $options);
                if ($candidate === null) {
                    continue; // does not fit the time budget in any order
                }
                if ($best === null
                    || $candidate['visit'] > $best['visit']
                    || ($candidate['visit'] === $best['visit'] && $candidate['cost'] < $best['cost'])) {
                    $best = $candidate;
                }
            }
        }

        if ($best === null) {
            return null; // nothing fits (e.g. half day with very long visits)
        }

        // ---------------------------------------------------------------
        // Step 5: arrival and leaving times and totals (reasons: TripPlan::reasons()).
        // ---------------------------------------------------------------
        return $this->makePlan($options, $startKey, $best['order']);
    }

    /** Places that match a mood from config/moods.php. */
    public function placesForMood(string $mood): Builder
    {
        $rules = config("moods.{$mood}", []);

        return Place::query()
            ->when($rules['categories'] ?? null, fn ($q, $categories) => $q->whereIn('category', $categories))
            ->when($rules['family_friendly'] ?? false, fn ($q) => $q->where('family_friendly', true))
            ->when($rules['price_levels'] ?? null, fn ($q, $levels) => $q->whereIn('price_level', $levels));
    }

    /** Route between two graph nodes, computed once and cached in $matrix. */
    private function route(string $fromKey, string $toKey, TripOptions $options): ?Route
    {
        if (! array_key_exists($toKey, $this->matrix[$fromKey] ?? [])) {
            $this->matrix[$fromKey][$toKey] = $this->planner->planBetween($fromKey, $toKey, $options->preference);
        }

        return $this->matrix[$fromKey][$toKey];
    }

    /**
     * Try every order of a group. Returns the cheapest order that fits the time budget:
     * ['order' => list<Place>, 'cost' => float, 'visit' => int], or null.
     *
     * @param  list<Place>  $group
     */
    private function bestOrder(string $startKey, array $group, TripOptions $options): ?array
    {
        $budget = $options->budgetMinutes();
        $visit = array_sum(array_map(fn (Place $p) => $p->visit_minutes, $group));
        if ($visit > $budget) {
            return null; // even without travelling it does not fit
        }

        $best = null;
        foreach ($this->permutations($group) as $order) {
            $cost = 0.0;
            $minutes = $visit;
            $from = $startKey;

            foreach ($order as $place) {
                $route = $this->route($from, Graph::placeKey($place), $options);
                if ($route === null) {
                    continue 2; // unreachable in this order
                }
                $cost += RoutePlanner::costOf($route);
                $minutes += $route->totalMinutes;
                $from = Graph::placeKey($place);
            }

            if ($minutes <= $budget && ($best === null || $cost < $best['cost'])) {
                $best = ['order' => $order, 'cost' => $cost, 'visit' => $visit];
            }
        }

        return $best;
    }

    /** @param list<Place> $order */
    private function makePlan(TripOptions $options, string $startKey, array $order): TripPlan
    {
        $startsAt = CarbonImmutable::createFromFormat('H:i', $options->startTime);
        $clock = $startsAt;
        $from = $startKey;
        $stops = [];
        $travel = $walking = $visit = $rides = 0;
        $fare = 0.0;

        foreach ($order as $place) {
            $route = $this->route($from, Graph::placeKey($place), $options);
            $arrive = $clock->addMinutes($route->totalMinutes);
            $leave = $arrive->addMinutes($place->visit_minutes);

            $stops[] = new TripStop($place, $route, $arrive, $leave);

            $travel += $route->totalMinutes;
            $walking += $route->walkingMinutes;
            $visit += $place->visit_minutes;
            $fare += $route->fareUnits;
            $rides += count($route->rides());
            $clock = $leave;
            $from = Graph::placeKey($place);
        }

        return new TripPlan($options, $stops, $startsAt, $clock, $travel, $walking, $visit, round($fare, 2), $rides,
            $this->skippedFar);
    }

    /**
     * All groups of $size items (order does not matter).
     *
     * @return \Generator<list<mixed>>
     */
    private function combinations(array $items, int $size, int $start = 0, array $current = []): \Generator
    {
        if (count($current) === $size) {
            yield $current;

            return;
        }
        for ($i = $start; $i < count($items); $i++) {
            yield from $this->combinations($items, $size, $i + 1, [...$current, $items[$i]]);
        }
    }

    /**
     * All orders of the items (5 items → 120 orders).
     *
     * @return \Generator<list<mixed>>
     */
    private function permutations(array $items): \Generator
    {
        if (count($items) <= 1) {
            yield $items;

            return;
        }
        foreach ($items as $i => $item) {
            $rest = $items;
            unset($rest[$i]);
            foreach ($this->permutations(array_values($rest)) as $tail) {
                yield [$item, ...$tail];
            }
        }
    }
}
