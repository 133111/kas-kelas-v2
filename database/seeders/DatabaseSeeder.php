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
        $this->call([
            SuperAdminSeeder::class,
        ]);

        User::firstOrCreate(
            ['username' => 'bendahara'],
            [
                'name' => 'Bendahara Kelas',
                'password' => Hash::make('bendahara123'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['username' => 'guru'],
            [
                'name' => 'Guru / Wali Kelas',
                'password' => Hash::make('guru123'),
                'role' => 'guru',
            ]
        );

        $this->call([
            StudentSeeder::class,
            SettingSeeder::class,
        ]);
    }
}
