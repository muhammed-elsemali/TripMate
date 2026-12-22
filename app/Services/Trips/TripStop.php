<?php

namespace App\Services\Trips;

use App\Models\Place;
use App\Services\Routing\Route;
use Carbon\CarbonImmutable;

/**
 * One stop of a plan: how to get there ($route, from the previous stop or the start),
 * when you arrive and when you leave. Times are approximate.
 */
final readonly class TripStop
{
    public function __construct(
        public Place $place,
        public Route $route,
        public CarbonImmutable $arriveAt,
        public CarbonImmutable $leaveAt,
    ) {}
}
