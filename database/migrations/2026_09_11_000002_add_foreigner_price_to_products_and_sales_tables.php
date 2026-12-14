<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('foreigner_price', 15, 2)->nullable()->after('selling_price');
        });

        Schema::table('product_units', function (Blueprint $table) {
            $table->decimal('foreigner_price', 15, 2)->nullable()->after('selling_price');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('customer_type', 20)->default('regular')->after('customer_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('customer_type');
        });

        Schema::table('product_units', function (Blueprint $table) {
            $table->dropColumn('foreigner_price');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('foreigner_price');
        });
    }
};
