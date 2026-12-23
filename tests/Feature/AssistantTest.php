<?php

namespace Tests\Feature;

use App\Contracts\AssistantInterface;
use App\Enums\RoutePreference;
use App\Models\AssistantGap;
use App\Models\Hub;
use App\Models\Place;
use App\Models\User;
use App\Services\Assistant\AssistantReply;
use App\Services\Assistant\RuleBasedAssistant;
use App\Services\RoutePlanner;
use App\Services\Routing\Graph;
use App\Support\Duration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The rule-based assistant: intents in 3 languages, honesty rules, the chat screen.
 */
class AssistantTest extends TestCase
{
    use RefreshDatabase;

    private AssistantInterface $assistant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->assistant = app(AssistantInterface::class);
        app()->setLocale('en'); // so helpers used in assertions (Duration, labels) match English replies
    }

    private function ask(string $message, string $locale = 'en', array $context = []): AssistantReply
    {
        return $this->assistant->reply($message, $locale, $context);
    }

    // ---------- Engine: intents in ar / tr / en ----------

    public function test_every_intent_in_three_languages(): void
    {
        $cases = [
            'recommend' => ['en' => 'Where should I go for history?', 'tr' => 'Tarihi yerler önerir misin?', 'ar' => 'أين أذهب مع الأطفال؟'],
            'place_info' => ['en' => 'Tell me about Galata Tower', 'tr' => 'Ayasofya', 'ar' => 'حدثني عن آيا صوفيا'],
            'route' => ['en' => 'How do I go from Taksim to Kadikoy?', 'tr' => "Taksim'den Kadıköy'e nasıl giderim?", 'ar' => 'كيف أذهب من تقسيم إلى برج غلطة؟'],
            'plan' => ['en' => 'Plan a calm half day from Taksim', 'tr' => "Taksim'den tarih günü planla", 'ar' => 'خطط لنصف يوم تاريخي من السلطان أحمد'],
            'phrase' => ['en' => 'How do I say thank you?', 'tr' => '"Hesap lütfen" nasıl denir?', 'ar' => 'كيف أقول الحساب من فضلك بالتركي'],
            'fare' => ['en' => 'How much is a metro ticket?', 'tr' => 'Bilet fiyatı ne kadar?', 'ar' => 'كم سعر التذكرة؟'],
            'hours' => ['en' => 'Is the Grand Bazaar open on Sunday?', 'tr' => 'Kapalıçarşı açık mı?', 'ar' => 'هل آيا صوفيا مفتوح الآن؟'],
            'greeting' => ['en' => 'hello', 'tr' => 'merhaba', 'ar' => 'مرحبا'],
            'thanks' => ['en' => 'thanks!', 'tr' => 'teşekkürler', 'ar' => 'شكرا'],
            'help' => ['en' => 'what can you do', 'tr' => 'neler yapabilirsin', 'ar' => 'ماذا تستطيع أن تفعل'],
            'fallback' => ['en' => 'what is the weather tomorrow', 'tr' => 'yarın hava nasıl', 'ar' => 'ما حالة الطقس غدا'],
        ];

        foreach ($cases as $intent => $byLocale) {
            foreach ($byLocale as $locale => $message) {
                $this->assertSame($intent, $this->ask($message, $locale)->intent, "[{$locale}] {$message}");
            }
        }
    }

    public function test_reply_language_follows_the_app_language(): void
    {
        $this->assertStringContainsString('Here are some', $this->ask('history places', 'en')->text);
        $this->assertStringContainsString('هذه بعض الأماكن', $this->ask('history places', 'ar')->text);
        $this->assertStringContainsString('İşte bazı', $this->ask('history places', 'tr')->text);
    }

    public function test_place_names_in_any_language(): void
    {
        foreach (['Galata Tower', 'Galata Kulesi', 'برج غلطة', 'galata kulesi nedir', 'ما هو برج غلطة'] as $message) {
            $reply = $this->ask($message);
            $this->assertSame('place_info', $reply->intent, $message);
            $this->assertSame('galata-kulesi', $reply->cards[0]['slug'], $message);
        }
    }

    public function test_recommend_returns_up_to_3_places_of_the_mood(): void
    {
        $reply = $this->ask('where should I go with kids');

        $this->assertLessThanOrEqual(3, count($reply->cards));
        foreach ($reply->cards as $card) {
            $this->assertTrue(Place::where('slug', $card['slug'])->value('family_friendly'));
        }
    }

    public function test_route_equals_the_route_planner(): void
    {
        $reply = $this->ask('how do I go from Taksim to Galata Tower');

        $expected = app(RoutePlanner::class)->planBetween(
            Graph::hubKey(Hub::where('slug', 'taksim')->first()),
            Graph::placeKey(Place::where('slug', 'galata-kulesi')->first()),
            RoutePreference::Fastest,
        );

        $card = $reply->cards[0];
        $this->assertSame('route', $card['type']);
        $this->assertSame(Duration::format($expected->totalMinutes), $card['minutes']);
        $this->assertSame(Duration::format($expected->walkingMinutes), $card['walking']);
        $this->assertSame($expected->transfers, $card['transfers']);
        $this->assertCount(count($expected->legs), $card['legs']);
        $this->assertSame(route('driver.show', 'place:galata-kulesi'), $card['driver_url']);
    }

    public function test_route_direction_with_from_after_the_destination(): void
    {
        $card = $this->ask('how do I get to Kadikoy from Taksim')->cards[0];
        $this->assertSame('Taksim', $card['from']);
        $this->assertSame('Kadıköy', $card['to']);

        $card = $this->ask("Kadıköy'e Taksim'den nasıl giderim?", 'tr')->cards[0];
        $this->assertSame('Taksim', $card['from']);
    }

    public function test_route_preference_words(): void
    {
        $this->assertSame(RoutePreference::LeastWalking->label(), $this->ask('from Taksim to Kadikoy with less walking')->cards[0]['preference']);
        $this->assertSame(RoutePreference::Cheapest->label(), $this->ask('cheapest way from Taksim to Kadikoy')->cards[0]['preference']);
    }

    public function test_context_follow_up_how_do_i_get_there(): void
    {
        $r1 = $this->ask('How do I go from Taksim to Kadikoy?');
        $r2 = $this->ask('Tell me about Galata Tower', 'en', $r1->context);
        $r3 = $this->ask('and how do I get there?', 'en', $r2->context);

        $this->assertSame('route', $r3->intent);
        $this->assertSame('Taksim', $r3->cards[0]['from']);
        $this->assertSame('Galata Tower', $r3->cards[0]['to']);
    }

    public function test_follow_up_without_a_start_asks_where_from(): void
    {
        $r1 = $this->ask('Tell me about Galata Tower');
        $r2 = $this->ask('how do I get there?', 'en', $r1->context);

        $this->assertSame('route', $r2->intent);
        $this->assertSame([], $r2->cards);
        $this->assertStringContainsString('From where do you start?', $r2->text);
        $this->assertNotEmpty($r2->suggestions);
    }

    public function test_plan_links_to_the_plan_result(): void
    {
        $card = $this->ask('plan a full day of history from Sultanahmet')->cards[0];

        $this->assertSame('plan', $card['type']);
        $this->assertStringContainsString('/plan/result?', $card['url']);
        $this->assertStringContainsString('mood=history', $card['url']);
        $this->assertStringContainsString('time=full', $card['url']);
        $this->assertStringContainsString('from=hub%3Asultanahmet', $card['url']);
    }

    public function test_phrase_returns_only_the_best_matches(): void
    {
        $reply = $this->ask('كيف أقول الحساب من فضلك بالتركي', 'ar');

        $this->assertSame('Hesap, lütfen.', $reply->cards[0]['tr']);
        $this->assertCount(1, $reply->cards);
    }

    // ---------- Honesty ----------

    public function test_fallback_never_invents(): void
    {
        foreach (['who won the football match', 'best hotel in Istanbul', 'ما سعر الدولار اليوم'] as $message) {
            $reply = $this->ask($message, str_contains($message, 'ما') ? 'ar' : 'en');

            $this->assertSame('fallback', $reply->intent, $message);
            $this->assertSame([], $reply->cards, $message);
            $this->assertDoesNotMatchRegularExpression('/\d/u', $reply->text, $message);
            $this->assertCount(3, $reply->suggestions);
        }
    }

    public function test_fare_without_a_checked_fare_has_no_lira_number(): void
    {
        config(['tripmate.fare_try' => null, 'tripmate.fare_verified_at' => null]);

        foreach (['en' => 'how much is a ticket', 'tr' => 'bilet fiyatı', 'ar' => 'كم سعر التذكرة'] as $locale => $message) {
            $text = $this->ask($message, $locale)->text;
            $this->assertDoesNotMatchRegularExpression('/\d+([.,]\d+)?\s*(TL|lira|ليرة|₺)/iu', $text, $locale);
        }
    }

    public function test_fare_with_a_checked_fare_shows_it_with_the_date(): void
    {
        config(['tripmate.fare_try' => 27.5, 'tripmate.fare_verified_at' => '2026-12-01']);

        $text = $this->ask('ticket price')->text;
        $this->assertStringContainsString('27.5 TL', $text);
        $this->assertStringContainsString('2026-12-01', $text);
    }

    public function test_hours_never_claims_a_place_is_open(): void
    {
        $text = $this->ask('Is Topkapi Palace open today?')->text;

        $this->assertStringContainsString('does not check opening', $text);
        $this->assertDoesNotMatchRegularExpression('/\d{1,2}[:.]\d{2}/', $text);
    }

    public function test_assistant_is_chosen_in_config(): void
    {
        $this->assertInstanceOf(RuleBasedAssistant::class, app(AssistantInterface::class));

        config(['tripmate.assistant' => 'something-else']);
        $this->expectException(\InvalidArgumentException::class);
        app(AssistantInterface::class);
    }

    // ---------- Chat screen ----------

    public function test_chat_page_in_three_languages(): void
    {
        foreach (['ar' => 'المساعد', 'tr' => 'Asistan', 'en' => 'Assistant'] as $locale => $title) {
            $this->withSession(['locale' => $locale])->get('/assistant')
                ->assertOk()
                ->assertSee($title)
                ->assertSee('data-chat-log', false)
                ->assertSee(route('assistant.ask'), false);
        }
    }

    public function test_no_javascript_flow_keeps_the_conversation_in_the_session(): void
    {
        $this->withSession(['locale' => 'en'])->post('/assistant/ask', ['message' => 'Tell me about Galata Tower'])
            ->assertRedirect(route('assistant.show').'#chat-end');

        $this->get('/assistant')
            ->assertSee('Tell me about Galata Tower')
            ->assertSee('A medieval stone tower')
            ->assertSee('Clear chat');

        $this->post('/assistant/clear')->assertRedirect(route('assistant.show'));
        $this->get('/assistant')->assertDontSee('Tell me about Galata Tower');
    }

    public function test_javascript_flow_returns_html_in_json(): void
    {
        $this->withSession(['locale' => 'en'])
            ->postJson('/assistant/ask', ['message' => 'How do I go from Taksim to Kadikoy?'])
            ->assertOk()
            ->assertJsonPath('reply.intent', 'route')
            ->assertJson(fn ($json) => $json->where('html', fn ($html) => str_contains($html, 'class="msg msg-bot"'))->etc());
    }

    public function test_only_the_last_20_messages_are_kept(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->post('/assistant/ask', ['message' => "hello {$i}"]);
        }

        $this->assertCount(20, session('assistant.messages'));
    }

    public function test_message_length_is_validated(): void
    {
        $this->postJson('/assistant/ask', ['message' => str_repeat('a', 301)])->assertStatus(422);
        $this->postJson('/assistant/ask', ['message' => '   '])->assertStatus(422);
        $this->post('/assistant/ask', ['message' => ''])->assertRedirect(route('assistant.show'))->assertSessionHasErrors('message');
    }

    public function test_html_in_user_text_is_escaped(): void
    {
        $this->post('/assistant/ask', ['message' => '<script>alert(1)</script><b>bold</b>']);

        $html = $this->get('/assistant')->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>bold</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_throttle_30_messages_per_minute(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/assistant/ask', ['message' => 'hello'])->assertOk();
        }
        $this->postJson('/assistant/ask', ['message' => 'hello'])->assertStatus(429);
    }

    // ---------- Gaps ----------

    public function test_gaps_are_saved_without_personal_data(): void
    {
        // Only the question, its language and times — no user, no IP, no session.
        $columns = Schema::getColumnListing('assistant_gaps');
        sort($columns);
        $this->assertSame(['created_at', 'handled_at', 'id', 'locale', 'text'], $columns);

        $this->actingAs(User::factory()->create())
            ->withSession(['locale' => 'tr'])
            ->post('/assistant/ask', ['message' => 'yarın hava nasıl']);
        $this->post('/assistant/ask', ['message' => 'Tell me about Galata Tower']); // answered → not a gap

        $gap = AssistantGap::sole();
        $this->assertSame('yarın hava nasıl', $gap->text);
        $this->assertSame('tr', $gap->locale);
    }

    public function test_gaps_command_lists_the_most_frequent(): void
    {
        foreach (['weather tomorrow', 'Weather tomorrow!', 'football score'] as $text) {
            AssistantGap::create(['text' => $text, 'locale' => 'en']);
        }

        // "weather tomorrow" and "Weather tomorrow!" are grouped (one row, asked 2 times).
        $this->artisan('assistant:gaps')
            ->expectsOutputToContain('eather tomorrow')
            ->expectsOutputToContain('football score')
            ->assertSuccessful();
    }

    public function test_assistant_in_menus_and_on_home(): void
    {
        $html = $this->get('/assistant')->getContent();
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('assistant.show'), '#').'"\s+aria-current="page"#', $html);
        $this->assertStringContainsString('href="'.route('assistant.show').'"', $this->get('/')->getContent());
    }

    public function test_suggestion_chips_are_understood_in_every_language(): void
    {
        foreach (['en', 'tr', 'ar'] as $locale) {
            $route = $this->ask('How do I go from Taksim to Kadikoy?', $locale);
            app()->setLocale($locale);
            foreach ($route->suggestions as $chip) {
                $reply = $this->ask($chip, $locale, $route->context);
                $this->assertNotSame('fallback', $reply->intent, "[{$locale}] {$chip}");
                $this->assertNotSame('recommend', $reply->intent, "[{$locale}] {$chip}");
            }
        }
        app()->setLocale('en');
    }

    public function test_preference_only_follow_up_reuses_the_last_route(): void
    {
        $r1 = $this->ask('How do I go from Taksim to Kadikoy?');
        $r2 = $this->ask('and with less walking?', 'en', $r1->context);
        $r3 = $this->ask('أرخص؟', 'ar', $r1->context);

        $this->assertSame('route', $r2->intent);
        $this->assertSame(RoutePreference::LeastWalking->label(), $r2->cards[0]['preference']);
        $this->assertSame('route', $r3->intent);

        // Without a previous route it is NOT a route question.
        $this->assertNotSame('route', $this->ask('and with less walking?')->intent);
    }
}
