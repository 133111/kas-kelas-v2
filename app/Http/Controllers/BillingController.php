<?php

namespace App\Http\Controllers;

use App\Models\Akumulasi;
use App\Models\BillingSession;
use App\Models\Debt;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\SessionPdfReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function index()
    {
        $sessions = BillingSession::with('user')
            ->latest('billing_date')
            ->get()
            ->map(function ($session) {
                return [
                    'id' => $session->id,
                    'billing_date' => $session->billing_date->format('Y-m-d'),
                    'billing_date_formatted' => $session->billing_date->format('d M Y'),
                    'amount_per_student' => $session->amount_per_student,
                    'status' => $session->status,
                    'notes' => $session->notes,
                    'paid_count' => $session->paid_count,
                    'unpaid_count' => $session->unpaid_count,
                    'absent_count' => $session->absent_count,
                    'total_students' => $session->payments()->count(),
                    'total_collected' => $session->total_collected,
                    'created_by' => $session->user->name,
                ];
            });

        return Inertia::render('Billing/Index', [
            'sessions' => $sessions,
        ]);
    }

    public function create()
    {
        return Inertia::render('Billing/Create', [
            'defaultAmount' => (int) Setting::getValue('billing_amount', 2000),
            'totalStudents' => Student::where('is_active', true)->count(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'billing_date' => 'required|date',
            'amount_per_student' => 'required|integer|min:1000',
            'notes' => 'nullable|string|max:500',
        ]);

        $summary = ['autoPaid' => 0, 'partial' => 0];

        $session = DB::transaction(function () use ($request, &$summary) {
            $session = BillingSession::create([
                'user_id' => auth()->id(),
                'billing_date' => $request->billing_date,
                'amount_per_student' => $request->amount_per_student,
                'status' => 'open',
                'notes' => $request->notes,
            ]);

            $students = Student::where('is_active', true)->get();
            $akumulasiByStudent = Akumulasi::whereIn('student_id', $students->pluck('id'))
                ->where('sisa_saldo', '>', 0)
                ->lockForUpdate()
                ->get()
                ->keyBy('student_id');

            $sessionAmount = (int) $session->amount_per_student;

            foreach ($students as $student) {
                $akumulasi = $akumulasiByStudent->get($student->id);

                if ($akumulasi && $akumulasi->sisa_saldo >= $sessionAmount) {
                    $akumulasi->decrement('sisa_saldo', $sessionAmount);

                    Payment::create([
                        'student_id' => $student->id,
                        'billing_session_id' => $session->id,
                        'amount' => $sessionAmount,
                        'akumulasi_used' => $sessionAmount,
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);

                    $summary['autoPaid']++;
                } elseif ($akumulasi && $akumulasi->sisa_saldo > 0) {
                    $usedSaldo = (int) $akumulasi->sisa_saldo;
                    $shortfall = $sessionAmount - $usedSaldo;
                    $akumulasi->update(['sisa_saldo' => 0]);

                    Payment::create([
                        'student_id' => $student->id,
                        'billing_session_id' => $session->id,
                        'amount' => $usedSaldo,
                        'akumulasi_used' => $usedSaldo,
                        'status' => 'unpaid',
                    ]);

                    Debt::create([
                        'student_id' => $student->id,
                        'billing_session_id' => $session->id,
                        'amount' => $shortfall,
                        'is_settled' => false,
                    ]);

                    $summary['partial']++;
                } else {
                    Payment::create([
                        'student_id' => $student->id,
                        'billing_session_id' => $session->id,
                        'amount' => 0,
                        'akumulasi_used' => 0,
                        'status' => 'unpaid',
                    ]);

                    Debt::create([
                        'student_id' => $student->id,
                        'billing_session_id' => $session->id,
                        'amount' => $sessionAmount,
                        'is_settled' => false,
                    ]);
                }
            }

            return $session;
        });

        $message = 'Sesi penagihan berhasil dibuat.';
        if ($summary['autoPaid'] > 0 || $summary['partial'] > 0) {
            $notes = [];
            if ($summary['autoPaid'] > 0) {
                $notes[] = "{$summary['autoPaid']} siswa lunas otomatis dari akumulasi";
            }
            if ($summary['partial'] > 0) {
                $notes[] = "{$summary['partial']} siswa saldo akumulasi kurang (tercatat belum lunas)";
            }
            $message .= ' (' . implode(', ', $notes) . ').';
        }

        return redirect()->route('billing.show', $session->id)
            ->with('success', $message);
    }

    public function show($id)
    {
        $session = BillingSession::with(['user'])->findOrFail($id);

        $akumulasiRecords = Akumulasi::with('student')
            ->get()
            ->sortBy(fn ($a) => $a->student?->nomor_absen ?? 9999)
            ->values();

        $akumulasiByStudent = $akumulasiRecords->keyBy('student_id');

        $sessionDebtsByStudent = Debt::where('billing_session_id', $id)
            ->orderByDesc('is_settled')
            ->get()
            ->keyBy('student_id');

        $payments = Payment::where('billing_session_id', $id)
            ->with('student')
            ->get()
            ->sortBy(fn($p) => $p->student->nomor_absen)
            ->values()
            ->map(function ($payment) use ($session, $akumulasiByStudent, $sessionDebtsByStudent) {
                $akumulasi = $akumulasiByStudent->get($payment->student_id);
                $sessionDebt = $sessionDebtsByStudent->get($payment->student_id);
                $shortfall = $payment->status === 'unpaid'
                    ? max(0, (int) $session->amount_per_student - (int) $payment->amount)
                    : 0;

                return [
                    'id' => $payment->id,
                    'student_id' => $payment->student_id,
                    'student_name' => $payment->student->name,
                    'nomor_absen' => $payment->student->nomor_absen,
                    'amount' => (int) $payment->amount,
                    'akumulasi_used' => (int) $payment->akumulasi_used,
                    'shortfall' => $shortfall,
                    'debt_amount' => $sessionDebt && ! $sessionDebt->is_settled ? (int) $sessionDebt->amount : 0,
                    'akumulasi_sisa' => (int) ($akumulasi?->sisa_saldo ?? 0),
                    'status' => $payment->status,
                    'paid_at' => $payment->paid_at ? $payment->paid_at->format('H:i, d M') : null,
                ];
            });

        // Get active debts for students in this session
        $studentIds = $payments->pluck('student_id');
        $rawDebts = Debt::where('is_settled', false)
            ->whereIn('student_id', $studentIds)
            ->with(['student', 'billingSession'])
            ->get()
            ->sortBy(fn ($d) => sprintf('%04d_%010d', $d->student?->nomor_absen ?? 9999, PHP_INT_MAX - (int) $d->billing_session_id))
            ->values();

        $debtPaymentsByKey = Payment::whereIn('billing_session_id', $rawDebts->pluck('billing_session_id')->unique())
            ->whereIn('student_id', $rawDebts->pluck('student_id')->unique())
            ->get()
            ->keyBy(fn ($p) => $p->billing_session_id . '_' . $p->student_id);

        $debts = $rawDebts->map(function ($debt) use ($debtPaymentsByKey) {
            $relatedPayment = $debtPaymentsByKey->get($debt->billing_session_id . '_' . $debt->student_id);
            $statusType = $relatedPayment?->status;
            if (! in_array($statusType, ['unpaid', 'absent'], true)) {
                $statusType = 'unpaid';
            }

            return [
                'id' => $debt->id,
                'student_id' => $debt->student_id,
                'student_name' => $debt->student->name,
                'nomor_absen' => $debt->student->nomor_absen,
                'billing_session_id' => $debt->billing_session_id,
                'amount' => (int) $debt->amount,
                'session_amount' => (int) ($debt->billingSession?->amount_per_student ?? $debt->amount),
                'akumulasi_used' => (int) ($relatedPayment?->akumulasi_used ?? 0),
                'from_session_date' => $debt->billingSession->billing_date->format('d M Y'),
                'billing_date_raw' => $debt->billingSession->billing_date->format('Y-m-d'),
                'session_status' => $debt->billingSession?->status ?? 'open',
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
                        'session_date' => $d['from_session_date'],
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

        $sessionData = [
            'id' => $session->id,
            'billing_date' => $session->billing_date->format('Y-m-d'),
            'billing_date_formatted' => $session->billing_date->format('d M Y'),
            'amount_per_student' => $session->amount_per_student,
            'status' => $session->status,
            'notes' => $session->notes,
            'paid_count' => $session->paid_count,
            'unpaid_count' => $session->unpaid_count,
            'absent_count' => $session->absent_count,
            'total_collected' => $session->total_collected,
            'created_by' => $session->user->name,
        ];

        $akumulasiList = $akumulasiRecords->map(function ($item) use ($session) {
            return [
                'id' => $item->id,
                'student_id' => $item->student_id,
                'student_name' => $item->student?->name ?? 'Siswa #' . $item->student_id,
                'nomor_absen' => $item->student?->nomor_absen ?? '-',
                'total_bayar' => (int) $item->total_bayar,
                'sisa_saldo' => (int) $item->sisa_saldo,
                'remaining_sessions' => $session->amount_per_student > 0
                    ? intdiv((int) $item->sisa_saldo, (int) $session->amount_per_student)
                    : 0,
                'updated_at' => $item->updated_at?->format('d M Y H:i'),
            ];
        });

        $students = Student::where('is_active', true)
            ->orderBy('nomor_absen')
            ->get()
            ->map(fn ($student) => [
                'id' => $student->id,
                'name' => $student->name,
                'nomor_absen' => $student->nomor_absen,
                'sisa_saldo' => (int) ($akumulasiByStudent->get($student->id)?->sisa_saldo ?? 0),
            ]);

        return Inertia::render('Billing/Show', [
            'session' => $sessionData,
            'payments' => $payments,
            'debts' => $debts,
            'groupedDebts' => $groupedDebts,
            'akumulasi' => $akumulasiList,
            'students' => $students,
        ]);
    }

    public function updatePayment(Request $request, $sessionId, $studentId)
    {
        $session = BillingSession::findOrFail($sessionId);

        if ($session->status === 'closed') {
            return back()->with('error', 'Sesi sudah ditutup.');
        }

        $payment = Payment::where('billing_session_id', $sessionId)
            ->where('student_id', $studentId)
            ->firstOrFail();

        $request->validate([
            'status' => 'required|in:paid,unpaid,absent',
        ]);

        $newStatus = $request->status;
        $oldStatus = $payment->status;

        DB::transaction(function () use ($session, $payment, $newStatus, $oldStatus, $sessionId, $studentId) {
            // If changing from paid to something else, reverse the transaction or refund full akumulasi
            if ($oldStatus === 'paid' && $newStatus !== 'paid') {
                $akumulasiUsed = (int) $payment->akumulasi_used;

                if ($akumulasiUsed >= (int) $session->amount_per_student) {
                    $akumulasi = Akumulasi::where('student_id', $studentId)->lockForUpdate()->first();
                    if ($akumulasi) {
                        $akumulasi->increment('sisa_saldo', $akumulasiUsed);
                    }
                    $payment->akumulasi_used = 0;
                    $payment->amount = 0;
                } else {
                    $payment->amount = $akumulasiUsed;
                }

                $payment->status = $newStatus;
                $payment->paid_at = null;
                $payment->save();

                // Hapus transaksi income berdasarkan student_id (bukan LIKE nama)
                Transaction::where('billing_session_id', $sessionId)
                    ->where('category', 'kas')
                    ->where('student_id', $studentId)
                    ->latest()
                    ->first()
                    ?->delete();
            }

            // If changing to paid
            if ($newStatus === 'paid') {
                if ($oldStatus !== 'paid') {
                    $cashAmount = max(0, (int) $session->amount_per_student - (int) $payment->akumulasi_used);

                    $payment->update([
                        'status' => 'paid',
                        'amount' => $session->amount_per_student,
                        'paid_at' => now(),
                    ]);

                    // Cek apakah sudah ada debt yang settled untuk student+session ini
                    $hasSettledDebt = Debt::where('billing_session_id', $sessionId)
                        ->where('student_id', $studentId)
                        ->where('is_settled', true)
                        ->exists();

                    // Hanya buat transaction jika belum ada settled debt & ada nominal kas tunai (hindari double income)
                    if (!$hasSettledDebt && $cashAmount > 0) {
                        Transaction::create([
                            'type' => 'income',
                            'amount' => $cashAmount,
                            'description' => "Kas dari {$payment->student->name}",
                            'category' => 'kas',
                            'billing_session_id' => $sessionId,
                            'student_id' => $studentId,
                            'transaction_date' => now()->toDateString(),
                        ]);
                    }
                }

                // Hapus hutang aktif (baik dari status Belum maupun Absen) karena sudah lunas
                Debt::where('billing_session_id', $sessionId)
                    ->where('student_id', $studentId)
                    ->where('is_settled', false)
                    ->delete();

                return;
            }

            $unsettledDebt = Debt::where('billing_session_id', $sessionId)
                ->where('student_id', $studentId)
                ->where('is_settled', false)
                ->first();

            // If marking as absent, create or update debt to 1x session amount minus partial akumulasi if any
            if ($newStatus === 'absent') {
                $partialAkumulasi = (int) $payment->akumulasi_used;
                $payment->update([
                    'status' => 'absent',
                    'amount' => $partialAkumulasi,
                    'paid_at' => null,
                ]);

                $absentDebtAmount = max(0, (int) $session->amount_per_student - $partialAkumulasi);

                if ($unsettledDebt) {
                    $unsettledDebt->update(['amount' => $absentDebtAmount]);
                } else {
                    $hasSettledDebt = Debt::where('billing_session_id', $sessionId)
                        ->where('student_id', $studentId)
                        ->where('is_settled', true)
                        ->exists();

                    if (! $hasSettledDebt && $absentDebtAmount > 0) {
                        Debt::create([
                            'student_id' => $studentId,
                            'billing_session_id' => $sessionId,
                            'amount' => $absentDebtAmount,
                            'is_settled' => false,
                        ]);
                    }
                }

                return;
            }

            // If marking as unpaid (Belum), create or update debt to 1x normal billing amount minus partial akumulasi if any
            if ($newStatus === 'unpaid') {
                $partialAkumulasi = (int) $payment->akumulasi_used;
                $payment->update([
                    'status' => 'unpaid',
                    'amount' => $partialAkumulasi,
                    'paid_at' => null,
                ]);

                $unpaidDebtAmount = max(0, (int) $session->amount_per_student - $partialAkumulasi);

                if ($unsettledDebt) {
                    $unsettledDebt->update(['amount' => $unpaidDebtAmount]);
                } else {
                    $hasSettledDebt = Debt::where('billing_session_id', $sessionId)
                        ->where('student_id', $studentId)
                        ->where('is_settled', true)
                        ->exists();

                    if (!$hasSettledDebt && $unpaidDebtAmount > 0) {
                        Debt::create([
                            'student_id' => $studentId,
                            'billing_session_id' => $sessionId,
                            'amount' => $unpaidDebtAmount,
                            'is_settled' => false,
                        ]);
                    }
                }
            }
        });

        return back()->with('success', 'Status pembayaran diperbarui.');
    }

    public function close($id)
    {
        $unpaidDebtCount = 0;

        DB::transaction(function () use ($id, &$unpaidDebtCount) {
            $session = BillingSession::lockForUpdate()->findOrFail($id);

            if ($session->status === 'closed') {
                return;
            }

            $sessionAmount = (int) $session->amount_per_student;

            $unpaidPayments = Payment::where('billing_session_id', $session->id)
                ->whereIn('status', ['unpaid', 'absent'])
                ->lockForUpdate()
                ->get();

            foreach ($unpaidPayments as $payment) {
                $partialAkumulasi = (int) $payment->akumulasi_used;
                $debtAmount = max(0, $sessionAmount - $partialAkumulasi);

                $unsettledDebt = Debt::where('billing_session_id', $session->id)
                    ->where('student_id', $payment->student_id)
                    ->where('is_settled', false)
                    ->lockForUpdate()
                    ->first();

                if ($unsettledDebt) {
                    $unsettledDebt->update(['amount' => $debtAmount]);
                    $unpaidDebtCount++;
                } else {
                    $hasSettledDebt = Debt::where('billing_session_id', $session->id)
                        ->where('student_id', $payment->student_id)
                        ->where('is_settled', true)
                        ->exists();

                    if (! $hasSettledDebt && $debtAmount > 0) {
                        Debt::create([
                            'student_id' => $payment->student_id,
                            'billing_session_id' => $session->id,
                            'amount' => $debtAmount,
                            'is_settled' => false,
                        ]);
                        $unpaidDebtCount++;
                    }
                }
            }

            $session->update(['status' => 'closed']);
        });

        $message = 'Sesi penagihan ditutup.';
        if ($unpaidDebtCount > 0) {
            $message .= " {$unpaidDebtCount} siswa yang belum bayar/absen tercatat dalam daftar tunggakan sesuai nominal sesi.";
        }

        return back()->with('success', $message);
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $session = BillingSession::findOrFail($id);

            // Kembalikan saldo akumulasi yang terpakai di sesi ini jika sesi dihapus
            $akumulasiPayments = $session->payments()->where('akumulasi_used', '>', 0)->get();
            foreach ($akumulasiPayments as $akumulasiPayment) {
                $akumulasi = Akumulasi::where('student_id', $akumulasiPayment->student_id)
                    ->lockForUpdate()
                    ->first();
                if ($akumulasi) {
                    $akumulasi->increment('sisa_saldo', (int) $akumulasiPayment->akumulasi_used);
                }
            }

            // Jangan hapus transaksi hutang_lunas yang sudah settled
            Transaction::where('billing_session_id', $id)
                ->where('category', '!=', 'hutang_lunas')
                ->delete();
            // Set null billing_session_id untuk transaksi hutang_lunas
            Transaction::where('billing_session_id', $id)
                ->where('category', 'hutang_lunas')
                ->update(['billing_session_id' => null]);

            $session->payments()->delete();
            $session->debts()->delete();
            $session->delete();
        });

        return redirect()->route('billing.index')
            ->with('success', 'Sesi penagihan dihapus.');
    }

    public function exportPdf(Request $request, $id, SessionPdfReportService $pdfService): Response
    {
        $session = BillingSession::with('user')->findOrFail($id);

        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, ['all', 'paid', 'unpaid', 'absent'], true)) {
            $statusFilter = 'all';
        }

        $pdfBinary = $pdfService->generate($session, $statusFilter);
        $dateSlug = $session->billing_date->format('Y-m-d');
        $suffix = $statusFilter === 'all' ? '' : "-{$statusFilter}";
        $filename = "laporan-kas-kelas-sesi-{$dateSlug}{$suffix}.pdf";

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Content-Length' => (string) strlen($pdfBinary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}
