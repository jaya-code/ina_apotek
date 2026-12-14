<?php

namespace Tests\Feature;

use App\Models\Pbf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PbfTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_view_pbf_list(): void
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'mgr@pbf.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($manager);

        Pbf::create([
            'code' => 'PBF-999',
            'name' => 'PT Distributor Farmasi Sejahtera',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        $response = $this->get(route('pbf.index'));

        $response->assertStatus(200);
        $response->assertSee('PT Distributor Farmasi Sejahtera');
        $response->assertSee('PBF-999');
    }

    public function test_can_create_pbf(): void
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'mgr2@pbf.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($manager);

        $response = $this->post(route('pbf.store'), [
            'code' => 'PBF-088',
            'name' => 'PT Prima Farma',
            'address' => 'Jl. Kesehatan No. 10',
            'phone' => '0812345678',
            'email' => 'sales@primafarma.com',
            'pic' => 'Andi',
            'npwp' => '01.234.567.8-999.000',
            'payment_term_days' => 14,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('pbf.index'));
        $this->assertDatabaseHas('pbfs', [
            'code' => 'PBF-088',
            'name' => 'PT Prima Farma',
            'payment_term_days' => 14,
        ]);
    }
}
