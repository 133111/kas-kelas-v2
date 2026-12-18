<?php

namespace Tests\Unit;

use App\Models\BillingSession;
use App\Models\Debt;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Services\SessionPdfReportService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class SessionPdfReportServiceTest extends TestCase
{
    public function test_renders_valid_excel_style_pdf_with_all_statuses_and_valid_xref_offsets(): void
    {
        $service = new SessionPdfReportService();

        $user = new User(['name' => 'XII TKJ 1', 'username' => 'XII TKJ 1', 'role' => 'admin']);
        $session = new BillingSession([
            'billing_date' => Carbon::parse('2026-12-05'),
            'amount_per_student' => 2000,
            'status' => 'open',
            'notes' => 'Kas Mingguan (Kelas XII TKJ 1) - Periode 1',
        ]);
        $session->id = 10;
        $session->setRelation('user', $user);

        $s1 = new Student(['name' => 'Abdul Rakha', 'nomor_absen' => 1]);
        $s1->id = 1;
        $s2 = new Student(['name' => 'Ahmad Rifai', 'nomor_absen' => 2]);
        $s2->id = 2;
        $s3 = new Student(['name' => 'Ahnaf (Ketua) Fathir', 'nomor_absen' => 3]);
        $s3->id = 3;

        $p1 = new Payment(['student_id' => 1, 'amount' => 2000, 'status' => 'paid', 'paid_at' => Carbon::parse('2026-12-05 09:10:00')]);
        $p1->setRelation('student', $s1);

        $p2 = new Payment(['student_id' => 2, 'amount' => 0, 'status' => 'unpaid']);
        $p2->setRelation('student', $s2);

        $p3 = new Payment(['student_id' => 3, 'amount' => 0, 'status' => 'absent']);
        $p3->setRelation('student', $s3);

        $unpaidDebt = new Debt(['student_id' => 2, 'billing_session_id' => 10, 'amount' => 2000, 'is_settled' => false]);
        $unpaidDebt->setRelation('student', $s2);
        $unpaidDebt->setRelation('billingSession', $session);

        $absentDebt = new Debt(['student_id' => 3, 'billing_session_id' => 10, 'amount' => 2000, 'is_settled' => false]);
        $absentDebt->setRelation('student', $s3);
        $absentDebt->setRelation('billingSession', $session);

        $pdf = $service->renderFromData(
            session: $session,
            allPayments: new Collection([$p1, $p2, $p3]),
            sessionDebtsByStudent: new Collection([2 => $unpaidDebt, 3 => $absentDebt]),
            activeDebts: new Collection([$unpaidDebt, $absentDebt]),
            statusFilter: 'all'
        );

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith("%%EOF\n", $pdf);
        $this->assertValidPdfXrefOffsets($pdf);

        $this->assertStringContainsString('LAPORAN PEMBAYARAN KAS KELAS', $pdf);
        $this->assertStringContainsString('05 Desember 2026', $pdf);
        $this->assertStringContainsString('Abdul Rakha', $pdf);
        $this->assertStringContainsString('Ahmad Rifai', $pdf);
        $this->assertStringContainsString('Ahnaf \\(Ketua\\) Fathir', $pdf);
        $this->assertStringContainsString('Lunas', $pdf);
        $this->assertStringContainsString('Belum Bayar', $pdf);
        $this->assertStringContainsString('Absen / Hutang', $pdf);
        $this->assertStringContainsString('Belum \\(1x\\)', $pdf);
        $this->assertStringContainsString('Absen \\(1x\\)', $pdf);
        $this->assertStringContainsString('Rp 2.000', $pdf);
        $this->assertStringContainsString('RINCIAN TUNGGAKAN / HUTANG AKTIF SISWA', $pdf);
        $this->assertStringContainsString('Halaman 1 dari 1', $pdf);
    }

    public function test_filters_by_status_and_handles_empty_results(): void
    {
        $service = new SessionPdfReportService();

        $user = new User(['name' => 'Bendahara']);
        $session = new BillingSession([
            'billing_date' => Carbon::parse('2026-12-05'),
            'amount_per_student' => 2000,
            'status' => 'closed',
        ]);
        $session->id = 11;
        $session->setRelation('user', $user);

        $s1 = new Student(['name' => 'Siswa Paid', 'nomor_absen' => 1]);
        $s1->id = 1;
        $s2 = new Student(['name' => 'Siswa Unpaid', 'nomor_absen' => 2]);
        $s2->id = 2;

        $p1 = new Payment(['student_id' => 1, 'amount' => 2000, 'status' => 'paid', 'paid_at' => now()]);
        $p1->setRelation('student', $s1);

        $p2 = new Payment(['student_id' => 2, 'amount' => 0, 'status' => 'unpaid']);
        $p2->setRelation('student', $s2);

        $paidOnlyPdf = $service->renderFromData(
            session: $session,
            allPayments: new Collection([$p1, $p2]),
            sessionDebtsByStudent: new Collection(),
            activeDebts: new Collection(),
            statusFilter: 'paid'
        );

        $this->assertValidPdfXrefOffsets($paidOnlyPdf);
        $this->assertStringContainsString('Siswa Paid', $paidOnlyPdf);
        $this->assertStringNotContainsString('Siswa Unpaid', $paidOnlyPdf);

        $absentEmptyPdf = $service->renderFromData(
            session: $session,
            allPayments: new Collection([$p1, $p2]),
            sessionDebtsByStudent: new Collection(),
            activeDebts: new Collection(),
            statusFilter: 'absent'
        );

        $this->assertValidPdfXrefOffsets($absentEmptyPdf);
        $this->assertStringContainsString('Tidak ada data siswa untuk filter status yang dipilih.', $absentEmptyPdf);
    }

    public function test_status_filter_excludes_other_statuses_from_active_debts_section(): void
    {
        $service = new SessionPdfReportService();

        $user = new User(['name' => 'XII TKJ 1', 'username' => 'XII TKJ 1', 'role' => 'admin']);
        $session = new BillingSession([
            'user_id' => 1,
            'billing_date' => Carbon::parse('2026-12-05'),
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);
        $session->id = 13;
        $session->setRelation('user', $user);

        $paidStudent = new Student(['name' => 'Siswa Lunas Test', 'nomor_absen' => 1, 'is_active' => true]);
        $paidStudent->id = 1;
        $unpaidStudent = new Student(['name' => 'Siswa Belum Test', 'nomor_absen' => 2, 'is_active' => true]);
        $unpaidStudent->id = 2;
        $absentStudent = new Student(['name' => 'Siswa Absen Test', 'nomor_absen' => 3, 'is_active' => true]);
        $absentStudent->id = 3;

        $paidPayment = new Payment(['student_id' => 1, 'billing_session_id' => 13, 'amount' => 2000, 'status' => 'paid', 'paid_at' => Carbon::now()]);
        $paidPayment->setRelation('student', $paidStudent);

        $unpaidPayment = new Payment(['student_id' => 2, 'billing_session_id' => 13, 'amount' => 0, 'status' => 'unpaid']);
        $unpaidPayment->setRelation('student', $unpaidStudent);

        $absentPayment = new Payment(['student_id' => 3, 'billing_session_id' => 13, 'amount' => 0, 'status' => 'absent']);
        $absentPayment->setRelation('student', $absentStudent);

        $unpaidDebt = new Debt(['student_id' => 2, 'billing_session_id' => 13, 'amount' => 2000, 'is_settled' => false]);
        $unpaidDebt->setRelation('student', $unpaidStudent);
        $unpaidDebt->setRelation('billingSession', $session);

        $absentDebt = new Debt(['student_id' => 3, 'billing_session_id' => 13, 'amount' => 2000, 'is_settled' => false]);
        $absentDebt->setRelation('student', $absentStudent);
        $absentDebt->setRelation('billingSession', $session);

        $allPayments = new Collection([$paidPayment, $unpaidPayment, $absentPayment]);
        $sessionDebtsByStudent = new Collection([2 => $unpaidDebt, 3 => $absentDebt]);
        $activeDebts = new Collection([$unpaidDebt, $absentDebt]);

        $unpaidPdf = $service->renderFromData($session, $allPayments, $sessionDebtsByStudent, $activeDebts, 'unpaid');
        $this->assertValidPdfXrefOffsets($unpaidPdf);
        $this->assertStringContainsString('Siswa Belum Test', $unpaidPdf);
        $this->assertStringNotContainsString('Siswa Lunas Test', $unpaidPdf);
        $this->assertStringNotContainsString('Siswa Absen Test', $unpaidPdf);
        $this->assertStringContainsString('RINCIAN TUNGGAKAN / HUTANG AKTIF SISWA', $unpaidPdf);
        $this->assertStringContainsString('Belum \\(1x\\)', $unpaidPdf);

        $absentPdf = $service->renderFromData($session, $allPayments, $sessionDebtsByStudent, $activeDebts, 'absent');
        $this->assertValidPdfXrefOffsets($absentPdf);
        $this->assertStringContainsString('Siswa Absen Test', $absentPdf);
        $this->assertStringNotContainsString('Siswa Lunas Test', $absentPdf);
        $this->assertStringNotContainsString('Siswa Belum Test', $absentPdf);
        $this->assertStringContainsString('RINCIAN TUNGGAKAN / HUTANG AKTIF SISWA', $absentPdf);
        $this->assertStringContainsString('Absen \\(1x\\)', $absentPdf);
    }

    public function test_paginates_cleanly_for_many_students_with_long_names(): void
    {
        $service = new SessionPdfReportService();

        $user = new User(['name' => 'XII TKJ 1']);
        $session = new BillingSession([
            'billing_date' => Carbon::parse('2026-12-05'),
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);
        $session->id = 12;
        $session->setRelation('user', $user);

        $payments = new Collection();
        for ($i = 1; $i <= 45; $i++) {
            $student = new Student([
                'name' => "Muhammad Siswa Panjang Nama Lengkap Nomor {$i}",
                'nomor_absen' => $i,
            ]);
            $student->id = $i;

            $payment = new Payment([
                'student_id' => $i,
                'amount' => $i % 2 === 0 ? 2000 : 0,
                'status' => $i % 2 === 0 ? 'paid' : 'unpaid',
                'paid_at' => $i % 2 === 0 ? now() : null,
            ]);
            $payment->setRelation('student', $student);
            $payments->push($payment);
        }

        $pdf = $service->renderFromData(
            session: $session,
            allPayments: $payments,
            sessionDebtsByStudent: new Collection(),
            activeDebts: new Collection(),
            statusFilter: 'all'
        );

        $this->assertValidPdfXrefOffsets($pdf);
        $this->assertStringContainsString('Halaman 1 dari ', $pdf);
        $this->assertStringContainsString('Halaman 2 dari ', $pdf);
        $this->assertStringContainsString('Nomor 1)', $pdf);
        $this->assertStringContainsString('Nomor 45)', $pdf);
    }

    public function test_closed_session_renders_accumulated_student_debts_in_single_row_and_valid_xref(): void
    {
        $service = new SessionPdfReportService();

        $user = new User(['name' => 'XII TKJ 1']);
        $session1 = new BillingSession([
            'billing_date' => Carbon::parse('2026-12-05'),
            'amount_per_student' => 1000,
            'status' => 'closed',
        ]);
        $session1->id = 19;
        $session1->setRelation('user', $user);

        $session2 = new BillingSession([
            'billing_date' => Carbon::parse('2026-12-12'),
            'amount_per_student' => 2000,
            'status' => 'closed',
        ]);
        $session2->id = 20;
        $session2->setRelation('user', $user);

        $s1 = new Student(['name' => 'Siswa Lunas', 'nomor_absen' => 1]);
        $s1->id = 1;
        $s2 = new Student(['name' => 'Siswa Belum Tutup', 'nomor_absen' => 2]);
        $s2->id = 2;

        $p1 = new Payment(['student_id' => 1, 'billing_session_id' => 20, 'amount' => 2000, 'status' => 'paid', 'paid_at' => now()]);
        $p1->setRelation('student', $s1);

        $p2 = new Payment(['student_id' => 2, 'billing_session_id' => 20, 'amount' => 0, 'status' => 'unpaid']);
        $p2->setRelation('student', $s2);

        $debt1 = new Debt(['student_id' => 2, 'billing_session_id' => 19, 'amount' => 1000, 'is_settled' => false]);
        $debt1->setRelation('student', $s2);
        $debt1->setRelation('billingSession', $session1);

        $debt2 = new Debt(['student_id' => 2, 'billing_session_id' => 20, 'amount' => 2000, 'is_settled' => false]);
        $debt2->setRelation('student', $s2);
        $debt2->setRelation('billingSession', $session2);

        $pdf = $service->renderFromData(
            session: $session2,
            allPayments: new Collection([$p1, $p2]),
            sessionDebtsByStudent: new Collection([2 => $debt2]),
            activeDebts: new Collection([$debt1, $debt2]),
            statusFilter: 'all'
        );

        $this->assertValidPdfXrefOffsets($pdf);
        $this->assertStringContainsString('Belum Bayar \\(1x\\)', $pdf);
        $this->assertStringContainsString('Belum \\(1x\\)', $pdf);
        $this->assertStringContainsString('2 Sesi', $pdf);
        $this->assertStringContainsString('Rp 3.000', $pdf);
        $this->assertStringContainsString('TOTAL TUNGGAKAN AKTIF \\(1 Siswa\\)', $pdf);
    }

    private function assertValidPdfXrefOffsets(string $pdf): void
    {
        $this->assertMatchesRegularExpression('/startxref\s+(\d+)\s+%%EOF/', $pdf);
        preg_match('/startxref\s+(\d+)\s+%%EOF/', $pdf, $startMatch);
        $xrefOffset = (int) $startMatch[1];

        $this->assertSame('xref', substr($pdf, $xrefOffset, 4));

        preg_match_all('/^(\d{10}) 00000 n \r?$/m', $pdf, $offsetMatches);
        $this->assertNotEmpty($offsetMatches[1]);

        foreach ($offsetMatches[1] as $index => $rawOffset) {
            $objNum = $index + 1;
            $offset = (int) $rawOffset;
            $this->assertSame(
                "{$objNum} 0 obj",
                substr($pdf, $offset, strlen("{$objNum} 0 obj")),
                "Invalid xref offset for object {$objNum}"
            );
        }
    }
}
