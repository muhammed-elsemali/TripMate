<?php

namespace Tests\Feature;

use App\Models\Link;
use App\Models\Trip;
use App\Models\User;
use App\Support\Duration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * My trips: saving, ownership, snapshot, sharing, limits.
 */
class TripsTest extends TestCase
{
    use RefreshDatabase;

    /** The choices of a plan (same as the hidden inputs of the Save form). */
    private array $planQuery = ['from' => 'hub:kadikoy', 'mood' => 'history', 'time' => 'half', 'pref' => 'fastest', 'start' => '09:30'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // places + transport graph
    }

    private function saveAs(User $user): TestResponse
    {
        return $this->actingAs($user)->post('/trips', $this->planQuery);
    }

    // ---------- Guests ----------

    public function test_guests_cannot_open_my_trips(): void
    {
        $this->get('/trips')->assertRedirect(route('login'));
        $this->get('/trips/'.Trip::factory()->create()->id)->assertRedirect(route('login'));
    }

    public function test_guest_save_goes_to_login_and_saves_right_after(): void
    {
        $this->post('/trips', $this->planQuery)->assertRedirect(route('login'));
        $this->assertSame(0, Trip::count());

        $user = User::factory()->create(['password' => 'secret123']);

        // After login → resume → the trip is saved → the trip page.
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect(route('trips.resume'));
        $response = $this->get(route('trips.resume'));

        $trip = Trip::sole();
        $this->assertSame($user->id, $trip->user_id);
        $response->assertRedirect(route('trips.show', $trip));
    }

