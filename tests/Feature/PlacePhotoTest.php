<?php

namespace Tests\Feature;

use App\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Photos of places: files in public/images/places, with the SVG artwork as fallback. */
class PlacePhotoTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'test-photo-place';

    protected function tearDown(): void
    {
        foreach (['', '-sm'] as $suffix) {
            @unlink($this->path($suffix));
        }

        parent::tearDown();
    }

    private function path(string $suffix = ''): string
    {
        return public_path('images/places/'.self::SLUG.$suffix.'.jpg');
    }

    private function makePhotos(): void
    {
        foreach (['' => [128, 80], '-sm' => [64, 40]] as $suffix => [$width, $height]) {
            imagejpeg(imagecreatetruecolor($width, $height), $this->path($suffix));
        }
    }

    private function place(): Place
    {
        return Place::factory()->create(['slug' => self::SLUG, 'name_ar' => 'مكان تجريبي', 'name_en' => 'Test <place>']);
    }

    public function test_photo_url_is_null_without_a_file_and_a_url_with_one(): void
    {
        $place = $this->place();
        $this->assertNull($place->photoUrl());
        $this->assertNull($place->photoUrl('sm'));

        $this->makePhotos();
        $this->assertStringContainsString('/images/places/'.self::SLUG.'.jpg', $place->photoUrl());
        $this->assertStringContainsString('/images/places/'.self::SLUG.'-sm.jpg', $place->photoUrl('sm'));
    }

    public function test_a_strange_slug_never_reaches_another_file(): void
    {
        $this->assertNull((new Place(['slug' => '../hero']))->photoUrl());
    }

    public function test_the_component_shows_the_photo_with_alt_text_size_and_srcset(): void
    {
        $this->makePhotos();
        app()->setLocale('en');
        $html = Blade::render('<x-place-media :place="$place" class="extra" />', ['place' => $this->place()]);

        $this->assertStringContainsString('<img', $html);
        $this->assertStringContainsString('alt="Test &lt;place&gt;"', $html);
        $this->assertStringContainsString('width="128" height="80"', $html);
        $this->assertStringContainsString('-sm.jpg', $html);
        $this->assertStringContainsString('srcset=', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('extra', $html);
        $this->assertStringNotContainsString('<svg', $html);

        app()->setLocale('ar');
        $this->assertStringContainsString('alt="مكان تجريبي"', Blade::render('<x-place-media :place="$place" size="sm" />', ['place' => Place::first()]));
    }

    public function test_the_small_size_uses_only_the_small_file(): void
    {
        $this->makePhotos();
        $html = Blade::render('<x-place-media :place="$place" size="sm" />', ['place' => $this->place()]);

        $this->assertStringContainsString(self::SLUG.'-sm.jpg', $html);
        $this->assertStringNotContainsString(self::SLUG.'.jpg', $html);
        $this->assertStringNotContainsString('srcset', $html);
    }

    public function test_the_component_falls_back_to_the_svg_without_a_photo(): void
    {
        $html = Blade::render('<x-place-media :place="$place" class="extra" />', ['place' => $this->place()]);

        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('extra', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function test_every_photo_file_is_complete_and_written_in_the_source_record(): void
    {
        $record = file_get_contents(base_path('docs/photo-sources.md'));
        $slugs = collect(require database_path('seeders/data/places.php'))->pluck('slug');

        foreach ($slugs->filter(fn ($slug) => is_file(public_path("images/places/{$slug}.jpg"))) as $slug) {
            $this->assertFileExists(public_path("images/places/{$slug}-sm.jpg"));
            $this->assertStringContainsString("| `{$slug}` |", $record);
        }
        $this->assertStringContainsString('| `hero` |', $record);
    }

    public function test_the_service_worker_keeps_photos_after_the_first_view_only(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("url.pathname.startsWith('/images/')", $sw);
        $this->assertStringNotContainsString('.jpg', $sw); // nothing is downloaded at install
    }
}
