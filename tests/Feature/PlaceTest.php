<?php

namespace Tests\Feature;

use App\Enums\Area;
use App\Enums\Category;
use App\Enums\PriceLevel;
use App\Models\Place;
use Database\Seeders\PlaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for the Places list, search, filters and detail page.
 * Most tests use the real seed data (24 places), so they also check that data.
 */
class PlaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlaceSeeder::class);
    }

    // ---------- Seed data ----------

    public function test_seed_has_24_places_in_every_category(): void
    {
        $this->assertSame(24, Place::count());

        foreach (Category::cases() as $category) {
            $this->assertTrue(Place::where('category', $category)->exists(), "No place in {$category->value}");
        }
    }

    public function test_seed_has_text_in_all_three_languages_and_no_verification_date(): void
    {
        foreach (Place::all() as $place) {
            foreach (['name', 'summary', 'description', 'tip'] as $field) {
                foreach (Place::LOCALES as $locale) {
                    $this->assertNotEmpty($place->{"{$field}_{$locale}"}, "{$place->slug}: {$field}_{$locale} is empty");
                }
            }
            $this->assertNull($place->last_verified_at, "{$place->slug} should not be marked as verified");
        }
    }

    public function test_seeding_twice_does_not_duplicate(): void
    {
        $this->seed(PlaceSeeder::class);

        $this->assertSame(24, Place::count());
    }

    // ---------- List ----------

    public function test_list_page_shows_places_and_counter(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/places')
            ->assertOk()
            ->assertSee('Galata Tower')
            ->assertSee('Grand Bazaar')
            ->assertSee('24 places');
    }

    public function test_search_in_arabic(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/places?q='.urlencode('غلطة'))
            ->assertOk()
            ->assertSee('Galata Tower')
            ->assertDontSee('Grand Bazaar')
            ->assertSee('1 place');
    }

    public function test_search_in_turkish(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/places?q='.urlencode('Kapalıçarşı'))
            ->assertSee('Grand Bazaar')
            ->assertDontSee('Galata Tower');
    }

    public function test_search_in_english(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->get('/places?q=Basilica')
            ->assertSee('صهريج البازيليك')
            ->assertDontSee('برج غلطة');
    }

    public function test_search_without_turkish_letters_uses_the_slug(): void
    {
        // "kapali carsi" typed on a normal keyboard should still find Kapalıçarşı.
        $this->withSession(['locale' => 'en'])
            ->get('/places?q='.urlencode('kapali carsi'))
            ->assertSee('Grand Bazaar');
    }

    public function test_empty_state_when_nothing_matches(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/places?q=zzzzzz')
            ->assertOk()
            ->assertSee('No places found')
            ->assertSee('Show all places');
    }

    // ---------- Filters ----------

    public function test_filter_by_category(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get('/places?category=museum');

        $response->assertSee('Rahmi M. Koç Museum')->assertDontSee('Galata Tower');
        $this->assertSame(Place::where('category', Category::Museum)->count(), count($response->viewData('places')));
    }

    public function test_filter_family_friendly(): void
    {
        Place::where('slug', 'galata-kulesi')->update(['family_friendly' => false]);

        $places = $this->get('/places?family=1')->viewData('places');

        $this->assertTrue($places->every->family_friendly);
        $this->assertFalse($places->contains('slug', 'galata-kulesi'));
    }

    public function test_filter_free(): void
    {
        $places = $this->get('/places?free=1')->viewData('places');

        $this->assertNotEmpty($places);
        $this->assertTrue($places->every(fn ($p) => $p->price_level === PriceLevel::Free));
        $this->assertFalse($places->contains('slug', 'topkapi-sarayi'));
    }

    public function test_filter_indoor(): void
    {
        $places = $this->get('/places?indoor=1')->viewData('places');

        $this->assertNotEmpty($places);
        $this->assertTrue($places->every->indoor);
        $this->assertFalse($places->contains('slug', 'gulhane-parki'));
    }

    public function test_filters_and_search_combine(): void
    {
        $places = $this->get('/places?category=religious&free=1&q=Mosque')->viewData('places');

        $this->assertTrue($places->every(fn ($p) => $p->category === Category::Religious && $p->price_level === PriceLevel::Free));
        $this->assertFalse($places->contains('slug', 'ayasofya')); // religious but not free
    }

    public function test_chip_links_keep_other_filters_in_the_url(): void
    {
        // On a list filtered by "free", the "indoor" chip must link to free + indoor.
        $this->get('/places?free=1')
            ->assertSee(e(url('/places?free=1&indoor=1')), false);
    }

    public function test_invalid_filter_goes_back_to_the_full_list(): void
    {
        $this->get('/places?category=not-a-category')->assertRedirect(route('places.index'));
    }

    // ---------- Detail ----------

    public function test_detail_page(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/places/galata-kulesi')
            ->assertOk()
            ->assertSee('Galata Tower')
            ->assertSee('Galata Kulesi')                     // Turkish name beside the title
            ->assertSee('Genoese')                           // description
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=41.0256,28.9741', false)
            ->assertSee('Show the driver card')
            ->assertSee('Not checked by our team yet.');
    }

    public function test_unknown_place_shows_styled_404_in_the_right_language(): void
    {
        $this->withSession(['locale' => 'tr'])
            ->get('/places/does-not-exist')
            ->assertNotFound()
            ->assertSee('Sayfa bulunamadı')
            ->assertSee('lang="tr"', false);
    }

    // ---------- Language ----------

    public function test_content_changes_with_the_language(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/places/kapalicarsi')
            ->assertSee('البازار الكبير')->assertSee('dir="rtl"', false);

        $this->withSession(['locale' => 'tr'])->get('/places/kapalicarsi')
            ->assertSee('Kapalıçarşı')->assertSee('Alışveriş')->assertDontSee('البازار الكبير');

        $this->withSession(['locale' => 'en'])->get('/places/kapalicarsi')
            ->assertSee('Grand Bazaar')->assertSee('Shopping');
    }

    public function test_missing_translation_falls_back_to_arabic(): void
    {
        $place = Place::factory()->create([
            'slug' => 'only-arabic',
            'name_ar' => 'مكان عربي فقط',
            'name_en' => '',
            'summary_en' => null,
        ]);

        app()->setLocale('en');
        $this->assertSame('مكان عربي فقط', $place->t('name'));
        $this->assertSame('ملخص', $place->t('summary'));
    }

    // ---------- Navigation ----------

    public function test_home_shows_six_featured_places(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get('/');

        $response->assertOk()->assertSee('Must-see places');
        $this->assertCount(6, $response->viewData('featured'));
        $this->assertTrue($response->viewData('featured')->every->featured);
    }

    public function test_places_tab_is_linked_and_active(): void
    {
        $html = $this->get('/places/galata-kulesi')->getContent();

        // The Places link is present and marked as the current section (on a sub-page too).
        $this->assertMatchesRegularExpression(
            '#href="'.preg_quote(route('places.index'), '#').'"\s+aria-current="page"#',
            $html
        );
    }
}
