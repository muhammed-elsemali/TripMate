<?php

namespace App\Console\Commands;

use App\Enums\RoutePreference;
use App\Models\Hub;
use App\Models\Link;
use App\Models\Phrase;
use App\Models\Place;
use App\Services\RoutePlanner;
use App\Services\TripBuilder;
use App\Services\Trips\StartPoint;
use App\Services\Trips\TripOptions;
use Illuminate\Console\Command;

/**
 * Measures how fast TripMate plans, on THIS computer, with the data in the database.
 *   php artisan tripmate:benchmark
 *   php artisan tripmate:benchmark --runs=50 --from=hub:taksim
 * The numbers go into docs/evaluation.md (copy them by hand, with the date and the computer).
 */
class Benchmark extends Command
{
    protected $signature = 'tripmate:benchmark
        {--runs=20 : how many times each mood is planned}
        {--from=place:ayasofya : start point of the mood plans}
        {--time=half : half or full day}';

    protected $description = 'Measure plan build time per mood and route time for every pair of places';

    public function handle(): int
    {
        $runs = max(1, (int) $this->option('runs'));
        $start = StartPoint::resolve((string) $this->option('from'));
        if (! $start) {
            $this->error('Unknown start point.');

            return self::FAILURE;
        }

        $this->info('Data in the database');
        $this->table(['What', 'Count'], [
            ['Places', Place::count()],
            ['Hubs (stations / piers)', Hub::count()],
            ['Links (transport + walking edges)', Link::count()],
            ['Phrases', Phrase::count()],
        ]);

        // 1) A full plan, as one web request does it: a NEW planner each time
        //    (so the transport graph is loaded from the database every time).
        $this->newLine();
        $this->info("Plan build time per mood ({$runs} runs each, from {$start->code()}, {$this->option('time')} day, fastest)");
        $rows = [];
        foreach (array_keys(config('moods')) as $mood) {
            $times = [];
            $stops = 0;
            for ($i = 0; $i < $runs; $i++) {
                $builder = new TripBuilder(new RoutePlanner);
                $t = hrtime(true);
                $plan = $builder->build(new TripOptions($start, $mood, RoutePreference::Fastest, (string) $this->option('time')));
                $times[] = (hrtime(true) - $t) / 1e6;
                $stops = $plan ? count($plan->stops) : 0;
            }
            sort($times);
            $rows[] = [$mood, $this->ms(array_sum($times) / count($times)), $this->ms($times[0]), $this->ms(end($times)), $stops];
        }
        $this->table(['Mood', 'Average ms', 'Fastest ms', 'Slowest ms', 'Stops in plan'], $rows);

        // 2) Every ordered pair of places, for each preference (one planner, graph loaded once).
        $places = Place::orderBy('id')->get();
        $pairs = $places->count() * ($places->count() - 1);
        $this->newLine();
        $this->info("Route between every pair of places: {$places->count()} × ".($places->count() - 1)." = {$pairs} pairs");
        $planner = new RoutePlanner;
        $t = hrtime(true);
        $planner->graph();
        $graphMs = (hrtime(true) - $t) / 1e6;

        $rows = [];
        foreach (RoutePreference::cases() as $preference) {
            $found = 0;
            $t = hrtime(true);
            foreach ($places as $from) {
                foreach ($places as $to) {
                    if ($from->id !== $to->id && $planner->plan($from, $to, $preference)) {
                        $found++;
                    }
                }
            }
            $total = (hrtime(true) - $t) / 1e6;
            $rows[] = [$preference->value, $this->ms($total), number_format($total / $pairs, 3), "{$found} / {$pairs}"];
        }
        $this->table(['Preference', 'Total ms', 'Per pair ms', 'Routes found'], $rows);
        $this->line('Loading the transport graph from the database once: '.$this->ms($graphMs).' ms');

        $this->newLine();
        $this->line('Computer: PHP '.PHP_VERSION.' on '.php_uname('s').' '.php_uname('m').', database: '.config('database.default'));

        return self::SUCCESS;
    }

    private function ms(float $value): string
    {
        return number_format($value, 1);
    }
}
