<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The "Plan a trip" screens: the form and the result page.
 */
class PlanPageTest extends TestCase
{
    use RefreshDatabase;

    private string $historyFromAyasofya = '/plan/result?from=place:ayasofya&mood=history&time=half&pref=fastest&start=09:30';

    /** From Kadıköy (Asian side) every plan needs rides (ferry / Marmaray). */
    private string $historyFromKadikoy = '/plan/result?from=hub:kadikoy&mood=history&time=half&pref=fastest&start=09:30';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_form_page_shows_all_moods_and_options(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get('/plan')->assertOk();

        foreach (['Calm', 'Family', 'Budget', 'Food & markets', 'History', 'Half day', 'Full day', 'Fastest', 'Cheapest', 'Least walking'] as $text) {
            $response->assertSee($text);
        }
        $response->assertSee('<datalist id="start-options">', false)
            ->assertSee('value="Hagia Sophia"', false)
            ->assertSee('value="Taksim"', false)
            ->assertSee('value="09:30"', false);
    }

    public function test_form_validation(): void
    {
        $this->get('/plan/result?from=&mood=&time=')
            ->assertRedirect(route('plan.create'))
            ->assertSessionHasErrors(['from', 'mood', 'time']);

        $this->get('/plan/result?from=place:ayasofya&mood=party&time=week&pref=fly&start=25:99')
            ->assertSessionHasErrors(['mood', 'time', 'pref', 'start']);

        $this->get('/plan/result?from=Atlantis&mood=history&time=half')
            ->assertSessionHasErrors(['from']);
    }

    public function test_a_typed_name_redirects_to_a_clean_shareable_link(): void
    {
        $this->get('/plan/result?from='.urlencode('آيا صوفيا').'&mood=history&time=half')
            ->assertRedirect(url('/plan/result?from=place%3Aayasofya&mood=history&time=half&pref=fastest&start=09%3A30'));
    }

    public function test_result_page_in_all_three_languages(): void
    {
        $texts = [
            'ar' => ['يومك: تاريخي', 'لماذا هذه الخطة؟', 'الأوقات تقريبية، ولا تشمل وقت الانتظار.', 'فكرة أخرى'],
            'tr' => ['Tarih gününüz', 'Neden bu plan?', 'Süreler yaklaşıktır, bekleme süresi dahil değildir.', 'Başka bir fikir'],
            'en' => ['Your History day', 'Why this plan?', 'Times are approximate, without waiting time.', 'Another idea'],
        ];

        foreach ($texts as $locale => $expected) {
            $response = $this->withSession(['locale' => $locale])->get($this->historyFromAyasofya)->assertOk();
            foreach ($expected as $text) {
                $response->assertSee($text);
            }
            $response->assertSee('data-note="opening"', false); // the opening-hours note is always there
        }
    }

    public function test_result_page_shows_stops_legs_and_buttons(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get($this->historyFromKadikoy)->assertOk();
        $plan = $response->viewData('plan');

        $this->assertNotNull($plan);
        $this->assertSame(count($plan->stops), substr_count($response->getContent(), 'class="stop-card"'));
        $response->assertSee('Open in Google Maps')
            ->assertSee('Copy link')
            ->assertSee('Show the driver card')
            ->assertSee('Save trip')
            ->assertSee('exclude='.$plan->stops[0]->place->slug, false); // "Another idea" link
        // "Show the driver card" is a real link now, and "Save trip" works.
        $this->assertMatchesRegularExpression('#<a href="[^"]*/driver/[^"]*"[^>]*class="leg-driver[^"]*">(?:(?!</a>).)*Show the driver card#s', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('#<button[^>]*disabled[^>]*>(?:(?!</button>).)*Show the driver card#s', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('#<button[^>]*disabled[^>]*>(?:(?!</button>).)*Save trip#s', $response->getContent());
    }

    public function test_price_shows_level_unless_a_fare_is_configured(): void
    {
        config(['tripmate.fare_try' => null]);
        $response = $this->withSession(['locale' => 'en'])->get($this->historyFromKadikoy);
        $response->assertDontSee(' TL<', false);
        $fareUnits = $response->viewData('plan')->fareUnits;
        $this->assertGreaterThan(0, $fareUnits);

        config(['tripmate.fare_try' => 25.0]);
        $this->withSession(['locale' => 'en'])->get($this->historyFromKadikoy)
            ->assertSee('About '.round($fareUnits * 25).' TL');
    }

    public function test_timetable_warning_appears_only_when_needed(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/plan/result?from=place:rahmi-m-koc-muzesi&mood=family&time=half')
            ->assertSee('data-note="timetable"', false)
            ->assertSee('Check the timetable before you go');

        $this->withSession(['locale' => 'en'])
            ->get($this->historyFromAyasofya)
            ->assertDontSee('data-note="timetable"', false);
    }

    public function test_friendly_message_when_no_plan_is_possible(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/plan/result?from=place:buyukada&mood=food&time=half')
            ->assertOk()
            ->assertSee('We could not build a plan this time')
            ->assertSee('Try a full day');
    }

    public function test_plan_a_trip_is_in_the_menus_and_on_home(): void
    {
        $html = $this->get('/plan')->getContent();
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('plan.create'), '#').'"\s+aria-current="page"#', $html);

        $this->assertStringContainsString('href="'.route('plan.create').'"', $this->get('/')->getContent());
    }
}
