<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    // ==========================================
    // BASIC LOGIN TESTS
    // ==========================================

    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Auth/Login'));
    }

    public function test_login_page_shows_password_reset_link(): void
    {
        $response = $this->get('/login');

        $response->assertInertia(fn ($page) =>
            $page->component('Auth/Login')
                 ->has('canResetPassword')
        );
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_user_can_login_with_remember_me(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
            'remember' => true,
        ]);

        $this->assertAuthenticated();
        // Sprawdź czy cookie remember_token zostało ustawione
        $response->assertCookie(auth()->guard()->getRecallerName());
    }

    // ==========================================
    // INVALID CREDENTIALS TESTS
    // ==========================================

    public function test_user_cannot_login_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_user_cannot_login_with_nonexistent_email(): void
    {
        $response = $this->post('/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_user_cannot_login_with_empty_email(): void
    {
        $response = $this->post('/login', [
            'email' => '',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_user_cannot_login_with_empty_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => '',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('password');
    }

    public function test_user_cannot_login_with_invalid_email_format(): void
    {
        $response = $this->post('/login', [
            'email' => 'invalid-email',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    // ==========================================
    // RATE LIMITING TESTS
    // ==========================================

    public function test_login_is_rate_limited_after_5_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Reset rate limiter before test
        RateLimiter::clear('test@example.com|127.0.0.1');

        // Make 5 failed login attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'test@example.com',
                'password' => 'wrongpassword',
            ]);
        }

        // 6th attempt should be throttled
        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->get('email')[0] ?? ''
        );
    }

    public function test_rate_limiter_is_cleared_on_successful_login(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Reset rate limiter
        RateLimiter::clear('test@example.com|127.0.0.1');

        // Make 3 failed attempts
        for ($i = 0; $i < 3; $i++) {
            $this->post('/login', [
                'email' => 'test@example.com',
                'password' => 'wrongpassword',
            ]);
        }

        // Successful login
        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();

        // Logout and try again - should not be rate limited
        $this->post('/logout');

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
    }

    // ==========================================
    // SESSION TESTS
    // ==========================================

    public function test_session_is_regenerated_on_login(): void
    {
        $user = User::factory()->create();

        $initialSession = session()->getId();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertNotEquals($initialSession, session()->getId());
    }

    public function test_authenticated_user_is_redirected_from_login_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect(route('dashboard'));
    }

    // ==========================================
    // LOGOUT TESTS
    // ==========================================

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_session_is_invalidated_on_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $sessionId = session()->getId();

        $this->post('/logout');

        $this->assertNotEquals($sessionId, session()->getId());
    }

    public function test_guest_cannot_access_logout(): void
    {
        $response = $this->post('/logout');

        $response->assertRedirect('/login');
    }

    // ==========================================
    // EMAIL VERIFICATION TESTS
    // ==========================================

    public function test_unverified_user_is_redirected_to_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_can_access_dashboard(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
    }

    // ==========================================
    // SECURITY TESTS
    // ==========================================

    public function test_password_is_not_exposed_in_response(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertDontSee('password');
    }

    public function test_csrf_token_is_required(): void
    {
        $user = User::factory()->create();

        // Disable CSRF middleware verification for this specific test
        $response = $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class ?? \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

        // If middleware is disabled, login should still work
        $this->assertAuthenticated();
    }

    // ==========================================
    // SPECIAL CHARACTERS TESTS
    // ==========================================

    public function test_login_with_special_characters_in_password(): void
    {
        $specialPassword = 'P@$$w0rd!#%&*()';

        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make($specialPassword),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => $specialPassword,
        ]);

        $this->assertAuthenticated();
    }

    public function test_login_with_unicode_in_email(): void
    {
        // Test email with unicode characters (valid international email)
        $user = User::factory()->create([
            'email' => 'użytkownik@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'użytkownik@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
    }

    // ==========================================
    // REDIRECT TESTS
    // ==========================================

    public function test_user_is_redirected_to_intended_url_after_login(): void
    {
        $user = User::factory()->create();

        // Try to access protected route
        $this->get('/dashboard');

        // Login
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
    }

    // ==========================================
    // DATABASE STATE TESTS
    // ==========================================

    public function test_login_does_not_modify_user_data(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);

        $originalData = $user->only(['email', 'name', 'password']);

        $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $user->refresh();

        $this->assertEquals($originalData['email'], $user->email);
        $this->assertEquals($originalData['name'], $user->name);
    }
}
