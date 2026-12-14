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
            $table->boolean('is_consignment')->default(false)->after('min_stock');
            $table->foreignId('consignor_pbf_id')->nullable()->after('is_consignment')->constrained('pbfs')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['consignor_pbf_id']);
            $table->dropColumn(['consignor_pbf_id', 'is_consignment']);
        });
    }
};
