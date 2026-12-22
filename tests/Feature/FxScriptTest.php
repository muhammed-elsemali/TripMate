<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The small 3D effects (public/js/fx.js) are loaded on three kinds of page only.
 * The driver card, the admin, forms and the chat must stay calm.
 */
class FxScriptTest extends TestCase
{
    use RefreshDatabase;

    private const SCRIPT = '/js/fx.js?v=';

    public function test_home_places_and_place_page_load_the_effects(): void
    {
        $place = Place::factory()->create();

        foreach (['/', '/places', '/places/'.$place->slug] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, self::SCRIPT), "fx.js must be loaded once on {$url}");
            $this->assertMatchesRegularExpression('#<script src="[^"]*/js/fx\.js\?v=\d+" defer></script>#', $html);
        }
    }

    public function test_driver_card_forms_chat_and_admin_do_not_load_them(): void
    {
        $place = Place::factory()->create();

        foreach (['/driver/place:'.$place->slug, '/plan', '/route', '/login', '/register', '/assistant', '/phrases', '/airport/arrive'] as $url) {
            $this->get($url)->assertOk()->assertDontSee(self::SCRIPT, false);
        }

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee(self::SCRIPT, false);
    }

    public function test_effects_respect_reduce_motion_and_phones_and_work_offline(): void
    {
        $js = file_get_contents(public_path('js/fx.js'));
        $this->assertStringContainsString('(hover: hover) and (pointer: fine)', $js);
        $this->assertStringContainsString('(prefers-reduced-motion: reduce)', $js);

        $this->assertStringContainsString("'/js/fx.js'", file_get_contents(public_path('sw.js')));
    }
}
