<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * N+1 check: counts the database queries of the main pages.
 * A page with an "N+1" problem makes one extra query per row (per place, per trip ...).
 * We check two things:
 *   1. each page stays under a small fixed number of queries;
 *   2. the number does NOT grow when there are more trips.
 */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    private function queriesFor(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->admin)->get($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    private function saveTrips(int $how_many): void
    {
        $places = Place::orderBy('id')->take($how_many)->get();
        foreach ($places as $i => $place) {
            $this->travel(2)->minutes(); // past the 60-second duplicate check
            $this->actingAs($this->admin)->post('/trips', [
                'from' => 'place:'.$place->slug, 'mood' => $i % 2 ? 'history' : 'food', 'time' => 'half',
                'pref' => 'fastest', 'start' => '09:30',
            ])->assertRedirect();
        }
    }

    public function test_pages_use_a_small_fixed_number_of_queries(): void
    {
        $this->saveTrips(3);
        $place = Place::first();

        $limits = [
            '/' => 3,
            '/places' => 3,
            '/places/'.$place->slug => 4,
            '/trips' => 3,
            '/trips/'.$this->admin->trips()->first()->id => 3,
            '/plan/result?from=place:ayasofya&mood=history&time=half&pref=fastest&start=09:30' => 12,
            '/phrases' => 3,
            '/driver/place:'.$place->slug => 3,
            '/admin' => 10,
            '/admin/places' => 3,
            '/admin/phrases' => 3,
            '/admin/gaps' => 3,
            '/admin/transport' => 10,
            '/admin/users' => 3,
        ];

        foreach ($limits as $url => $max) {
            $n = $this->queriesFor($url);
            $this->assertLessThanOrEqual($max, $n, "$url made $n queries (max $max): look for an N+1.");
        }
    }

    public function test_trips_list_does_not_grow_with_more_trips(): void
    {
        $this->saveTrips(2);
        $few = [$this->queriesFor('/trips'), $this->queriesFor('/admin/users')];

        $this->saveTrips(8);
        $many = [$this->queriesFor('/trips'), $this->queriesFor('/admin/users')];

        $this->assertSame($few, $many, 'Query count grew with the number of trips: N+1.');
    }
}