    public function test_guest_save_then_register_also_saves(): void
    {
        $this->post('/trips', $this->planQuery);
        $this->post('/register', ['name' => 'New', 'email' => 'new@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect(route('trips.resume'));
        $this->get(route('trips.resume'));

        $this->assertSame(1, Trip::count());
    }

    // ---------- Saving ----------

    public function test_saving_creates_a_snapshot_with_a_default_title_in_the_users_language(): void
    {
        $user = User::factory()->create();

        $this->withSession(['locale' => 'en']);
        $response = $this->saveAs($user);

        $trip = Trip::sole();
        $response->assertRedirect(route('trips.show', $trip))->assertSessionHas('status');
        $this->assertSame('History day from Kadıköy', $trip->title);
        $this->assertSame($this->planQuery, array_intersect_key($trip->query, $this->planQuery));
        $this->assertNotEmpty($trip->plan['stops']);
        $this->assertArrayHasKey('legs', $trip->plan['stops'][0]['route']);
        $this->assertArrayHasKey('needs_check', $trip->plan);

        // Arabic title
        $this->withSession(['locale' => 'ar']);
        $this->actingAs($user)->post('/trips', [...$this->planQuery, 'time' => 'full']);
        $this->assertSame('يوم تاريخي من قاضي كوي', Trip::latest('id')->first()->title);
    }

    public function test_double_save_is_ignored(): void
    {
        $user = User::factory()->create();

        $this->saveAs($user);
        $this->saveAs($user)->assertSessionHas('status', 'This trip is already saved.');

        $this->assertSame(1, Trip::count());
    }

    public function test_50_trip_limit(): void
    {
        $user = User::factory()->create();
        Trip::factory()->count(50)->for($user)->create();

        $this->withSession(['locale' => 'en']);
        $this->saveAs($user)->assertSessionHas('error');

        $this->assertSame(50, $user->trips()->count());
    }

    // ---------- Ownership ----------

    public function test_other_users_cannot_see_rename_share_or_delete_a_trip(): void
    {
        $trip = Trip::factory()->create(['title' => 'Owner trip']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/trips/{$trip->id}")->assertNotFound();
        $this->actingAs($intruder)->patch("/trips/{$trip->id}", ['title' => 'Hacked'])->assertNotFound();
        $this->actingAs($intruder)->patch("/trips/{$trip->id}/share", ['shared' => 1])->assertNotFound();
        $this->actingAs($intruder)->delete("/trips/{$trip->id}")->assertNotFound();
        $this->actingAs($intruder)->get('/trips')->assertDontSee('Owner trip');

        $trip->refresh();
        $this->assertSame('Owner trip', $trip->title);
        $this->assertFalse($trip->is_shared);
        $this->assertModelExists($trip);
    }

    public function test_owner_can_rename_with_validation_and_delete(): void
    {
        $trip = Trip::factory()->create();
        $owner = $trip->user;

        $this->actingAs($owner)->from("/trips/{$trip->id}")->patch("/trips/{$trip->id}", ['title' => ' '])
            ->assertSessionHasErrors('title');
        $this->actingAs($owner)->patch("/trips/{$trip->id}", ['title' => str_repeat('a', 121)])
            ->assertSessionHasErrors('title');

        $this->actingAs($owner)->patch("/trips/{$trip->id}", ['title' => 'Our Friday'])
            ->assertRedirect("/trips/{$trip->id}");
        $this->assertSame('Our Friday', $trip->fresh()->title);

        $this->actingAs($owner)->delete("/trips/{$trip->id}")->assertRedirect('/trips');
        $this->assertModelMissing($trip);
    }

    // ---------- Snapshot ----------

    public function test_saved_trip_does_not_change_when_transport_data_changes(): void
    {
        $user = User::factory()->create();
        $this->saveAs($user);
        $trip = Trip::sole();
        $before = $trip->plan;

        // Make every ride 99 minutes and remove all walking transfers.
        Link::query()->where('mode', '!=', 'walk')->update(['minutes' => 99]);
        Link::query()->where('mode', 'walk')->delete();

        $this->assertSame($before, $trip->fresh()->plan);

        $firstLegMinutes = $before['stops'][0]['route']['legs'][0]['minutes'];
        $this->actingAs($user)->withSession(['locale' => 'en'])->get("/trips/{$trip->id}")
            ->assertOk()
            ->assertSee(Duration::format($firstLegMinutes))
            ->assertDontSee('99 min');
    }

    // ---------- Sharing ----------

    public function test_public_link_works_only_while_shared_and_never_shows_the_owner(): void
    {
        $owner = User::factory()->create(['name' => 'Selim Owner', 'email' => 'selim@example.com']);
        $trip = Trip::factory()->for($owner)->create(['title' => 'Bosphorus day']);

        // Turn sharing on.
        $this->actingAs($owner)->patch("/trips/{$trip->id}/share", ['shared' => 1]);
        $trip->refresh();
        $this->assertTrue($trip->is_shared);
        $this->assertGreaterThanOrEqual(32, strlen($trip->public_token));
        $oldToken = $trip->public_token;

        // A visitor (logged out) can open it.
        auth()->logout();
        $html = $this->withSession(['locale' => 'en'])->get("/t/{$oldToken}")
            ->assertOk()
            ->assertSee('Bosphorus day')
            ->assertSee('Shared trip')
            ->assertSee('Plan your own trip')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->getContent();
        $this->assertStringNotContainsString('Selim', $html);
        $this->assertStringNotContainsString('selim@example.com', $html);

        // Turn sharing off → the old link is a 404.
        $this->actingAs($owner)->patch("/trips/{$trip->id}/share", ['shared' => 0]);
        auth()->logout();
        $this->get("/t/{$oldToken}")->assertNotFound();

        // On again → a NEW token; the old one stays dead.
        $this->actingAs($owner)->patch("/trips/{$trip->id}/share", ['shared' => 1]);
        $this->assertNotSame($oldToken, $trip->fresh()->public_token);
        $this->get("/t/{$oldToken}")->assertNotFound();
    }

    public function test_wrong_token_is_a_styled_404_in_the_visitors_language(): void
    {
        $this->withSession(['locale' => 'tr'])->get('/t/not-a-real-token')
            ->assertNotFound()
            ->assertSee('Sayfa bulunamadı');
    }

    public function test_public_page_is_throttled(): void
    {
        $trip = Trip::factory()->shared()->create();

        for ($i = 0; $i < 60; $i++) {
            $this->get("/t/{$trip->public_token}");
        }
        $this->get("/t/{$trip->public_token}")->assertStatus(429);
    }

    // ---------- Pages in 3 languages ----------

    public function test_pages_in_all_three_languages(): void
    {
        $trip = Trip::factory()->shared()->create();
        $owner = $trip->user;

        $expect = [
            'ar' => ['رحلاتي', 'إعادة تسمية', 'شارك برابط', 'خطّط من جديد', 'رحلة مُشاركة'],
            'tr' => ['Gezilerim', 'Yeniden adlandır', 'Bağlantıyla paylaş', 'Yeniden planla', 'Paylaşılan gezi'],
            'en' => ['My trips', 'Rename', 'Share with a link', 'Plan again', 'Shared trip'],
        ];

        foreach ($expect as $locale => [$myTrips, $rename, $share, $again, $sharedTrip]) {
            $this->actingAs($owner)->withSession(['locale' => $locale])->get('/trips')->assertOk()->assertSee($myTrips);
            $this->actingAs($owner)->withSession(['locale' => $locale])->get("/trips/{$trip->id}")
                ->assertOk()->assertSee($rename)->assertSee($share)->assertSee($again);
            $this->withSession(['locale' => $locale])->get("/t/{$trip->public_token}")->assertOk()->assertSee($sharedTrip);
        }
    }

    public function test_empty_state_and_menu_links(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['locale' => 'en'])->get('/trips')
            ->assertSee('No saved trips yet')
            ->assertSee(route('plan.create'));

        // "My trips" appears in the menus only when logged in.
        $this->actingAs($user)->get('/')->assertSee(route('trips.index'));
        auth()->logout();
        $this->get('/')->assertDontSee(route('trips.index'));
    }

    public function test_save_button_is_enabled_on_the_plan_result(): void
    {
        $html = $this->withSession(['locale' => 'en'])->get('/plan/result?'.http_build_query($this->planQuery))->getContent();

        $this->assertMatchesRegularExpression('#<form method="POST" action="'.preg_quote(route('trips.store'), '#').'"#', $html);
        // No DISABLED button whose own text is "Save trip" ((?:(?!</button>).)* stops at the end of each button).
        $this->assertDoesNotMatchRegularExpression('#<button[^>]*disabled[^>]*>(?:(?!</button>).)*Save trip#s', $html);
    }
}
