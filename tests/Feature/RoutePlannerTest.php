<?php

namespace Tests\Feature;

use App\Enums\RoutePreference;
use App\Enums\TransportMode;
use App\Models\Place;
use App\Services\RoutePlanner;
use App\Services\Routing\Route;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RoutePlanner on the REAL seeded network (24 places, all hubs and links).
 */
class RoutePlannerTest extends TestCase
{
    use RefreshDatabase;

    private RoutePlanner $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // DatabaseSeeder: the 24 places + the transport graph
        $this->planner = new RoutePlanner; // loads the graph from the test database
        app()->setLocale('en');
    }

    private function place(string $slug): Place
    {
        return Place::where('slug', $slug)->firstOrFail();
    }

    /** @return array{fastest: Route, cheapest: Route, least_walking: Route} */
    private function allPreferences(Place $from, Place $to): array
    {
        $routes = [];
        foreach (RoutePreference::cases() as $preference) {
            $routes[$preference->value] = $this->planner->plan($from, $to, $preference);
        }

        return $routes;
    }

    public function test_every_place_pair_is_connected_and_the_preferences_keep_their_promises(): void
    {
        $places = Place::all();
        $pairs = 0;

        foreach ($places as $from) {
            foreach ($places as $to) {
                if ($from->is($to)) {
                    continue;
                }
                $pairs++;
                $r = $this->allPreferences($from, $to);
                $label = "{$from->slug} → {$to->slug}";

                foreach ($r as $preference => $route) {
                    $this->assertNotNull($route, "No {$preference} route: {$label}");
                }

                // fastest is never slower than the others
                $this->assertLessThanOrEqual($r['cheapest']->totalMinutes, $r['fastest']->totalMinutes, $label);
                $this->assertLessThanOrEqual($r['least_walking']->totalMinutes, $r['fastest']->totalMinutes, $label);

                // least_walking never walks more than fastest
                $this->assertLessThanOrEqual($r['fastest']->walkingMinutes, $r['least_walking']->walkingMinutes, $label);

                // cheapest never costs more than the others
                $this->assertLessThanOrEqual($r['fastest']->fareUnits, $r['cheapest']->fareUnits, $label);
                $this->assertLessThanOrEqual($r['least_walking']->fareUnits, $r['cheapest']->fareUnits, $label);
            }
        }

        $this->assertSame(24 * 23, $pairs);
    }

    public function test_hagia_sophia_to_galata_tower_uses_the_t1_tram(): void
    {
        $route = $this->planner->plan($this->place('ayasofya'), $this->place('galata-kulesi'));

        $lines = array_map(fn ($leg) => $leg->line, $route->rides());
        $this->assertContains('T1', $lines);
        $this->assertSame('Hagia Sophia', $route->firstLeg()->from());
        $this->assertSame('Galata Tower', $route->lastLeg()->to());
    }

    public function test_maidens_tower_is_reached_by_boat_and_buyukada_by_ferry(): void
    {
        $toTower = $this->planner->plan($this->place('galata-kulesi'), $this->place('kiz-kulesi'));
        $this->assertSame(TransportMode::Boat, $toTower->lastLeg()->mode);

        $toIsland = $this->planner->plan($this->place('ayasofya'), $this->place('buyukada'));
        $this->assertContains(TransportMode::Ferry, array_map(fn ($leg) => $leg->mode, $toIsland->legs));
    }

    public function test_nearby_places_are_a_short_walk(): void
    {
        $route = $this->planner->plan($this->place('ayasofya'), $this->place('sultanahmet-camii'));

        $this->assertSame([], $route->rides());
        $this->assertLessThan(10, $route->totalMinutes);
        $this->assertSame(0.0, $route->fareUnits);
    }

    public function test_transport_check_command_finds_no_problems(): void
    {
        $this->artisan('transport:check')
            ->expectsOutputToContain('No problems found')
            ->assertSuccessful();
    }

    public function test_routes_sample_command_writes_the_validation_table(): void
    {
        $output = 'storage/framework/testing/route-validation.md';

        $this->artisan('routes:sample', ['--output' => $output])->assertSuccessful();

        $markdown = file_get_contents(base_path($output));
        $this->assertStringContainsString('Matches the official planner? (yes / no / notes)', $markdown);
        $this->assertSame(10, substr_count($markdown, "\n| ") - 1); // 10 rows + the header row
        @unlink(base_path($output));
    }
}
