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
        // 1. Settings Table
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string'); // string, number, json, boolean
            $table->string('group')->default('general'); // general, pharmacy, margin, finance
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // 2. Categories Table
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('default_margin', 8, 2)->default(20.00); // in percentage e.g. 20.00%
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 3. Units Table (Satuan: Box, Strip, Botol, Tablet, Pcs, dll)
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name');
            $table->timestamps();
        });

        // 4. PBF Table (Pedagang Besar Farmasi / Supplier)
        Schema::create('pbfs', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // Kode PBF
            $table->string('name'); // Nama PBF
            $table->text('address')->nullable(); // Alamat
            $table->string('phone')->nullable(); // Kontak/Telepon
            $table->string('email')->nullable();
            $table->string('pic')->nullable(); // Person In Charge / Salesman
            $table->string('npwp')->nullable(); // NPWP
            $table->integer('payment_term_days')->default(0); // 0 = Cash/COD, 14, 30, 45, 60 hari
            $table->boolean('is_active')->default(true); // Status aktif/nonaktif
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. Products Table (Master Obat & Alkes)
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // Kode Obat/Produk
            $table->string('barcode')->nullable()->index();
            $table->string('name');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('custom_margin', 8, 2)->nullable(); // Optional specific margin for this product
            $table->decimal('last_purchase_price', 15, 2)->default(0); // Harga beli terakhir
            $table->decimal('last_hpp', 15, 2)->default(0); // HPP terakhir
            $table->decimal('selling_price', 15, 2)->default(0); // Harga jual
            $table->integer('current_stock')->default(0); // Total stok
            $table->integer('min_stock')->default(5); // Minimum stok alert
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 6. Product Batches Table (Pelacakan Batch & Tanggal Kadaluarsa)
        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('batch_no');
            $table->date('expired_date');
            $table->integer('stock')->default(0);
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('hpp', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->timestamps();
        });

        // 7. Purchases Table (Faktur Pembelian dari PBF)
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique(); // Nomor Faktur
            $table->date('invoice_date'); // Tanggal Faktur
            $table->foreignId('pbf_id')->constrained('pbfs')->cascadeOnDelete();
            $table->date('due_date'); // Jatuh Tempo
            $table->string('payment_status')->default('unpaid'); // unpaid, paid, partial
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_percent', 8, 2)->default(0); // PPN faktur %
            $table->decimal('tax_amount', 15, 2)->default(0); // PPN faktur Rp
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 8. Purchase Items Table (Detail Barang Faktur)
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('batch_no');
            $table->date('expired_date');
            $table->integer('qty');
            $table->decimal('purchase_price', 15, 2); // Harga Beli per Unit
            $table->decimal('discount_percent', 8, 2)->default(0); // Diskon %
            $table->decimal('discount_amount', 15, 2)->default(0); // Diskon Rp
            $table->decimal('tax_percent', 8, 2)->default(0); // PPN % per item
            $table->decimal('tax_amount', 15, 2)->default(0); // PPN Rp per item
            $table->decimal('hpp', 15, 2); // HPP otomatis = (Harga Beli - Diskon) + PPN
            $table->decimal('margin_percent', 8, 2); // Margin yang ditentukan/diedit
            $table->decimal('selling_price', 15, 2); // Harga Jual otomatis = HPP * (1 + Margin/100)
            $table->decimal('subtotal', 15, 2); // Total baris = Qty * (Harga Beli - Diskon + PPN)
            $table->timestamps();
        });

        // 9. Sales Table (Transaksi Penjualan / POS)
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number')->unique();
            $table->dateTime('transaction_date');
            $table->string('customer_name')->nullable()->default('Umum');
            $table->decimal('total_amount', 15, 2); // Total Penjualan
            $table->decimal('total_hpp', 15, 2); // Total HPP Terjual
            $table->decimal('gross_profit', 15, 2); // Laba Kotor = Total Penjualan - Total HPP
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->string('payment_method')->default('cash'); // cash, transfer, qris
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('change_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 10. Sale Items Table (Detail Barang Penjualan)
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->integer('qty');
            $table->decimal('price', 15, 2); // Harga Jual per unit
            $table->decimal('hpp', 15, 2); // HPP per unit saat terjual
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2); // Qty * Price - Discount
            $table->decimal('subtotal_hpp', 15, 2); // Qty * HPP
            $table->decimal('subtotal_profit', 15, 2); // subtotal - subtotal_hpp
            $table->timestamps();
        });

        // 11. Expenses Table (Biaya Tetap & Biaya Operasional untuk Laba Rugi & BEP)
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date');
            $table->string('type'); // fixed (Biaya Tetap) or operational (Biaya Operasional / Variabel)
            $table->string('category'); // Sewa Tempat, Gaji Karyawan, Listrik/Air, Packaging, Transport, dll
            $table->string('title');
            $table->decimal('amount', 15, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 12. BEP Simulations Table (Menyimpan riwayat dan simulasi BEP)
        Schema::create('bep_simulations', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('simulation_date');
            $table->decimal('fixed_costs', 15, 2); // Biaya Tetap
            $table->decimal('operational_costs', 15, 2); // Biaya Operasional / Variabel
            $table->decimal('target_sales', 15, 2); // Target Penjualan (Rupiah)
            $table->decimal('target_units', 15, 2)->nullable(); // Target Jumlah Produk/Unit
            $table->decimal('profit_margin', 8, 2); // Margin Keuntungan (%)
            $table->decimal('bep_rupiah', 15, 2); // BEP dalam Rupiah
            $table->decimal('bep_units', 15, 2)->nullable(); // BEP dalam Unit
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bep_simulations');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('product_batches');
        Schema::dropIfExists('products');
        Schema::dropIfExists('pbfs');
        Schema::dropIfExists('units');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('settings');
    }
};
