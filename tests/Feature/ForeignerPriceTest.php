<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForeignerPriceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Shift $shift;

    protected Unit $unitDus;

    protected Unit $unitStrip;

    protected Unit $unitTablet;

    protected Category $category;

    protected Pbf $pbf;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Manager Apoteker',
            'email' => 'manager@apotek.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($this->user);

        // Open active shift for POS sales
        $this->shift = Shift::create([
            'user_id' => $this->user->id,
            'start_time' => Carbon::now(),
            'starting_cash' => 100000,
            'status' => 'open',
        ]);

        $this->category = Category::create([
            'name' => 'Obat Bebas',
            'slug' => 'obat-bebas',
            'default_margin' => 20.00,
        ]);

        $this->pbf = Pbf::create([
            'code' => 'PBF-KF',
            'name' => 'PT Kimia Farma Trading',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        $this->unitDus = Unit::create(['name' => 'Dus', 'short_name' => 'Dus']);
        $this->unitStrip = Unit::create(['name' => 'Strip', 'short_name' => 'Strip']);
        $this->unitTablet = Unit::create(['name' => 'Tablet', 'short_name' => 'Tab']);
    }

    public function test_product_can_have_manual_foreigner_price_and_tier_foreigner_price(): void
    {
        $response = $this->post(route('products.store'), [
            'code' => 'MED-PARA-01',
            'name' => 'Paracetamol 500mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 1000,
            'selling_price' => 1500,
            'foreigner_price' => 3000, // Manual foreigner price
            'min_stock' => 10,
            'multi_units' => [
                [
                    'unit_id' => $this->unitStrip->id,
                    'conversion_factor' => 10,
                    'selling_price' => 14000,
                    'foreigner_price' => 28000,
                ],
            ],
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('code', 'MED-PARA-01')->first();
        $this->assertNotNull($product);
        $this->assertEquals(1500, (float) $product->selling_price);
        $this->assertEquals(3000, (float) $product->foreigner_price);
        $this->assertEquals(3000, (float) $product->effective_foreigner_price);

        $stripUnit = $product->productUnits()->where('unit_id', $this->unitStrip->id)->first();
        $this->assertNotNull($stripUnit);
        $this->assertEquals(14000, (float) $stripUnit->selling_price);
        $this->assertEquals(28000, (float) $stripUnit->foreigner_price);
        $this->assertEquals(28000, (float) $stripUnit->effective_foreigner_price);
    }

    public function test_product_fallback_to_automatic_markup_percent_when_foreigner_price_is_null(): void
    {
        Setting::set('foreigner_markup_percent', 50.00, 'number');

        $response = $this->post(route('products.store'), [
            'code' => 'MED-AMOX-01',
            'name' => 'Amoxicillin 500mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 8000,
            'selling_price' => 10000,
            'foreigner_price' => null, // empty -> fallback +50%
            'min_stock' => 5,
            'multi_units' => [
                [
                    'unit_id' => $this->unitStrip->id,
                    'conversion_factor' => 10,
                    'selling_price' => 95000,
                    'foreigner_price' => null, // empty -> fallback to base foreigner * factor
                ],
            ],
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('code', 'MED-AMOX-01')->first();
        $this->assertNotNull($product);
        $this->assertNull($product->foreigner_price);

        // Effective foreigner price should be 10,000 * 1.50 = 15,000
        $this->assertEquals(15000, (float) $product->effective_foreigner_price);

        $stripUnit = $product->productUnits()->where('unit_id', $this->unitStrip->id)->first();
        $this->assertNotNull($stripUnit);
        $this->assertNull($stripUnit->foreigner_price);
        // Strip effective foreigner price should be 15,000 * 10 = 150,000
        $this->assertEquals(150000, (float) $stripUnit->effective_foreigner_price);
    }

    public function test_pos_sale_regular_customer_uses_regular_price(): void
    {
        $product = Product::create([
            'code' => 'MED-TEST-01',
            'name' => 'Antasida Doen Tablet',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 500,
            'selling_price' => 1000,
            'foreigner_price' => 2500,
            'current_stock' => 100,
            'min_stock' => 10,
        ]);

        ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-001',
            'stock' => 100,
            'initial_stock' => 100,
            'hpp' => 500,
            'expired_date' => Carbon::now()->addYear(),
        ]);

        $response = $this->post(route('sales.store'), [
            'customer_name' => 'Budi Santoso',
            'customer_type' => 'regular',
            'payment_method' => 'cash',
            'paid_amount' => 5000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $this->unitTablet->id,
                    'conversion_factor' => 1,
                    'qty' => 5,
                    'price' => 1000, // Regular price
                    'discount_amount' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();

        $sale = Sale::latest('id')->first();
        $this->assertNotNull($sale);
        $this->assertEquals('regular', $sale->customer_type);
        $this->assertFalse($sale->isForeigner());
        $this->assertEquals(5000, (float) $sale->total_amount);
        $this->assertEquals(2500, (float) $sale->gross_profit); // (5 * 1000) - (5 * 500)
    }

    public function test_pos_sale_foreigner_customer_uses_foreigner_price_and_stores_customer_type(): void
    {
        $product = Product::create([
            'code' => 'MED-TEST-02',
            'name' => 'Ibuprofen 400mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 1000,
            'selling_price' => 2000,
            'foreigner_price' => 5000, // Tourist price
            'current_stock' => 50,
            'min_stock' => 5,
        ]);

        ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-IBU-01',
            'stock' => 50,
            'initial_stock' => 50,
            'hpp' => 1000,
            'expired_date' => Carbon::now()->addYear(),
        ]);

        $response = $this->post(route('sales.store'), [
            'customer_name' => 'John Doe (Australia)',
            'customer_type' => 'foreigner',
            'payment_method' => 'cash',
            'paid_amount' => 20000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $this->unitTablet->id,
                    'conversion_factor' => 1,
                    'qty' => 4,
                    'price' => 5000, // Foreigner price
                    'discount_amount' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();

        $sale = Sale::latest('id')->first();
        $this->assertNotNull($sale);
        $this->assertEquals('foreigner', $sale->customer_type);
        $this->assertTrue($sale->isForeigner());
        $this->assertEquals(20000, (float) $sale->total_amount); // 4 * 5000
        $this->assertEquals(16000, (float) $sale->gross_profit); // 20000 - (4 * 1000)

        // Check show page displays WNA badge
        $showResponse = $this->get(route('sales.show', $sale->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('WNA / Tourist');
    }

    public function test_pos_sale_multi_unit_with_foreigner_price(): void
    {
        $product = Product::create([
            'code' => 'MED-TEST-03',
            'name' => 'Cetirizine 10mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 500,
            'selling_price' => 1000,
            'foreigner_price' => 2000,
            'current_stock' => 100,
            'min_stock' => 10,
        ]);

        $product->productUnits()->create([
            'unit_id' => $this->unitTablet->id,
            'conversion_factor' => 1,
            'selling_price' => 1000,
            'foreigner_price' => 2000,
            'is_base' => true,
        ]);

        $product->productUnits()->create([
            'unit_id' => $this->unitStrip->id,
            'conversion_factor' => 10,
            'selling_price' => 9000,
            'foreigner_price' => 18000, // 1 Strip bule = Rp 18.000
            'is_base' => false,
        ]);

        ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-CET-01',
            'stock' => 100,
            'initial_stock' => 100,
            'hpp' => 500,
            'expired_date' => Carbon::now()->addYear(),
        ]);

        // Foreigner customer buys 2 Strips (= 20 Tablets)
        $response = $this->post(route('sales.store'), [
            'customer_name' => 'Michael Smith',
            'customer_type' => 'foreigner',
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $this->unitStrip->id,
                    'conversion_factor' => 10,
                    'qty' => 2,
                    'price' => 18000, // 2 * 18000 = 36000
                    'discount_amount' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();

        $sale = Sale::latest('id')->first();
        $this->assertNotNull($sale);
        $this->assertEquals('foreigner', $sale->customer_type);
        $this->assertEquals(36000, (float) $sale->total_amount);

        // Stock in database should be 100 - (2 * 10) = 80 Tablets
        $product->refresh();
        $this->assertEquals(80, $product->current_stock);
    }
}
