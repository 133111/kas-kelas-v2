<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('students')) {
            return;
        }

        $duplicateAbsens = DB::table('students')
            ->select('nomor_absen')
            ->groupBy('nomor_absen')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('nomor_absen');

        if ($duplicateAbsens->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($duplicateAbsens) {
            foreach ($duplicateAbsens as $absen) {
                $group = DB::table('students')
                    ->where('nomor_absen', $absen)
                    ->orderBy('id')
                    ->get();

                $primary = $group->first();
                $latest = $group->last();

                if ($latest && $latest->id !== $primary->id && $latest->name !== $primary->name) {
                    DB::table('students')
                        ->where('id', $primary->id)
                        ->update(['name' => $latest->name]);
                }

                foreach ($group->slice(1) as $dup) {
                    // Merge akumulasi if present on duplicate
                    if (Schema::hasTable('akumulasi')) {
                        $dupAkumulasi = DB::table('akumulasi')->where('student_id', $dup->id)->first();
                        if ($dupAkumulasi) {
                            $primaryAkumulasi = DB::table('akumulasi')->where('student_id', $primary->id)->first();
                            if ($primaryAkumulasi) {
                                DB::table('akumulasi')->where('id', $primaryAkumulasi->id)->update([
                                    'total_bayar' => (int) $primaryAkumulasi->total_bayar + (int) $dupAkumulasi->total_bayar,
                                    'sisa_saldo' => (int) $primaryAkumulasi->sisa_saldo + (int) $dupAkumulasi->sisa_saldo,
                                ]);
                                DB::table('akumulasi')->where('id', $dupAkumulasi->id)->delete();
                            } else {
                                DB::table('akumulasi')->where('id', $dupAkumulasi->id)->update([
                                    'student_id' => $primary->id,
                                ]);
                            }
                        }
                    }

                    // Merge payments per billing session
                    $dupPayments = DB::table('payments')->where('student_id', $dup->id)->get();
                    foreach ($dupPayments as $dupPayment) {
                        $primaryPayment = DB::table('payments')
                            ->where('billing_session_id', $dupPayment->billing_session_id)
                            ->where('student_id', $primary->id)
                            ->first();

                        if (! $primaryPayment) {
                            DB::table('payments')->where('id', $dupPayment->id)->update([
                                'student_id' => $primary->id,
                            ]);
                        } else {
                            // If primary was untouched unpaid and duplicate was explicitly marked paid/absent, adopt duplicate state
                            if ($primaryPayment->status === 'unpaid' && $dupPayment->status !== 'unpaid') {
                                DB::table('payments')->where('id', $primaryPayment->id)->update([
                                    'status' => $dupPayment->status,
                                    'amount' => $dupPayment->amount,
                                    'akumulasi_used' => $dupPayment->akumulasi_used,
                                    'paid_at' => $dupPayment->paid_at,
                                ]);

                                if ($dupPayment->status === 'paid') {
                                    DB::table('debts')
                                        ->where('billing_session_id', $dupPayment->billing_session_id)
                                        ->where('student_id', $primary->id)
                                        ->where('is_settled', false)
                                        ->delete();
                                }
                            } else {
                                // Drop redundant kas transaction for duplicate payment if primary already has a payment in this session
                                DB::table('transactions')
                                    ->where('billing_session_id', $dupPayment->billing_session_id)
                                    ->where('student_id', $dup->id)
                                    ->where('category', 'kas')
                                    ->delete();
                            }

                            DB::table('payments')->where('id', $dupPayment->id)->delete();
                        }
                    }

                    // Merge debts per billing session
                    $dupDebts = DB::table('debts')->where('student_id', $dup->id)->get();
                    foreach ($dupDebts as $dupDebt) {
                        $primaryPayment = DB::table('payments')
                            ->where('billing_session_id', $dupDebt->billing_session_id)
                            ->where('student_id', $primary->id)
                            ->first();

                        $primaryDebt = DB::table('debts')
                            ->where('billing_session_id', $dupDebt->billing_session_id)
                            ->where('student_id', $primary->id)
                            ->first();

                        if ($primaryPayment && $primaryPayment->status === 'paid') {
                            DB::table('debts')->where('id', $dupDebt->id)->delete();
                        } elseif (! $primaryDebt) {
                            DB::table('debts')->where('id', $dupDebt->id)->update([
                                'student_id' => $primary->id,
                            ]);
                        } else {
                            DB::table('debts')->where('id', $dupDebt->id)->delete();
                        }
                    }

                    // Reassign any remaining transactions
                    DB::table('transactions')
                        ->where('student_id', $dup->id)
                        ->update(['student_id' => $primary->id]);

                    DB::table('students')->where('id', $dup->id)->delete();
                }
            }
        });
    }

    public function down(): void
    {
        // Data deduplication cannot be meaningfully reversed.
    }
};
