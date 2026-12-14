<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use App\Services\PurchaseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsManager(): User
    {
        $manager = User::create([
            'name' => 'Manager Toko',
            'email' => 'manager@hapus-faktur.com',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'is_active' => true,
        ]);
        $this->actingAs($manager);

        return $manager;
    }

    private function createProduct(): Product
    {
        $category = Category::create(['name' => 'Obat Bebas', 'slug' => 'obat-bebas', 'default_margin' => 20]);
        $unit = Unit::create(['name' => 'Tablet', 'short_name' => 'tab']);

        return Product::create([
            'code' => 'MED-DEL-1',
            'name' => 'Paracetamol 500mg',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'current_stock' => 0,
        ]);
    }

    private function receiveInvoice(Product $product, string $invoiceNumber, string $batchNo, int $qty): Purchase
    {
        $pbf = Pbf::firstOrCreate(['code' => 'PBF-DEL'], ['name' => 'PBF Hapus Faktur']);

        return app(PurchaseService::class)->createPurchase([
            'invoice_number' => $invoiceNumber,
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'pbf_id' => $pbf->id,
            'is_consignment' => false,
            'due_date' => Carbon::today()->addDays(30)->format('Y-m-d'),
            'discount_amount' => 0,
            'tax_percent' => 0,
        ], [
            [
                'product_id' => $product->id,
                'unit_id' => $product->unit_id,
                'conversion_factor' => 1,
                'batch_no' => $batchNo,
                'expired_date' => Carbon::today()->addYear()->format('Y-m-d'),
                'qty' => $qty,
                'purchase_price' => 1000,
                'margin_percent' => 20,
            ],
        ]);
    }

    public function test_deleting_an_unsold_invoice_removes_its_stock(): void
    {
        $this->actingAsManager();
        $product = $this->createProduct();
        $this->receiveInvoice($product, 'INV-KEEP', 'BATCH-KEEP', 4);
        $purchase = $this->receiveInvoice($product, 'INV-WRONG', 'BATCH-WRONG', 10);
        $wrongBatch = ProductBatch::where('batch_no', 'BATCH-WRONG')->firstOrFail();

        $response = $this->delete(route('purchases.destroy', $purchase->id));

        $response->assertRedirect(route('purchases.index'));
        $this->assertModelMissing($purchase);
        $this->assertModelMissing($wrongBatch);
        $this->assertSame(4, $product->refresh()->current_stock);
        $this->assertDatabaseMissing('stock_movements', ['reference_type' => 'purchase', 'reference_id' => $purchase->id]);
    }

    public function test_invoice_with_sold_items_cannot_be_deleted(): void
    {
        $this->actingAsManager();
        $product = $this->createProduct();
        $purchase = $this->receiveInvoice($product, 'INV-SOLD', 'BATCH-SOLD', 10);
        $batch = ProductBatch::where('batch_no', 'BATCH-SOLD')->firstOrFail();
        $sale = Sale::create([
            'user_id' => auth()->id(),
            'receipt_number' => 'TRX-SOLD-01',
            'transaction_date' => Carbon::now(),
            'total_amount' => 2400,
            'total_hpp' => 2000,
            'gross_profit' => 400,
            'payment_method' => 'cash',
            'paid_amount' => 2400,
        ]);
        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_batch_id' => $batch->id,
            'qty' => 2,
            'conversion_factor' => 1,
            'base_qty' => 2,
            'price' => 1200,
            'hpp' => 1000,
            'subtotal' => 2400,
            'subtotal_hpp' => 2000,
            'subtotal_profit' => 400,
        ]);
        $batch->update(['stock' => 8]);
        $product->syncStock();

        $response = $this->from(route('purchases.index'))->delete(route('purchases.destroy', $purchase->id));

        $response->assertSessionHasErrors('purchase');
        $this->assertModelExists($purchase);
        $this->assertSame(8, $batch->refresh()->stock);
        $this->assertSame(8, $product->refresh()->current_stock);
    }
}
