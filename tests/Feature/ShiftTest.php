<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Shift;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_open_shift(): void
    {
        $cashier = User::create([
            'name' => 'Siti Kasir',
            'email' => 'siti@apotek.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($cashier)->post(route('shifts.open.post'), [
            'starting_cash' => 200000,
            'notes' => 'Shift Pagi',
        ]);

        $response->assertRedirect(route('sales.create'));

        $this->assertDatabaseHas('shifts', [
            'user_id' => $cashier->id,
            'starting_cash' => 200000,
            'status' => 'open',
            'expected_cash' => 200000,
        ]);

        $shift = $cashier->activeShift();
        $this->assertNotNull($shift);
        $this->assertEquals(200000, $shift->starting_cash);
    }

    public function test_sales_are_linked_to_active_shift_and_update_metrics(): void
    {
        $cashier = User::create([
            'name' => 'Siti Kasir',
            'email' => 'siti2@apotek.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);

        $product = Product::create([
            'code' => 'MED-SHIFT-1',
            'name' => 'Bodrex Strip',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 4000,
            'selling_price' => 5000,
            'current_stock' => 50,
        ]);

        ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-SHIFT-1',
            'expired_date' => Carbon::now()->addYear(),
            'stock' => 50,
            'purchase_price' => 4000,
            'hpp' => 4000,
            'selling_price' => 5000,
        ]);

        // 1. Open shift with 150,000 starting cash
        $shift = Shift::create([
            'user_id' => $cashier->id,
            'start_time' => Carbon::now(),
            'starting_cash' => 150000,
            'cash_sales' => 0,
            'non_cash_sales' => 0,
            'total_sales' => 0,
            'expected_cash' => 150000,
            'transactions_count' => 0,
            'status' => 'open',
        ]);

        // 2. Perform Cash Sale: 10 items * 5,000 = 50,000
        $this->actingAs($cashier)->post(route('sales.store'), [
            'receipt_number' => 'TRX-SHIFT-CASH',
            'customer_name' => 'Pelanggan 1',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 10,
                    'price' => 5000,
                    'discount_amount' => 0,
                ],
            ],
        ]);

        $shift->refresh();
        $this->assertEquals(50000, (float) $shift->cash_sales);
        $this->assertEquals(50000, (float) $shift->total_sales);
        $this->assertEquals(200000, (float) $shift->expected_cash); // 150k + 50k
        $this->assertEquals(1, $shift->transactions_count);

        // 3. Perform QRIS Sale: 5 items * 5,000 = 25,000
        $this->actingAs($cashier)->post(route('sales.store'), [
            'receipt_number' => 'TRX-SHIFT-QRIS',
            'customer_name' => 'Pelanggan 2',
            'discount_amount' => 0,
            'payment_method' => 'qris',
            'paid_amount' => 25000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 5,
                    'price' => 5000,
                    'discount_amount' => 0,
                ],
            ],
        ]);

        $shift->refresh();
        $this->assertEquals(50000, (float) $shift->cash_sales);
        $this->assertEquals(25000, (float) $shift->non_cash_sales);
        $this->assertEquals(75000, (float) $shift->total_sales);
        $this->assertEquals(200000, (float) $shift->expected_cash); // only cash increases expected cash in drawer
        $this->assertEquals(2, $shift->transactions_count);

        // 4. Close Shift with Physical Cash = 200,000 (Pas)
        $closeResponse = $this->actingAs($cashier)->post(route('shifts.close.post', $shift->id), [
            'actual_cash' => 200000,
            'closing_notes' => 'Kas Pas dan rekap sesuai.',
        ]);

        $closeResponse->assertRedirect(route('shifts.show', $shift->id));

        $shift->refresh();
        $this->assertEquals('closed', $shift->status);
        $this->assertEquals(200000, (float) $shift->actual_cash);
        $this->assertEquals(0, (float) $shift->cash_difference);

        // 5. Check Print Slip
        $printResponse = $this->actingAs($cashier)->get(route('shifts.print', $shift->id));
        $printResponse->assertStatus(200);
        $printResponse->assertSee('BERITA ACARA TUTUP SHIFT');
    }
}
