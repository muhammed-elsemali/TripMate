<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for choosing the app language.
 */
class LocaleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Check the <html> tag itself. (Searching the whole page is not enough:
     * the language menu also contains lang="ar" dir="rtl" on its Arabic link.)
     */
    private function assertHtmlLocale($response, string $lang, string $dir): void
    {
        $this->assertMatchesRegularExpression(
            '/<html lang="'.$lang.'" dir="'.$dir.'">/',
            $response->getContent(),
            "Expected the page language to be {$lang} ({$dir})."
        );
    }

    public function test_arabic_is_the_default_and_right_to_left(): void
    {
        // No supported browser language at all (test requests send "en-us" unless we override it).
        $this->assertHtmlLocale($this->get('/', ['Accept-Language' => '']), 'ar', 'rtl');
    }

    public function test_unsupported_browser_language_falls_back_to_arabic(): void
    {
        $this->assertHtmlLocale($this->get('/', ['Accept-Language' => 'fr-FR,fr;q=0.9']), 'ar', 'rtl');
    }

    public function test_browser_language_is_used_when_supported(): void
    {
        $this->assertHtmlLocale($this->get('/', ['Accept-Language' => 'tr-TR,tr;q=0.9']), 'tr', 'ltr');
        $this->assertHtmlLocale($this->get('/', ['Accept-Language' => 'fr-FR,en;q=0.8']), 'en', 'ltr');
    }

    public function test_menu_choice_wins_over_browser_language(): void
    {
        $this->get('/lang/en');

        $this->assertHtmlLocale($this->get('/', ['Accept-Language' => 'tr']), 'en', 'ltr');
    }

    public function test_unknown_language_returns_404(): void
    {
        $this->get('/lang/xx')->assertNotFound();
    }

    public function test_language_choice_is_saved_for_logged_in_users(): void
    {
        $user = User::factory()->create(['locale' => 'ar']);

        $this->actingAs($user)->get('/lang/tr');

        $this->assertSame('tr', $user->fresh()->locale);
    }

    public function test_switching_language_returns_to_the_same_page(): void
    {
        $this->get('/lang/tr', ['Referer' => url('/login')])->assertRedirect(url('/login'));
    }

    public function test_switching_language_never_redirects_to_another_site(): void
    {
        $this->get('/lang/en', ['Referer' => 'http://localhost.evil.com/'])->assertRedirect(route('home'));
        $this->get('/lang/en', ['Referer' => url('/offline')])->assertRedirect(route('home'));
    }
}
