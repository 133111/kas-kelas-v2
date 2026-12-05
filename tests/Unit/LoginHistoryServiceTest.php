<?php

namespace Tests\Unit;

use App\Models\LoginLog;
use App\Services\LoginHistoryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LoginHistoryServiceTest extends TestCase
{
    protected string $testLogPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testLogPath = storage_path('framework/testing/login-history-unit-test.txt');
        File::delete($this->testLogPath);
        config([
            'app.timezone' => 'Asia/Jakarta',
            'logging.login_history_path' => $this->testLogPath,
        ]);
    }

    protected function tearDown(): void
    {
        File::delete($this->testLogPath);

        parent::tearDown();
    }

    public function test_formats_terminal_line_with_timestamp_and_sanitizes_control_characters(): void
    {
        $service = new LoginHistoryService();

        $log = new LoginLog([
            'user_id' => 7,
            'username' => "bendahara\nadmin",
            'name' => 'Bendahara "Utama"',
            'role' => 'admin',
            'ip_address' => '192.168.1.10',
            'client_summary' => 'Chrome / Windows',
            'user_agent' => "Mozilla/5.0\r\nChrome/120.0",
        ]);

        $timestamp = Carbon::create(2026, 12, 5, 10, 30, 45, 'Asia/Jakarta');
        $line = $service->formatTerminalLine($log, $timestamp);

        $this->assertStringContainsString('[2026-12-05 10:30:45 WIB]', $line);
        $this->assertStringContainsString('[OK   ] AUTH::LOGIN_SUCCESS', $line);
        $this->assertStringContainsString('uid=#0007', $line);
        $this->assertStringContainsString('user="bendahara admin"', $line);
        $this->assertStringContainsString("name=\"Bendahara 'Utama'\"", $line);
        $this->assertStringContainsString('role=admin', $line);
        $this->assertStringContainsString('ip=192.168.1.10', $line);
        $this->assertStringContainsString('client="Chrome / Windows"', $line);
        $this->assertStringNotContainsString("\n", $line);
        $this->assertStringNotContainsString("\r", $line);
    }

    public function test_summarizes_common_user_agents(): void
    {
        $this->assertSame(
            'Chrome / Windows',
            LoginHistoryService::summarizeUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36')
        );
        $this->assertSame(
            'Edge / Windows',
            LoginHistoryService::summarizeUserAgent('Mozilla/5.0 (Windows NT 10.0) Chrome/120.0.0.0 Edg/120.0.0.0')
        );
        $this->assertSame(
            'Firefox / Linux',
            LoginHistoryService::summarizeUserAgent('Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0')
        );
        $this->assertSame(
            'Unknown Client',
            LoginHistoryService::summarizeUserAgent('')
        );
    }

    public function test_ensures_log_file_exists_and_reads_raw_log(): void
    {
        $service = new LoginHistoryService();

        $raw = $service->readRawLog();

        $this->assertFileExists($this->testLogPath);
        $this->assertSame('storage/framework/testing/login-history-unit-test.txt', $raw['path']);
        $this->assertStringContainsString('KAS KELAS :: LOGIN HISTORY LOG (TERMINAL STREAM)', $raw['content']);
        $this->assertGreaterThan(0, $raw['size_bytes']);
        $this->assertGreaterThanOrEqual(6, $raw['total_lines']);
    }
}
