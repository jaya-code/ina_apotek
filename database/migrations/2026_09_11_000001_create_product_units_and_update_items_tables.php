<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create product_units table
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->integer('conversion_factor')->default(1); // Isi satuan terkecil (e.g. Dus=100, Strip=10, Tablet=1)
            $table->decimal('selling_price', 15, 2)->nullable(); // Harga jual khusus satuan ini jika berbeda
            $table->boolean('is_base')->default(false); // Penanda satuan terkecil
            $table->timestamps();

            $table->unique(['product_id', 'unit_id']);
        });

        // 2. Add conversion fields to purchase_items
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->integer('conversion_factor')->default(1)->after('qty');
            $table->integer('base_qty')->default(0)->after('conversion_factor');
            $table->decimal('base_hpp', 15, 2)->default(0)->after('hpp');
        });

        // Populate existing purchase_items base_qty
        DB::table('purchase_items')->update([
            'conversion_factor' => 1,
            'base_qty' => DB::raw('qty'),
            'base_hpp' => DB::raw('hpp'),
        ]);

        // 3. Add conversion fields to sale_items
        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('product_batch_id')->constrained('units')->nullOnDelete();
            $table->integer('conversion_factor')->default(1)->after('qty');
            $table->integer('base_qty')->default(0)->after('conversion_factor');
        });

        // Populate existing sale_items base_qty
        DB::table('sale_items')->update([
            'conversion_factor' => 1,
            'base_qty' => DB::raw('qty'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['unit_id', 'conversion_factor', 'base_qty']);
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['conversion_factor', 'base_qty', 'base_hpp']);
        });

        Schema::dropIfExists('product_units');
    }
};
