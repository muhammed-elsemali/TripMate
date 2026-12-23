<?php

namespace Tests\Feature;

use App\Models\Hub;
use App\Models\Place;
use App\Models\Trip;
use App\Support\Turkish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The "Show the driver" card.
 */
class DriverCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_every_place_and_hub_gets_a_safe_turkish_sentence(): void
    {
        foreach ([...Place::all(), ...Hub::all()] as $model) {
            $name = $model->name_tr;
            $dative = Turkish::dative($name);
            $sentence = Turkish::goSentence($name);

            if ($dative === null) {
                $this->assertSame("Merhaba, gitmek istediğim yer: {$name}", $sentence, $name);
            } else {
                $this->assertMatchesRegularExpression('/^'.preg_quote($name, '/')."'[ae]$/u", $dative, $name);
                $this->assertSame("Merhaba, {$dative} gitmek istiyorum.", $sentence, $name);
            }
        }
    }

    public function test_card_works_for_guests_in_all_three_languages(): void
    {
        $expect = [
            'ar' => ['اعرض هذه الشاشة على السائق', 'من فضلك، شغّل العدّاد.', 'افتح في خرائط Google'],
            'tr' => ['Bu ekranı şoföre gösterin', 'Google Haritalar\'da aç'],
            'en' => ['Show this screen to the driver', 'Please turn on the meter.', 'Open in Google Maps'],
        ];

        foreach ($expect as $locale => $texts) {
            $response = $this->withSession(['locale' => $locale])->get('/driver/place:galata-kulesi')->assertOk();

            $response->assertSee('Galata Kulesi')
                ->assertSee('Beyoğlu, İstanbul')
                ->assertSee('Merhaba, gitmek istediğim yer: Galata Kulesi')
                ->assertSee('Lütfen taksimetreyi açar mısınız?')
                ->assertSee('Yaklaşık ne kadar tutar?')
                ->assertSee('Kartla ödeyebilir miyim?')
                ->assertSee('Burada inebilir miyim?')
                ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=41.0256,28.9741', false)
                ->assertSee('lang="tr" dir="ltr"', false)
                ->assertDontSee('Bu durak'); // a place, not a stop

            foreach ($texts as $text) {
                $response->assertSee($text);
            }
        }
    }

    public function test_turkish_text_needs_no_javascript_and_there_are_no_menus(): void
    {
        $html = $this->get('/driver/hub:taksim')->getContent();

        // The Turkish sentence is in the HTML itself, not added by a script.
        $this->assertStringContainsString('Merhaba, Taksim&#039;e gitmek istiyorum.', $html);
        $this->assertStringNotContainsString('class="tabbar"', $html);
        $this->assertStringNotContainsString('class="site-header"', $html);
        $this->assertStringContainsString('data-wake-lock', $html);
    }

    public function test_stop_question_only_for_hubs(): void
    {
        $this->get('/driver/hub:kadikoy')->assertSee('Bu durak Kadıköy mü?');
        $this->get('/driver/place:kadikoy-carsisi')->assertDontSee('Bu durak');
    }

    public function test_ask_mode_hides_taxi_sentences(): void
    {
        $this->withSession(['locale' => 'en'])->get('/driver/hub:taksim?mode=ask')
            ->assertOk()
            ->assertSee('Pardon, Taksim nerede?')
            ->assertSee('Excuse me, where is Taksim?')
            ->assertSee('Bu durak Taksim mi?')
            ->assertDontSee('taksimetre')
            ->assertDontSee('Kartla ödeyebilir')
            ->assertDontSee('gitmek istiyorum');
    }

    public function test_turkish_app_shows_no_repeated_translation_lines(): void
    {
        $this->withSession(['locale' => 'tr'])->get('/driver/hub:taksim')
            ->assertDontSee('Lütfen taksimetreyi açar mısınız?</strong>'."\n".'                                <span>', false);
    }

    public function test_unknown_destination_is_a_styled_404(): void
    {
        $this->withSession(['locale' => 'tr'])->get('/driver/place:atlantis')->assertNotFound()->assertSee('Sayfa bulunamadı');
        $this->get('/driver/not-a-code')->assertNotFound();
    }

    public function test_place_page_links_to_the_card(): void
    {
        $this->get('/places/galata-kulesi')
            ->assertSee(route('driver.show', 'place:galata-kulesi'), false);
    }

    public function test_leg_buttons_point_to_the_end_of_each_leg(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get('/plan/result?from=hub:kadikoy&mood=history&time=half');
        $snapshot = $response->viewData('snapshot');
        $html = $response->getContent();

        foreach ($snapshot['stops'] as $stop) {
            foreach ($stop['route']['legs'] as $leg) {
                $this->assertNotEmpty($leg['to_code']);
                $ask = in_array($leg['mode'], ['walk', 'metro'], true);
                $url = route('driver.show', ['destination' => $leg['to_code'], 'mode' => $ask ? 'ask' : null]);
                $this->assertStringContainsString('href="'.e($url).'"', $html, "Missing button for leg to {$leg['to_code']}");
            }
        }
        $this->assertStringContainsString('Ask for directions', $html);   // walking legs
        $this->assertStringContainsString('Show the driver card', $html); // rides (ferry / Marmaray / tram)
    }

    public function test_saved_and_shared_trips_have_working_buttons(): void
    {
        $trip = Trip::factory()->shared()->create();
        $url = route('driver.show', ['destination' => 'place:yerebatan-sarnici', 'mode' => 'ask']);

        $this->actingAs($trip->user)->get("/trips/{$trip->id}")->assertSee(e($url), false);
        auth()->logout();
        $this->get("/t/{$trip->public_token}")->assertSee(e($url), false);
        $this->get($url)->assertOk()->assertSee('Pardon, Yerebatan Sarnıcı nerede?');
    }

    public function test_no_prices_on_the_card(): void
    {
        $html = $this->withSession(['locale' => 'en'])->get('/driver/hub:taksim')->getContent();

        $this->assertStringNotContainsString(' TL', $html);
        $this->assertStringNotContainsString('₺', $html);
    }
}
