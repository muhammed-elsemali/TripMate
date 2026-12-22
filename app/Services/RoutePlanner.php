<?php

namespace App\Services;

use App\Enums\RoutePreference;
use App\Enums\TransportMode;
use App\Models\Place;
use App\Services\Routing\Graph;
use App\Services\Routing\Leg;
use App\Services\Routing\Route;
use SplPriorityQueue;

/**
 * RoutePlanner — finds the best way to go from one place to another.
 *
 * HOW IT WORKS (in simple words)
 * ------------------------------
 * Imagine a map with dots and lines:
 *   - the dots are our places and the stations/piers ("hubs"),
 *   - the lines are ways to move: walk, tram, metro, ferry... each with a number of minutes.
 * This map is called a GRAPH (see App\Services\Routing\Graph).
 *
 * To find the best route we use DIJKSTRA'S ALGORITHM:
 *   1. Start at the departure place with cost 0.
 *   2. Always continue from the cheapest point we have not finished yet.
 *   3. From there, look at every line leaving it, and compute the cost of reaching the next dot.
 *      If that is cheaper than what we knew before, remember it (and where we came from).
 *   4. When we take the destination out of the list, we have the best route. Walk back
 *      through "where we came from" to rebuild it.
 *
 * WHAT DOES "COST" MEAN? It depends on the traveller's preference:
 *   - fastest        → minutes
 *   - cheapest       → fare units first (×1000 so they always win), then minutes
 *   - least_walking  → minutes + 5 × walking minutes (walking is "expensive")
 * In every case, changing from one line to another adds a 3-minute penalty
 * (walking to the platform, waiting), and we pay a fare only when we BOARD a line,
 * not for every stop on it.
 *
 * Because "being on line T1 at Sultanahmet" is different from "walking at Sultanahmet"
 * (the first can continue on T1 for free, the second must board again), a search STATE is
 * (node, current line, have we ridden yet?) — not only the node.
 *
 * All results are approximate (simplified network, approximate minutes).
 */
class RoutePlanner
{
    /** Walking minutes count this many times more in "least walking" mode. */
    public const WALK_WEIGHT = 5;

    /** Fare units count this much in "cheapest" mode, so 1 fare unit always beats any time difference. */
    public const FARE_WEIGHT = 1000;

    /** In "fewest_transfers" mode one change counts this much, so 1 change less always wins. */
    public const TRANSFER_WEIGHT = 1000;

    private ?Graph $graph;

    public function __construct(?Graph $graph = null)
    {
        $this->graph = $graph; // null = load from the database the first time we need it
    }

    public function graph(): Graph
    {
        return $this->graph ??= Graph::fromDatabase();
    }

    /** Find a route between two places. Returns null when there is no way to get there. */
    public function plan(Place $from, Place $to, RoutePreference $preference = RoutePreference::Fastest): ?Route
    {
        return $this->planBetween(Graph::placeKey($from), Graph::placeKey($to), $preference);
    }

    /** Same as plan(), but with graph node keys ("place:3", "hub:7"). */
    public function planBetween(string $fromKey, string $toKey, RoutePreference $preference = RoutePreference::Fastest): ?Route
    {
        $graph = $this->graph();
        $penalty = (int) config('tripmate.transfer_penalty_minutes', 3);

        if (! $graph->hasNode($fromKey) || ! $graph->hasNode($toKey)) {
            return null;
        }

        // Same start and end: an empty route.
        if ($fromKey === $toKey) {
            return new Route($preference, [], 0, 0, 0.0, 0);
        }

        // ---------------------------------------------------------------
        // Step 1: the starting state.
        // A state key looks like "place:3||0" = node | current line ('' = on foot) | ridden yet (0/1).
        // ---------------------------------------------------------------
        $startKey = $this->stateKey($fromKey, '', false);

        // For every state we remember the best values found so far.
        $best = [$startKey => ['cost' => 0.0, 'minutes' => 0, 'walk' => 0, 'fare' => 0.0, 'transfers' => 0]];
        $cameFrom = [];   // state key → [previous state key, edge used]
        $done = [];       // states already finished (their best cost is final)

        // A priority queue always gives back the state with the LOWEST cost.
        // (SplPriorityQueue returns the HIGHEST priority, so we store minus the cost.)
        $queue = new SplPriorityQueue;
        $order = 0; // tie-breaker so equal costs come out in insertion order
        $queue->insert([$fromKey, '', false], [0.0, $order--]);

        $goal = null;

        // ---------------------------------------------------------------
        // Step 2: the main loop — always take the cheapest unfinished state.
        // ---------------------------------------------------------------
        while (! $queue->isEmpty()) {
            [$node, $line, $ridden] = $queue->extract();
            $key = $this->stateKey($node, $line, $ridden);

            if (isset($done[$key])) {
                continue; // we already found a cheaper way to this state
            }
            $done[$key] = true;

            // Reached the destination? Because we always take the cheapest state first,
            // the first time we arrive is the best route.
            if ($node === $toKey) {
                $goal = $key;
                break;
            }

            $here = $best[$key];

            // Some places are only start/end points (e.g. İstiklal Avenue): do not pass through them.
            if ($node !== $fromKey && ! $graph->isTransit($node)) {
                continue;
            }

            // -----------------------------------------------------------
            // Step 3: look at every edge leaving this node.
            // -----------------------------------------------------------
            foreach ($graph->edgesFrom($node) as $edge) {
                $isWalk = $edge['mode'] === TransportMode::Walk;
                $nextLine = $isWalk ? '' : (string) $edge['line'];

                // Do we BOARD a vehicle here? (a ride on a different line than the one we are on)
                $boarding = ! $isWalk && $nextLine !== $line;
                // A boarding after an earlier ride is a TRANSFER (the first boarding is not).
                $isTransfer = $boarding && $ridden;

                $minutes = $here['minutes'] + $edge['minutes'] + ($isTransfer ? $penalty : 0);
                $walk = $here['walk'] + ($isWalk ? $edge['minutes'] : 0);
                $fare = $here['fare'] + ($boarding ? $edge['fare'] : 0.0);
                $transfers = $here['transfers'] + ($isTransfer ? 1 : 0);

                $cost = self::cost($preference, $minutes, $walk, $fare, $transfers);

                $nextRidden = $ridden || ! $isWalk;
                $nextKey = $this->stateKey($edge['to'], $nextLine, $nextRidden);

                // Better than anything we knew for that state? Remember it and queue it.
                if (! isset($best[$nextKey]) || $cost < $best[$nextKey]['cost']) {
                    $best[$nextKey] = compact('cost', 'minutes', 'walk', 'fare', 'transfers');
                    $cameFrom[$nextKey] = [$key, $edge + ['from' => $node, 'boarding' => $boarding]];
                    $queue->insert([$edge['to'], $nextLine, $nextRidden], [-$cost, $order--]);
                }
            }
        }

        if ($goal === null) {
            return null; // the destination cannot be reached
        }

        // ---------------------------------------------------------------
        // Step 4: walk back from the destination to rebuild the list of edges.
        // ---------------------------------------------------------------
        $path = [];
        for ($key = $goal; isset($cameFrom[$key]); $key = $cameFrom[$key][0]) {
            $path[] = $cameFrom[$key][1];
        }
        $path = array_reverse($path);

        $totals = $best[$goal];

        return new Route(
            preference: $preference,
            legs: $this->mergeIntoLegs($path),
            totalMinutes: $totals['minutes'],
            walkingMinutes: $totals['walk'],
            fareUnits: round($totals['fare'], 2),
            transfers: $totals['transfers'],
        );
    }

