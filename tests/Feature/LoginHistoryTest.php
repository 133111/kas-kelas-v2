<?php

namespace Tests\Feature;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected string $testLogPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testLogPath = storage_path('framework/testing/login-history-test.txt');
        File::delete($this->testLogPath);
        config([
            'logging.login_history_path' => $this->testLogPath,
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => 'hannxyz.my.id',
            ], 200),
        ]);
    }

    protected function tearDown(): void
    {
        File::delete($this->testLogPath);

        parent::tearDown();
    }

    public function test_successful_login_records_database_and_terminal_text_log(): void
    {
        $user = User::factory()->create([
            'name' => 'Bendahara Kelas',
            'username' => 'bendahara',
            'role' => 'admin',
        ]);

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0',
        ])->post('/login', [
            'username' => 'bendahara',
            'password' => 'password',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('login_logs', [
            'user_id' => $user->id,
            'username' => 'bendahara',
            'name' => 'Bendahara Kelas',
            'role' => 'admin',
            'client_summary' => 'Chrome / Windows',
        ]);

        $this->assertFileExists($this->testLogPath);
        $content = File::get($this->testLogPath);

        $this->assertStringContainsString('KAS KELAS :: LOGIN HISTORY LOG (TERMINAL STREAM)', $content);
        $this->assertStringContainsString('[OK   ] AUTH::LOGIN_SUCCESS', $content);
        $this->assertStringContainsString('user="bendahara"', $content);
        $this->assertStringContainsString('client="Chrome / Windows"', $content);
    }

    public function test_failed_login_does_not_record_login_history(): void
    {
        User::factory()->create([
            'username' => 'bendahara',
        ]);

        $this->post('/login', [
            'username' => 'bendahara',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $this->assertGuest();
        $this->assertDatabaseCount('login_logs', 0);
        $this->assertFileDoesNotExist($this->testLogPath);
    }

    public function test_authenticated_user_can_view_and_filter_login_logs_page(): void
    {
        $user = User::factory()->create([
            'name' => 'XII TKJ 1',
            'username' => 'XII TKJ 1',
            'role' => 'superadmin',
        ]);

        $this->post('/login', [
            'username' => 'XII TKJ 1',
            'password' => 'password',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $response = $this->actingAs($user)->get('/login-logs');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('LoginLogs/Index')
            ->has('logs.data', 1)
            ->where('stats.total_logins', 1)
            ->where('rawLog.path', 'storage/framework/testing/login-history-test.txt')
        );

        $filtered = $this->actingAs($user)->get('/login-logs?search=nonexistent-user');
        $filtered->assertStatus(200);
        $filtered->assertInertia(fn ($page) => $page
            ->component('LoginLogs/Index')
            ->has('logs.data', 0)
        );
    }

    public function test_authenticated_user_can_download_plain_text_login_log(): void
    {
        $user = User::factory()->create([
            'username' => 'XII TKJ 1',
            'role' => 'superadmin',
        ]);

        LoginLog::create([
            'user_id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'role' => $user->role,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'client_summary' => 'Test Client',
            'logged_in_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/login-logs/download');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
    }

    public function test_guest_cannot_access_login_logs(): void
    {
        $this->get('/login-logs')->assertRedirect('/login');
        $this->get('/login-logs/download')->assertRedirect('/login');
    }

    public function test_non_superadmin_cannot_access_login_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($admin)->get('/login-logs')->assertForbidden();
        $this->actingAs($admin)->get('/login-logs/download')->assertForbidden();
        $this->actingAs($guru)->get('/login-logs')->assertForbidden();
        $this->actingAs($guru)->get('/login-logs/download')->assertForbidden();
    }
}
