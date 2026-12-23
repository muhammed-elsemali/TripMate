<?php

namespace Tests\Feature;

use App\Enums\RoutePreference;
use App\Models\Hub;
use App\Models\Place;
use App\Services\AirportTrips;
use App\Services\RoutePlanner;
use App\Services\Routing\Graph;
use App\Support\Duration;
use App\Support\LeaveBy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The quick route screen /route (from A to B, preference, "arrive by").
 */
class QuickRouteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        app()->setLocale('en');
    }

    public function test_the_empty_form_opens_in_three_languages(): void
    {
        foreach (['ar' => 'rtl', 'tr' => 'ltr', 'en' => 'ltr'] as $locale => $dir) {
            app()->setLocale($locale);
            $this->withSession(['locale' => $locale])->get('/route')
                ->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false)
                ->assertSee(__('From A to B'))
                ->assertSee(__('Arrive by'))
                ->assertSee('value="fewest_transfers"', false);
        }
    }

    public function test_station_to_station(): void
    {
        $this->get('/route?from=hub:taksim&to=hub:kadikoy&pref=fastest')
            ->assertOk()
            ->assertSee('From Taksim to Kadıköy')
            ->assertSee(route('driver.show', 'hub:kadikoy'), false)
            ->assertSee('https://www.google.com/maps/dir/?api=1', false)
            ->assertSee('Times are approximate and do not include waiting.');
    }

    public function test_place_to_airport_shows_needs_check_note(): void
    {
        // Galata Tower → Istanbul Airport uses M11, which is marked needs_check.
        $this->get('/route?from=place:galata-kulesi&to=hub:istanbul-airport&pref=fastest')
            ->assertOk()
            ->assertSee('Istanbul Airport (IST)')
            ->assertSee('Metro M11')
            ->assertSee('Check the timetable before you go');
    }

    public function test_place_to_place_matches_the_planner(): void
    {
        $planner = app(RoutePlanner::class);
        $from = Place::where('slug', 'ayasofya')->first();
        $to = Place::where('slug', 'galata-kulesi')->first();
        $route = $planner->planBetween(Graph::placeKey($from), Graph::placeKey($to), RoutePreference::Cheapest);

        $this->get('/route?from=place:ayasofya&to=place:galata-kulesi&pref=cheapest')
            ->assertOk()
            ->assertSee('Cheapest')
            ->assertSee(Duration::format($route->totalMinutes));
    }

    public function test_typed_names_redirect_to_a_clean_shareable_link(): void
    {
        $this->get('/route?from=Taksim&to=Galata%20Tower')
            ->assertRedirect(route('route.show', ['from' => 'hub:taksim', 'to' => 'place:galata-kulesi', 'pref' => 'fastest']));
    }

    public function test_unknown_place_gets_a_friendly_message(): void
    {
        $this->get('/route?from=Nowhere%20Street&to=hub:taksim')
            ->assertRedirect(route('route.show'))
            ->assertSessionHasErrors(['from' => 'We do not cover this area yet. Choose the nearest station from the list.']);
    }

    public function test_same_start_and_destination_is_refused(): void
    {
        $this->get('/route?from=hub:taksim&to=hub:taksim')->assertSessionHasErrors('to');
    }

    public function test_bad_arrive_time_and_preference_are_refused(): void
    {
        $this->get('/route?from=hub:taksim&to=hub:kadikoy&arrive=25:00')->assertSessionHasErrors('arrive');
        $this->get('/route?from=hub:taksim&to=hub:kadikoy&pref=teleport')->assertSessionHasErrors('pref');
    }

    public function test_arrive_by_shows_leave_by_from_the_shared_helper(): void
    {
        $planner = app(RoutePlanner::class);
        $taksim = Hub::where('slug', 'taksim')->first();
        $kadikoy = Hub::where('slug', 'kadikoy')->first();
        $route = $planner->planBetween(Graph::hubKey($taksim), Graph::hubKey($kadikoy), RoutePreference::Fastest);
        $expected = LeaveBy::calculate('09:00', $route->totalMinutes)['time'];

        $this->get('/route?from=hub:taksim&to=hub:kadikoy&pref=fastest&arrive=09:00')
            ->assertOk()
            ->assertSee('Leave by')
            ->assertSee($expected);
    }

    public function test_leave_by_maths(): void
    {
        // 09:00 − 40 travel − 20 margin = 08:00
        $this->assertSame(['time' => '08:00', 'previous_day' => false, 'minutes_before' => 60], LeaveBy::calculate('09:00', 40));
        // just after midnight → the day before
        $this->assertSame(['time' => '23:45', 'previous_day' => true, 'minutes_before' => 35], LeaveBy::calculate('00:20', 15));
        // the airport helper uses the same code (buffer = extra minutes)
        $this->assertSame(LeaveBy::calculate('14:00', 60, 180)['time'], AirportTrips::leaveBy('14:00', 180, 60)['time']);
    }

    public function test_route_is_in_both_menus_and_on_home(): void
    {
        $home = $this->get('/')->assertOk();
        $this->assertGreaterThanOrEqual(3, substr_count($home->getContent(), 'href="'.route('route.show').'"')); // menu, tab bar, home
        $this->get('/plan')->assertOk()->assertSee(route('route.show'), false);
    }
}
