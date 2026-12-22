<?php

namespace App\Enums;

/** What the traveller cares about most when we search for a route. */
enum RoutePreference: string
{
    case Fastest = 'fastest';
    case Cheapest = 'cheapest';
    case LeastWalking = 'least_walking';
    case FewestTransfers = 'fewest_transfers'; // for travellers with luggage: as few changes as possible, then fastest

    public function label(): string
    {
        return __("transport.preferences.{$this->value}");
    }
}
