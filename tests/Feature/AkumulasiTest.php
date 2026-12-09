<?php

namespace Tests\Feature;

use App\Models\Akumulasi;
use App\Models\BillingSession;
use App\Models\Debt;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AkumulasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::where('username', 'XII TKJ 1')->first();
    }

    public function test_students_table_does_not_have_nis_column(): void
    {
        $this->assertFalse(Schema::hasColumn('students', 'nis'));
        $this->assertTrue(Schema::hasTable('akumulasi'));
    }

    public function test_akumulasi_only_records_students_from_form_and_optionally_settles_current_session(): void
    {
        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => '2026-12-01',
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);

        $students = Student::where('is_active', true)->orderBy('nomor_absen')->take(3)->get();
        foreach ($students as $student) {
            Payment::create([
                'student_id' => $student->id,
                'billing_session_id' => $session->id,
                'amount' => 0,
                'status' => 'unpaid',
            ]);
            Debt::create([
                'student_id' => $student->id,
                'billing_session_id' => $session->id,
                'amount' => 2000,
                'is_settled' => false,
            ]);
        }

        $target = $students[0];

        // Bayar 10.000 sekaligus lunasi sesi ini (2.000) -> sisa 8.000 (4 sesi)
        $response = $this->actingAs($this->user)->post('/akumulasi', [
            'student_id' => $target->id,
            'amount' => 10000,
            'billing_session_id' => $session->id,
            'pay_current_session' => true,
        ]);

        $response->assertSessionHas('success');

        // Only 1 student recorded in akumulasi table
        $this->assertEquals(1, Akumulasi::count());
        $this->assertDatabaseHas('akumulasi', [
            'student_id' => $target->id,
            'total_bayar' => 10000,
            'sisa_saldo' => 8000,
        ]);

        // Current session marked paid, debt removed
        $this->assertDatabaseHas('payments', [
            'billing_session_id' => $session->id,
            'student_id' => $target->id,
            'status' => 'paid',
            'amount' => 2000,
            'akumulasi_used' => 2000,
        ]);
        $this->assertDatabaseMissing('debts', [
            'billing_session_id' => $session->id,
            'student_id' => $target->id,
            'is_settled' => false,
        ]);

        // Single income transaction for 10.000
        $this->assertEquals(10000, (int) Transaction::where('student_id', $target->id)->sum('amount'));
    }

    public function test_new_billing_session_auto_settles_sufficient_balance_and_flags_partial_shortfall(): void
    {
        $students = Student::where('is_active', true)->orderBy('nomor_absen')->take(3)->get();
        $sufficientStudent = $students[0];
        $partialStudent = $students[1];
        $normalStudent = $students[2];

        Akumulasi::create([
            'student_id' => $sufficientStudent->id,
            'total_bayar' => 10000,
            'sisa_saldo' => 10000,
        ]);

        Akumulasi::create([
            'student_id' => $partialStudent->id,
            'total_bayar' => 5000,
            'sisa_saldo' => 1000, // kurang 1.000 untuk sesi 2.000
        ]);

        $this->actingAs($this->user)->post('/billing', [
            'billing_date' => '2026-12-09',
            'amount_per_student' => 2000,
            'notes' => 'Cek akumulasi otomatis',
        ])->assertRedirect();

        $session = BillingSession::latest('id')->first();

        // Sufficient student: auto paid, saldo 10.000 -> 8.000, no unsettled debt
        $this->assertDatabaseHas('akumulasi', [
            'student_id' => $sufficientStudent->id,
            'total_bayar' => 10000,
            'sisa_saldo' => 8000,
        ]);
        $this->assertDatabaseHas('payments', [
            'billing_session_id' => $session->id,
            'student_id' => $sufficientStudent->id,
            'status' => 'paid',
            'amount' => 2000,
            'akumulasi_used' => 2000,
        ]);
        $this->assertDatabaseMissing('debts', [
            'billing_session_id' => $session->id,
            'student_id' => $sufficientStudent->id,
            'is_settled' => false,
        ]);

        // Partial student: unpaid, used 1.000, shortfall debt = 1.000, saldo becomes 0
        $this->assertDatabaseHas('akumulasi', [
            'student_id' => $partialStudent->id,
            'total_bayar' => 5000,
            'sisa_saldo' => 0,
        ]);
        $this->assertDatabaseHas('payments', [
            'billing_session_id' => $session->id,
            'student_id' => $partialStudent->id,
            'status' => 'unpaid',
            'amount' => 1000,
            'akumulasi_used' => 1000,
        ]);
        $this->assertDatabaseHas('debts', [
            'billing_session_id' => $session->id,
            'student_id' => $partialStudent->id,
            'amount' => 1000,
            'is_settled' => false,
        ]);

        // Normal student: normal unpaid 2.000
        $this->assertDatabaseHas('payments', [
            'billing_session_id' => $session->id,
            'student_id' => $normalStudent->id,
            'status' => 'unpaid',
            'amount' => 0,
            'akumulasi_used' => 0,
        ]);
        $this->assertDatabaseHas('debts', [
            'billing_session_id' => $session->id,
            'student_id' => $normalStudent->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);

        // Verify Inertia props on Billing/Show expose akumulasi list & shortfall info
        $this->actingAs($this->user)
            ->get("/billing/{$session->id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Billing/Show')
                ->has('akumulasi', 2)
                ->where('payments', function ($payments) use ($partialStudent) {
                    $row = collect($payments)->firstWhere('student_id', $partialStudent->id);
                    return $row && $row['shortfall'] === 1000 && $row['akumulasi_used'] === 1000;
                })
            );

        // Paying the remaining shortfall via Bayar only records 1.000 cash transaction
        $this->actingAs($this->user)->post("/billing/{$session->id}/pay/{$partialStudent->id}", [
            'status' => 'paid',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('payments', [
            'billing_session_id' => $session->id,
            'student_id' => $partialStudent->id,
            'status' => 'paid',
            'amount' => 2000,
        ]);
        $this->assertDatabaseHas('transactions', [
            'billing_session_id' => $session->id,
            'student_id' => $partialStudent->id,
            'category' => 'kas',
            'amount' => 1000,
        ]);
    }

    public function test_reverting_or_deleting_session_restores_akumulasi_balance(): void
    {
        $student = Student::where('is_active', true)->first();

        Akumulasi::create([
            'student_id' => $student->id,
            'total_bayar' => 6000,
            'sisa_saldo' => 6000,
        ]);

        $this->actingAs($this->user)->post('/billing', [
            'billing_date' => '2026-12-09',
            'amount_per_student' => 2000,
        ]);

        $session = BillingSession::latest('id')->first();
        $this->assertEquals(4000, Akumulasi::where('student_id', $student->id)->value('sisa_saldo'));

        // Toggle back to unpaid refunds 2.000
        $this->actingAs($this->user)->post("/billing/{$session->id}/pay/{$student->id}", [
            'status' => 'unpaid',
        ]);
        $this->assertEquals(6000, Akumulasi::where('student_id', $student->id)->value('sisa_saldo'));

        // Toggle paid then delete session (let's create another session and delete it)
        $this->actingAs($this->user)->post('/billing', [
            'billing_date' => '2026-12-10',
            'amount_per_student' => 2000,
        ]);
        $session2 = BillingSession::latest('id')->first();
        $this->assertEquals(4000, Akumulasi::where('student_id', $student->id)->value('sisa_saldo'));

        $this->actingAs($this->user)->delete("/billing/{$session2->id}");
        $this->assertEquals(6000, Akumulasi::where('student_id', $student->id)->value('sisa_saldo'));
    }
}
