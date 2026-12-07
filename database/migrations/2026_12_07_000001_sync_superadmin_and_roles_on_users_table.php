<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure existing 'XII TKJ 1' account is promoted to superadmin with synced password
        DB::table('users')
            ->where('username', 'XII TKJ 1')
            ->update([
                'role' => 'superadmin',
                'password' => Hash::make('12tekaje1'),
            ]);

        // Normalize any legacy roles ('guru', 'wali_kelas', etc.) to 'admin'
        DB::table('users')
            ->where('role', '!=', 'superadmin')
            ->update(['role' => 'admin']);
    }

    public function down(): void
    {
        // No destructive rollback needed
    }
};
