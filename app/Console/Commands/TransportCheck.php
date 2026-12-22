<?php

namespace App\Console\Commands;

use App\Enums\RoutePreference;
use App\Models\Hub;
use App\Models\Link;
use App\Models\Place;
use App\Models\PlaceHub;
use App\Services\RoutePlanner;
use Illuminate\Console\Command;

/**
 * Health check of the transport graph.
 *   php artisan transport:check
 * Exit code 0 = no problems, 1 = problems found (they are printed).
 */
class TransportCheck extends Command
{
    protected $signature = 'transport:check';

    protected $description = 'Check the transport graph: links, hubs, every place ↔ every place, and every airport ↔ every place';

    public function handle(RoutePlanner $planner): int
    {
        $problems = [];

        // 1. No link with zero (or negative) minutes.
        foreach (Link::with('fromHub', 'toHub')->where('minutes', '<=', 0)->get() as $link) {
            $problems[] = "Link with {$link->minutes} minutes: {$link->fromHub->slug} → {$link->toHub->slug}";
        }
        foreach (PlaceHub::with('place', 'hub')->where('minutes', '<=', 0)->get() as $access) {
            $problems[] = "Place access with {$access->minutes} minutes: {$access->place->slug} → {$access->hub->slug}";
        }

        // 2. No hub without links.
        foreach (Hub::withCount(['outgoingLinks', 'incomingLinks'])->get() as $hub) {
            if ($hub->outgoing_links_count + $hub->incoming_links_count === 0) {
                $problems[] = "Hub without links: {$hub->slug}";
            }
        }

        // 3. Every place has a way in, and every place can reach every other place.
        $places = Place::orderBy('slug')->get();
        foreach ($places as $place) {
            if (! PlaceHub::where('place_id', $place->id)->exists()) {
                $problems[] = "Place not connected to any hub: {$place->slug}";
            }
        }

        $pairs = 0;
        $this->output->write('Checking all place pairs');
        foreach ($places as $from) {
            foreach ($places as $to) {
                if ($from->is($to)) {
                    continue;
                }
                $pairs++;
                if ($planner->plan($from, $to, RoutePreference::Fastest) === null) {
                    $problems[] = "No route: {$from->slug} → {$to->slug}";
                }
            }
            $this->output->write('.');
        }
        $this->newLine();

        // 4. Airports: every airport → every place, and every place → every airport.
        $airportPairs = 0;
        foreach (Hub::airports()->orderBy('slug')->get() as $airport) {
            $key = \App\Services\Routing\Graph::hubKey($airport);
            foreach ($places as $place) {
                $placeKey = \App\Services\Routing\Graph::placeKey($place);
                $airportPairs += 2;
                if ($planner->planBetween($key, $placeKey, RoutePreference::Fastest) === null) {
                    $problems[] = "No route: {$airport->slug} → {$place->slug}";
                }
                if ($planner->planBetween($placeKey, $key, RoutePreference::Fastest) === null) {
                    $problems[] = "No route: {$place->slug} → {$airport->slug}";
                }
            }
        }

        $this->line(sprintf('Hubs: %d · Links: %d · Place accesses: %d · Place pairs checked: %d · Airport ↔ place routes checked: %d',
            Hub::count(), Link::count(), PlaceHub::count(), $pairs, $airportPairs));

        if ($problems === []) {
            $this->info('✓ No problems found.');

            return self::SUCCESS;
        }

        $this->error(count($problems).' problem(s):');
        foreach ($problems as $problem) {
            $this->line("  - {$problem}");
        }

        return self::FAILURE;
    }
}
