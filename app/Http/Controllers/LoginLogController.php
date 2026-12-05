<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Services\LoginHistoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LoginLogController extends Controller
{
    public function index(Request $request, LoginHistoryService $loginHistory): Response
    {
        $timezone = config('app.timezone') ?: 'Asia/Jakarta';
        $query = LoginLog::query();

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('client_summary', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest('logged_in_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(function (LoginLog $log) use ($loginHistory, $timezone) {
                $time = $log->logged_in_at->copy()->timezone($timezone);

                return [
                    'id' => $log->id,
                    'user_id' => $log->user_id,
                    'uid' => $log->user_id ? '#' . str_pad((string) $log->user_id, 4, '0', STR_PAD_LEFT) : '#----',
                    'username' => $log->username,
                    'name' => $log->name,
                    'role' => $log->role,
                    'ip_address' => $log->ip_address ?: 'unknown',
                    'client_summary' => $log->client_summary ?: 'Unknown Client',
                    'user_agent' => $log->user_agent ?: 'unknown',
                    'timestamp' => $time->format('Y-m-d H:i:s T'),
                    'date_label' => $time->translatedFormat('d M Y, H:i:s'),
                    'relative_time' => $time->diffForHumans(),
                    'terminal_line' => $loginHistory->formatTerminalLine($log, $time),
                ];
            });

        $todayStart = now()->timezone($timezone)->startOfDay();
        $todayEnd = now()->timezone($timezone)->endOfDay();

        $latest = LoginLog::latest('logged_in_at')->latest('id')->first();

        return Inertia::render('LoginLogs/Index', [
            'logs' => $logs,
            'filters' => $request->only(['search']),
            'stats' => [
                'total_logins' => LoginLog::count(),
                'today_logins' => LoginLog::whereBetween('logged_in_at', [$todayStart, $todayEnd])->count(),
                'unique_users' => LoginLog::distinct('username')->count('username'),
                'latest_login' => $latest ? [
                    'username' => $latest->username,
                    'timestamp' => $latest->logged_in_at->copy()->timezone($timezone)->format('Y-m-d H:i:s T'),
                ] : null,
            ],
            'rawLog' => $loginHistory->readRawLog(),
        ]);
    }

    public function download(LoginHistoryService $loginHistory): BinaryFileResponse
    {
        $path = $loginHistory->ensureLogFileExists();

        return response()->download($path, 'login-history.txt', [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
