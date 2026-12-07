<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTurnstileSuccess(string $hostname = 'hannxyz.my.id'): void
    {
        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => $hostname,
            ], 200),
        ]);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        config(['services.turnstile.site_key' => 'test-site-key']);

        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Auth/Login')
            ->where('turnstileSiteKey', 'test-site-key')
        );
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $this->fakeTurnstileSuccess();
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
                && $request['secret'] === 'test-secret-key'
                && $request['response'] === 'valid-turnstile-token'
                && ! empty($request['remoteip']);
        });
    }

    public function test_seeded_admin_user_can_authenticate(): void
    {
        $this->fakeTurnstileSuccess();
        $this->seed();

        $response = $this->post('/login', [
            'username' => 'XII TKJ 1',
            'password' => '12tekaje1',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $this->assertAuthenticated();
        $this->assertSame('superadmin', auth()->user()->role);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $this->fakeTurnstileSuccess();
        $user = User::factory()->create();

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $this->assertGuest();
    }

    public function test_login_requires_turnstile_response(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('cf-turnstile-response');
    }

    public function test_login_fails_when_turnstile_verification_fails(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret-key']);
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'username' => $user->username,
            'password' => 'password',
            'cf-turnstile-response' => 'invalid-token',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('cf-turnstile-response');
    }

    public function test_login_fails_when_turnstile_hostname_does_not_match_in_non_local_environment(): void
    {
        $this->fakeTurnstileSuccess('evil.example.com');
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'username' => $user->username,
            'password' => 'password',
            'cf-turnstile-response' => 'valid-token-wrong-host',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('cf-turnstile-response');
    }

    public function test_login_allows_localhost_hostname_in_local_environment(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        app()->detectEnvironment(fn () => 'local');
        $this->fakeTurnstileSuccess('localhost');
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
            'cf-turnstile-response' => 'valid-local-token',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }
}
