<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_sends_the_safety_headers(): void
    {
        foreach (['/', '/places', '/phrases', '/login', '/does-not-exist'] as $url) {
            $response = $this->get($url);
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
            $this->assertStringContainsString('screen-wake-lock=(self)', $response->headers->get('Permissions-Policy'));
        }
    }

    public function test_no_content_security_policy_that_could_break_fonts_or_inline_styles(): void
    {
        $this->get('/')->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_session_cookie_is_httponly_and_lax(): void
    {
        $cookie = collect($this->get('/')->headers->getCookies())
            ->first(fn ($c) => $c->getName() === config('session.cookie'));

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', strtolower($cookie->getSameSite()));
    }

    public function test_session_cookie_is_secure_over_https(): void
    {
        $cookie = collect($this->get('https://localhost/')->headers->getCookies())
            ->first(fn ($c) => $c->getName() === config('session.cookie'));

        $this->assertTrue($cookie->isSecure());
    }

    public function test_register_form_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/register', ['name' => 'x'])->assertStatus(302);
        }
        $this->post('/register', ['name' => 'x'])->assertStatus(429);
    }

    public function test_login_form_is_rate_limited_per_ip(): void
    {
        // Different emails each time, so only the per-IP limit can stop it.
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => "u$i@example.com", 'password' => 'wrong-pass'])->assertStatus(302);
        }
        $this->post('/login', ['email' => 'u99@example.com', 'password' => 'wrong-pass'])->assertStatus(429);
    }

    public function test_seeding_creates_no_users_and_no_admins(): void
    {
        $this->seed();

        $this->assertSame(0, User::count(), 'Seeders must never create demo users or admins.');
    }

    public function test_is_admin_cannot_be_set_through_registration(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'is_admin' => 1,
        ]);

        $user = User::where('email', 'sneaky@example.com')->first();
        $this->assertNotNull($user);
        $this->assertFalse((bool) $user->is_admin);
    }
}
