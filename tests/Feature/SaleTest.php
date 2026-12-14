<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Unit;
use App\Models\User;
use App\Services\PurchaseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    private function openShiftFor(User $user): Shift
    {
        return Shift::create([
            'user_id' => $user->id,
            'start_time' => Carbon::now(),
            'starting_cash' => 100000,
            'cash_sales' => 0,
            'non_cash_sales' => 0,
            'total_sales' => 0,
            'expected_cash' => 100000,
            'transactions_count' => 0,
            'status' => 'open',
        ]);
    }

    public function test_pos_sale_deducts_batch_stock_fefo_and_calculates_profit(): void
    {
        $kasir = User::create([
            'name' => 'Kasir',
            'email' => 'kasir@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);

        $product = Product::create([
            'code' => 'MED-SALES-1',
            'name' => 'Paracetamol 500mg',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 5000,
            'selling_price' => 6000,
            'current_stock' => 30,
        ]);

        // Batch 1: Expiring earlier (FEFO first)
        $batch1 = ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-EARLY',
            'expired_date' => Carbon::now()->addMonths(3),
            'stock' => 10,
            'purchase_price' => 5000,
            'hpp' => 5000,
            'selling_price' => 6000,
        ]);

        // Batch 2: Expiring later
        $batch2 = ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-LATER',
            'expired_date' => Carbon::now()->addMonths(12),
            'stock' => 20,
            'purchase_price' => 5000,
            'hpp' => 5000,
            'selling_price' => 6000,
        ]);

        // Sell 15 items: should take 10 from Batch 1 and 5 from Batch 2
        $response = $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-TEST-FEFO-01',
            'customer_name' => 'Budi',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 15,
                    'price' => 6000,
                    'discount_amount' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sales', [
            'receipt_number' => 'TRX-TEST-FEFO-01',
            'total_amount' => 90000, // 15 * 6,000
            'total_hpp' => 75000, // 15 * 5,000
            'gross_profit' => 15000,
            'change_amount' => 10000, // 100,000 - 90,000
        ]);

        $batch1->refresh();
        $batch2->refresh();
        $product->refresh();

        $this->assertEquals(0, $batch1->stock);
        $this->assertEquals(15, $batch2->stock);
        $this->assertEquals(15, $product->current_stock);
    }

    public function test_pos_sale_auto_resolves_duplicate_receipt_number(): void
    {
        $kasir = User::create([
            'name' => 'Kasir 2',
            'email' => 'kasir2@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-2', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);

        $product = Product::create([
            'code' => 'MED-SALES-2',
            'name' => 'Antasida',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 5000,
            'selling_price' => 6000,
            'current_stock' => 50,
        ]);

        // First sale with receipt number TRX-DUPLICATE-01
        $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-DUPLICATE-01',
            'customer_name' => 'Budi 1',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                ['product_id' => $product->id, 'qty' => 1, 'price' => 6000, 'discount_amount' => 0],
            ],
        ])->assertRedirect();

        // Second sale submitting the SAME receipt number: should not fail, should auto-resolve to a new unique receipt number
        $secondResponse = $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-DUPLICATE-01',
            'customer_name' => 'Budi 2',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                ['product_id' => $product->id, 'qty' => 1, 'price' => 6000, 'discount_amount' => 0],
            ],
        ]);

        $secondResponse->assertRedirect();
        $this->assertEquals(2, Sale::count());
    }

    public function test_pos_sale_fails_when_paid_amount_is_less_than_grand_total(): void
    {
        $kasir = User::create([
            'name' => 'Kasir 3',
            'email' => 'kasir3@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-3', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);

        $product = Product::create([
            'code' => 'MED-SALES-3',
            'name' => 'Amoxicillin 500mg',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 8000,
            'selling_price' => 10000,
            'current_stock' => 20,
        ]);

        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-AMOX-1',
            'expired_date' => Carbon::now()->addMonths(6),
            'stock' => 20,
            'purchase_price' => 8000,
            'hpp' => 8000,
            'selling_price' => 10000,
        ]);

        // Total is 2 * 10,000 = 20,000. Paid amount is only 15,000 (< grand total)
        $response = $this->from(route('sales.create'))->post(route('sales.store'), [
            'receipt_number' => 'TRX-UNDERPAID-01',
            'customer_name' => 'Pasien Kurang Bayar',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 15000,
            'items' => [
                ['product_id' => $product->id, 'qty' => 2, 'price' => 10000, 'discount_amount' => 0],
            ],
        ]);

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHasErrors('paid_amount');

        // Verify transaction is not recorded
        $this->assertDatabaseMissing('sales', [
            'receipt_number' => 'TRX-UNDERPAID-01',
        ]);
        $this->assertEquals(0, Sale::count());

        // Verify stock is rolled back / not deducted
        $batch->refresh();
        $product->refresh();
        $this->assertEquals(20, $batch->stock);
        $this->assertEquals(20, $product->current_stock);
    }

    public function test_pos_sale_accepts_formatted_currency_paid_amount(): void
    {
        $kasir = User::create([
            'name' => 'Kasir 4',
            'email' => 'kasir4@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-4', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);

        $product = Product::create([
            'code' => 'MED-SALES-4',
            'name' => 'Vitamin C 500mg',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 4000,
            'selling_price' => 5000,
            'current_stock' => 20,
        ]);

        // Submit paid_amount as "50.000" (formatted string)
        $response = $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-FORMATTED-01',
            'customer_name' => 'Pasien Formatting',
            'discount_amount' => '5.000',
            'payment_method' => 'cash',
            'paid_amount' => '50.000',
            'items' => [
                ['product_id' => $product->id, 'qty' => 2, 'price' => 5000, 'discount_amount' => 0],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sales', [
            'receipt_number' => 'TRX-FORMATTED-01',
            'total_amount' => 5000, // (2 * 5000) - 5000 discount
            'paid_amount' => 50000,
            'change_amount' => 45000,
        ]);
    }

    public function test_pos_sale_fails_if_no_active_shift_open(): void
    {
        $kasir = User::create([
            'name' => 'Kasir No Shift',
            'email' => 'noshift@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-ns', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);

        $product = Product::create([
            'code' => 'MED-NS-1',
            'name' => 'Bodrex Extra',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 4000,
            'selling_price' => 5000,
            'current_stock' => 20,
        ]);

        $response = $this->from(route('sales.create'))->post(route('sales.store'), [
            'receipt_number' => 'TRX-NOSHIFT-01',
            'customer_name' => 'Pelanggan',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                ['product_id' => $product->id, 'qty' => 1, 'price' => 5000, 'discount_amount' => 0],
            ],
        ]);

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHasErrors('shift');

        $this->assertDatabaseMissing('sales', [
            'receipt_number' => 'TRX-NOSHIFT-01',
        ]);
    }

    public function test_pos_create_displays_products_even_if_stock_is_zero(): void
    {
        $kasir = User::create([
            'name' => 'Kasir Zero Stock',
            'email' => 'zerostock@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-zero', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Tablet', 'short_name' => 'tab']);

        // Product with stock > 0
        $productWithStock = Product::create([
            'code' => 'MED-STOCK-1',
            'name' => 'Paracetamol Ada Stok',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 1000,
            'selling_price' => 1500,
            'current_stock' => 10,
            'is_active' => true,
        ]);

        // Product with stock = 0
        $productZeroStock = Product::create([
            'code' => 'MED-ZERO-1',
            'name' => 'Ibuprofen Stok Habis',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 2000,
            'selling_price' => 3000,
            'current_stock' => 0,
            'is_active' => true,
        ]);

        $response = $this->get(route('sales.create'));

        $response->assertOk();
        $response->assertViewHas('products', function ($products) use ($productWithStock, $productZeroStock) {
            return $products->contains($productWithStock) && $products->contains($productZeroStock);
        });
        $response->assertSee('Ibuprofen Stok Habis');
        $response->assertSee('0 (Habis)');
    }

    public function test_pos_can_transact_product_with_zero_stock(): void
    {
        $kasir = User::create([
            'name' => 'Kasir Transact Zero',
            'email' => 'transactzero@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $shift = $this->openShiftFor($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-tz', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);

        $productZero = Product::create([
            'code' => 'MED-ZERO-2',
            'name' => 'Antasida Habis Tapi Dijual',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 4000,
            'selling_price' => 5000,
            'current_stock' => 0,
            'is_active' => true,
        ]);

        $response = $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-ZERO-01',
            'customer_name' => 'Budi Zero',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                [
                    'product_id' => $productZero->id,
                    'qty' => 2,
                    'price' => 5000,
                    'discount_amount' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sales', [
            'receipt_number' => 'TRX-ZERO-01',
            'total_amount' => 10000,
            'total_hpp' => 8000, // 2 * 4000
            'gross_profit' => 2000,
        ]);

        $this->assertDatabaseHas('sale_items', [
            'product_id' => $productZero->id,
            'product_batch_id' => null,
            'qty' => 2,
            'price' => 5000,
            'hpp' => 4000,
            'subtotal' => 10000,
        ]);

        $shift->refresh();
        $this->assertEquals(10000, $shift->cash_sales);
        $this->assertEquals(1, $shift->transactions_count);

        $productZero->refresh();
        $this->assertEquals(-2, $productZero->current_stock);
        $this->assertStringContainsString('-2 strip (Minus)', $productZero->formatted_stock_breakdown);
    }

    public function test_pos_transaction_makes_stock_negative_and_reconciles_with_incoming_purchase(): void
    {
        $kasir = User::create([
            'name' => 'Kasir Mines Test',
            'email' => 'minestest@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-mines', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Tablet', 'short_name' => 'tab']);

        $product = Product::create([
            'code' => 'MED-MINES-1',
            'name' => 'Paracetamol Mines',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 1000,
            'selling_price' => 1500,
            'current_stock' => 0,
            'is_active' => true,
        ]);

        // 1. First sale: 3 sold when stock is 0 -> current_stock should become -3
        $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-MINES-01',
            'customer_name' => 'Pasien 1',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 5000,
            'items' => [
                ['product_id' => $product->id, 'qty' => 3, 'price' => 1500, 'discount_amount' => 0],
            ],
        ])->assertRedirect();

        $product->refresh();
        $this->assertEquals(-3, $product->current_stock);

        // 2. Second sale: 2 more sold -> current_stock should become -5
        $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-MINES-02',
            'customer_name' => 'Pasien 2',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 5000,
            'items' => [
                ['product_id' => $product->id, 'qty' => 2, 'price' => 1500, 'discount_amount' => 0],
            ],
        ])->assertRedirect();

        $product->refresh();
        $this->assertEquals(-5, $product->current_stock);

        // 3. Incoming purchase of 10 items via PurchaseService
        $pbf = Pbf::create([
            'code' => 'PBF-MINES-01',
            'name' => 'PBF Kimia Farma',
            'phone' => '08123456789',
            'address' => 'Jl. PBF No. 1',
        ]);

        $purchaseService = app(PurchaseService::class);
        $purchaseService->createPurchase([
            'invoice_number' => 'INV-PBF-MINES-01',
            'invoice_date' => Carbon::now()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'due_date' => Carbon::now()->addMonth()->format('Y-m-d'),
            'payment_type' => 'cash',
            'discount_amount' => 0,
            'tax_percent' => 0,
            'is_consignment' => false,
        ], [
            [
                'product_id' => $product->id,
                'unit_id' => $unit->id,
                'batch_no' => 'BATCH-RECON-01',
                'expired_date' => Carbon::now()->addYear()->format('Y-m-d'),
                'qty' => 10,
                'purchase_price' => 1000,
                'discount_percent' => 0,
                'tax_percent' => 0,
                'margin_percent' => 20,
            ],
        ]);

        $product->refresh();
        // Since -5 was owed, 10 - 5 = 5 remaining in batch and in current_stock!
        $this->assertEquals(5, $product->current_stock);

        $batch = ProductBatch::where('product_id', $product->id)->first();
        $this->assertEquals(5, $batch->stock);
    }

    public function test_sale_stores_customer_phone_and_generates_whatsapp_url(): void
    {
        $kasir = User::create([
            'name' => 'Kasir WA',
            'email' => 'kasir_wa@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-wa', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);
        $product = Product::create([
            'code' => 'MED-WA-1',
            'name' => 'Amoxicillin 500mg',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 5000,
            'selling_price' => 7000,
            'current_stock' => 10,
        ]);

        ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-WA-1',
            'expired_date' => Carbon::now()->addMonths(6),
            'stock' => 10,
            'purchase_price' => 5000,
            'hpp' => 5000,
            'selling_price' => 7000,
        ]);

        $response = $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-TEST-WA-01',
            'customer_name' => 'Pak Joko',
            'customer_phone' => '081234567890',
            'phone_country_code' => '+62',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 1,
                    'price' => 7000,
                    'discount_amount' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sales', [
            'receipt_number' => 'TRX-TEST-WA-01',
            'customer_name' => 'Pak Joko',
            'customer_phone' => '+6281234567890',
        ]);

        $sale = Sale::where('receipt_number', 'TRX-TEST-WA-01')->first();
        $this->assertEquals('https://wa.me/6281234567890', $sale->whatsapp_url);

        // Test with different format: +62 812-3456-7890
        $sale->customer_phone = '+62 812-3456-7890';
        $this->assertEquals('https://wa.me/6281234567890', $sale->whatsapp_url);

        // Test with international number: Australia +61
        $sale->customer_phone = '+61412345678';
        $this->assertEquals('https://wa.me/61412345678', $sale->whatsapp_url);

        // Test null if empty
        $sale->customer_phone = null;
        $this->assertNull($sale->whatsapp_url);

        // Test sales.index displays phone and whatsapp link
        $sale->customer_phone = '+6281234567890';
        $sale->save();

        $indexResponse = $this->get(route('sales.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('+6281234567890');
        $indexResponse->assertSee('https://wa.me/6281234567890');

        // Test sales.index search by phone
        $searchResponse = $this->get(route('sales.index', ['search' => '81234567890']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('TRX-TEST-WA-01');

        // Test sales.show displays phone and whatsapp link
        $showResponse = $this->get(route('sales.show', $sale->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('+6281234567890');
        $showResponse->assertSee('https://wa.me/6281234567890');

        // Test international sale store (e.g. Foreigner Australia +61)
        $responseForeign = $this->post(route('sales.store'), [
            'receipt_number' => 'TRX-TEST-AU-01',
            'customer_name' => 'John Smith',
            'customer_type' => 'foreigner',
            'customer_phone' => '412345678',
            'phone_country_code' => '+61',
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 1,
                    'price' => 7000,
                    'discount_amount' => 0,
                ],
            ],
        ]);
        $responseForeign->assertRedirect();
        $this->assertDatabaseHas('sales', [
            'receipt_number' => 'TRX-TEST-AU-01',
            'customer_name' => 'John Smith',
            'customer_phone' => '+61412345678',
        ]);
        $saleAu = Sale::where('receipt_number', 'TRX-TEST-AU-01')->first();
        $this->assertEquals('https://wa.me/61412345678', $saleAu->whatsapp_url);
    }

    public function test_resubmitting_the_same_pos_form_records_the_sale_and_deducts_stock_only_once(): void
    {
        $kasir = User::create([
            'name' => 'Kasir Klik Ganda',
            'email' => 'klikganda@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);
        $unit = Unit::create(['name' => 'Tablet', 'short_name' => 'tab']);
        $product = Product::create([
            'code' => 'MED-DOUBLE-1',
            'name' => 'Inflason',
            'unit_id' => $unit->id,
            'last_hpp' => 1000,
            'selling_price' => 1500,
            'current_stock' => 10,
        ]);
        ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-DOUBLE',
            'expired_date' => Carbon::now()->addYear(),
            'stock' => 10,
            'purchase_price' => 1000,
            'hpp' => 1000,
            'selling_price' => 1500,
        ]);
        $formData = [
            'receipt_number' => 'TRX-DOUBLE-01',
            'submission_token' => 'token-halaman-kasir-1',
            'payment_method' => 'cash',
            'paid_amount' => 5000,
            'items' => [
                ['product_id' => $product->id, 'qty' => 2, 'price' => 1500, 'discount_amount' => 0],
            ],
        ];
        $firstResponse = $this->post(route('sales.store'), $formData);
        $firstSale = Sale::sole();

        $repeatedResponse = $this->post(route('sales.store'), $formData);

        $firstResponse->assertRedirect(route('sales.show', $firstSale->id));
        $repeatedResponse->assertRedirect(route('sales.show', $firstSale->id));
        $this->assertSame(1, Sale::count());
        $this->assertSame(8, $product->refresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_pos_page_issues_a_fresh_submission_token_on_each_visit(): void
    {
        $kasir = User::create([
            'name' => 'Kasir Token',
            'email' => 'token@pos.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($kasir);
        $this->openShiftFor($kasir);

        $firstToken = $this->get(route('sales.create'))->viewData('submissionToken');
        $secondToken = $this->get(route('sales.create'))->viewData('submissionToken');

        $this->assertNotEmpty($firstToken);
        $this->assertNotSame($firstToken, $secondToken);
    }
}
