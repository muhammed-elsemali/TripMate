<?php

namespace Tests\Feature;

use App\Models\Phrase;
use App\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Home hero. Its two numbers must be the real database counts, never typed by hand.
 */
class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_the_real_place_and_phrase_counts(): void
    {
        $this->seed();
        $this->assertNotSame(Place::count(), Phrase::count()); // otherwise a mix-up would not be noticed

        $this->assertSame([Place::count(), Phrase::count()], $this->heroNumbers());

        // The numbers follow the database.
        Place::query()->latest('id')->first()->delete();
        Phrase::query()->latest('id')->limit(2)->get()->each->delete();
        $this->assertSame([Place::count(), Phrase::count()], $this->heroNumbers());
    }

    public function test_home_works_with_an_empty_database(): void
    {
        $this->assertSame([0, 0], $this->heroNumbers());
    }

    public function test_hero_picture_exists_with_a_phone_version_and_real_sizes(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        [$width, $height] = getimagesize(public_path('images/hero.jpg'));
        $this->assertMatchesRegularExpression('#<picture class="hero-media">.*images/hero-sm\.jpg.*images/hero\.jpg.*</picture>#s', $html);
        $this->assertMatchesRegularExpression('#<img class="hero-photo"[^>]*width="'.$width.'" height="'.$height.'"[^>]*fetchpriority="high"#s', $html);

        $this->assertSame(1920, $width);
        $this->assertLessThanOrEqual(330_000, filesize(public_path('images/hero.jpg')));
        $this->assertSame(960, getimagesize(public_path('images/hero-sm.jpg'))[0]);
    }

    public function test_old_palette_is_gone_and_theme_colour_is_emerald(): void
    {
        $css = file_get_contents(public_path('css/app.css'));
        $this->assertDoesNotMatchRegularExpression('/--(blue|turquoise|copper|sand)-/', $css);

        $this->get('/')->assertSee('<meta name="theme-color" content="#0f5c45">', false);
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('#0F5C45', $manifest['theme_color']);
    }

    /** The numbers printed in the HTML (text and data-count-up must agree). */
    private function heroNumbers(): array
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(2, preg_match_all('#data-count-up="(\d+)" dir="ltr">(\d+)</strong>#', $html, $m));
        $this->assertSame($m[1], $m[2]);

        return array_map('intval', $m[2]);
    }
}
