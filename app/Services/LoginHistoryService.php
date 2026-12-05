<?php

namespace App\Services;

use App\Models\LoginLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class LoginHistoryService
{
    public function getLogPath(): string
    {
        return config('logging.login_history_path', storage_path('logs/login-history.txt'));
    }

    public function getRelativeLogPath(): string
    {
        $path = str_replace('\\', '/', $this->getLogPath());
        $base = rtrim(str_replace('\\', '/', base_path()), '/') . '/';

        if (str_starts_with($path, $base)) {
            return substr($path, strlen($base));
        }

        return 'storage/logs/login-history.txt';
    }

    public function record(User $user, Request $request): LoginLog
    {
        $timezone = config('app.timezone') ?: 'Asia/Jakarta';
        $loggedInAt = now()->timezone($timezone);
        $ipAddress = $request->ip() ?: 'unknown';
        $userAgent = (string) ($request->userAgent() ?: 'unknown');
        $clientSummary = self::summarizeUserAgent($userAgent);

        $loginLog = LoginLog::create([
            'user_id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'role' => $user->role ?? 'wali_kelas',
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'client_summary' => $clientSummary,
            'logged_in_at' => $loggedInAt,
        ]);

        $this->appendTerminalLine($loginLog, $loggedInAt);

        return $loginLog;
    }

    public function ensureLogFileExists(): string
    {
        $path = $this->getLogPath();
        File::ensureDirectoryExists(dirname($path));

        if (! File::exists($path) || File::size($path) === 0) {
            $timezone = config('app.timezone') ?: 'Asia/Jakarta';
            $header = implode(PHP_EOL, [
                str_repeat('=', 120),
                '  KAS KELAS :: LOGIN HISTORY LOG (TERMINAL STREAM)',
                '  File      : ' . $this->getRelativeLogPath(),
                '  Timezone  : ' . $timezone,
                '  Format    : [TIMESTAMP] [LEVEL] EVENT  uid  user  role  ip  client  ua',
                str_repeat('=', 120),
                '',
            ]);

            file_put_contents($path, $header, LOCK_EX);
        }

        return $path;
    }

    public function formatTerminalLine(LoginLog $log, ?CarbonInterface $timestamp = null): string
    {
        $timezone = config('app.timezone') ?: 'Asia/Jakarta';
        $time = ($timestamp ?? $log->logged_in_at ?? now())->copy()->timezone($timezone);

        $formattedTime = $time->format('Y-m-d H:i:s T');
        $uid = $log->user_id ? '#' . str_pad((string) $log->user_id, 4, '0', STR_PAD_LEFT) : '#----';
        $username = $this->sanitizeValue($log->username);
        $name = $this->sanitizeValue($log->name);
        $role = str_pad($this->sanitizeValue($log->role), 10);
        $ip = str_pad($this->sanitizeValue($log->ip_address ?: 'unknown'), 15);
        $client = $this->sanitizeValue($log->client_summary ?: 'Unknown');
        $ua = Str::limit($this->sanitizeValue($log->user_agent ?: 'unknown'), 140);

        return sprintf(
            '[%s] [OK   ] AUTH::LOGIN_SUCCESS  uid=%s  user="%s"  name="%s"  role=%s  ip=%s  client="%s"  ua="%s"',
            $formattedTime,
            $uid,
            $username,
            $name,
            $role,
            $ip,
            $client,
            $ua
        );
    }

    public function readRawLog(int $maxLines = 250): array
    {
        $path = $this->ensureLogFileExists();
        $raw = File::get($path);
        $lines = preg_split("/\r\n|\n|\r/", rtrim($raw, "\r\n")) ?: [];
        $totalLines = count($lines);

        if ($totalLines > $maxLines) {
            $headerLines = array_slice($lines, 0, 6);
            $tailLines = array_slice($lines, -($maxLines - 6));
            $displayLines = array_merge(
                $headerLines,
                ['... (' . ($totalLines - count($headerLines) - count($tailLines)) . ' baris lama disembunyikan) ...'],
                $tailLines
            );
        } else {
            $displayLines = $lines;
        }

        return [
            'path' => $this->getRelativeLogPath(),
            'size_bytes' => File::size($path),
            'total_lines' => $totalLines,
            'content' => implode(PHP_EOL, $displayLines),
        ];
    }

    public static function summarizeUserAgent(?string $userAgent): string
    {
        $ua = (string) $userAgent;
        if ($ua === '' || $ua === 'unknown') {
            return 'Unknown Client';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/'), str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Edg/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            str_contains($ua, 'curl/') => 'cURL',
            str_contains($ua, 'Symfony') => 'Test Client',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Macintosh'), str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return "{$browser} / {$os}";
    }

    private function appendTerminalLine(LoginLog $log, CarbonInterface $timestamp): void
    {
        $path = $this->ensureLogFileExists();
        $line = $this->formatTerminalLine($log, $timestamp);

        file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    private function sanitizeValue(?string $value): string
    {
        $clean = str_replace(["\r", "\n", '"'], [' ', ' ', "'"], (string) $value);

        return trim($clean);
    }
}
