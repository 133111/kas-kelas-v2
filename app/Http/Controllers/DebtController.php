<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class DebtController extends Controller
{
    public function index()
    {
        $rawDebts = Debt::with(['student', 'billingSession'])
            ->where('is_settled', false)
            ->latest()
            ->get();

        $paymentsByKey = Payment::whereIn('billing_session_id', $rawDebts->pluck('billing_session_id')->unique())
            ->whereIn('student_id', $rawDebts->pluck('student_id')->unique())
            ->get()
            ->keyBy(fn ($p) => $p->billing_session_id . '_' . $p->student_id);

        $debts = $rawDebts->map(function ($debt) use ($paymentsByKey) {
            $relatedPayment = $paymentsByKey->get($debt->billing_session_id . '_' . $debt->student_id);
            $statusType = $relatedPayment?->status;
            if (! in_array($statusType, ['unpaid', 'absent'], true)) {
                $statusType = 'unpaid';
            }

            $partialAkumulasi = (int) ($relatedPayment?->akumulasi_used ?? 0);

            return [
                'id' => $debt->id,
                'student_id' => $debt->student_id,
                'student_name' => $debt->student->name,
                'nomor_absen' => $debt->student->nomor_absen,
                'billing_session_id' => $debt->billing_session_id,
                'amount' => (int) $debt->amount,
                'session_amount' => (int) ($debt->billingSession?->amount_per_student ?? $debt->amount),
                'akumulasi_used' => $partialAkumulasi,
                'session_date' => $debt->billingSession->billing_date->format('d M Y'),
                'billing_date_raw' => $debt->billingSession->billing_date->format('Y-m-d'),
                'session_status' => $debt->billingSession?->status ?? 'open',
                'created_at' => $debt->created_at->format('d M Y'),
                'status_type' => $statusType,
                'is_doubled' => false,
            ];
        });

        $groupedDebts = $debts
            ->groupBy('student_id')
            ->map(function ($studentDebts) {
                $sortedSessions = $studentDebts
                    ->sortBy(fn ($d) => $d['billing_date_raw'] . '_' . sprintf('%010d', $d['billing_session_id']))
                    ->values();
                $first = $sortedSessions->first();

                return [
                    'student_id' => $first['student_id'],
                    'student_name' => $first['student_name'],
                    'nomor_absen' => $first['nomor_absen'],
                    'total_amount' => (int) $sortedSessions->sum('amount'),
                    'session_count' => $sortedSessions->count(),
                    'sessions' => $sortedSessions->map(fn ($d) => [
                        'debt_id' => $d['id'],
                        'billing_session_id' => $d['billing_session_id'],
                        'session_date' => $d['session_date'],
                        'session_amount' => $d['session_amount'],
                        'amount' => $d['amount'],
                        'akumulasi_used' => $d['akumulasi_used'],
                        'session_status' => $d['session_status'],
                        'status_type' => $d['status_type'],
                    ])->all(),
                ];
            })
            ->sortBy('nomor_absen')
            ->values();

        $totalDebt = (int) $debts->sum('amount');
        $totalDebtors = $groupedDebts->count();

        return Inertia::render('Debts/Index', [
            'debts' => $debts,
            'groupedDebts' => $groupedDebts,
            'totalDebt' => $totalDebt,
            'totalDebtors' => $totalDebtors,
        ]);
    }

    public function settle($id)
    {
        $alreadySettled = false;

        DB::transaction(function () use ($id, &$alreadySettled) {
            $debt = Debt::lockForUpdate()->findOrFail($id);

            if ($debt->is_settled) {
                $alreadySettled = true;
                return;
            }

            $debt->update([
                'is_settled' => true,
                'settled_at' => now(),
            ]);

            $payment = Payment::where('billing_session_id', $debt->billing_session_id)
                ->where('student_id', $debt->student_id)
                ->lockForUpdate()
                ->first();

            if ($payment && $payment->status === 'unpaid') {
                $payment->update([
                    'status' => 'paid',
                    'amount' => (int) $payment->amount + (int) $debt->amount,
                    'paid_at' => now(),
                ]);
            }

            // Create income transaction for settled debt
            Transaction::create([
                'type' => 'income',
                'amount' => $debt->amount,
                'description' => "Pelunasan hutang {$debt->student->name}",
                'category' => 'hutang_lunas',
                'billing_session_id' => $debt->billing_session_id,
                'student_id' => $debt->student_id,
                'transaction_date' => now()->toDateString(),
            ]);
        });

        if ($alreadySettled) {
            return back()->with('success', 'Hutang ini sudah dilunasi sebelumnya.');
        }

        return back()->with('success', 'Hutang berhasil dilunasi.');
    }

    public function settleAll($studentId)
    {
        $settledCount = 0;
        $settledTotal = 0;

        DB::transaction(function () use ($studentId, &$settledCount, &$settledTotal) {
            $debts = Debt::with('student')
                ->where('student_id', $studentId)
                ->where('is_settled', false)
                ->lockForUpdate()
                ->get();

            foreach ($debts as $debt) {
                $debt->update([
                    'is_settled' => true,
                    'settled_at' => now(),
                ]);

                $payment = Payment::where('billing_session_id', $debt->billing_session_id)
                    ->where('student_id', $debt->student_id)
                    ->lockForUpdate()
                    ->first();

                if ($payment && $payment->status === 'unpaid') {
                    $payment->update([
                        'status' => 'paid',
                        'amount' => (int) $payment->amount + (int) $debt->amount,
                        'paid_at' => now(),
                    ]);
                }

                Transaction::create([
                    'type' => 'income',
                    'amount' => (int) $debt->amount,
                    'description' => "Pelunasan hutang {$debt->student->name}",
                    'category' => 'hutang_lunas',
                    'billing_session_id' => $debt->billing_session_id,
                    'student_id' => $debt->student_id,
                    'transaction_date' => now()->toDateString(),
                ]);

                $settledCount++;
                $settledTotal += (int) $debt->amount;
            }
        });

        if ($settledCount === 0) {
            return back()->with('success', 'Tidak ada hutang aktif untuk dilunasi.');
        }

        $formattedTotal = number_format($settledTotal, 0, ',', '.');

        return back()->with('success', "Semua hutang ({$settledCount} sesi, total Rp {$formattedTotal}) berhasil dilunasi.");
    }
}
