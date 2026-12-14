<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockOpname;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected Category $category;

    protected Unit $unitTablet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::create([
            'name' => 'Manager Apotek',
            'email' => 'manager@opname.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($this->manager);

        $this->category = Category::create([
            'name' => 'Obat Bebas',
            'slug' => 'obat-bebas',
        ]);

        $this->unitTablet = Unit::create(['name' => 'Tablet', 'short_name' => 'Tab']);
    }

    public function test_user_can_create_stock_opname_session_and_take_stock_snapshot(): void
    {
        $prod1 = Product::create([
            'code' => 'MED-001',
            'name' => 'Paracetamol 500mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 1000,
            'selling_price' => 1500,
            'current_stock' => 100,
            'min_stock' => 10,
        ]);

        $prod2 = Product::create([
            'code' => 'MED-002',
            'name' => 'Amoxicillin 500mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 2000,
            'selling_price' => 3000,
            'current_stock' => 50,
            'min_stock' => 5,
        ]);

        $response = $this->post(route('stock-opnames.store'), [
            'opname_date' => Carbon::now()->toDateString(),
            'notes' => 'Opname Rutin Bulanan',
        ]);

        $opname = StockOpname::latest('id')->first();
        $this->assertNotNull($opname);
        $response->assertRedirect(route('stock-opnames.show', $opname->id));

        $this->assertEquals('draft', $opname->status);
        $this->assertEquals(2, $opname->total_items);
        $this->assertEquals(2, $opname->matched_items);
        $this->assertEquals(0, $opname->difference_items);

        $items = $opname->items;
        $this->assertCount(2, $items);
        $this->assertEquals(100, $items->where('product_id', $prod1->id)->first()->system_stock);
        $this->assertEquals(50, $items->where('product_id', $prod2->id)->first()->system_stock);
    }

    public function test_user_can_update_draft_items_and_calculate_differences(): void
    {
        $product = Product::create([
            'code' => 'MED-003',
            'name' => 'Antasida Tablet',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 500,
            'selling_price' => 1000,
            'current_stock' => 50,
            'min_stock' => 10,
        ]);

        $opname = StockOpname::create([
            'opname_number' => StockOpname::generateOpnameNumber(),
            'opname_date' => Carbon::now(),
            'user_id' => $this->manager->id,
            'status' => 'draft',
            'total_items' => 1,
            'matched_items' => 1,
            'difference_items' => 0,
        ]);

        $item = $opname->items()->create([
            'product_id' => $product->id,
            'system_stock' => 50,
            'physical_stock' => 50,
            'difference_qty' => 0,
            'hpp' => 500,
            'difference_value' => 0,
        ]);

        // Physical count is 45 (deficit of 5 units = 5 * 500 = -Rp 2,500)
        $response = $this->put(route('stock-opnames.update-items', $opname->id), [
            'items' => [
                $item->id => [
                    'physical_stock' => 45,
                    'reason' => 'Obat Rusak / Pecah',
                    'notes' => '5 tablet pecah di rak',
                ],
            ],
        ]);

        $response->assertRedirect();

        $item->refresh();
        $this->assertEquals(45, $item->physical_stock);
        $this->assertEquals(-5, $item->difference_qty);
        $this->assertEquals(-2500, (float) $item->difference_value);
        $this->assertEquals('Obat Rusak / Pecah', $item->reason);

        $opname->refresh();
        $this->assertEquals(1, $opname->difference_items);
        $this->assertEquals(0, $opname->matched_items);
        $this->assertEquals(-5, $opname->total_difference_qty);
        $this->assertEquals(-2500, (float) $opname->total_difference_value);
    }

    public function test_applying_adjustment_reduces_stock_using_fefo_for_deficit_items(): void
    {
        $product = Product::create([
            'code' => 'MED-004',
            'name' => 'Ibuprofen 400mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 1000,
            'selling_price' => 2000,
            'current_stock' => 30,
            'min_stock' => 5,
        ]);

        // 2 Batches: Batch 1 expires earlier (10 units), Batch 2 expires later (20 units)
        $batch1 = ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-FEFO-01',
            'stock' => 10,
            'initial_stock' => 10,
            'hpp' => 1000,
            'expired_date' => Carbon::now()->addMonths(3),
        ]);

        $batch2 = ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-FEFO-02',
            'stock' => 20,
            'initial_stock' => 20,
            'hpp' => 1000,
            'expired_date' => Carbon::now()->addYear(),
        ]);

        $opname = StockOpname::create([
            'opname_number' => StockOpname::generateOpnameNumber(),
            'opname_date' => Carbon::now(),
            'user_id' => $this->manager->id,
            'status' => 'draft',
            'total_items' => 1,
            'matched_items' => 0,
            'difference_items' => 1,
            'total_difference_qty' => -6,
            'total_difference_value' => -6000,
        ]);

        $opname->items()->create([
            'product_id' => $product->id,
            'system_stock' => 30,
            'physical_stock' => 24, // Deficit of 6 units
            'difference_qty' => -6,
            'hpp' => 1000,
            'difference_value' => -6000,
            'reason' => 'Kadaluarsa / Expired',
        ]);

        // Apply Adjustment
        $response = $this->post(route('stock-opnames.adjust', $opname->id));
        $response->assertRedirect(route('stock-opnames.show', $opname->id));

        $opname->refresh();
        $this->assertEquals('adjusted', $opname->status);
        $this->assertNotNull($opname->adjusted_at);
        $this->assertEquals($this->manager->id, $opname->adjusted_by);

        // FEFO: Batch 1 (earlier) should be deducted by 6 (10 - 6 = 4)
        $batch1->refresh();
        $this->assertEquals(4, $batch1->stock);

        // Batch 2 remains untouched (20)
        $batch2->refresh();
        $this->assertEquals(20, $batch2->stock);

        // Product stock synced to 24 (4 + 20)
        $product->refresh();
        $this->assertEquals(24, $product->current_stock);
    }

    public function test_applying_adjustment_adds_stock_for_surplus_items(): void
    {
        $product = Product::create([
            'code' => 'MED-005',
            'name' => 'Cetirizine 10mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 800,
            'selling_price' => 1500,
            'current_stock' => 10,
            'min_stock' => 5,
        ]);

        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-CET-01',
            'stock' => 10,
            'initial_stock' => 10,
            'hpp' => 800,
            'expired_date' => Carbon::now()->addYear(),
        ]);

        $opname = StockOpname::create([
            'opname_number' => StockOpname::generateOpnameNumber(),
            'opname_date' => Carbon::now(),
            'user_id' => $this->manager->id,
            'status' => 'draft',
            'total_items' => 1,
            'matched_items' => 0,
            'difference_items' => 1,
            'total_difference_qty' => 5,
            'total_difference_value' => 4000,
        ]);

        $opname->items()->create([
            'product_id' => $product->id,
            'system_stock' => 10,
            'physical_stock' => 15, // Surplus of 5 units
            'difference_qty' => 5,
            'hpp' => 800,
            'difference_value' => 4000,
            'reason' => 'Bonus PBF Belum Terinput',
        ]);

        // Apply Adjustment
        $response = $this->post(route('stock-opnames.adjust', $opname->id));
        $response->assertRedirect();

        $batch->refresh();
        $this->assertEquals(15, $batch->stock);

        $product->refresh();
        $this->assertEquals(15, $product->current_stock);
    }

    public function test_cannot_modify_adjusted_stock_opname(): void
    {
        $product = Product::create([
            'code' => 'MED-006',
            'name' => 'Cough Syrup 60ml',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 15000,
            'selling_price' => 22000,
            'current_stock' => 10,
            'min_stock' => 2,
        ]);

        $opname = StockOpname::create([
            'opname_number' => StockOpname::generateOpnameNumber(),
            'opname_date' => Carbon::now(),
            'user_id' => $this->manager->id,
            'status' => 'adjusted', // Already locked
            'total_items' => 1,
        ]);

        $item = $opname->items()->create([
            'product_id' => $product->id,
            'system_stock' => 10,
            'physical_stock' => 10,
            'difference_qty' => 0,
            'hpp' => 15000,
            'difference_value' => 0,
        ]);

        $response = $this->put(route('stock-opnames.update-items', $opname->id), [
            'items' => [
                $item->id => ['physical_stock' => 8],
            ],
        ]);

        $response->assertSessionHasErrors('status');
    }

    public function test_printable_worksheet_and_report_views_render_successfully(): void
    {
        $product = Product::create([
            'code' => 'MED-007',
            'name' => 'Vitamin C 500mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 500,
            'selling_price' => 1000,
            'current_stock' => 100,
            'min_stock' => 20,
        ]);

        $opname = StockOpname::create([
            'opname_number' => StockOpname::generateOpnameNumber(),
            'opname_date' => Carbon::now(),
            'user_id' => $this->manager->id,
            'status' => 'draft',
            'total_items' => 1,
            'matched_items' => 1,
            'difference_items' => 0,
        ]);

        $opname->items()->create([
            'product_id' => $product->id,
            'system_stock' => 100,
            'physical_stock' => 100,
            'difference_qty' => 0,
            'hpp' => 500,
            'difference_value' => 0,
        ]);

        // Worksheet
        $worksheetResponse = $this->get(route('stock-opnames.print-worksheet', $opname->id));
        $worksheetResponse->assertStatus(200);
        $worksheetResponse->assertSee('LEMBAR KERJA PEMERIKSAAN FISIK STOK');
        $worksheetResponse->assertSee('Vitamin C 500mg');

        // Report
        $reportResponse = $this->get(route('stock-opnames.print-report', $opname->id));
        $reportResponse->assertStatus(200);
        $reportResponse->assertSee('BERITA ACARA HASIL STOK OPNAME');
        $reportResponse->assertSee('Vitamin C 500mg');
    }

    public function test_sales_made_before_the_physical_count_are_not_deducted_again_on_adjustment(): void
    {
        $product = Product::create([
            'code' => 'MED-COUNT-1',
            'name' => 'Vitamin C 500mg',
            'category_id' => $this->category->id,
            'unit_id' => $this->unitTablet->id,
            'last_hpp' => 1000,
            'selling_price' => 1500,
            'current_stock' => 100,
        ]);
        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-COUNT',
            'stock' => 100,
            'hpp' => 1000,
            'expired_date' => Carbon::now()->addYear(),
        ]);
        $this->post(route('stock-opnames.store'), [
            'opname_date' => Carbon::now()->toDateString(),
            'product_ids' => [$product->id],
        ]);
        $opname = StockOpname::sole();
        $item = $opname->items()->sole();
        $batch->update(['stock' => 90]);
        $product->syncStock();

        $this->put(route('stock-opnames.update-items', $opname->id), [
            'items' => [$item->id => ['physical_stock' => 88]],
        ]);
        $this->post(route('stock-opnames.adjust', $opname->id));

        $item->refresh();
        $this->assertSame(90, $item->system_stock);
        $this->assertSame(-2, $item->difference_qty);
        $this->assertSame(88, $product->refresh()->current_stock);
        $this->assertSame(88, $batch->refresh()->stock);
    }
}
