<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BepCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BepTest extends TestCase
{
    use RefreshDatabase;

    public function test_bep_calculation_and_chart_dataset(): void
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'mgr@bep.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($manager);

        $service = app(BepCalculatorService::class);

        // Fixed Costs: 10,000,000
        // Operational/Variable Costs: 5,000,000
        // Target Sales: 50,000,000
        // CMR = 1 - (5,000,000 / 50,000,000) = 1 - 0.10 = 0.90 (90%)
        // BEP (Rupiah) = 10,000,000 / 0.90 = 11,111,111.11
        $result = $service->calculate([
            'fixed_costs' => 10000000,
            'operational_costs' => 5000000,
            'target_sales' => 200000000,
            'target_units' => 5000,
            'profit_margin' => 20,
        ]);

        $this->assertGreaterThan(10000000, $result['bep_rupiah']);
        $this->assertNotEmpty($result['chart']['labels']);
        $this->assertNotEmpty($result['chart']['total_costs']);
        $this->assertNotEmpty($result['chart']['total_revenues']);
        $this->assertTrue($result['is_target_profitable']);

        // Test saving BEP simulation
        $response = $this->post(route('bep.simulations.store'), [
            'title' => 'Simulasi Target Q3',
            'fixed_costs' => 10000000,
            'operational_costs' => 5000000,
            'target_sales' => 50000000,
            'target_units' => 2000,
            'profit_margin' => 20,
            'notes' => 'Test notes',
        ]);

        $response->assertRedirect(route('bep.index'));
        $this->assertDatabaseHas('bep_simulations', [
            'title' => 'Simulasi Target Q3',
            'fixed_costs' => 10000000,
        ]);
    }
}
