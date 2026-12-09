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
                $statusType = $debt->amount > ($debt->billingSession?->amount_per_student ?? 0) ? 'absent' : 'unpaid';
            }

            return [
                'id' => $debt->id,
                'student_id' => $debt->student_id,
                'student_name' => $debt->student->name,
                'nomor_absen' => $debt->student->nomor_absen,
                'amount' => $debt->amount,
                'akumulasi_used' => (int) ($relatedPayment?->akumulasi_used ?? 0),
                'session_date' => $debt->billingSession->billing_date->format('d M Y'),
                'created_at' => $debt->created_at->format('d M Y'),
                'status_type' => $statusType,
            ];
        });

        $totalDebt = (int) Debt::where('is_settled', false)->sum('amount');
        $totalDebtors = Debt::where('is_settled', false)->distinct('student_id')->count('student_id');

        return Inertia::render('Debts/Index', [
            'debts' => $debts,
            'totalDebt' => $totalDebt,
            'totalDebtors' => $totalDebtors,
        ]);
    }

    public function settle($id)
    {
        $debt = Debt::findOrFail($id);

        DB::transaction(function () use ($debt) {
            $debt->update([
                'is_settled' => true,
                'settled_at' => now(),
            ]);

            $payment = Payment::where('billing_session_id', $debt->billing_session_id)
                ->where('student_id', $debt->student_id)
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

        return back()->with('success', 'Hutang berhasil dilunasi.');
    }
}
