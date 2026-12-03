<?php

namespace Tests\Feature;

use App\Models\BillingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'XII TKJ 1 Updated',
                'username' => 'XII TKJ 1 Updated',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success')
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('XII TKJ 1 Updated', $user->name);
        $this->assertSame('XII TKJ 1 Updated', $user->username);
    }

    public function test_profile_username_must_be_unique(): void
    {
        $other = User::factory()->create(['username' => 'other-user']);
        $user = User::factory()->create(['username' => 'current-user']);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Same Name',
                'username' => $other->username,
            ]);

        $response
            ->assertSessionHasErrors('username')
            ->assertRedirect('/profile');

        $this->assertSame('current-user', $user->fresh()->username);
    }

    public function test_sole_user_cannot_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
        $this->assertAuthenticated();
    }

    public function test_user_with_billing_sessions_cannot_delete_their_account(): void
    {
        User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'admin']);

        BillingSession::create([
            'user_id' => $user->id,
            'billing_date' => now()->toDateString(),
            'amount_per_student' => 2000,
            'status' => 'open',
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_user_can_delete_their_account_when_other_admin_exists_and_no_sessions(): void
    {
        User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
