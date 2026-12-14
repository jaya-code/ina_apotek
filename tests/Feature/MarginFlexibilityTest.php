<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarginFlexibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_margin_hierarchy_and_overrides(): void
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'mgr@margin.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($manager);

        // 1. Default Apotek Margin: 20%
        Setting::set('default_margin', 20.00, 'number', 'margin');

        $unit = Unit::create(['name' => 'Strip', 'short_name' => 'strip']);

        // Category with custom margin: 15%
        $category = Category::create([
            'name' => 'Obat Bebas',
            'slug' => 'obat-bebas',
            'default_margin' => 15.00,
        ]);

        // Product A: uses category margin (15%)
        $productA = Product::create([
            'code' => 'PROD-A',
            'name' => 'Obat A',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'last_hpp' => 10000,
            'selling_price' => 11500,
        ]);

        $this->assertEquals(15.00, $productA->effective_margin);

        // Product B: overrides with custom product margin (25%)
        $productB = Product::create([
            'code' => 'PROD-B',
            'name' => 'Obat B',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'custom_margin' => 25.00,
            'last_hpp' => 10000,
            'selling_price' => 12500,
        ]);

        $this->assertEquals(25.00, $productB->effective_margin);

        // Product C: no category, uses system default margin (20%)
        $productC = Product::create([
            'code' => 'PROD-C',
            'name' => 'Obat C',
            'category_id' => null,
            'unit_id' => $unit->id,
            'last_hpp' => 10000,
            'selling_price' => 12000,
        ]);

        $this->assertEquals(20.00, $productC->effective_margin);

        // Quick margin update via endpoint
        $response = $this->patch(route('products.update-margin', $productA->id), [
            'custom_margin' => 35.00,
            'recalculate_selling_price' => 1,
        ]);

        $response->assertRedirect();
        $productA->refresh();
        $this->assertEquals(35.00, $productA->effective_margin);
        $this->assertEquals(13500, (float) $productA->selling_price);
    }

    public function test_margin_can_be_set_up_to_1000_percent(): void
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'mgr2@margin.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->actingAs($manager);

        // 1. Setting default margin up to 1000%
        $settingResp = $this->put(route('settings.update'), [
            'pharmacy_name' => 'Apotek Test',
            'default_margin' => 1000,
        ]);
        $settingResp->assertSessionHasNoErrors();
        $this->assertEquals(1000.0, (float) Setting::get('default_margin'));

        // Reject > 1000%
        $invalidSettingResp = $this->put(route('settings.update'), [
            'pharmacy_name' => 'Apotek Test',
            'default_margin' => 1000.01,
        ]);
        $invalidSettingResp->assertSessionHasErrors('default_margin');

        // 2. Category margin up to 1000%
        $catResp = $this->post(route('categories.store'), [
            'name' => 'Herbal Ekstrak',
            'default_margin' => 1000,
        ]);
        $catResp->assertSessionHasNoErrors();
        $category = Category::where('name', 'Herbal Ekstrak')->first();
        $this->assertNotNull($category);
        $this->assertEquals(1000.0, (float) $category->default_margin);

        // Reject Category > 1000%
        $invalidCatResp = $this->post(route('categories.store'), [
            'name' => 'Herbal Invalid',
            'default_margin' => 1001,
        ]);
        $invalidCatResp->assertSessionHasErrors('default_margin');

        // 3. Product custom margin up to 1000%
        $unit = Unit::create(['name' => 'Botol', 'short_name' => 'btl']);
        $prodResp = $this->post(route('products.store'), [
            'code' => 'PROD-1000',
            'name' => 'Obat Langka',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'custom_margin' => 1000,
            'last_hpp' => 10000,
            'min_stock' => 5,
        ]);
        $prodResp->assertSessionHasNoErrors();
        $product = Product::where('code', 'PROD-1000')->first();
        $this->assertNotNull($product);
        $this->assertEquals(1000.0, (float) $product->custom_margin);
        // HPP 10,000 with 1000% margin -> 10,000 * (1 + 10) = 110,000
        $this->assertEquals(110000.0, (float) $product->selling_price);

        // Reject Product custom_margin > 1000%
        $invalidProdResp = $this->patch(route('products.update-margin', $product->id), [
            'custom_margin' => 1000.5,
        ]);
        $invalidProdResp->assertSessionHasErrors('custom_margin');

        // Quick margin update to 1000%
        $updateResp = $this->patch(route('products.update-margin', $product->id), [
            'custom_margin' => 1000,
            'recalculate_selling_price' => 1,
        ]);
        $updateResp->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertEquals(1000.0, (float) $product->effective_margin);
        $this->assertEquals(110000.0, (float) $product->selling_price);

        // 4. BEP simulation profit_margin up to 1000%
        $bepResp = $this->post(route('bep.simulations.store'), [
            'title' => 'Simulasi Margin 1000%',
            'fixed_costs' => 10000000,
            'operational_costs' => 5000000,
            'target_sales' => 50000000,
            'profit_margin' => 1000,
        ]);
        $bepResp->assertSessionHasNoErrors();

        $invalidBepResp = $this->post(route('bep.simulations.store'), [
            'title' => 'Simulasi Invalid',
            'fixed_costs' => 10000000,
            'operational_costs' => 5000000,
            'target_sales' => 50000000,
            'profit_margin' => 1001,
        ]);
        $invalidBepResp->assertSessionHasErrors('profit_margin');
    }
}
