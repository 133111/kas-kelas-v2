<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_settings_page(): void
    {
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_settings_page_with_pwa_head_tags(): void
    {
        $user = User::factory()->create([
            'name' => 'XII TKJ 1',
            'username' => 'XII TKJ 1',
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertStatus(200);
        $response->assertSee('/manifest.json', false);
        $response->assertDontSee('apple-mobile-web-app-capable', false);
        $response->assertInertia(fn ($page) => $page
            ->component('Settings/Index')
            ->has('appInfo.name')
            ->has('appInfo.default_billing_amount')
            ->has('appInfo.debt_multiplier')
        );
    }
}
