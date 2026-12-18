<?php

namespace Tests\Feature;

use App\Models\BillingSession;
use App\Models\Debt;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasKelasFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::where('username', 'XII TKJ 1')->first();
    }

    public function test_dashboard_can_be_rendered(): void
    {
        $response = $this->actingAs($this->user)->get('/dashboard');
        $response->assertStatus(200);
    }

    public function test_billing_index_and_create(): void
    {
        $response = $this->actingAs($this->user)->get('/billing');
        $response->assertStatus(200);

        $createResponse = $this->actingAs($this->user)->post('/billing', [
            'billing_date' => now()->toDateString(),
            'amount_per_student' => 2000,
            'notes' => 'Kas minggu 1',
        ]);

        $session = BillingSession::first();
        $this->assertNotNull($session);
        $createResponse->assertRedirect(route('billing.show', $session->id));

        // Check payments and initial 1x debts created for students
        $activeStudentsCount = Student::where('is_active', true)->count();
        $this->assertEquals($activeStudentsCount, Payment::where('billing_session_id', $session->id)->count());
        $this->assertEquals($activeStudentsCount, Debt::where('billing_session_id', $session->id)->where('amount', 2000)->where('is_settled', false)->count());
    }

    public function test_billing_show_and_payment_actions(): void
    {
        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => now()->toDateString(),
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);

        $student = Student::first();
        Payment::create([
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'amount' => 0,
            'status' => 'unpaid',
        ]);

        // Show page
        $response = $this->actingAs($this->user)->get("/billing/{$session->id}");
        $response->assertStatus(200);

        // Pay payment
        $payResponse = $this->actingAs($this->user)->post("/billing/{$session->id}/pay/{$student->id}", [
            'status' => 'paid',
        ]);
        $payResponse->assertSessionHas('success');
        $this->assertDatabaseHas('payments', [
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'status' => 'paid',
            'amount' => 2000,
        ]);

        // Absent payment creates/updates debt to 1x (2000)
        $absentResponse = $this->actingAs($this->user)->post("/billing/{$session->id}/pay/{$student->id}", [
            'status' => 'absent',
        ]);
        $absentResponse->assertSessionHas('success');
        $this->assertDatabaseHas('debts', [
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);

        // Changing back to unpaid ('Belum') sets debt to 1x (2000) without duplicating rows
        $unpaidResponse = $this->actingAs($this->user)->post("/billing/{$session->id}/pay/{$student->id}", [
            'status' => 'unpaid',
        ]);
        $unpaidResponse->assertSessionHas('success');
        $this->assertEquals(1, Debt::where('billing_session_id', $session->id)->where('student_id', $student->id)->where('is_settled', false)->count());
        $this->assertDatabaseHas('debts', [
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);

        // Close session keeps 1x debt (no doubling)
        $closeResponse = $this->actingAs($this->user)->post("/billing/{$session->id}/close");
        $closeResponse->assertSessionHas('success');
        $this->assertEquals('closed', $session->fresh()->status);

        $this->assertDatabaseHas('debts', [
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);

        // Closing again does not change the debt amount
        $this->actingAs($this->user)->post("/billing/{$session->id}/close");
        $this->assertDatabaseHas('debts', [
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);
    }

    public function test_closing_session_keeps_1x_debt_and_settles_per_session(): void
    {
        $session1 = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => now()->subDay()->toDateString(),
            'amount_per_student' => 1000,
            'status' => 'open',
        ]);

        $session2 = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => now()->toDateString(),
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);

        $students = Student::orderBy('nomor_absen')->take(3)->get();
        $paidStudent = $students[0];
        $unpaidStudent = $students[1];
        $absentStudent = $students[2];

        Payment::create([
            'student_id' => $paidStudent->id,
            'billing_session_id' => $session2->id,
            'amount' => 2000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        Payment::create([
            'student_id' => $unpaidStudent->id,
            'billing_session_id' => $session1->id,
            'amount' => 0,
            'status' => 'unpaid',
        ]);
        $debt1 = Debt::create([
            'student_id' => $unpaidStudent->id,
            'billing_session_id' => $session1->id,
            'amount' => 1000,
            'is_settled' => false,
        ]);

        Payment::create([
            'student_id' => $unpaidStudent->id,
            'billing_session_id' => $session2->id,
            'amount' => 0,
            'status' => 'unpaid',
        ]);
        $debt2 = Debt::create([
            'student_id' => $unpaidStudent->id,
            'billing_session_id' => $session2->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);

        Payment::create([
            'student_id' => $absentStudent->id,
            'billing_session_id' => $session2->id,
            'amount' => 0,
            'status' => 'absent',
        ]);
        Debt::create([
            'student_id' => $absentStudent->id,
            'billing_session_id' => $session2->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);

        $this->actingAs($this->user)->post("/billing/{$session2->id}/close")->assertSessionHas('success');

        $this->assertEquals('closed', $session2->fresh()->status);

        // Paid student still has no debt
        $this->assertDatabaseMissing('debts', [
            'student_id' => $paidStudent->id,
            'billing_session_id' => $session2->id,
        ]);

        // Unpaid student's debt across 2 sessions sums to 3000 (1000 + 2000)
        $this->assertSame(3000, (int) $unpaidStudent->debts()->where('is_settled', false)->sum('amount'));

        // Settling session 1 debt only settles debt1 (1000), leaving debt2 (2000) active
        $this->actingAs($this->user)->post("/debts/{$debt1->id}/settle")->assertSessionHas('success');
        $this->assertTrue($debt1->fresh()->is_settled);
        $this->assertFalse($debt2->fresh()->is_settled);
        $this->assertSame(2000, (int) $unpaidStudent->debts()->where('is_settled', false)->sum('amount'));
    }

    public function test_seeding_twice_does_not_duplicate_students_and_settling_debt_twice_does_not_duplicate_transaction(): void
    {
        // Running StudentSeeder and SettingSeeder again must remain idempotent (36 students)
        $initialCount = Student::count();
        $this->seed(\Database\Seeders\StudentSeeder::class);
        $this->seed(\Database\Seeders\SettingSeeder::class);
        $this->assertSame($initialCount, Student::count());

        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => now()->toDateString(),
            'amount_per_student' => 2000,
            'status' => 'closed',
        ]);

        $student = Student::first();
        Payment::create([
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'amount' => 0,
            'status' => 'unpaid',
        ]);
        $debt = Debt::create([
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'amount' => 4000,
            'is_settled' => false,
        ]);

        // Settle twice (e.g. double-click) must create only 1 transaction
        $this->actingAs($this->user)->post("/debts/{$debt->id}/settle")->assertSessionHas('success');
        $this->actingAs($this->user)->post("/debts/{$debt->id}/settle")->assertSessionHas('success');

        $this->assertEquals(1, Transaction::where('category', 'hutang_lunas')->where('student_id', $student->id)->count());
        $this->assertEquals(4000, (int) Transaction::where('category', 'hutang_lunas')->where('student_id', $student->id)->sum('amount'));
    }

    public function test_transactions_crud(): void
    {
        $response = $this->actingAs($this->user)->get('/transactions');
        $response->assertStatus(200);

        $storeResponse = $this->actingAs($this->user)->post('/transactions', [
            'type' => 'income',
            'amount' => 50000,
            'description' => 'Sumbangan alumni',
            'category' => 'donasi',
            'transaction_date' => now()->toDateString(),
        ]);
        $storeResponse->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', [
            'description' => 'Sumbangan alumni',
            'amount' => 50000,
        ]);

        $tx = Transaction::where('description', 'Sumbangan alumni')->first();
        $deleteResponse = $this->actingAs($this->user)->delete("/transactions/{$tx->id}");
        $deleteResponse->assertRedirect(route('transactions.index'));
        $this->assertDatabaseMissing('transactions', ['id' => $tx->id]);
    }

    public function test_students_index_and_show(): void
    {
        $response = $this->actingAs($this->user)->get('/students');
        $response->assertStatus(200);

        $student = Student::first();
        $showResponse = $this->actingAs($this->user)->get("/students/{$student->id}");
        $showResponse->assertStatus(200);

        $editResponse = $this->actingAs($this->user)->get("/students/{$student->id}/edit");
        $editResponse->assertStatus(200);

        $updateResponse = $this->actingAs($this->user)->put("/students/{$student->id}", [
            'name' => 'Ahmad Fauzi Updated',
            'nomor_absen' => $student->nomor_absen,
        ]);
        $updateResponse->assertRedirect(route('students.index'));
        $this->assertEquals('Ahmad Fauzi Updated', $student->fresh()->name);
    }

    public function test_debts_index_and_settle(): void
    {
        $session = BillingSession::create([
            'user_id' => $this->user->id,
            'billing_date' => now()->toDateString(),
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);
        $student = Student::first();
        $debt = Debt::create([
            'student_id' => $student->id,
            'billing_session_id' => $session->id,
            'amount' => 4000,
            'is_settled' => false,
        ]);

        $response = $this->actingAs($this->user)->get('/debts');
        $response->assertStatus(200);

        $settleResponse = $this->actingAs($this->user)->post("/debts/{$debt->id}/settle");
        $settleResponse->assertSessionHas('success');
        $this->assertTrue($debt->fresh()->is_settled);

        // Settling an unpaid ('Belum') debt also marks the session payment as paid
        $student2 = Student::skip(1)->first();
        $unpaidPayment = Payment::create([
            'student_id' => $student2->id,
            'billing_session_id' => $session->id,
            'amount' => 0,
            'status' => 'unpaid',
        ]);
        $unpaidDebt = Debt::create([
            'student_id' => $student2->id,
            'billing_session_id' => $session->id,
            'amount' => 2000,
            'is_settled' => false,
        ]);

        $this->actingAs($this->user)->post("/debts/{$unpaidDebt->id}/settle")->assertSessionHas('success');
        $this->assertTrue($unpaidDebt->fresh()->is_settled);
        $this->assertEquals('paid', $unpaidPayment->fresh()->status);
        $this->assertEquals(2000, $unpaidPayment->fresh()->amount);
    }

    public function test_reports_can_be_rendered(): void
    {
        $response = $this->actingAs($this->user)->get('/reports');
        $response->assertStatus(200);
    }
}
