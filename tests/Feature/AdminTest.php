<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\AssistantGap;
use App\Models\Hub;
use App\Models\Phrase;
use App\Models\Place;
use App\Models\PlaceHub;
use App\Models\PlaceLink;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The admin area: access, every screen, validation, logging, seeders vs admin edits.
 */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::factory()->create(['email' => 'boss@example.com']);
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    private function validPlace(array $override = []): array
    {
        return array_merge([
            'slug' => 'test-yeri',
            'name_ar' => 'مكان تجربة', 'name_tr' => 'Test Yeri', 'name_en' => 'Test Place',
            'summary_ar' => 'ملخص', 'summary_tr' => 'Özet', 'summary_en' => 'Summary',
            'category' => 'historic', 'area' => 'fatih', 'price_level' => 'free',
            'visit_minutes' => 45, 'family_friendly' => '1', 'indoor' => '0',
            'lat' => 41.0090, 'lng' => 28.9790,   // next to Hagia Sophia
        ], $override);
    }

    // ---------- Access ----------

    /** Every GET admin URL (with real ids for the {place}/{phrase} pages). */
    private function adminGetUrls(): array
    {
        $place = Place::first();
        $phrase = Phrase::first();

        return [
            '/admin', '/admin/places', '/admin/places/create', "/admin/places/{$place->slug}/edit",
            '/admin/phrases', '/admin/phrases/create', "/admin/phrases/{$phrase->id}/edit",
            '/admin/gaps', '/admin/transport', '/admin/users',
        ];
    }

    public function test_guests_and_normal_users_get_404_and_admins_get_200(): void
    {
        $user = User::factory()->create();

        foreach ($this->adminGetUrls() as $url) {
            $this->get($url)->assertNotFound();                        // guest: 404, not a login redirect
            $this->actingAs($user)->get($url)->assertNotFound();       // normal user: 404, not 403
            auth()->logout();
            $this->actingAs($this->admin)->get($url)->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            auth()->logout();
        }
    }

    public function test_every_admin_route_uses_the_admin_middleware_and_throttle(): void
    {
        $adminRoutes = collect(Route::getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'admin'));

        $this->assertGreaterThan(10, $adminRoutes->count());
        foreach ($adminRoutes as $route) {
            $this->assertContains('admin', $route->gatherMiddleware(), $route->uri());
            $this->assertContains('throttle:admin', $route->gatherMiddleware(), $route->uri());
        }
    }

    public function test_write_routes_are_protected_for_others(): void
    {
        $place = Place::first();
        $phrase = Phrase::first();
        $gap = AssistantGap::create(['text' => 'weather', 'locale' => 'en']);
        $user = User::factory()->create();

        $writes = [
            ['post', '/admin/places', $this->validPlace()],
            ['put', "/admin/places/{$place->slug}", $this->validPlace()],
            ['delete', "/admin/places/{$place->slug}", []],
            ['post', "/admin/places/{$place->slug}/verify", []],
            ['post', '/admin/phrases', []],
            ['put', "/admin/phrases/{$phrase->id}", []],
            ['delete', "/admin/phrases/{$phrase->id}", []],
            ['post', "/admin/gaps/{$gap->id}/handle", []],
            ['delete', "/admin/gaps/{$gap->id}", []],
        ];

        foreach ($writes as [$method, $url, $data]) {
            $this->{$method}($url, $data)->assertNotFound();
            $this->actingAs($user)->{$method}($url, $data)->assertNotFound();
            auth()->logout();
        }

        $this->assertModelExists($place);
        $this->assertModelExists($phrase);
        $this->assertNull($place->fresh()->last_verified_at);
        $this->assertSame(0, AdminAction::count());
    }

    public function test_write_routes_need_a_csrf_token(): void
    {
        // Laravel skips the CSRF check while testing; turn it back on for this test.
        $this->app->instance('env', 'local');
        $place = Place::first();

        $this->actingAs($this->admin)
            ->withMiddleware()
            ->post("/admin/places/{$place->slug}/verify")   // no _token
            ->assertStatus(419);

        $this->assertNull($place->fresh()->last_verified_at);
    }

    // ---------- admin:make / admin:remove ----------

    public function test_admin_make_and_remove(): void
    {
        $user = User::factory()->create(['email' => 'friend@example.com']);

        $this->artisan('admin:make', ['email' => 'friend@example.com'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('admin:remove', ['email' => 'FRIEND@example.com '])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);

        $this->artisan('admin:make', ['email' => 'nobody@example.com'])->assertFailed();
        $this->assertSame(0, User::where('email', 'nobody@example.com')->count());
    }

    public function test_nobody_is_admin_by_default_and_is_admin_is_not_mass_assignable(): void
    {
        $this->post('/register', ['name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'is_admin' => 1]);

        $this->assertFalse(User::where('email', 'eve@example.com')->first()->is_admin);
        $this->assertSame(1, User::where('is_admin', true)->count()); // only the one made in setUp
    }

    // ---------- Places ----------

    public function test_create_a_place_computes_its_walking_links_and_is_logged(): void
    {
        $this->actingAs($this->admin)->post('/admin/places', $this->validPlace())->assertRedirect('/admin/places/test-yeri/edit');

        $place = Place::where('slug', 'test-yeri')->sole();
        $this->assertGreaterThan(0, PlaceHub::where('place_id', $place->id)->count());
        $this->assertGreaterThan(0, PlaceLink::where('from_place_id', $place->id)->orWhere('to_place_id', $place->id)->count());

        $action = AdminAction::sole();
        $this->assertSame(['create', 'place', $place->id, $this->admin->id], [$action->action, $action->subject_type, $action->subject_id, $action->user_id]);
    }

    public function test_place_validation(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/places', $this->validPlace(['name_ar' => '', 'name_tr' => '', 'name_en' => '']))
            ->assertSessionHasErrors(['name_ar', 'name_tr', 'name_en']);
        $this->post('/admin/places', $this->validPlace(['lat' => 39.9, 'lng' => 32.8]))     // Ankara
            ->assertSessionHasErrors(['lat', 'lng']);
        $this->post('/admin/places', $this->validPlace(['price_level' => 'expensive', 'category' => 'zoo', 'area' => 'mars']))
            ->assertSessionHasErrors(['price_level', 'category', 'area']);
        $this->post('/admin/places', $this->validPlace(['slug' => 'galata-kulesi']))          // already used
            ->assertSessionHasErrors('slug');
        $this->post('/admin/places', $this->validPlace(['slug' => 'Bad Slug!']))
            ->assertSessionHasErrors('slug');

        $this->assertSame(0, Place::where('name_en', 'Test Place')->count());
    }

    public function test_editing_coordinates_recomputes_only_that_place(): void
    {
        $place = Place::where('slug', 'miniaturk')->first();
        $before = PlaceHub::where('place_id', $place->id)->pluck('hub_id')->sort()->values();
        $othersBefore = PlaceHub::where('place_id', '!=', $place->id)->count();

        // Move it next to Taksim.
        $data = $this->validPlace(['name_ar' => $place->name_ar, 'name_tr' => $place->name_tr, 'name_en' => $place->name_en,
            'category' => 'family', 'area' => 'beyoglu', 'lat' => 41.0370, 'lng' => 28.9860]);
        $this->actingAs($this->admin)->put("/admin/places/{$place->slug}", $data)->assertSessionHasNoErrors();

        $after = PlaceHub::where('place_id', $place->id)->pluck('hub_id')->sort()->values();
        $this->assertNotEquals($before, $after);
        $this->assertContains(Hub::where('slug', 'taksim')->value('id'), $after->all());
        $this->assertSame($othersBefore, PlaceHub::where('place_id', '!=', $place->id)->count());
        $this->assertSame('miniaturk', $place->fresh()->slug); // slug never changes when editing
    }

    public function test_verify_button_sets_the_date_shown_on_the_public_page(): void
    {
        $place = Place::where('slug', 'galata-kulesi')->first();

        $this->withSession(['locale' => 'en'])->get('/places/galata-kulesi')->assertSee('Not checked by our team yet.');

        $this->actingAs($this->admin)->post('/admin/places/galata-kulesi/verify')->assertRedirect();
        $this->assertTrue($place->fresh()->last_verified_at->isToday());
        $this->assertSame('verify', AdminAction::sole()->action);

        $this->withSession(['locale' => 'en'])->get('/places/galata-kulesi')
            ->assertDontSee('Not checked by our team yet.')
            ->assertSee('Last checked: '.now()->translatedFormat('j F Y'));
    }

    public function test_deleting_a_place_keeps_saved_trips_working_and_explains_it(): void
    {
        $trip = Trip::factory()->create(); // its snapshot contains yerebatan-sarnici
        $place = Place::where('slug', 'yerebatan-sarnici')->first();

        $this->actingAs($this->admin)->get('/admin/places/yerebatan-sarnici/edit')
            ->assertSee('This place appears in')->assertSee('<strong>1</strong>', false);

        $this->actingAs($this->admin)->delete('/admin/places/yerebatan-sarnici')
            ->assertRedirect('/admin/places')->assertSessionHas('status');

        $this->assertModelMissing($place);
        $this->assertSame(0, PlaceHub::where('place_id', $place->id)->count());
        $this->actingAs($trip->user)->get("/trips/{$trip->id}")->assertOk()->assertSee('Basilica Cistern'); // the snapshot still shows it
        $this->assertSame('delete', AdminAction::sole()->action);
    }

    // ---------- Phrases ----------

    public function test_phrase_create_edit_delete(): void
    {
        $this->actingAs($this->admin);
        $data = ['slug' => 'good-night', 'category' => 'basics', 'sort' => 20, 'text_tr' => 'İyi geceler.', 'text_ar' => 'تصبح على خير.',
            'text_en' => 'Good night.', 'pronunciation_ar' => 'إيي غَجَلَر', 'pronunciation_en' => 'ee-yee geh-jeh-ler'];

        $this->post('/admin/phrases', array_merge($data, ['text_ar' => '']))->assertSessionHasErrors('text_ar');
        $this->post('/admin/phrases', $data)->assertRedirect('/admin/phrases');
        $phrase = Phrase::where('slug', 'good-night')->sole();

        $this->put("/admin/phrases/{$phrase->id}", array_merge($data, ['text_en' => 'Good night!', 'slug' => 'changed']))->assertSessionHasNoErrors();
        $this->assertSame('Good night!', $phrase->fresh()->text_en);
        $this->assertSame('good-night', $phrase->fresh()->slug);

        $this->delete("/admin/phrases/{$phrase->id}")->assertRedirect('/admin/phrases');
        $this->assertModelMissing($phrase);
        $this->assertSame(['create', 'update', 'delete'], AdminAction::orderBy('id')->pluck('action')->all());
    }

    // ---------- Gaps ----------

    public function test_gaps_grouped_marked_handled_and_deleted(): void
    {
        foreach (['Weather tomorrow?', 'weather tomorrow', 'football'] as $text) {
            AssistantGap::create(['text' => $text, 'locale' => 'en']);
        }
        $this->actingAs($this->admin);

        $this->get('/admin/gaps')->assertSee('<strong>2</strong>', false)->assertSee('football');

        $weather = AssistantGap::where('text', 'weather tomorrow')->first();
        $this->post("/admin/gaps/{$weather->id}/handle")->assertRedirect();
        $this->assertSame(2, AssistantGap::whereNotNull('handled_at')->count()); // both spellings

        $this->get('/admin/gaps')->assertDontSee('eather tomorrow');           // hidden by default
        $this->get('/admin/gaps?handled=1')->assertSee('eather tomorrow');

        $football = AssistantGap::where('text', 'football')->first();
        $this->delete("/admin/gaps/{$football->id}")->assertRedirect();
        $this->assertModelMissing($football);
        $this->assertSame(['handle', 'delete'], AdminAction::orderBy('id')->pluck('action')->all());
    }

    // ---------- Read-only pages ----------

    public function test_transport_page_is_read_only_and_shows_needs_check(): void
    {
        $this->actingAs($this->admin)->get('/admin/transport')
            ->assertOk()->assertSee('Read-only on purpose')->assertSee('Haliç')->assertSee('⚠ yes')
            ->assertDontSee('<form', false);
    }

    public function test_users_page_never_shows_passwords(): void
    {
        $user = User::factory()->create(['name' => 'Ayşe', 'password' => 'secret123']);
        Trip::factory()->count(2)->for($user)->create();

        $html = $this->actingAs($this->admin)->get('/admin/users')->assertOk()->assertSee('Ayşe')->getContent();

        $this->assertStringNotContainsString($user->fresh()->getAuthPassword(), $html);
        $this->assertStringNotContainsString('$2y$', $html);               // no bcrypt hash at all
        $this->assertStringNotContainsString('remember_token', $html);
    }

    public function test_dashboard_lists_unverified_places_and_recent_changes(): void
    {
        $this->actingAs($this->admin)->post('/admin/places/galata-kulesi/verify');

        $this->actingAs($this->admin)->get('/admin')
            ->assertSee('Places to check')->assertSee('Hagia Sophia')
            ->assertSee('Recent changes')->assertSee('verify');
    }

    // ---------- Seeders vs admin edits ----------

    public function test_seeders_do_not_overwrite_admin_edits_but_content_reset_does(): void
    {
        $place = Place::where('slug', 'galata-kulesi')->first();
        $place->update(['name_en' => 'Galata Tower (edited)']);
        $phrase = Phrase::where('slug', 'hello')->first();
        $phrase->update(['text_en' => 'Hi!']);
        Phrase::create(['slug' => 'admin-made', 'category' => 'basics', 'sort' => 99, 'text_tr' => 'x', 'text_ar' => 'س',
            'text_en' => 'x', 'pronunciation_ar' => 'س', 'pronunciation_en' => 'x']);
        $place->delete(); // a missing slug comes back with the seeder
        Place::where('slug', 'ayasofya')->first()->update(['name_en' => 'Ayasofya (edited)']);

        $this->seed(); // what `php artisan migrate --seed` runs

        $this->assertSame('Ayasofya (edited)', Place::where('slug', 'ayasofya')->value('name_en'));
        $this->assertSame('Hi!', Phrase::where('slug', 'hello')->value('text_en'));
        $this->assertTrue(Phrase::where('slug', 'admin-made')->exists());
        $this->assertSame('Galata Tower', Place::where('slug', 'galata-kulesi')->value('name_en')); // re-added from the file

        $this->artisan('content:reset')->expectsConfirmation('Do you really want to continue?', 'no')->assertSuccessful();
        $this->assertSame('Ayasofya (edited)', Place::where('slug', 'ayasofya')->value('name_en'));

        $this->artisan('content:reset', ['--force' => true])->assertSuccessful();
        $this->assertSame('Hagia Sophia', Place::where('slug', 'ayasofya')->value('name_en'));
        $this->assertSame('Hello.', Phrase::where('slug', 'hello')->value('text_en'));
        $this->assertTrue(Phrase::where('slug', 'admin-made')->exists());      // kept without --prune

        $this->artisan('content:reset', ['--force' => true, '--prune' => true])->assertSuccessful();
        $this->assertFalse(Phrase::where('slug', 'admin-made')->exists());
        $this->artisan('transport:check')->assertSuccessful();
    }

    public function test_service_worker_never_caches_admin_pages(): void
    {
        $this->assertStringContainsString("url.pathname.startsWith('/admin/')", file_get_contents(public_path('sw.js')));
    }

    public function test_admin_link_only_in_the_admin_menu(): void
    {
        $this->actingAs($this->admin)->get('/')->assertSee(route('admin.dashboard'));
        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('/admin');
    }
}
