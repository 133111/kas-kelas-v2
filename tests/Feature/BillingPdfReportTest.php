<?php

namespace Tests\Feature;

use App\Models\BillingSession;
use App\Models\Debt;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingPdfReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'name' => 'XII TKJ 1',
            'username' => 'XII TKJ 1',
            'role' => 'admin',
        ]);
    }

    public function test_guest_cannot_export_billing_session_pdf(): void
    {
        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => '2026-12-05',
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);

        $this->get("/billing/{$session->id}/pdf")->assertRedirect('/login');
    }

    public function test_authenticated_user_can_export_excel_style_session_pdf_with_all_statuses(): void
    {
        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => '2026-12-05',
            'amount_per_student' => 2000,
            'status' => 'open',
            'notes' => 'Kas Mingguan Desember',
        ]);

        $paidStudent = Student::create(['name' => 'Abdul Rakha', 'nomor_absen' => 1, 'is_active' => true]);
        $unpaidStudent = Student::create(['name' => 'Ahmad Rifai', 'nomor_absen' => 2, 'is_active' => true]);
        $absentStudent = Student::create(['name' => 'Ahnaf Fathir', 'nomor_absen' => 3, 'is_active' => true]);

        Payment::create([
            'student_id' => $paidStudent->id,
            'billing_session_id' => $session->id,
            'amount' => 2000,
            'status' => 'paid',
            'paid_at' => '2026-12-05 09:15:00',
        ]);

        Payment::create([
            'student_id' => $unpaidStudent->id,
            'billing_session_id' => $session->id,
            'amount' => 0,
            'status' => 'unpaid',
        ]);

        Payment::create([
            'student_id' => $absentStudent->id,
            'billing_session_id' => $session->id,
            'amount' => 0,
            'status' => 'absent',
        ]);

        Debt::create([
            'student_id' => $absentStudent->id,
            'billing_session_id' => $session->id,
            'amount' => 4000,
            'is_settled' => false,
        ]);

        $response = $this->actingAs($this->user)->get("/billing/{$session->id}/pdf");

        $response->assertStatus(200);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('laporan-kas-kelas-sesi-2026-12-05.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $pdf = $response->getContent();
        $this->assertIsString($pdf);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith("%%EOF\n", $pdf);

        // Verify Excel-style report content: title, metadata, all 3 statuses, amounts, and active debt section
        $this->assertStringContainsString('LAPORAN PEMBAYARAN KAS KELAS', $pdf);
        $this->assertStringContainsString('05 Desember 2026', $pdf);
        $this->assertStringContainsString('Kas Mingguan Desember', $pdf);
        $this->assertStringContainsString('Abdul Rakha', $pdf);
        $this->assertStringContainsString('Ahmad Rifai', $pdf);
        $this->assertStringContainsString('Ahnaf Fathir', $pdf);
        $this->assertStringContainsString('Lunas', $pdf);
        $this->assertStringContainsString('Belum Bayar', $pdf);
        $this->assertStringContainsString('Absen / Hutang', $pdf);
        $this->assertStringContainsString('Rp 2.000', $pdf);
        $this->assertStringContainsString('Rp 4.000', $pdf);
        $this->assertStringContainsString('RINCIAN TUNGGAKAN / HUTANG AKTIF SISWA', $pdf);
        $this->assertStringContainsString('Halaman 1 dari 1', $pdf);
    }

    public function test_session_pdf_supports_status_filtering_and_attachment_download(): void
    {
        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => '2026-12-05',
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);

        $paidStudent = Student::create(['name' => 'Siswa Lunas Test', 'nomor_absen' => 1, 'is_active' => true]);
        $unpaidStudent = Student::create(['name' => 'Siswa Belum Test', 'nomor_absen' => 2, 'is_active' => true]);
        $absentStudent = Student::create(['name' => 'Siswa Absen Test', 'nomor_absen' => 3, 'is_active' => true]);

        Payment::create(['student_id' => $paidStudent->id, 'billing_session_id' => $session->id, 'amount' => 2000, 'status' => 'paid', 'paid_at' => now()]);
        Payment::create(['student_id' => $unpaidStudent->id, 'billing_session_id' => $session->id, 'amount' => 0, 'status' => 'unpaid']);
        Payment::create(['student_id' => $absentStudent->id, 'billing_session_id' => $session->id, 'amount' => 0, 'status' => 'absent']);
        Debt::create(['student_id' => $unpaidStudent->id, 'billing_session_id' => $session->id, 'amount' => 2000, 'is_settled' => false]);
        Debt::create(['student_id' => $absentStudent->id, 'billing_session_id' => $session->id, 'amount' => 4000, 'is_settled' => false]);

        // Filter paid + download=1
        $paidResponse = $this->actingAs($this->user)->get("/billing/{$session->id}/pdf?status=paid&download=1");
        $paidResponse->assertStatus(200);
        $this->assertStringContainsString('attachment;', (string) $paidResponse->headers->get('Content-Disposition'));
        $this->assertStringContainsString('laporan-kas-kelas-sesi-2026-12-05-paid.pdf', (string) $paidResponse->headers->get('Content-Disposition'));

        $paidPdf = $paidResponse->getContent();
        $this->assertStringContainsString('Siswa Lunas Test', $paidPdf);
        $this->assertStringNotContainsString('Siswa Belum Test', $paidPdf);
        $this->assertStringNotContainsString('Siswa Absen Test', $paidPdf);

        // Filter unpaid
        $unpaidResponse = $this->actingAs($this->user)->get("/billing/{$session->id}/pdf?status=unpaid");
        $unpaidResponse->assertStatus(200);
        $unpaidPdf = $unpaidResponse->getContent();
        $this->assertStringContainsString('Siswa Belum Test', $unpaidPdf);
        $this->assertStringNotContainsString('Siswa Lunas Test', $unpaidPdf);
        $this->assertStringNotContainsString('Siswa Absen Test', $unpaidPdf);
        $this->assertStringContainsString('RINCIAN TUNGGAKAN / HUTANG AKTIF SISWA', $unpaidPdf);
        $this->assertStringContainsString('Belum \\(1x\\)', $unpaidPdf);

        // Filter absent
        $absentResponse = $this->actingAs($this->user)->get("/billing/{$session->id}/pdf?status=absent");
        $absentResponse->assertStatus(200);
        $absentPdf = $absentResponse->getContent();
        $this->assertStringContainsString('Siswa Absen Test', $absentPdf);
        $this->assertStringNotContainsString('Siswa Lunas Test', $absentPdf);
        $this->assertStringNotContainsString('Siswa Belum Test', $absentPdf);
        $this->assertStringContainsString('RINCIAN TUNGGAKAN / HUTANG AKTIF SISWA', $absentPdf);
    }

    public function test_session_pdf_paginates_cleanly_for_large_classes(): void
    {
        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => '2026-12-05',
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);

        for ($i = 1; $i <= 45; $i++) {
            $student = Student::create([
                'name' => "Siswa Kelas Nomor {$i}",
                'nomor_absen' => $i,
                'is_active' => true,
            ]);

            Payment::create([
                'student_id' => $student->id,
                'billing_session_id' => $session->id,
                'amount' => $i % 3 === 0 ? 0 : 2000,
                'status' => $i % 3 === 0 ? 'unpaid' : 'paid',
                'paid_at' => $i % 3 === 0 ? null : now(),
            ]);
        }

        $response = $this->actingAs($this->user)->get("/billing/{$session->id}/pdf");
        $response->assertStatus(200);

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('Siswa Kelas Nomor 1', $pdf);
        $this->assertStringContainsString('Siswa Kelas Nomor 45', $pdf);
        $this->assertStringContainsString('Halaman 1 dari 2', $pdf);
        $this->assertStringContainsString('Halaman 2 dari 2', $pdf);
    }

    public function test_closed_session_pdf_reflects_doubled_unpaid_debts(): void
    {
        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => '2026-12-12',
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);

        $paidStudent = Student::create(['name' => 'Siswa Lunas Tutup', 'nomor_absen' => 1, 'is_active' => true]);
        $unpaidStudent = Student::create(['name' => 'Siswa Belum Tutup', 'nomor_absen' => 2, 'is_active' => true]);

        Payment::create([
            'student_id' => $paidStudent->id,
            'billing_session_id' => $session->id,
            'amount' => 2000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        Payment::create([
            'student_id' => $unpaidStudent->id,
            'billing_session_id' => $session->id,
            'amount' => 0,
            'status' => 'unpaid',
        ]);
        Debt::create([
            'student_id' => $unpaidStudent->id,
            'billing_session_id' => $session->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);

        $this->actingAs($this->user)->post("/billing/{$session->id}/close")->assertSessionHas('success');

        $response = $this->actingAs($this->user)->get("/billing/{$session->id}/pdf");
        $response->assertStatus(200);

        $pdf = $response->getContent();
        $this->assertStringContainsString('Ditutup \\(Terkunci\\)', $pdf);
        $this->assertStringContainsString('Belum Bayar \\(2x\\)', $pdf);
        $this->assertStringContainsString('Hutang 2x \\(Tutup\\)', $pdf);
        $this->assertStringContainsString('Belum \\(2x\\)', $pdf);
        $this->assertStringContainsString('Rp 4.000', $pdf);
    }
}
