<?php

namespace Tests\Feature;

use App\Contracts\AssistantInterface;
use App\Enums\RoutePreference;
use App\Enums\TravelerType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "My base" and "Who are you?" — ownership and defaults.
 */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        app()->setLocale('en');
    }

    // ---------- Access and ownership ----------

    public function test_guests_cannot_use_the_account_area(): void
    {
        $this->get('/account')->assertRedirect(route('login'));
        $this->patch('/account/base', ['base' => 'hub:taksim'])->assertRedirect(route('login'));
        $this->patch('/account/traveler-type', ['traveler_type' => 'student'])->assertRedirect(route('login'));
    }

    public function test_a_user_saves_only_their_own_base(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->actingAs($a)->patch('/account/base', ['base' => 'Taksim', 'user_id' => $b->id])->assertSessionHasNoErrors();

        $this->assertSame('hub:taksim', $a->fresh()->base);
        $this->assertNull($b->fresh()->base);

        $this->actingAs($b)->get('/account')->assertOk()->assertDontSee('Now: Taksim');
        $this->actingAs($a)->get('/account')->assertOk()->assertSee('Now: Taksim');
    }

    public function test_base_must_be_a_known_place_or_station_and_not_an_airport(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/account/base', ['base' => 'Somewhere else'])->assertSessionHasErrors('base');
        $this->actingAs($user)->patch('/account/base', ['base' => 'hub:istanbul-airport'])->assertSessionHasErrors('base');
        $this->assertNull($user->fresh()->base);

        $this->actingAs($user)->patch('/account/base', ['base' => 'place:ayasofya'])->assertSessionHasNoErrors();
        $this->assertSame('place:ayasofya', $user->fresh()->base);
    }

    public function test_base_can_be_removed(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['base' => 'hub:taksim'])->save();

        $this->actingAs($user)->patch('/account/base', ['base' => ''])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->base);
    }

    public function test_base_and_type_cannot_be_set_through_registration(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
            'base' => 'hub:taksim', 'traveler_type' => 'business',
        ]);
        $user = User::where('email', 'sneaky@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->base);
        $this->assertNull($user->traveler_type);
    }

    public function test_a_deleted_base_place_simply_means_no_base(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['base' => 'place:does-not-exist'])->save();

        $this->assertNull($user->fresh()->baseStart());
        $this->actingAs($user)->get('/plan')->assertOk();
    }

    // ---------- Base as the default start ----------

    public function test_base_is_the_default_start_on_plan_route_and_airport_screens(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['base' => 'hub:kadikoy'])->save();

        foreach (['/plan' => 'from', '/route' => 'from', '/airport/arrive' => 'place', '/airport/depart' => 'place'] as $url => $field) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee('name="'.$field.'"', false)
                ->assertSee('value="Kadıköy"', false)
                ->assertSee('Your base is filled in for you.')
                ->assertSee('My base: Kadıköy')
                ->assertSee(route('account.show').'#base', false);
        }
    }

    public function test_a_start_in_the_url_wins_over_the_base(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['base' => 'hub:kadikoy'])->save();

        $this->actingAs($user)->get('/plan?from=hub:taksim')->assertOk()->assertSee('value="Taksim"', false)
            ->assertDontSee('Your base is filled in for you.');
    }

    public function test_guests_see_no_base_hint_or_nudge(): void
    {
        $this->get('/plan')->assertOk()->assertDontSee('My base')->assertDontSee('Save your base');
        $this->get('/')->assertOk()->assertDontSee('Set your base')->assertDontSee('name="traveler_type"', false);
    }

    public function test_home_nudges_a_logged_in_user_without_base(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk()->assertSee('Set your base');

        $user->forceFill(['base' => 'hub:taksim'])->save();
        $this->actingAs($user)->get('/')->assertOk()->assertDontSee('Set your base');
    }

    // ---------- Who are you? ----------

    public function test_traveler_type_is_saved_and_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/account/traveler-type', ['traveler_type' => 'astronaut'])->assertSessionHasErrors('traveler_type');
        $this->actingAs($user)->patch('/account/traveler-type', ['traveler_type' => 'student'])->assertSessionHasNoErrors();

        $this->assertSame(TravelerType::Student, $user->fresh()->traveler_type);
    }

    public function test_default_preference_follows_the_traveler_type(): void
    {
        $cases = ['student' => 'cheapest', 'business' => 'fastest', 'visitor' => 'fastest'];
        foreach ($cases as $type => $preference) {
            $user = User::factory()->create();
            $user->forceFill(['traveler_type' => $type])->save();

            foreach (['/plan', '/route'] as $url) {
                $this->actingAs($user)->get($url)->assertOk()
                    ->assertSee('value="'.$preference.'" checked', false);
            }
        }

        // nobody logged in: fastest
        auth()->logout();
        $this->get('/route')->assertSee('value="fastest" checked', false);
        $this->assertSame(RoutePreference::Fastest, User::factory()->make()->defaultPreference());
    }

    public function test_home_shows_the_right_card_first_and_hides_nothing(): void
    {
        $expected = ['student' => route('guides.show', 'student'), 'business' => route('guides.show', 'business'), 'visitor' => route('plan.create')];
        foreach ($expected as $type => $url) {
            $user = User::factory()->create();
            $user->forceFill(['traveler_type' => $type, 'base' => 'hub:taksim'])->save();
            $html = $this->actingAs($user)->get('/')->assertOk()->getContent();

            preg_match_all('/<a href="([^"]+)" class="card audience-card/', $html, $m);
            $this->assertSame($url, $m[1][0], "first card for {$type}");
            $this->assertCount(3, $m[1], 'all three cards are still there');
            $this->assertStringContainsString('For you', $html);
        }

        // guests: the plan first, no "For you"
        auth()->logout();
        $html = $this->get('/')->getContent();
        preg_match_all('/<a href="([^"]+)" class="card audience-card/', $html, $m);
        $this->assertSame(route('plan.create'), $m[1][0]);
    }

    public function test_home_asks_who_are_you_only_when_not_set(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertSee('name="traveler_type"', false);

        $user->forceFill(['traveler_type' => 'visitor'])->save();
        $this->actingAs($user)->get('/')->assertDontSee('name="traveler_type"', false);
    }

    // ---------- Assistant: "from my base" ----------

    public function test_assistant_explains_how_to_set_a_base(): void
    {
        $assistant = app(AssistantInterface::class);

        $guest = $assistant->reply('How do I go from my base to Galata Tower?', 'en', ['logged_in' => false, 'base' => null]);
        $this->assertSame('base', $guest->intent);
        $this->assertStringContainsString('Log in', $guest->text);

        $noBase = $assistant->reply('من سكني إلى برج غلطة', 'ar', ['logged_in' => true, 'base' => null]);
        $this->assertSame('base', $noBase->intent);
    }

    public function test_assistant_starts_from_the_base_in_three_languages(): void
    {
        $assistant = app(AssistantInterface::class);
        $context = ['logged_in' => true, 'base' => 'hub:kadikoy'];

        foreach ([['en', 'How do I go from my base to Galata Tower?'], ['ar', 'كيف أذهب من سكني إلى برج غلطة؟'], ['tr', 'Evimden Galata Kulesi\'ne nasıl giderim?']] as [$locale, $question]) {
            $reply = $assistant->reply($question, $locale, $context);
            $card = collect($reply->cards)->firstWhere('type', 'route');
            $this->assertNotNull($card, $question);
            $this->assertSame('route', $reply->intent, $question);
            $this->assertStringContainsString('place:galata-kulesi', $card['driver_url'] ?? '', $question);
        }

        // to the airport from the base
        $reply = $assistant->reply('From my base to the airport SAW', 'en', $context);
        $this->assertSame('airport', $reply->intent);
        $this->assertStringContainsString('(SAW)', collect($reply->cards)->firstWhere('type', 'route')['to']);
    }

    public function test_assistant_chat_uses_the_logged_in_users_base_only(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['base' => 'hub:kadikoy'])->save();

        $this->actingAs($user)->postJson('/assistant/ask', ['message' => 'How do I go from my base to Galata Tower?'])
            ->assertOk()
            ->assertJsonPath('reply.intent', 'route');

        // the base is never stored in the chat context in the session
        $this->assertArrayNotHasKey('base', session('assistant.context', []));
    }
}
