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
        // 1. Create Shifts Table
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('start_time');
            $table->dateTime('end_time')->nullable();
            $table->decimal('starting_cash', 15, 2); // Modal Kas Awal di Laci
            $table->decimal('cash_sales', 15, 2)->default(0); // Total Penjualan Tunai
            $table->decimal('non_cash_sales', 15, 2)->default(0); // Total Penjualan Non-Tunai (QRIS / Transfer)
            $table->decimal('total_sales', 15, 2)->default(0); // Total Penjualan Keseluruhan
            $table->decimal('expected_cash', 15, 2)->default(0); // Kas Seharusnya = Modal Awal + Penjualan Tunai
            $table->decimal('actual_cash', 15, 2)->nullable(); // Kas Fisik Aktual saat Tutup Shift
            $table->decimal('cash_difference', 15, 2)->nullable(); // Selisih Kas = Kas Fisik - Kas Seharusnya
            $table->integer('transactions_count')->default(0); // Jumlah Struk Penjualan
            $table->string('status')->default('open'); // 'open', 'closed'
            $table->text('notes')->nullable(); // Catatan Buka Shift
            $table->text('closing_notes')->nullable(); // Catatan Tutup Shift
            $table->timestamps();
        });

        // 2. Add shift_id and user_id to sales table
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->after('user_id')->constrained('shifts')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['shift_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn(['shift_id', 'user_id']);
        });

        Schema::dropIfExists('shifts');
    }
};
