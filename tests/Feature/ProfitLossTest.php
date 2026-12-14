<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\User;
use App\Services\ProfitLossService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfitLossTest extends TestCase
{
    use RefreshDatabase;

    public function test_profit_loss_calculation(): void
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'mgr@pl.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($manager);

        $date = '2026-08-31';

        // 1. Create Sales
        // Penjualan: 100,000, HPP: 70,000 -> Gross Profit: 30,000
        Sale::create([
            'receipt_number' => 'TRX-TEST-001',
            'transaction_date' => '2026-08-31 10:00:00',
            'customer_name' => 'Pasien A',
            'total_amount' => 100000,
            'total_hpp' => 70000,
            'gross_profit' => 30000,
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'change_amount' => 0,
        ]);

        // 2. Create Expenses
        // Fixed: 10,000, Operational: 5,000 -> Total Expenses: 15,000
        Expense::create([
            'expense_date' => $date,
            'type' => 'fixed',
            'category' => 'Sewa',
            'title' => 'Sewa ruko harian',
            'amount' => 10000,
        ]);

        Expense::create([
            'expense_date' => $date,
            'type' => 'operational',
            'category' => 'Listrik',
            'title' => 'Listrik harian',
            'amount' => 5000,
        ]);

        // 3. Test Service
        $service = app(ProfitLossService::class);
        $data = $service->getProfitLossData('daily', $date);

        // Net Profit = Gross Profit (30,000) - Expenses (15,000) = 15,000
        $this->assertEquals(100000, $data['summary']['total_sales']);
        $this->assertEquals(70000, $data['summary']['total_hpp']);
        $this->assertEquals(30000, $data['summary']['gross_profit']);
        $this->assertEquals(15000, $data['summary']['total_expenses']);
        $this->assertEquals(15000, $data['summary']['net_profit']);

        // 4. Test Web Route & Export Excel Response
        $response = $this->get(route('reports.profit-loss.index', ['filter_type' => 'daily', 'start_date' => $date]));
        $response->assertStatus(200);
        $response->assertSee('Laporan Laba Rugi');

        $excelResponse = $this->get(route('reports.profit-loss.export-excel', ['filter_type' => 'daily', 'start_date' => $date]));
        $excelResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', $excelResponse->headers->get('content-type'));
    }
}
