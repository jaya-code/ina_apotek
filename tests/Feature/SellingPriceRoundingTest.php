<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellingPriceRoundingTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::create([
            'name' => 'Manager Apotek',
            'email' => 'manager@rounding.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($this->manager);
    }

    public function test_setting_selling_price_rounding_configuration(): void
    {
        // 1. Set to 500
        $resp = $this->put(route('settings.update'), [
            'pharmacy_name' => 'Apotek Rounding',
            'default_margin' => 20,
            'selling_price_rounding' => 500,
        ]);
        $resp->assertSessionHasNoErrors();
        $this->assertEquals(500, (int) Setting::get('selling_price_rounding'));

        // 2. Set to 100
        $resp = $this->put(route('settings.update'), [
            'pharmacy_name' => 'Apotek Rounding',
            'default_margin' => 20,
            'selling_price_rounding' => 100,
        ]);
        $resp->assertSessionHasNoErrors();
        $this->assertEquals(100, (int) Setting::get('selling_price_rounding'));

        // 3. Reject invalid rounding value
        $respInvalid = $this->put(route('settings.update'), [
            'pharmacy_name' => 'Apotek Rounding',
            'default_margin' => 20,
            'selling_price_rounding' => 250, // Not in 0, 50, 100, 500, 1000
        ]);
        $respInvalid->assertSessionHasErrors('selling_price_rounding');
    }

    public function test_purchase_service_applies_rounding_to_selling_price(): void
    {
        $purchaseService = app(PurchaseService::class);

        // Test 1: Rounding 500 (e.g. 40.321 -> 40.500)
        Setting::set('selling_price_rounding', 500, 'number', 'finance');
        $pricing = $purchaseService->calculateItemPricing([
            'purchase_price' => 40321,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'margin_percent' => 0,
        ]);
        $this->assertEquals(40321, $pricing['hpp']);
        $this->assertEquals(40500, $pricing['selling_price']);

        // Test 2: Rounding 100 (40.321 -> 40.400)
        Setting::set('selling_price_rounding', 100, 'number', 'finance');
        $pricing100 = $purchaseService->calculateItemPricing([
            'purchase_price' => 40321,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'margin_percent' => 0,
        ]);
        $this->assertEquals(40400, $pricing100['selling_price']);

        // Test 3: Rounding 1000 (40.321 -> 41.000)
        Setting::set('selling_price_rounding', 1000, 'number', 'finance');
        $pricing1000 = $purchaseService->calculateItemPricing([
            'purchase_price' => 40321,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'margin_percent' => 0,
        ]);
        $this->assertEquals(41000, $pricing1000['selling_price']);

        // Test 4: Rounding 0 (Exact value 40.321)
        Setting::set('selling_price_rounding', 0, 'number', 'finance');
        $pricing0 = $purchaseService->calculateItemPricing([
            'purchase_price' => 40321,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'margin_percent' => 0,
        ]);
        $this->assertEquals(40321, $pricing0['selling_price']);
    }

    public function test_product_auto_recalculate_selling_price_respects_rounding(): void
    {
        Setting::set('selling_price_rounding', 500, 'number', 'finance');

        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);
        $category = Category::create([
            'name' => 'Analgesik',
            'slug' => 'analgesik',
            'default_margin' => 15.00,
        ]);

        // HPP 35.100 with margin 15% = 35.100 * 1.15 = 40.365 -> rounded to 500 = 40.500
        $resp = $this->post(route('products.store'), [
            'code' => 'MED-ROUND-001',
            'name' => 'Obat Sakit Kepala',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 35100,
            'min_stock' => 5,
        ]);
        $resp->assertSessionHasNoErrors();

        $product = Product::where('code', 'MED-ROUND-001')->first();
        $this->assertNotNull($product);
        $this->assertEquals(40500, (float) $product->selling_price);

        // Update margin to 20%: 35.100 * 1.20 = 42.120 -> rounded to 500 = 42.500
        $updateResp = $this->patch(route('products.update-margin', $product->id), [
            'custom_margin' => 20.00,
            'recalculate_selling_price' => 1,
        ]);
        $updateResp->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertEquals(42500, (float) $product->selling_price);
    }

    public function test_download_product_import_template_returns_excel_stream(): void
    {
        $resp = $this->get(route('products.download-template'));
        $resp->assertStatus(200);
        $resp->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $resp->assertHeader('Content-Disposition', 'attachment; filename=template_import_katalog_obat.xlsx');
    }
}
