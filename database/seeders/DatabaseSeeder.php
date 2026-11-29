<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::create([
            'name' => 'XII TKJ 1',
            'username' => 'XII TKJ 1',
            'password' => Hash::make('impen ngawi'),
            'role' => 'admin',
        ]);

        $this->call([
            StudentSeeder::class,
            SettingSeeder::class,
        ]);
    }
}
