<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\LoginHistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'turnstileSiteKey' => config('services.turnstile.site_key'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, LoginHistoryService $loginHistory): RedirectResponse
    {
        if (! $this->verifyTurnstile($request)) {
            return back()
                ->withErrors([
                    'cf-turnstile-response' => 'Verifikasi keamanan Turnstile gagal. Silakan coba lagi.',
                ])
                ->onlyInput('username', 'remember');
        }

        $request->authenticate();

        $request->session()->regenerate();

        $loginHistory->record($request->user(), $request);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Verify the Cloudflare Turnstile token against siteverify API.
     */
    private function verifyTurnstile(Request $request): bool
    {
        try {
            $http = Http::asForm()->timeout(10);

            if (app()->environment('local') && ! ini_get('curl.cainfo') && ! ini_get('openssl.cafile')) {
                $http = $http->withoutVerifying();
            }

            $response = $http->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $request->input('cf-turnstile-response'),
                'remoteip' => $request->ip(),
            ]);
        } catch (Throwable) {
            return false;
        }

        $result = $response->json();

        if (! $response->successful() || ! is_array($result)) {
            return false;
        }

        if (($result['success'] ?? false) !== true) {
            return false;
        }

        if (! app()->environment('local') && ($result['hostname'] ?? null) !== 'hannxyz.my.id') {
            return false;
        }

        return true;
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
