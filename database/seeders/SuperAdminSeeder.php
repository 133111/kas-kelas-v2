<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Ensure the sole superadmin account exists and stays synchronized.
     * Can be run standalone as a backup recovery:
     * php artisan db:seed --class=SuperAdminSeeder
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'XII TKJ 1'],
            [
                'name' => 'XII TKJ 1',
                'password' => Hash::make('12tekaje1'),
                'role' => 'superadmin',
            ]
        );
    }
}
