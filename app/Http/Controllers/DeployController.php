<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class DeployController extends Controller
{
    /**
     * Execute post-deploy maintenance tasks (clear caches, run migrations, link storage).
     */
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('app.deploy_secret');

        if (! is_string($secret) || $secret === '') {
            abort(404);
        }

        $token = (string) $request->header('X-Deploy-Token', '');

        if (! hash_equals($secret, $token)) {
            abort(403, 'Invalid deploy token.');
        }

        $outputs = [];

        Artisan::call('optimize:clear');
        $outputs['optimize_clear'] = trim(Artisan::output());

        Artisan::call('migrate', ['--force' => true]);
        $outputs['migrate'] = trim(Artisan::output());

        if (! file_exists(public_path('storage'))) {
            Artisan::call('storage:link');
            $outputs['storage_link'] = trim(Artisan::output());
        }

        return response()->json([
            'status' => 'ok',
            'outputs' => $outputs,
        ]);
    }
}
