<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Unit;
use App\Models\User;
use App\Services\PurchaseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiUnitConversionTest extends TestCase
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

        $this->unitTablet = Unit::create(['name' => 'Tablet', 'short_name' => 'tab']);
        $this->unitStrip = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);
        $this->unitDus = Unit::create(['name' => 'Dus', 'short_name' => 'dus']);
    }

    public function test_complete_multi_unit_conversion_lifecycle(): void
    {
        // 1. Create Product with Multi-Level Units:
        // Base Unit: Tablet (1)
        // Strip: 10 Tablet
        // Dus: 100 Tablet
        $product = Product::create([
            'code' => 'MED-PCT-500',
            'name' => 'Paracetamol 500 mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'selling_price' => 1500, // Rp 1.500 / tablet
            'current_stock' => 0,
            'min_stock' => 20,
            'is_active' => true,
        ]);

        // Base unit
        $product->productUnits()->create([
            'unit_id' => $this->unitTablet->id,
            'conversion_factor' => 1,
            'selling_price' => 1500,
            'is_base' => true,
        ]);

        // Strip = 10 Tablet (Harga strip Rp 14.000)
        $product->productUnits()->create([
            'unit_id' => $this->unitStrip->id,
            'conversion_factor' => 10,
            'selling_price' => 14000,
            'is_base' => false,
        ]);

        // Dus = 100 Tablet (10 strip x 10 tablet = 100 tablet, Harga dus Rp 135.000)
        $product->productUnits()->create([
            'unit_id' => $this->unitDus->id,
            'conversion_factor' => 100,
            'selling_price' => 135000,
            'is_base' => false,
        ]);

        $this->assertCount(3, $product->available_units);

        // 2. Input Faktur PBF:
        // Beli: 5 Dus @ Rp 100.000/dus
        // Sistem otomatis menghitung 5 x 100 = 500 Tablet
        $purchaseService = app(PurchaseService::class);
        $purchase = $purchaseService->createPurchase(
            [
                'invoice_number' => 'INV-PBF-001',
                'invoice_date' => Carbon::now()->toDateString(),
                'pbf_id' => $this->pbf->id,
                'due_date' => Carbon::now()->addDays(30)->toDateString(),
                'payment_status' => 'unpaid',
            ],
            [
                [
                    'product_id' => $product->id,
                    'unit_id' => $this->unitDus->id,
                    'conversion_factor' => 100,
                    'batch_no' => 'BATCH-PCT-001',
                    'expired_date' => Carbon::now()->addYears(2)->toDateString(),
                    'qty' => 5, // 5 Dus
                    'purchase_price' => 100000, // Rp 100.000 / Dus
                    'discount_percent' => 0,
                    'tax_percent' => 0,
                    'margin_percent' => 20,
                ],
            ]
        );

        // Assert Purchase Item & Total
        $this->assertEquals(500000, $purchase->grand_total);
        $purchaseItem = $purchase->items->first();
        $this->assertEquals(5, $purchaseItem->qty);
        $this->assertEquals(100, $purchaseItem->conversion_factor);
        $this->assertEquals(500, $purchaseItem->base_qty);
        $this->assertEquals(100000, $purchaseItem->purchase_price);
        $this->assertEquals(1000, $purchaseItem->base_hpp);

        // Assert ProductBatch & Product Stock stored as 500 Tablet
        $product->refresh();
        $this->assertEquals(500, $product->current_stock);
        $batch = $product->batches->first();
        $this->assertEquals(500, $batch->stock);
        $this->assertEquals(1000, $batch->hpp); // HPP per tablet

        // 3. Penjualan Kasir POS:
        // A) Jual 2 Tablet -> Stok berkurang 2 -> Sisa 498
        $response1 = $this->actingAs($this->user)->post(route('sales.store'), [
            'receipt_number' => 'TRX-TEST-001',
            'customer_name' => 'Pelanggan 1',
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $this->unitTablet->id,
                    'conversion_factor' => 1,
                    'qty' => 2, // 2 tablet
                    'price' => 1500,
                    'discount_amount' => 0,
                ],
            ],
        ]);
        $response1->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertEquals(498, $product->current_stock);

        // B) Jual 1 Strip -> Sistem kurangi 10 tablet -> Sisa 488
        $response2 = $this->post(route('sales.store'), [
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $this->unitStrip->id,
                    'conversion_factor' => 10,
                    'qty' => 1, // 1 strip
                    'price' => 14000,
                    'discount_amount' => 0,
                ],
            ],
        ]);
        $response2->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertEquals(488, $product->current_stock);

        // C) Jual 1 Dus -> Sistem kurangi 100 tablet -> Sisa 388
        $response3 = $this->post(route('sales.store'), [
            'payment_method' => 'cash',
            'paid_amount' => 200000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $this->unitDus->id,
                    'conversion_factor' => 100,
                    'qty' => 1, // 1 dus
                    'price' => 135000,
                    'discount_amount' => 0,
                ],
            ],
        ]);
        $response3->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertEquals(388, $product->current_stock);

        // Check stock breakdown string
        $this->assertStringContainsString('388', $product->formatted_stock_breakdown);
        $this->assertStringContainsString('Dus', $product->formatted_stock_breakdown);
        $this->assertStringContainsString('Strip', $product->formatted_stock_breakdown);
    }

    public function test_product_controller_syncs_multi_units_via_http(): void
    {
        $response = $this->post(route('products.store'), [
            'code' => 'MED-AMX-001',
            'name' => 'Amoxicillin 500mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 500,
            'custom_margin' => 20,
            'selling_price' => 600,
            'min_stock' => 10,
            'multi_units' => [
                [
                    'unit_id' => $this->unitStrip->id,
                    'conversion_factor' => 10,
                    'selling_price' => 5800,
                ],
                [
                    'unit_id' => $this->unitDus->id,
                    'conversion_factor' => 100,
                    'selling_price' => 55000,
                ],
            ],
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('code', 'MED-AMX-001')->first();
        $this->assertNotNull($product);
        $this->assertCount(3, $product->productUnits);

        $stripUnit = $product->productUnits->where('unit_id', $this->unitStrip->id)->first();
        $this->assertEquals(10, $stripUnit->conversion_factor);
        $this->assertEquals(5800, $stripUnit->selling_price);

        $dusUnit = $product->productUnits->where('unit_id', $this->unitDus->id)->first();
        $this->assertEquals(100, $dusUnit->conversion_factor);
        $this->assertEquals(55000, $dusUnit->selling_price);
    }

    public function test_single_unit_product_backward_compatibility(): void
    {
        // Product created without any multi_units (only base unit Botol)
        $unitBotol = Unit::create(['name' => 'Botol', 'short_name' => 'btl']);
        $product = Product::create([
            'code' => 'MED-BTL-001',
            'name' => 'OBH Sirup 100ml',
            'category_id' => $this->category->id,
            'unit_id' => $unitBotol->id,
            'selling_price' => 20000,
            'current_stock' => 0,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $this->assertCount(1, $product->available_units);
        $this->assertEquals(1, $product->available_units[0]['conversion_factor']);

        // Buy 10 bottles @ Rp 15.000
        $purchaseService = app(PurchaseService::class);
        $purchase = $purchaseService->createPurchase(
            [
                'invoice_number' => 'INV-PBF-BTL-01',
                'invoice_date' => Carbon::now()->toDateString(),
                'pbf_id' => $this->pbf->id,
                'due_date' => Carbon::now()->addDays(30)->toDateString(),
                'payment_status' => 'paid',
            ],
            [
                [
                    'product_id' => $product->id,
                    'unit_id' => $unitBotol->id,
                    'batch_no' => 'BATCH-OBH-001',
                    'expired_date' => Carbon::now()->addYear()->toDateString(),
                    'qty' => 10,
                    'purchase_price' => 15000,
                    'margin_percent' => 20,
                ],
            ]
        );

        $product->refresh();
        $this->assertEquals(10, $product->current_stock);

        // Sell 3 bottles
        $response = $this->actingAs($this->user)->post(route('sales.store'), [
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 3,
                    'price' => 20000,
                ],
            ],
        ]);
        $response->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertEquals(7, $product->current_stock);
    }

    public function test_purchase_invoice_page_and_purchase_by_strip_unit(): void
    {
        $product = Product::create([
            'code' => 'MED-STRIP-TEST',
            'name' => 'Antasida Doen',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_purchase_price' => 500, // Rp 500 per tablet
            'last_hpp' => 500,
            'selling_price' => 600, // Rp 600 per tablet
            'current_stock' => 0,
            'min_stock' => 10,
            'is_active' => true,
        ]);

        // Base Unit: Tablet (1)
        $product->productUnits()->create([
            'unit_id' => $this->unitTablet->id,
            'conversion_factor' => 1,
            'selling_price' => 600,
            'is_base' => true,
        ]);

        // Strip: 10 Tablet (Purchase price Rp 5.000, Selling price Rp 6.000)
        $product->productUnits()->create([
            'unit_id' => $this->unitStrip->id,
            'conversion_factor' => 10,
            'selling_price' => 6000,
            'is_base' => false,
        ]);

        // Dus / Box: 100 Tablet (Purchase price Rp 50.000, Selling price Rp 60.000)
        $product->productUnits()->create([
            'unit_id' => $this->unitDus->id,
            'conversion_factor' => 100,
            'selling_price' => 60000,
            'is_base' => false,
        ]);

        // 1. Check purchases.create view renders units with purchase_price
        $viewResponse = $this->get(route('purchases.create'));
        $viewResponse->assertOk();
        $viewResponse->assertSee('Antasida Doen');
        $viewResponse->assertSee('Strip');
        $viewResponse->assertSee('Dus');

        // Verify available units in product
        $units = $product->available_units;
        $stripUnit = collect($units)->firstWhere('unit_id', $this->unitStrip->id);
        $this->assertNotNull($stripUnit);
        $this->assertEquals(10, $stripUnit['conversion_factor']);
        $this->assertEquals(5000, $stripUnit['purchase_price']); // 500 * 10

        $dusUnit = collect($units)->firstWhere('unit_id', $this->unitDus->id);
        $this->assertNotNull($dusUnit);
        $this->assertEquals(100, $dusUnit['conversion_factor']);
        $this->assertEquals(50000, $dusUnit['purchase_price']); // 500 * 100

        // 2. Buy 5 Strip @ Rp 5.000 / Strip
        $response = $this->post(route('purchases.store'), [
            'invoice_number' => 'INV-STRIP-001',
            'invoice_date' => Carbon::now()->toDateString(),
            'pbf_id' => $this->pbf->id,
            'due_date' => Carbon::now()->addDays(30)->toDateString(),
            'payment_status' => 'paid',
            'discount_amount' => 0,
            'tax_percent' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $this->unitStrip->id,
                    'conversion_factor' => 10,
                    'batch_no' => 'BATCH-STRIP-001',
                    'expired_date' => Carbon::now()->addYears(2)->toDateString(),
                    'qty' => 5, // 5 Strip
                    'purchase_price' => 5000, // Rp 5.000 / Strip
                    'margin_percent' => 20,
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();

        // 5 Strip * Rp 5.000 = Rp 25.000 total invoice
        $this->assertDatabaseHas('purchases', [
            'invoice_number' => 'INV-STRIP-001',
            'grand_total' => 25000,
        ]);

        // Purchase item details
        $this->assertDatabaseHas('purchase_items', [
            'product_id' => $product->id,
            'unit_id' => $this->unitStrip->id,
            'qty' => 5,
            'conversion_factor' => 10,
            'base_qty' => 50,
            'purchase_price' => 5000,
            'hpp' => 5000,
            'base_hpp' => 500,
        ]);

        // Stock updated as 50 Tablet
        $product->refresh();
        $this->assertEquals(50, $product->current_stock);
        $this->assertEquals(500, (float) $product->last_purchase_price);
        $this->assertEquals(500, (float) $product->last_hpp);
    }

    public function test_multi_unit_conversion_stores_distinct_barcodes_and_search_by_barcode(): void
    {
        // 1. Create product with distinct barcodes for base Tablet, Strip, and Dus
        $response = $this->post(route('products.store'), [
            'code' => 'MED-BAR-001',
            'barcode' => '899111111111', // Barcode Tablet / Satuan Terkecil
            'name' => 'Paracetamol Multi Barcode',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'selling_price' => 500,
            'min_stock' => 10,
            'multi_units' => [
                [
                    'unit_id' => $this->unitStrip->id,
                    'barcode' => '899222222222', // Barcode Strip
                    'conversion_factor' => 10,
                    'selling_price' => 4800,
                ],
                [
                    'unit_id' => $this->unitDus->id,
                    'barcode' => '899333333333', // Barcode Dus / Box
                    'conversion_factor' => 100,
                    'selling_price' => 45000,
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $product = Product::where('code', 'MED-BAR-001')->first();
        $this->assertNotNull($product);

        // 2. Verify productUnits table records distinct barcodes
        $this->assertDatabaseHas('product_units', [
            'product_id' => $product->id,
            'unit_id' => $this->unitTablet->id,
            'barcode' => '899111111111',
            'conversion_factor' => 1,
            'is_base' => 1,
        ]);
        $this->assertDatabaseHas('product_units', [
            'product_id' => $product->id,
            'unit_id' => $this->unitStrip->id,
            'barcode' => '899222222222',
            'conversion_factor' => 10,
        ]);
        $this->assertDatabaseHas('product_units', [
            'product_id' => $product->id,
            'unit_id' => $this->unitDus->id,
            'barcode' => '899333333333',
            'conversion_factor' => 100,
        ]);

        // 3. Verify available_units attribute carries the barcodes
        $available = $product->available_units;
        $this->assertCount(3, $available);

        $tabletUnit = collect($available)->firstWhere('unit_id', $this->unitTablet->id);
        $stripUnit = collect($available)->firstWhere('unit_id', $this->unitStrip->id);
        $dusUnit = collect($available)->firstWhere('unit_id', $this->unitDus->id);

        $this->assertEquals('899111111111', $tabletUnit['barcode']);
        $this->assertEquals('899222222222', $stripUnit['barcode']);
        $this->assertEquals('899333333333', $dusUnit['barcode']);

        // 4. Test searching product via multi-unit barcode on index catalog
        $respSearchStrip = $this->get(route('products.index', ['search' => '899222222222']));
        $respSearchStrip->assertStatus(200);
        $respSearchStrip->assertSee('Paracetamol Multi Barcode');

        $respSearchDus = $this->get(route('products.index', ['search' => '899333333333']));
        $respSearchDus->assertStatus(200);
        $respSearchDus->assertSee('Paracetamol Multi Barcode');

        // 5. Test API Search finding by Dus barcode
        $respApi = $this->getJson(route('products.api.search', ['q' => '899333333333']));
        $respApi->assertStatus(200);
        $json = $respApi->json();
        $this->assertNotEmpty($json);
        $this->assertEquals('MED-BAR-001', $json[0]['code']);
    }
}
