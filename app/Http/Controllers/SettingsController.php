<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Settings/Index', [
            'appInfo' => [
                'name' => config('app.name', 'Kas Kelas'),
                'default_billing_amount' => (int) Setting::getValue('billing_amount', 2000),
                'debt_multiplier' => (int) Setting::getValue('debt_multiplier', 2),
            ],
        ]);
    }
}