    /** The cost of a finished route for its preference (used by TripBuilder to compare orders). */
    public static function costOf(Route $route): float
    {
        return self::cost($route->preference, $route->totalMinutes, $route->walkingMinutes, $route->fareUnits, $route->transfers);
    }

    /** The number Dijkstra tries to make as small as possible. */
    private static function cost(RoutePreference $preference, int $minutes, int $walk, float $fare, int $transfers = 0): float
    {
        return match ($preference) {
            RoutePreference::Fastest => $minutes,
            RoutePreference::Cheapest => $fare * self::FARE_WEIGHT + $minutes,
            RoutePreference::LeastWalking => $minutes + self::WALK_WEIGHT * $walk,
            // One change counts more than any time difference: with heavy bags, fewer changes always win.
            // Between routes with the same number of changes: less walking (like least_walking), then faster.
            RoutePreference::FewestTransfers => $transfers * self::TRANSFER_WEIGHT + $minutes + self::WALK_WEIGHT * $walk,
        };
    }

    private function stateKey(string $node, string $line, bool $ridden): string
    {
        return $node.'|'.$line.'|'.($ridden ? 1 : 0);
    }

    /**
     * Turn the list of edges into legs people can read:
     * consecutive edges on the same line (or consecutive walks) become one leg.
     *
     * @return list<Leg>
     */
    private function mergeIntoLegs(array $path): array
    {
        $graph = $this->graph();
        $legs = [];
        $current = null;

        foreach ($path as $edge) {
            $sameAsCurrent = $current
                && $current['mode'] === $edge['mode']
                && ($edge['mode'] === TransportMode::Walk || ! $edge['boarding']);

            if ($sameAsCurrent) {
                $current['to'] = $edge['to'];
                $current['minutes'] += $edge['minutes'];
                $current['stops']++;
                $current['check'] = $current['check'] || ($edge['check'] ?? false);

                continue;
            }

            if ($current) {
                $legs[] = $this->makeLeg($graph, $current);
            }
            $current = [
                'mode' => $edge['mode'], 'line' => $edge['line'],
                'from' => $edge['from'], 'to' => $edge['to'],
                'minutes' => $edge['minutes'], 'fare' => $edge['boarding'] ? $edge['fare'] : 0.0,
                'stops' => 1, 'check' => $edge['check'] ?? false,
            ];
        }

        if ($current) {
            $legs[] = $this->makeLeg($graph, $current);
        }

        return $legs;
    }

    private function makeLeg(Graph $graph, array $leg): Leg
    {
        return new Leg(
            mode: $leg['mode'],
            line: $leg['line'],
            fromKey: $leg['from'],
            fromNames: $graph->names($leg['from']),
            toKey: $leg['to'],
            toNames: $graph->names($leg['to']),
            minutes: $leg['minutes'],
            fareUnits: (float) $leg['fare'],
            stops: $leg['stops'],
            needsCheck: $leg['check'],
            toCode: strtok($leg['to'], ':').':'.$graph->slug($leg['to']),
        );
    }
}
