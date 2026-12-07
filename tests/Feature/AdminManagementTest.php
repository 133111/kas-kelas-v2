<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_manage_admin_accounts(): void
    {
        $this->seed();
        $superadmin = User::where('username', 'XII TKJ 1')->firstOrFail();

        $this->assertSame('superadmin', $superadmin->role);
        $this->assertDatabaseHas('users', ['username' => 'bendahara', 'role' => 'admin']);
        $this->assertDatabaseMissing('users', ['role' => 'guru']);

        $this->actingAs($superadmin)
            ->get('/admins')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admins/Index')
                ->where('stats.superadmin', 1)
            );

        $this->actingAs($superadmin)
            ->post('/admins', [
                'name' => 'Bendahara 2',
                'username' => 'bendahara2',
                'role' => 'admin',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('admins.index'));

        $created = User::where('username', 'bendahara2')->firstOrFail();
        $this->assertSame('admin', $created->role);

        $this->actingAs($superadmin)
            ->patch("/admins/{$created->id}", [
                'name' => 'Bendahara Updated',
                'username' => 'bendahara_upd',
                'role' => 'admin',
            ])
            ->assertRedirect(route('admins.index'));

        $this->assertSame('Bendahara Updated', $created->fresh()->name);

        $this->actingAs($superadmin)
            ->delete("/admins/{$created->id}")
            ->assertRedirect(route('admins.index'));

        $this->assertNull($created->fresh());
    }

    public function test_cannot_create_additional_superadmin_or_guru_account(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->from('/admins')
            ->post('/admins', [
                'name' => 'Fake Superadmin',
                'username' => 'fakesuper',
                'role' => 'superadmin',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($superadmin)
            ->from('/admins')
            ->post('/admins', [
                'name' => 'Guru Test',
                'username' => 'gurutest',
                'role' => 'guru',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame(1, User::where('role', 'superadmin')->count());
    }

    public function test_non_superadmin_cannot_access_admin_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admins')->assertForbidden();
        $this->actingAs($admin)->post('/admins', [])->assertForbidden();
        $this->actingAs($admin)->patch("/admins/{$target->id}", [])->assertForbidden();
        $this->actingAs($admin)->delete("/admins/{$target->id}")->assertForbidden();
    }

    public function test_transactions_index_passes_numeric_current_balance(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Transaction::create([
            'type' => 'income',
            'amount' => 8000,
            'description' => 'Kas masuk',
            'category' => 'kas',
            'transaction_date' => now()->toDateString(),
        ]);
        Transaction::create([
            'type' => 'expense',
            'amount' => 4000,
            'description' => 'Pengeluaran',
            'category' => 'pengeluaran',
            'transaction_date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->get('/transactions')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Transactions/Index')
                ->where('totalIncome', 8000)
                ->where('totalExpense', 4000)
                ->where('currentBalance', 4000)
            );
    }
}
