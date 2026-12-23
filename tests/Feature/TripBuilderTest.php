<?php

namespace Tests\Feature;

use App\Enums\RoutePreference;
use App\Models\Hub;
use App\Models\Place;
use App\Services\RoutePlanner;
use App\Services\Routing\Graph;
use App\Services\TripBuilder;
use App\Services\Trips\StartPoint;
use App\Services\Trips\TripOptions;
use App\Services\Trips\TripPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TripBuilder on the real seeded data (24 places + transport graph).
 */
class TripBuilderTest extends TestCase
{
    use RefreshDatabase;

    private TripBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->builder = app(TripBuilder::class);
        app()->setLocale('en');
    }

    private function plan(string $from, string $mood, string $time = 'half', array $exclude = [], RoutePreference $pref = RoutePreference::Fastest): ?TripPlan
    {
        return $this->builder->build(new TripOptions(StartPoint::resolve($from), $mood, $pref, $time, '09:30', $exclude));
    }

    /** Does a place match a mood's rules in config/moods.php? */
    private function matchesMood(Place $place, string $mood): bool
    {
        $rules = config("moods.{$mood}");

        return (! isset($rules['categories']) || in_array($place->category->value, $rules['categories'], true))
            && (! isset($rules['family_friendly']) || $place->family_friendly)
            && (! isset($rules['price_levels']) || in_array($place->price_level->value, $rules['price_levels'], true));
    }

    public function test_each_mood_only_returns_matching_places_with_2_to_5_unique_stops(): void
    {
        foreach (['place:ayasofya', 'hub:taksim', 'hub:kadikoy'] as $from) {
            foreach (array_keys(config('moods')) as $mood) {
                foreach (['half', 'full'] as $time) {
                    $plan = $this->plan($from, $mood, $time);
                    $label = "{$from} / {$mood} / {$time}";
                    $this->assertNotNull($plan, "No plan for {$label}");

                    $count = count($plan->stops);
                    $this->assertGreaterThanOrEqual(2, $count, $label);
                    $this->assertLessThanOrEqual(5, $count, $label);
                    $this->assertSame($plan->slugs(), array_values(array_unique($plan->slugs())), "Duplicate stop: {$label}");

                    foreach ($plan->stops as $stop) {
                        $this->assertTrue($this->matchesMood($stop->place, $mood), "{$stop->place->slug} does not match {$label}");
                    }

                    // fits the time budget
                    $this->assertLessThanOrEqual($plan->options->budgetMinutes(), $plan->totalMinutes(), $label);
                }
            }
        }
    }

    public function test_the_start_place_is_not_a_stop(): void
    {
        $plan = $this->plan('place:topkapi-sarayi', 'history', 'full');

        $this->assertNotContains('topkapi-sarayi', $plan->slugs());
    }

    public function test_excluded_places_are_respected(): void
    {
        $first = $this->plan('place:ayasofya', 'history', 'full');
        $excluded = $first->slugs()[0];

        $second = $this->plan('place:ayasofya', 'history', 'full', [$excluded]);

        $this->assertNotContains($excluded, $second->slugs());
        $this->assertContains('Places you asked to replace were left out.', $second->reasons());
    }

    public function test_places_more_than_70_minutes_away_are_skipped(): void
    {
        $planner = app(RoutePlanner::class);

        $plan = $this->plan('place:ayasofya', 'family', 'full');
        $start = Place::where('slug', 'ayasofya')->first();

        foreach ($plan->stops as $stop) {
            $direct = $planner->plan($start, $stop->place, RoutePreference::Fastest);
            $this->assertLessThanOrEqual(70, $direct->totalMinutes, $stop->place->slug);
        }
        $this->assertNotContains('buyukada', $plan->slugs()); // ~100 min away by ferry
    }

    public function test_the_chosen_order_is_not_worse_than_the_reverse_order(): void
    {
        $planner = app(RoutePlanner::class);

        foreach (RoutePreference::cases() as $pref) {
            $plan = $this->plan('hub:taksim', 'history', 'full', [], $pref);
            $startKey = $plan->options->start->graphKey;
            $places = array_map(fn ($s) => $s->place, $plan->stops);

            $cost = function (array $order) use ($planner, $startKey, $pref) {
                $total = 0.0;
                $from = $startKey;
                foreach ($order as $place) {
                    $total += RoutePlanner::costOf($planner->planBetween($from, Graph::placeKey($place), $pref));
                    $from = Graph::placeKey($place);
                }

                return $total;
            };

            $this->assertLessThanOrEqual($cost(array_reverse($places)), $cost($places), $pref->value);
        }
    }

    public function test_times_add_up(): void
    {
        $plan = $this->plan('place:ayasofya', 'history', 'half');
        $clock = $plan->startsAt;

        foreach ($plan->stops as $stop) {
            $this->assertEquals($clock->addMinutes($stop->route->totalMinutes), $stop->arriveAt);
            $this->assertEquals($stop->arriveAt->addMinutes($stop->place->visit_minutes), $stop->leaveAt);
            $clock = $stop->leaveAt;
        }
        $this->assertEquals($clock, $plan->endsAt);
        $this->assertSame('09:30', $plan->startsAt->format('H:i'));
    }

    public function test_no_plan_when_nothing_fits(): void
    {
        // From the island, the food places are all far away (ferry ~90 min).
        $this->assertNull($this->plan('place:buyukada', 'food', 'half'));
    }

    public function test_needs_check_is_set_when_a_less_certain_link_is_used(): void
    {
        // From Rahmi M. Koç Museum, the nearby family places are reached by the Haliç ferry.
        $this->assertTrue($this->plan('place:rahmi-m-koc-muzesi', 'family', 'half')->needsCheck());

        // Around Sultanahmet everything is tram and walking.
        $this->assertFalse($this->plan('place:ayasofya', 'history', 'half')->needsCheck());
    }

    public function test_walking_up_the_galata_hill_is_slower_than_walking_down(): void
    {
        $planner = app(RoutePlanner::class);
        $karakoy = 'hub:'.Hub::where('slug', 'karakoy')->value('id');
        $tower = Graph::placeKey(Place::where('slug', 'galata-kulesi')->first());

        $up = $planner->planBetween($karakoy, $tower, RoutePreference::LeastWalking);
        $down = $planner->planBetween($tower, $karakoy, RoutePreference::LeastWalking);

        $this->assertGreaterThan($down->walkingMinutes, $up->walkingMinutes);
    }
}
