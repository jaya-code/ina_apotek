<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Models\Unit;
use App\Models\User;
use App\Services\PurchaseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseEditTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::create([
            'name' => 'Manager Toko',
            'email' => 'manager@apotek.com',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'is_active' => true,
        ]);
    }

    public function test_purchase_created_today_can_be_edited_and_updates_stock_properly(): void
    {
        $this->actingAs($this->manager);

        $pbf = Pbf::create([
            'code' => 'PBF-001',
            'name' => 'PT Kimia Farma Trading',
            'payment_term_days' => 30,
        ]);

        $category = Category::create([
            'name' => 'Obat Bebas',
            'slug' => 'obat-bebas',
            'default_margin' => 20,
        ]);

        $unit = Unit::create([
            'name' => 'Box',
            'short_name' => 'box',
        ]);

        $product = Product::create([
            'code' => 'PROD-001',
            'name' => 'Paracetamol 500mg',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'current_stock' => 0,
        ]);

        $purchaseService = app(PurchaseService::class);

        // 1. Create Purchase Today
        $purchase = $purchaseService->createPurchase([
            'invoice_number' => 'INV-ORIGINAL-01',
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::today()->addDays(30)->format('Y-m-d'),
            'payment_status' => 'unpaid',
            'discount_amount' => 0,
            'tax_percent' => 0,
            'notes' => 'Catatan awal',
        ], [
            [
                'product_id' => $product->id,
                'unit_id' => $unit->id,
                'conversion_factor' => 1,
                'batch_no' => 'BATCH-A1',
                'expired_date' => Carbon::today()->addYears(2)->format('Y-m-d'),
                'qty' => 10,
                'purchase_price' => 10000,
                'discount_percent' => 0,
                'discount_amount' => 0,
                'tax_percent' => 0,
                'margin_percent' => 20,
            ],
        ]);

        $this->assertTrue($purchase->canBeEdited());

        // Verify edit form can be opened
        $editResponse = $this->get(route('purchases.edit', $purchase->id));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('INV-ORIGINAL-01');
        $editResponse->assertSee('Paracetamol 500mg');

        $initialItem = $purchase->items()->first();

        // 2. Perform Update Today (change qty from 10 to 15, update invoice number and notes)
        $updateResponse = $this->put(route('purchases.update', $purchase->id), [
            'invoice_number' => 'INV-EDITED-01',
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::today()->addDays(30)->format('Y-m-d'),
            'payment_status' => 'paid',
            'discount_amount' => 5000,
            'tax_percent' => 11,
            'notes' => 'Catatan setelah diubah',
            'items' => [
                [
                    'id' => $initialItem->id,
                    'product_id' => $product->id,
                    'unit_id' => $unit->id,
                    'conversion_factor' => 1,
                    'batch_no' => 'BATCH-A1-REVISED',
                    'expired_date' => Carbon::today()->addYears(2)->format('Y-m-d'),
                    'qty' => 15,
                    'purchase_price' => 10000,
                    'discount_percent' => 0,
                    'discount_amount' => 0,
                    'tax_percent' => 0,
                    'margin_percent' => 25,
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('purchases.show', $purchase->id));
        $updateResponse->assertSessionHas('success');

        $purchase->refresh();
        $this->assertEquals('INV-EDITED-01', $purchase->invoice_number);
        $this->assertEquals('paid', $purchase->payment_status);
        $this->assertEquals('Catatan setelah diubah', $purchase->notes);
        $this->assertEquals(5000, $purchase->discount_amount);
        $this->assertEquals(11, $purchase->tax_percent);

        // Verify batch was updated
        $batch = ProductBatch::where('product_id', $product->id)->first();
        $this->assertNotNull($batch);
        $this->assertEquals('BATCH-A1-REVISED', $batch->batch_no);
        $this->assertEquals(15, $batch->stock);

        // Verify product current_stock is synced to 15
        $product->refresh();
        $this->assertEquals(15, $product->current_stock);
    }

    public function test_purchase_created_on_previous_day_cannot_be_edited(): void
    {
        $this->actingAs($this->manager);

        $pbf = Pbf::create([
            'code' => 'PBF-002',
            'name' => 'PT Anugrah Argon Medica',
            'payment_term_days' => 14,
        ]);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-2', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);
        $product = Product::create([
            'code' => 'PROD-002',
            'name' => 'Antasida Doen',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'current_stock' => 10,
        ]);

        $purchase = Purchase::create([
            'invoice_number' => 'INV-YESTERDAY-01',
            'invoice_date' => Carbon::yesterday()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::yesterday()->addDays(14)->format('Y-m-d'),
            'payment_status' => 'unpaid',
            'subtotal' => 50000,
            'grand_total' => 50000,
        ]);

        // Manually force created_at to yesterday
        $purchase->created_at = Carbon::yesterday();
        $purchase->save();

        $this->assertFalse($purchase->canBeEdited());

        // Attempt to access edit page
        $editResponse = $this->get(route('purchases.edit', $purchase->id));
        $editResponse->assertRedirect(route('purchases.show', $purchase->id));
        $editResponse->assertSessionHas('error');

        // Attempt to update via PUT
        $updateResponse = $this->put(route('purchases.update', $purchase->id), [
            'invoice_number' => 'INV-HACKED-01',
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::today()->format('Y-m-d'),
            'payment_status' => 'paid',
            'items' => [
                [
                    'product_id' => $product->id,
                    'batch_no' => 'BATCH-HACK',
                    'expired_date' => Carbon::today()->addYear()->format('Y-m-d'),
                    'qty' => 5,
                    'purchase_price' => 5000,
                    'margin_percent' => 20,
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('purchases.show', $purchase->id));
        $updateResponse->assertSessionHas('error');

        // Verify invoice was not changed
        $purchase->refresh();
        $this->assertEquals('INV-YESTERDAY-01', $purchase->invoice_number);
    }

    public function test_cannot_delete_or_reduce_item_below_sold_quantity(): void
    {
        $this->actingAs($this->manager);

        $pbf = Pbf::create([
            'code' => 'PBF-003',
            'name' => 'PT Enseval',
            'payment_term_days' => 30,
        ]);

        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas-3', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Tablet', 'short_name' => 'tab']);
        $product = Product::create([
            'code' => 'PROD-003',
            'name' => 'Vitamin C 500mg',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'current_stock' => 0,
        ]);

        $purchaseService = app(PurchaseService::class);

        $purchase = $purchaseService->createPurchase([
            'invoice_number' => 'INV-SOLD-TEST-01',
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::today()->addDays(30)->format('Y-m-d'),
            'payment_status' => 'unpaid',
        ], [
            [
                'product_id' => $product->id,
                'unit_id' => $unit->id,
                'conversion_factor' => 1,
                'batch_no' => 'BATCH-VITC-1',
                'expired_date' => Carbon::today()->addYear()->format('Y-m-d'),
                'qty' => 10,
                'purchase_price' => 1000,
                'margin_percent' => 20,
            ],
        ]);

        $item = $purchase->items()->first();
        $batch = $item->productBatch;

        // Simulate sale of 4 items from this batch in POS
        $shift = Shift::create([
            'user_id' => $this->manager->id,
            'start_time' => Carbon::now(),
            'starting_cash' => 100000,
            'status' => 'open',
        ]);

        $sale = Sale::create([
            'user_id' => $this->manager->id,
            'shift_id' => $shift->id,
            'receipt_number' => 'TRX-EDIT-TEST-01',
            'transaction_date' => Carbon::now(),
            'total_amount' => 4800,
            'total_hpp' => 4000,
            'gross_profit' => 800,
            'payment_method' => 'cash',
            'paid_amount' => 5000,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_batch_id' => $batch->id,
            'qty' => 4,
            'base_qty' => 4,
            'price' => 1200,
            'hpp' => 1000,
            'subtotal' => 4800,
            'subtotal_hpp' => 4000,
            'subtotal_profit' => 800,
        ]);
        $batch->stock -= 4; // remaining is 6
        $batch->save();

        // 1. Trying to delete this item completely should fail with validation error
        $responseDelete = $this->put(route('purchases.update', $purchase->id), [
            'invoice_number' => 'INV-SOLD-TEST-01',
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::today()->addDays(30)->format('Y-m-d'),
            'payment_status' => 'unpaid',
            'items' => [
                // Submitted another newly added item, omitting the sold item
                [
                    'product_id' => $product->id,
                    'unit_id' => $unit->id,
                    'conversion_factor' => 1,
                    'batch_no' => 'BATCH-OTHER',
                    'expired_date' => Carbon::today()->addYear()->format('Y-m-d'),
                    'qty' => 5,
                    'purchase_price' => 1000,
                    'margin_percent' => 20,
                ],
            ],
        ]);

        $responseDelete->assertSessionHasErrors('items');

        // 2. Trying to reduce qty to 2 (when 4 were already sold) should fail
        $responseReduce = $this->put(route('purchases.update', $purchase->id), [
            'invoice_number' => 'INV-SOLD-TEST-01',
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::today()->addDays(30)->format('Y-m-d'),
            'payment_status' => 'unpaid',
            'items' => [
                [
                    'id' => $item->id,
                    'product_id' => $product->id,
                    'unit_id' => $unit->id,
                    'conversion_factor' => 1,
                    'batch_no' => 'BATCH-VITC-1',
                    'expired_date' => Carbon::today()->addYear()->format('Y-m-d'),
                    'qty' => 2, // reduction of 8, but stock only has 6 left
                    'purchase_price' => 1000,
                    'margin_percent' => 20,
                ],
            ],
        ]);

        $responseReduce->assertSessionHasErrors('items');
    }

    public function test_adding_an_item_to_todays_invoice_settles_stock_sold_before_it_arrived(): void
    {
        $this->actingAs($this->manager);
        $pbf = Pbf::create(['code' => 'PBF-NEG', 'name' => 'PBF Stok Minus']);
        $unit = Unit::create(['name' => 'Sachet', 'short_name' => 'sct']);
        $alreadyOnInvoice = Product::create(['code' => 'PROD-ON', 'name' => 'Antasida', 'unit_id' => $unit->id, 'current_stock' => 0]);
        $soldBeforeArrival = Product::create(['code' => 'PROD-NEG', 'name' => 'Tolak Angin', 'unit_id' => $unit->id, 'current_stock' => -3]);
        $sale = Sale::create([
            'user_id' => $this->manager->id,
            'receipt_number' => 'TRX-NEG-01',
            'transaction_date' => Carbon::now(),
            'total_amount' => 9000,
            'total_hpp' => 6000,
            'gross_profit' => 3000,
            'payment_method' => 'cash',
            'paid_amount' => 9000,
        ]);
        $unbatchedSaleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $soldBeforeArrival->id,
            'product_batch_id' => null,
            'qty' => 3,
            'conversion_factor' => 1,
            'base_qty' => 3,
            'price' => 3000,
            'hpp' => 2000,
            'subtotal' => 9000,
            'subtotal_hpp' => 6000,
            'subtotal_profit' => 3000,
        ]);
        $itemData = fn (Product $product, string $batchNo, int $qty, ?int $id = null): array => [
            'id' => $id,
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'conversion_factor' => 1,
            'batch_no' => $batchNo,
            'expired_date' => Carbon::today()->addYear()->format('Y-m-d'),
            'qty' => $qty,
            'purchase_price' => 2000,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'tax_percent' => 0,
            'margin_percent' => 20,
        ];
        $header = [
            'invoice_number' => 'INV-NEG-01',
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::today()->addDays(30)->format('Y-m-d'),
            'payment_status' => 'unpaid',
            'discount_amount' => 0,
            'tax_percent' => 0,
        ];
        $purchase = app(PurchaseService::class)->createPurchase($header, [$itemData($alreadyOnInvoice, 'BATCH-ON', 5)]);
        $existingItemId = $purchase->items()->sole()->id;

        $response = $this->put(route('purchases.update', $purchase->id), $header + [
            'items' => [
                $itemData($alreadyOnInvoice, 'BATCH-ON', 5, $existingItemId),
                $itemData($soldBeforeArrival, 'BATCH-NEG', 10),
            ],
        ]);

        $response->assertRedirect(route('purchases.show', $purchase->id));
        $newBatch = ProductBatch::where('batch_no', 'BATCH-NEG')->firstOrFail();
        $this->assertSame(7, $newBatch->stock);
        $this->assertSame(7, $soldBeforeArrival->refresh()->current_stock);
        $this->assertSame($newBatch->id, $unbatchedSaleItem->refresh()->product_batch_id);
        $this->assertSame(5, $alreadyOnInvoice->refresh()->current_stock);
    }
}
