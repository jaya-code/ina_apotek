<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_invoice_calculates_hpp_margin_and_updates_stock(): void
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'mgr@purchase.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($manager);

        $category = Category::create([
            'name' => 'Obat Bebas',
            'slug' => 'obat-bebas',
            'default_margin' => 20.00,
        ]);

        $unit = Unit::create([
            'name' => 'Strip',
            'short_name' => 'strip',
        ]);

        $pbf = Pbf::create([
            'code' => 'PBF-001',
            'name' => 'PT Kimia Farma',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        $product = Product::create([
            'code' => 'MED-TEST-1',
            'name' => 'Paracetamol 500mg',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'current_stock' => 0,
            'min_stock' => 5,
        ]);

        // Post purchase invoice with 10% discount and custom 25% margin override
        // Harga Beli: 10,000, Diskon: 10% (=1,000) -> HPP = 9,000
        // Margin: 25% -> Selling Price = 9,000 * 1.25 = 11,250
        // Qty: 20
        $response = $this->post(route('purchases.store'), [
            'invoice_number' => 'INV-TEST-001',
            'invoice_date' => '2026-08-31',
            'pbf_id' => $pbf->id,
            'due_date' => '2026-09-30',
            'payment_status' => 'unpaid',
            'discount_amount' => 0,
            'tax_percent' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $unit->id,
                    'batch_no' => 'BATCH-TEST-99',
                    'expired_date' => '2028-12-31',
                    'qty' => 20,
                    'purchase_price' => 10000,
                    'discount_percent' => 10,
                    'discount_amount' => 1000,
                    'tax_percent' => 0,
                    'margin_percent' => 25.00,
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchases', [
            'invoice_number' => 'INV-TEST-001',
            'grand_total' => 180000, // 20 * 9,000 HPP
        ]);

        $this->assertDatabaseHas('purchase_items', [
            'product_id' => $product->id,
            'batch_no' => 'BATCH-TEST-99',
            'qty' => 20,
            'hpp' => 9000,
            'margin_percent' => 25.00,
            'selling_price' => 11250,
        ]);

        $this->assertDatabaseHas('product_batches', [
            'product_id' => $product->id,
            'batch_no' => 'BATCH-TEST-99',
            'stock' => 20,
            'hpp' => 9000,
            'selling_price' => 11250,
        ]);

        $product->refresh();
        $this->assertEquals(20, $product->current_stock);
        $this->assertEquals(9000, (float) $product->last_hpp);
        $this->assertEquals(11250, (float) $product->selling_price);
    }
}
