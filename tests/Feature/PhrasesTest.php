<?php

namespace Tests\Feature;

use App\Enums\PhraseCategory;
use App\Models\Phrase;
use App\Support\SearchText;
use Database\Seeders\PhraseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Travel phrases: data, page, search, offline copies.
 */
class PhrasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PhraseSeeder::class);
    }

    // ---------- Data ----------

    public function test_between_45_and_80_phrases_with_unique_slugs(): void
    {
        $count = Phrase::count();
        $this->assertGreaterThanOrEqual(45, $count);
        $this->assertLessThanOrEqual(80, $count); // 59 general + 10 airport
        $this->assertSame($count, Phrase::distinct()->count('slug'));

        // The data file itself has no duplicate slugs (the seeder would silently merge them).
        $slugs = collect(require database_path('seeders/data/phrases.php'))->flatten(1)->pluck(0);
        $this->assertSame($slugs->count(), $slugs->unique()->count(), 'Duplicate slug in phrases.php');
    }

    public function test_every_category_has_phrases_and_every_phrase_has_all_texts(): void
    {
        foreach (PhraseCategory::cases() as $category) {
            $this->assertTrue(Phrase::where('category', $category)->exists(), "No phrases in {$category->value}");
        }

        foreach (Phrase::all() as $phrase) {
            foreach (['text_tr', 'text_ar', 'text_en', 'pronunciation_ar', 'pronunciation_en'] as $field) {
                $this->assertNotEmpty(trim((string) $phrase->{$field}), "{$phrase->slug}: {$field} is empty");
            }
            // Arabic texts really contain Arabic letters; Turkish/English texts do not.
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $phrase->text_ar, $phrase->slug);
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $phrase->pronunciation_ar, $phrase->slug);
            $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $phrase->text_tr, $phrase->slug);
            $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $phrase->text_en, $phrase->slug);
        }
    }

    public function test_no_prices_or_opening_hours_in_phrases(): void
    {
        foreach (Phrase::all() as $phrase) {
            $this->assertDoesNotMatchRegularExpression('/\d+\s*(TL|₺|lira)|\d{1,2}[:.]\d{2}/iu', $phrase->text_tr.' '.$phrase->text_en, $phrase->slug);
        }
    }

    // ---------- Page ----------

    public function test_page_in_all_three_languages_for_guests(): void
    {
        $expect = [
            'ar' => ['عبارات السفر', 'الأساسيات', 'شكراً.', 'النطق (تقريبي):', 'تَشَكّور إيدَريم'],
            'tr' => ['Seyahat ifadeleri', 'Temel ifadeler', 'Okunuşu (yaklaşık):', 'teh-shek-kewr eh-deh-rim'],
            'en' => ['Travel phrases', 'Basics', 'Thank you.', 'Say it (approx.):', 'teh-shek-kewr eh-deh-rim'],
        ];

        foreach ($expect as $locale => $texts) {
            $response = $this->withSession(['locale' => $locale])->get('/phrases')->assertOk();
            $response->assertSee('Teşekkür ederim.')->assertSee('lang="tr" dir="ltr"', false);
            foreach ($texts as $text) {
                $response->assertSee($text);
            }
            $this->assertSame(Phrase::count(), substr_count($response->getContent(), 'class="phrase-card"'));
        }
    }

    public function test_lang_in_the_url_works_for_one_page_without_changing_the_session(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/phrases?lang=tr')->assertSee('<html lang="tr"', false);
        $this->assertSame('ar', session('locale'));
    }

    public function test_switching_language_drops_lang_from_the_url(): void
    {
        $this->get('/lang/en', ['Referer' => url('/phrases?lang=tr')])->assertRedirect(url('/phrases'));
    }

    public function test_emergency_112_note_appears(): void
    {
        $this->withSession(['locale' => 'en'])->get('/phrases')
            ->assertSee('data-emergency-note', false)
            ->assertSee('112')
            ->assertSee('check before you travel');
    }

    public function test_listen_show_and_favorite_buttons(): void
    {
        $html = $this->withSession(['locale' => 'en'])->get('/phrases')->getContent();

        $this->assertStringContainsString('data-speak="Merhaba." data-rate="1"', $html);
        $this->assertStringContainsString('data-speak="Merhaba." data-rate="0.7"', $html);
        $this->assertStringContainsString('href="#show-hello"', $html);
        $this->assertStringContainsString('id="show-hello" class="say-big"', $html);
        $this->assertStringContainsString('data-fav="hello"', $html);
        $this->assertStringContainsString('data-audio-note hidden', $html);
    }

    // ---------- Search ----------

    public function test_search_finds_turkish_with_and_without_turkish_letters(): void
    {
        foreach (['Teşekkür', 'tesekkur', 'TEŞEKKÜR'] as $q) {
            $this->withSession(['locale' => 'en'])->get('/phrases?q='.urlencode($q))
                ->assertSee('Teşekkür ederim.')
                ->assertDontSee('Merhaba.');
        }

        $this->get('/phrases?q='.urlencode('cay'))->assertSee('Bir çay, lütfen.');
        $this->get('/phrases?q='.urlencode('ilac'))->assertDontSee('Merhaba.'); // no match, nothing else
    }

    public function test_search_finds_arabic_and_english(): void
    {
        $this->get('/phrases?q='.urlencode('شكرا'))->assertSee('Teşekkür ederim.');           // without tanween
        $this->get('/phrases?q='.urlencode('صيدلية'))->assertSee('En yakın eczane nerede?');
        $this->get('/phrases?q=bill')->assertSee('Hesap, lütfen.')->assertDontSee('Merhaba.');
    }

    public function test_empty_search_result(): void
    {
        $this->withSession(['locale' => 'en'])->get('/phrases?q=zzzzzz')
            ->assertOk()
            ->assertSee('No phrase found')
            ->assertSee('Show all phrases');
    }

    public function test_search_normalizer(): void
    {
        $this->assertSame('tesekkur ederim', SearchText::normalize('Teşekkür ederim.'));
        $this->assertSame('istanbul', SearchText::normalize('İSTANBUL'));
        $this->assertSame('شكرا', SearchText::normalize('شُكراً'));
        $this->assertSame('ماء', SearchText::normalize('ماء'));
    }

    // ---------- Menus + offline ----------

    public function test_phrases_in_menus_and_on_home(): void
    {
        $this->seed(); // home needs places
        $html = $this->get('/phrases')->getContent();
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('phrases.index'), '#').'"\s+aria-current="page"#', $html);
        $this->assertStringContainsString('href="'.route('phrases.index').'"', $this->get('/')->getContent());
    }

    public function test_service_worker_precaches_the_three_languages(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        foreach (['ar', 'tr', 'en'] as $lang) {
            $this->assertStringContainsString("'/phrases?lang={$lang}'", $sw);
            $this->get("/phrases?lang={$lang}")->assertOk(); // the precached URLs really work
        }
    }

    public function test_hidden_attribute_always_wins_in_css(): void
    {
        // Without this rule, ".btn { display: inline-flex }" would show buttons marked hidden.
        $this->assertStringContainsString('[hidden] { display: none !important; }', file_get_contents(public_path('css/app.css')));
    }
}
