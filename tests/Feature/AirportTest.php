<?php

namespace Tests\Feature;

use App\Contracts\AssistantInterface;
use App\Enums\RoutePreference;
use App\Models\Hub;
use App\Models\Phrase;
use App\Models\Place;
use App\Models\User;
use App\Services\AirportTrips;
use App\Services\RoutePlanner;
use App\Services\Routing\Graph;
use App\Services\Routing\Leg;
use App\Services\TripBuilder;
use App\Services\Trips\StartPoint;
use App\Services\Trips\TripOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Airports (IST and SAW).
 * - every place can be reached from both airports, and back;
 * - airports are only a start or an end (never a stop, never in /places or moods);
 * - "fewest changes" preference, "leave by" maths, pages in 3 languages, the assistant.
 */
class AirportTest extends TestCase
{
    use RefreshDatabase;

    private RoutePlanner $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->planner = app(RoutePlanner::class);
        app()->setLocale('en');
    }

    private function kadikoy(): string
    {
        return Graph::hubKey(Hub::where('slug', 'kadikoy')->firstOrFail());
    }

    private function airport(string $iata): Hub
    {
        return Hub::where('iata', $iata)->firstOrFail();
    }

    // ---------- Data and planner ----------

    public function test_there_are_exactly_two_airports_with_codes_and_three_names(): void
    {
        $airports = Hub::airports()->orderBy('iata')->get();

        $this->assertSame(['IST', 'SAW'], $airports->pluck('iata')->all());
        foreach ($airports as $airport) {
            $this->assertTrue($airport->isAirport());
            foreach (['name_ar', 'name_tr', 'name_en'] as $column) {
                $this->assertStringContainsString("({$airport->iata})", $airport->{$column});
            }
        }
    }

    public function test_every_place_is_reachable_from_and_to_both_airports_with_every_preference(): void
    {
        foreach (Hub::airports()->get() as $airport) {
            $airportKey = Graph::hubKey($airport);
            foreach (Place::all() as $place) {
                foreach (RoutePreference::cases() as $preference) {
                    $from = $this->planner->planBetween($airportKey, Graph::placeKey($place), $preference);
                    $to = $this->planner->planBetween(Graph::placeKey($place), $airportKey, $preference);
                    $this->assertNotNull($from, "{$airport->iata} → {$place->slug} ({$preference->value})");
                    $this->assertNotNull($to, "{$place->slug} → {$airport->iata} ({$preference->value})");
                }
            }
        }
    }

    public function test_airports_are_never_passed_through_between_two_places(): void
    {
        $airportKeys = Hub::airports()->get()->map(fn ($hub) => Graph::hubKey($hub))->all();
        $places = Place::all();

        foreach ($places as $a) {
            foreach ($places as $b) {
                if ($a->is($b)) {
                    continue;
                }
                foreach ([RoutePreference::Fastest, RoutePreference::FewestTransfers] as $preference) {
                    $route = $this->planner->planBetween(Graph::placeKey($a), Graph::placeKey($b), $preference);
                    foreach ($route->legs as $leg) {
                        $this->assertNotContains($leg->fromKey, $airportKeys, "{$a->slug} → {$b->slug} passes an airport");
                        $this->assertNotContains($leg->toKey, $airportKeys, "{$a->slug} → {$b->slug} passes an airport");
                    }
                }
            }
        }
    }

    public function test_fewest_transfers_changes_the_route_when_it_matters(): void
    {
        $from = Graph::hubKey($this->airport('IST'));
        $fastest = $this->planner->planBetween($from, $this->kadikoy(), RoutePreference::Fastest);
        $fewest = $this->planner->planBetween($from, $this->kadikoy(), RoutePreference::FewestTransfers);

        $this->assertLessThan($fastest->transfers, $fewest->transfers);
        $this->assertSame(0, $fewest->transfers);
        $this->assertStringContainsString('HVL-6', collect($fewest->rides())->map(fn (Leg $l) => $l->title())->implode(' '));
    }

    public function test_fewest_transfers_never_picks_a_route_with_more_changes(): void
    {
        $airports = Hub::airports()->get();
        foreach ($airports as $airport) {
            foreach (Place::all() as $place) {
                $key = Graph::hubKey($airport);
                $fastest = $this->planner->planBetween($key, Graph::placeKey($place), RoutePreference::Fastest);
                $fewest = $this->planner->planBetween($key, Graph::placeKey($place), RoutePreference::FewestTransfers);
                $this->assertLessThanOrEqual($fastest->transfers, $fewest->transfers, "{$airport->iata} → {$place->slug}");
            }
        }
    }

    public function test_airport_options_put_fewest_changes_first_with_luggage(): void
    {
        $trips = app(AirportTrips::class);
        $ist = $this->airport('IST');
        $kadikoy = StartPoint::resolve('hub:kadikoy');

        $normal = $trips->options($ist, $kadikoy, toAirport: false);
        $luggage = $trips->options($ist, $kadikoy, toAirport: false, luggage: true);

        $this->assertSame(RoutePreference::Fastest, $normal[0]['preferences'][0]);
        $this->assertSame(RoutePreference::FewestTransfers, $luggage[0]['preferences'][0]);
        $this->assertTrue($luggage[0]['recommended']);
        $this->assertSame(0, $luggage[0]['route']->transfers);
    }

    // ---------- Airports stay out of places, moods and plan stops ----------

    public function test_airports_are_not_in_places_or_moods(): void
    {
        $page = $this->get('/places')->assertOk();
        foreach (Hub::airports()->get() as $airport) {
            $page->assertDontSee($airport->name_en);
            $this->assertFalse(Place::where('slug', $airport->slug)->exists());
        }

        $builder = app(TripBuilder::class);
        foreach (array_keys(config('moods')) as $mood) {
            $this->assertFalse($builder->placesForMood($mood)->where('slug', 'like', '%airport%')->exists(), $mood);
        }
    }

    public function test_a_plan_can_start_at_an_airport_but_never_stops_there(): void
    {
        $builder = app(TripBuilder::class);
        $start = StartPoint::resolve('hub:istanbul-airport');
        $this->assertNotNull($start);

        foreach (array_keys(config('moods')) as $mood) {
            $plan = $builder->build(new TripOptions($start, $mood, RoutePreference::Fastest, 'full'));
            if ($plan === null) {
                continue;
            }
            foreach ($plan->stops as $stop) {
                $this->assertInstanceOf(Place::class, $stop->place);
                $this->assertStringNotContainsString('airport', $stop->place->slug);
            }
        }
    }

    public function test_the_assistant_never_recommends_an_airport(): void
    {
        foreach (['Where should I go for history?', 'What do you recommend for a calm day?'] as $question) {
            $reply = app(AssistantInterface::class)->reply($question, 'en');
            $this->assertStringNotContainsString('Airport', $reply->text);
        }
    }

    // ---------- Pages ----------

    public function test_airport_pages_open_in_three_languages(): void
    {
        foreach (['ar' => 'rtl', 'tr' => 'ltr', 'en' => 'ltr'] as $locale => $dir) {
            app()->setLocale($locale);
            foreach (['/airport/arrive' => 'I just landed', '/airport/depart' => 'Going to the airport', '/airport/guide' => 'Arrival guide'] as $url => $title) {
                $this->withSession(['locale' => $locale])->get($url)
                    ->assertOk()
                    ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false)
                    ->assertSee(__($title));
            }
        }
    }

    public function test_home_and_plan_link_to_the_airport_pages(): void
    {
        $this->get('/')->assertOk()->assertSee(route('airport.arrive'), false)->assertSee(route('airport.depart'), false);
        $this->get('/plan')->assertOk()->assertSee(route('airport.arrive'), false)->assertSee(route('airport.depart'), false);
    }

    public function test_arrive_shows_options_taxi_card_and_driver_card(): void
    {
        $this->get('/airport/arrive?airport=SAW&place=hub:kadikoy')
            ->assertOk()
            ->assertSee('Metro M4')
            ->assertSee('There are taxis at both airports')
            ->assertSee(route('driver.show', 'hub:kadikoy'), false);
    }

    public function test_needs_check_note_appears_when_a_needs_check_line_is_used(): void
    {
        // IST → Galata Tower uses M11, which is marked needs_check.
        $this->get('/airport/arrive?airport=IST&place=place:galata-kulesi')
            ->assertOk()
            ->assertSee('Metro M11')
            ->assertSee('Check the timetable before you go');
    }

    public function test_heavy_luggage_marks_the_fewest_changes_option(): void
    {
        $this->get('/airport/arrive?airport=IST&place=hub:kadikoy&luggage=1')
            ->assertOk()
            ->assertSee('Best with heavy luggage')
            ->assertSeeInOrder(['Best with heavy luggage', 'HVL-6']);
    }

    public function test_an_airport_cannot_be_the_destination_and_bad_input_is_refused(): void
    {
        $this->get('/airport/arrive?airport=IST&place=hub:sabiha-gokcen-airport')->assertSessionHasErrors('place');
        $this->get('/airport/arrive?airport=XXX&place=hub:kadikoy')->assertSessionHasErrors('airport');
        $this->get('/airport/depart?airport=IST&place=hub:kadikoy&flight=25:99')->assertSessionHasErrors('flight');
        $this->get('/airport/depart?airport=IST&place=hub:kadikoy&flight=10:00&buffer=20')->assertSessionHasErrors('buffer');
    }

    public function test_depart_shows_leave_by_and_the_airline_note(): void
    {
        $route = $this->planner->planBetween($this->kadikoy(), Graph::hubKey($this->airport('SAW')), RoutePreference::Fastest);
        $expected = AirportTrips::leaveBy('18:00', 180, $route->totalMinutes)['time'];

        $this->get('/airport/depart?airport=SAW&place=hub:kadikoy&flight=18:00')
            ->assertOk()
            ->assertSee('Leave by')
            ->assertSee($expected)
            ->assertSee("Check your airline's advice");
    }

    // ---------- Leave-by maths ----------

    public function test_leave_by_is_flight_minus_buffer_minus_travel_minus_margin(): void
    {
        // 14:00 − 180 − 60 − 20 = 09:40
        $this->assertSame(['time' => '09:40', 'previous_day' => false, 'minutes_before_flight' => 260], AirportTrips::leaveBy('14:00', 180, 60));
        // early flight: 06:30 − 180 − 76 − 20 = 01:54
        $this->assertSame('01:54', AirportTrips::leaveBy('06:30', 180, 76)['time']);
        // custom buffer of 2 hours
        $this->assertSame('11:10', AirportTrips::leaveBy('14:00', 120, 30)['time']);
    }

    public function test_leave_by_goes_to_the_previous_day(): void
    {
        $result = AirportTrips::leaveBy('02:00', 180, 45);

        $this->assertSame('21:55', $result['time']);
        $this->assertTrue($result['previous_day']);
    }

    // ---------- Plan form ----------

    public function test_plan_form_offers_fewest_changes_with_a_hint(): void
    {
        $this->get('/plan')->assertOk()->assertSee('value="fewest_transfers"', false)->assertSee('Fewest changes');
    }

    // ---------- Assistant ----------

    public function test_assistant_answers_airport_questions_in_three_languages(): void
    {
        $assistant = app(AssistantInterface::class);
        $cases = [
            ['en', 'How do I get from the airport to the city centre?', 2],
            ['en', 'SAW to Kadıköy', 1],
            ['en', 'IST to Galata Tower', 1],
            ['ar', 'كيف أذهب من صبيحة إلى قاضي كوي؟', 1],
            ['ar', 'كيف أصل إلى المطار من تقسيم؟', 2],
            ['tr', "Taksim'den havalimanına nasıl giderim?", 2],
            ['tr', "Sabiha Gökçen'den Kadıköy'e", 1],
        ];

        foreach ($cases as [$locale, $question, $routes]) {
            $reply = $assistant->reply($question, $locale);
            $this->assertSame('airport', $reply->intent, $question);
            $this->assertCount($routes, array_filter($reply->cards, fn ($c) => $c['type'] === 'route'), $question);
        }
    }

    public function test_assistant_uses_the_planner_and_the_right_direction(): void
    {
        $reply = app(AssistantInterface::class)->reply('SAW to Kadıköy', 'en');
        $route = collect($reply->cards)->firstWhere('type', 'route');
        $expected = $this->planner->planBetween(Graph::hubKey($this->airport('SAW')), $this->kadikoy(), RoutePreference::Fastest);

        $this->assertSame('Kadıköy', $route['to']);
        $this->assertStringContainsString('(SAW)', $route['from']);
        $this->assertSame($expected->transfers, $route['transfers']);

        $to = app(AssistantInterface::class)->reply("Taksim'den Sabiha Gökçen havalimanına", 'tr');
        $this->assertStringContainsString('(SAW)', collect($to->cards)->firstWhere('type', 'route')['to']);
        $this->assertTrue(collect($to->cards)->contains(fn ($c) => str_contains($c['url'] ?? '', '/airport/depart')));
    }

    public function test_assistant_luggage_words_choose_fewest_changes(): void
    {
        $reply = app(AssistantInterface::class)->reply('From Istanbul Airport to Kadıköy, I have big luggage', 'en');
        $route = collect($reply->cards)->firstWhere('type', 'route');

        $this->assertSame(RoutePreference::FewestTransfers->label(), $route['preference']);
        $this->assertSame(0, $route['transfers']);
    }

    public function test_lowercase_saw_is_not_an_airport(): void
    {
        $reply = app(AssistantInterface::class)->reply('I saw the Galata Tower, how do I get there from Taksim?', 'en');

        $this->assertNotSame('airport', $reply->intent);
        $this->assertStringNotContainsString('Sabiha', $reply->text);
    }

    // ---------- Phrases, offline guide, admin ----------

    public function test_airport_phrases_category_has_ten_phrases(): void
    {
        $this->assertSame(10, Phrase::where('category', 'airport')->count());
        $this->get('/phrases')->assertOk()->assertSee('id="cat-airport"', false)->assertSee('Bagaj alım yeri nerede?');
    }

    public function test_service_worker_keeps_the_arrival_guide_offline(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString('/airport/guide', $sw);
        $this->assertStringContainsString('GUIDE_PAGES', $sw);
    }

    public function test_admin_sees_airports_with_needs_check(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get('/admin/transport')
            ->assertOk()
            ->assertSee('Airports')
            ->assertSee('IST')
            ->assertSee('SAW')
            ->assertSee('M11')
            ->assertSee('Havaist HVL-9');
    }
}
