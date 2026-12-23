<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Automatic tests for register / login / logout.
 * Run them with:  php artisan test
 * They use a temporary in-memory database, so your real MySQL data is never touched.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $validUser = [
        'name' => 'Ali',
        'email' => 'Ali@Example.com',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ];

    public function test_register_and_login_pages_open(): void
    {
        $this->get('/register')->assertOk()->assertSee('name="password_confirmation"', false);
        $this->get('/login')->assertOk()->assertSee('name="remember"', false);
    }

    public function test_a_visitor_can_register(): void
    {
        $this->post('/register', $this->validUser)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
        // Email is saved in lowercase; the password is never stored as plain text.
        $this->assertDatabaseHas('users', ['email' => 'ali@example.com', 'name' => 'Ali']);
        $this->assertNotSame('secret123', User::first()->password);
    }

    public function test_register_saves_the_current_language(): void
    {
        $this->withSession(['locale' => 'tr'])->post('/register', $this->validUser);

        $this->assertSame('tr', User::first()->locale);
    }

    public function test_register_rejects_bad_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_error_messages_are_in_arabic(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->post('/register', [])
            ->assertSessionHasErrors(['name' => 'حقل الاسم مطلوب.']);
    }

    public function test_error_messages_are_in_turkish(): void
    {
        $this->withSession(['locale' => 'tr'])
            ->post('/register', [])
            ->assertSessionHasErrors(['email' => 'E-posta alanı zorunludur.']);
    }

    public function test_a_user_can_log_in(): void
    {
        $user = User::factory()->create(['password' => 'secret123', 'locale' => 'tr']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'))
            ->assertSessionHas('locale', 'tr'); // the app switches to the user's saved language

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_blocked_after_5_wrong_attempts(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        // Even the correct password is refused now, until the minute passes.
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logged_in_users_cannot_open_login_or_register(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect();
        $this->actingAs($user)->get('/register')->assertRedirect();
    }

    public function test_a_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_header_shows_the_user_name_when_logged_in(): void
    {
        $user = User::factory()->create(['name' => 'Zeynep']);

        $this->actingAs($user)->get('/')->assertSee('Zeynep')->assertSee(route('logout'));
    }
}
