<?php

namespace Tests\Unit;

use App\Enums\RoutePreference;
use App\Enums\TransportMode;
use App\Services\RoutePlanner;
use App\Services\Routing\Graph;
use Tests\TestCase;

/**
 * RoutePlanner on small, hand-made graphs (no database), so each rule can be tested alone.
 */
class RoutePlannerTest extends TestCase
{
    private function names(string $n): array
    {
        return ['ar' => $n, 'tr' => $n, 'en' => $n];
    }

    /**
     *  A ──walk 30── B
     *  A ──walk 2── S1 ══T1 5══ S2 ══T1 5══ S3 ──walk 2── B
     *                                       S3 ══M2 3══ S4 ──walk 1── C
     *  D (not connected to anything)
     */
    private function planner(): RoutePlanner
    {
        $g = new Graph;
        foreach (['A', 'B', 'C', 'D', 'S1', 'S2', 'S3', 'S4'] as $n) {
            $g->addNode($n, $this->names($n));
        }
        $walk = TransportMode::Walk;
        $g->addEdge('A', 'B', $walk, null, 30);
        $g->addEdge('A', 'S1', $walk, null, 2);
        $g->addEdge('S1', 'S2', TransportMode::Tram, 'T1', 5, 1);
        $g->addEdge('S2', 'S3', TransportMode::Tram, 'T1', 5, 1);
        $g->addEdge('S3', 'B', $walk, null, 2);
        $g->addEdge('S3', 'S4', TransportMode::Metro, 'M2', 3, 1);
        $g->addEdge('S4', 'C', $walk, null, 1);

        return new RoutePlanner($g);
    }

    public function test_fastest_takes_the_tram_and_merges_stops_into_one_leg(): void
    {
        $route = $this->planner()->planBetween('A', 'B', RoutePreference::Fastest);

        $this->assertSame(14, $route->totalMinutes);          // 2 + 5 + 5 + 2
        $this->assertCount(3, $route->legs);                   // walk, T1 (2 stops), walk
        $this->assertSame('T1', $route->legs[1]->line);
        $this->assertSame(2, $route->legs[1]->stops);
        $this->assertSame(1.0, $route->fareUnits);             // fare paid once for T1, not per stop
        $this->assertSame(0, $route->transfers);
        $this->assertTrue($route->approximate);
    }

    public function test_cheapest_prefers_free_walking(): void
    {
        $route = $this->planner()->planBetween('A', 'B', RoutePreference::Cheapest);

        $this->assertSame(0.0, $route->fareUnits);
        $this->assertSame(30, $route->totalMinutes);
        $this->assertSame('free', $route->priceLevel());
    }

    public function test_changing_lines_adds_a_3_minute_penalty(): void
    {
        $route = $this->planner()->planBetween('A', 'C', RoutePreference::Fastest);

        // walk 2 + T1 10 + M2 3 + walk 1 = 16, plus 3 for the change T1 → M2
        $this->assertSame(19, $route->totalMinutes);
        $this->assertSame(1, $route->transfers);
        $this->assertSame(2.0, $route->fareUnits);
        $this->assertSame(['walk', 'tram', 'metro', 'walk'], array_map(fn ($l) => $l->mode->value, $route->legs));
    }

    public function test_no_route_returns_null(): void
    {
        $this->assertNull($this->planner()->planBetween('A', 'D'));
        $this->assertNull($this->planner()->planBetween('A', 'does-not-exist'));
    }

    public function test_same_start_and_end_is_an_empty_route(): void
    {
        $route = $this->planner()->planBetween('A', 'A');

        $this->assertSame([], $route->legs);
        $this->assertSame(0, $route->totalMinutes);
    }

    public function test_least_walking_accepts_a_slower_ride_to_walk_less(): void
    {
        $g = new Graph;
        foreach (['A', 'B', 'H1', 'H2'] as $n) {
            $g->addNode($n, $this->names($n));
        }
        $g->addEdge('A', 'B', TransportMode::Walk, null, 12);         // 12 min, all walking
        $g->addEdge('A', 'H1', TransportMode::Walk, null, 1);
        $g->addEdge('H1', 'H2', TransportMode::Bus, 'Bus', 15, 1);    // slower, but almost no walking
        $g->addEdge('H2', 'B', TransportMode::Walk, null, 1);
        $planner = new RoutePlanner($g);

        $fastest = $planner->planBetween('A', 'B', RoutePreference::Fastest);
        $leastWalking = $planner->planBetween('A', 'B', RoutePreference::LeastWalking);

        $this->assertSame(12, $fastest->walkingMinutes);
        $this->assertSame(2, $leastWalking->walkingMinutes);
        $this->assertGreaterThan($fastest->totalMinutes, $leastWalking->totalMinutes);
    }

    public function test_price_label_uses_tl_only_when_a_fare_is_configured(): void
    {
        $route = $this->planner()->planBetween('A', 'C', RoutePreference::Fastest); // 2 fare units
        app()->setLocale('en');

        config(['tripmate.fare_try' => null]);
        $this->assertSame('Low', $route->priceLabel());

        config(['tripmate.fare_try' => 20.0]);
        $this->assertSame('About 40 TL', $route->priceLabel());
    }
}
