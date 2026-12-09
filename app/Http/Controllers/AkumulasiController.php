<?php

namespace App\Http\Controllers;

use App\Models\Akumulasi;
use App\Models\BillingSession;
use App\Models\Debt;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AkumulasiController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|integer|min:1',
            'billing_session_id' => 'nullable|exists:billing_sessions,id',
            'pay_current_session' => 'nullable|boolean',
        ]);

        $student = Student::findOrFail($validated['student_id']);
        $amount = (int) $validated['amount'];

        DB::transaction(function () use ($validated, $student, $amount, $request) {
            $akumulasi = Akumulasi::where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($akumulasi) {
                $akumulasi->update([
                    'total_bayar' => $akumulasi->total_bayar + $amount,
                    'sisa_saldo' => $akumulasi->sisa_saldo + $amount,
                ]);
            } else {
                $akumulasi = Akumulasi::create([
                    'student_id' => $student->id,
                    'total_bayar' => $amount,
                    'sisa_saldo' => $amount,
                ]);
            }

            Transaction::create([
                'type' => 'income',
                'amount' => $amount,
                'description' => "Akumulasi kas dari {$student->name}",
                'category' => 'akumulasi',
                'billing_session_id' => null,
                'student_id' => $student->id,
                'transaction_date' => now()->toDateString(),
            ]);

            if ($request->boolean('pay_current_session') && ! empty($validated['billing_session_id'])) {
                $session = BillingSession::find($validated['billing_session_id']);
                if ($session && $session->status === 'open') {
                    $payment = Payment::where('billing_session_id', $session->id)
                        ->where('student_id', $student->id)
                        ->lockForUpdate()
                        ->first();

                    if ($payment && $payment->status === 'unpaid') {
                        $needed = max(0, (int) $session->amount_per_student - (int) $payment->amount);

                        if ($needed > 0 && $akumulasi->sisa_saldo >= $needed) {
                            $akumulasi->decrement('sisa_saldo', $needed);

                            $payment->update([
                                'status' => 'paid',
                                'amount' => (int) $session->amount_per_student,
                                'akumulasi_used' => (int) $payment->akumulasi_used + $needed,
                                'paid_at' => now(),
                            ]);

                            Debt::where('billing_session_id', $session->id)
                                ->where('student_id', $student->id)
                                ->where('is_settled', false)
                                ->delete();
                        } elseif ($needed > 0 && $akumulasi->sisa_saldo > 0) {
                            $used = (int) $akumulasi->sisa_saldo;
                            $akumulasi->update(['sisa_saldo' => 0]);

                            $newAmount = (int) $payment->amount + $used;
                            $payment->update([
                                'amount' => $newAmount,
                                'akumulasi_used' => (int) $payment->akumulasi_used + $used,
                            ]);

                            $remainingDebt = max(0, (int) $session->amount_per_student - $newAmount);
                            $unsettledDebt = Debt::where('billing_session_id', $session->id)
                                ->where('student_id', $student->id)
                                ->where('is_settled', false)
                                ->first();

                            if ($unsettledDebt) {
                                $unsettledDebt->update(['amount' => $remainingDebt]);
                            } elseif ($remainingDebt > 0) {
                                Debt::create([
                                    'student_id' => $student->id,
                                    'billing_session_id' => $session->id,
                                    'amount' => $remainingDebt,
                                    'is_settled' => false,
                                ]);
                            }
                        }
                    }
                }
            }
        });

        $formattedAmount = number_format($amount, 0, ',', '.');

        return back()->with('success', "Akumulasi kas {$student->name} sebesar Rp {$formattedAmount} berhasil dicatat.");
    }

    public function destroy($id)
    {
        $akumulasi = Akumulasi::findOrFail($id);
        $akumulasi->delete();

        return back()->with('success', 'Data akumulasi siswa berhasil dihapus.');
    }
}
