<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->where('key', 'debt_multiplier')
                ->update(['value' => '1']);
        }

        if (! Schema::hasTable('debts') || ! Schema::hasTable('billing_sessions')) {
            return;
        }

        $hasAkumulasiUsed = Schema::hasTable('payments') && Schema::hasColumn('payments', 'akumulasi_used');

        // Deduplicate unsettled debts for the same (student_id, billing_session_id)
        $duplicates = DB::table('debts')
            ->select('student_id', 'billing_session_id', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as total'))
            ->where('is_settled', false)
            ->groupBy('student_id', 'billing_session_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            DB::table('debts')
                ->where('student_id', $dup->student_id)
                ->where('billing_session_id', $dup->billing_session_id)
                ->where('is_settled', false)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }

        // Normalize unsettled debt amounts to 1x billing session amount minus partial akumulasi
        $sessionAmounts = DB::table('billing_sessions')->pluck('amount_per_student', 'id');

        $unsettledDebts = DB::table('debts')
            ->where('is_settled', false)
            ->get();

        foreach ($unsettledDebts as $debt) {
            if (! isset($sessionAmounts[$debt->billing_session_id])) {
                continue;
            }

            $sessionAmount = (int) $sessionAmounts[$debt->billing_session_id];
            $partialAkumulasi = 0;

            if ($hasAkumulasiUsed) {
                $partialAkumulasi = (int) DB::table('payments')
                    ->where('billing_session_id', $debt->billing_session_id)
                    ->where('student_id', $debt->student_id)
                    ->value('akumulasi_used');
            }

            $expectedAmount = max(0, $sessionAmount - $partialAkumulasi);

            if ($expectedAmount === 0) {
                DB::table('debts')->where('id', $debt->id)->delete();
                continue;
            }

            if ((int) $debt->amount !== $expectedAmount) {
                DB::table('debts')
                    ->where('id', $debt->id)
                    ->update(['amount' => $expectedAmount]);
            }
        }
    }

    public function down(): void
    {
        // Data normalization is intentionally non-reversible.
    }
};
