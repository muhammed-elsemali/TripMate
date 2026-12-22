<?php

namespace App\Services;

use App\Enums\RoutePreference;
use App\Models\Hub;
use App\Services\Routing\Graph;
use App\Services\Routing\Leg;
use App\Services\Routing\Route;
use App\Services\Trips\StartPoint;
use App\Support\LeaveBy;

/**
 * Airport trips: "I just landed" and "Going to the airport".
 *
 * - options(): the best routes for three preferences (fewest changes, fastest, cheapest).
 *   When two preferences give the SAME route, it is shown once with both labels.
 * - leaveBy(): when to leave = flight time − airport buffer − travel time − safety margin.
 *
 * All times are approximate and do not include waiting (see the notes in the views).
 */
class AirportTrips
{
    /** Extra safety margin in "leave by" (minutes). */
    public const MARGIN_MINUTES = LeaveBy::MARGIN_MINUTES;

    /** Default time at the airport before the flight (minutes). The traveller can change it. */
    public const DEFAULT_BUFFER_MINUTES = 180;

    public function __construct(private RoutePlanner $planner) {}

    /**
     * @param  bool  $toAirport  false = from the airport to $other ("I just landed"), true = to the airport
     * @param  bool  $luggage  heavy luggage: "fewest changes" comes first
     * @return list<array{route: Route, preferences: list<RoutePreference>, recommended: bool}>
     */
    public function options(Hub $airport, StartPoint $other, bool $toAirport, bool $luggage = false): array
    {
        $order = $luggage
            ? [RoutePreference::FewestTransfers, RoutePreference::Fastest, RoutePreference::Cheapest]
            : [RoutePreference::Fastest, RoutePreference::FewestTransfers, RoutePreference::Cheapest];

        [$from, $to] = $toAirport
            ? [$other->graphKey, Graph::hubKey($airport)]
            : [Graph::hubKey($airport), $other->graphKey];

        $options = [];
        foreach ($order as $preference) {
            $route = $this->planner->planBetween($from, $to, $preference);
            if ($route === null) {
                continue;
            }
            $signature = $this->signature($route);
            if (isset($options[$signature])) {
                $options[$signature]['preferences'][] = $preference; // same route: one card, two labels
            } else {
                $options[$signature] = ['route' => $route, 'preferences' => [$preference], 'recommended' => false];
            }
        }

        $options = array_values($options);
        if ($options !== []) {
            $options[0]['recommended'] = true; // the first one follows the luggage choice
        }

        return $options;
    }

    /**
     * Leave by = flight time − buffer − travel time − margin (see App\Support\LeaveBy).
     *
     * @return array{time: string, previous_day: bool, minutes_before_flight: int}
     */
    public static function leaveBy(string $flightTime, int $bufferMinutes, int $travelMinutes, int $margin = self::MARGIN_MINUTES): array
    {
        $result = LeaveBy::calculate($flightTime, $travelMinutes, $bufferMinutes, $margin);

        return [
            'time' => $result['time'],
            'previous_day' => $result['previous_day'],
            'minutes_before_flight' => $result['minutes_before'],
        ];
    }

    /** Two routes are "the same" when they use the same legs (mode, line, from, to). */
    private function signature(Route $route): string
    {
        return implode('|', array_map(fn (Leg $leg) => $leg->mode->value.'/'.$leg->line.'/'.$leg->fromKey.'/'.$leg->toKey, $route->legs));
    }
}
