<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::create([
            'name' => 'Manager Test',
            'email' => 'manager@test.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'manager@test.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_manager_has_full_access_to_bep_and_profit_loss(): void
    {
        $manager = User::create([
            'name' => 'Manager User',
            'email' => 'manager2@test.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->actingAs($manager);

        $this->get(route('dashboard'))->assertStatus(200);
        $this->get(route('bep.index'))->assertStatus(200);
        $this->get(route('reports.profit-loss.index'))->assertStatus(200);
        $this->get(route('pbf.index'))->assertStatus(200);
        $this->get(route('purchases.index'))->assertStatus(200);
        $this->get(route('users.index'))->assertStatus(200);
    }

    public function test_kasir_can_access_pos_but_is_restricted_from_manager_areas(): void
    {
        $kasir = User::create([
            'name' => 'Kasir User',
            'email' => 'kasir@test.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->actingAs($kasir);

        // Allowed for Kasir
        $this->get(route('sales.index'))->assertStatus(200);
        $this->get(route('sales.create'))->assertStatus(200);
        $this->get(route('products.index'))->assertStatus(200);

        // Forbidden for Kasir (403)
        $this->get(route('bep.index'))->assertStatus(403);
        $this->get(route('reports.profit-loss.index'))->assertStatus(403);
        $this->get(route('pbf.index'))->assertStatus(403);
        $this->get(route('purchases.index'))->assertStatus(403);
        $this->get(route('users.index'))->assertStatus(403);
        $this->get(route('settings.index'))->assertStatus(403);
    }
}
