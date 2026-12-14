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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['in', 'out']); // in = Barang Masuk, out = Barang Keluar
            $table->string('reference_type'); // purchase, sale, stock_opname, manual_adjustment
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->dateTime('date');
            $table->integer('qty');
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->integer('conversion_factor')->default(1);
            $table->integer('base_qty'); // Selalu dalam satuan dasar terkecil
            $table->integer('stock_before')->nullable();
            $table->integer('stock_after')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'date']);
            $table->index(['type', 'date']);
            $table->index(['reference_type', 'date']);
        });

        // Backfill data transaksi yang sudah ada sebelumnya
        // 1. Backfill dari Purchase Items (Barang Masuk)
        if (Schema::hasTable('purchases') && Schema::hasTable('purchase_items')) {
            $selects = [
                'purchases.id as purchase_id',
                'purchases.invoice_number',
                'purchases.invoice_date',
                'purchases.created_at',
                'purchases.updated_at',
                'purchase_items.product_id',
                'purchase_items.product_batch_id',
                'purchase_items.unit_id',
                'purchase_items.qty',
                'purchase_items.conversion_factor',
                'purchase_items.base_qty',
            ];
            if (Schema::hasColumn('purchases', 'user_id')) {
                $selects[] = 'purchases.user_id';
            }
            if (Schema::hasTable('pbfs')) {
                $selects[] = 'pbfs.name as pbf_name';
            }

            $query = DB::table('purchases')
                ->join('purchase_items', 'purchases.id', '=', 'purchase_items.purchase_id');

            if (Schema::hasTable('pbfs')) {
                $query->leftJoin('pbfs', 'purchases.pbf_id', '=', 'pbfs.id');
            }

            $purchases = $query->select($selects)->get();

            foreach ($purchases as $p) {
                $baseQty = (isset($p->base_qty) && $p->base_qty > 0) ? (int) $p->base_qty : ((int) $p->qty * max(1, (int) ($p->conversion_factor ?? 1)));
                DB::table('stock_movements')->insert([
                    'product_id' => $p->product_id,
                    'product_batch_id' => $p->product_batch_id ?? null,
                    'user_id' => $p->user_id ?? null,
                    'type' => 'in',
                    'reference_type' => 'purchase',
                    'reference_id' => $p->purchase_id,
                    'reference_number' => $p->invoice_number,
                    'date' => $p->invoice_date ?? $p->created_at ?? now(),
                    'qty' => $p->qty,
                    'unit_id' => $p->unit_id ?? null,
                    'conversion_factor' => max(1, (int) ($p->conversion_factor ?? 1)),
                    'base_qty' => $baseQty,
                    'stock_before' => null,
                    'stock_after' => null,
                    'notes' => 'Faktur Pembelian PBF: '.($p->pbf_name ?? 'Supplier'),
                    'created_at' => $p->created_at ?? now(),
                    'updated_at' => $p->updated_at ?? now(),
                ]);
            }
        }

        // 2. Backfill dari Sale Items (Barang Keluar)
        if (Schema::hasTable('sales') && Schema::hasTable('sale_items')) {
            $selects = [
                'sales.id as sale_id',
                'sales.receipt_number',
                'sales.transaction_date',
                'sales.customer_name',
                'sales.created_at',
                'sales.updated_at',
                'sale_items.product_id',
                'sale_items.product_batch_id',
                'sale_items.unit_id',
                'sale_items.qty',
                'sale_items.conversion_factor',
                'sale_items.base_qty',
            ];
            if (Schema::hasColumn('sales', 'user_id')) {
                $selects[] = 'sales.user_id';
            }

            $sales = DB::table('sales')
                ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                ->select($selects)
                ->get();

            foreach ($sales as $s) {
                $baseQty = (isset($s->base_qty) && $s->base_qty > 0) ? (int) $s->base_qty : ((int) $s->qty * max(1, (int) ($s->conversion_factor ?? 1)));
                DB::table('stock_movements')->insert([
                    'product_id' => $s->product_id,
                    'product_batch_id' => $s->product_batch_id ?? null,
                    'user_id' => $s->user_id ?? null,
                    'type' => 'out',
                    'reference_type' => 'sale',
                    'reference_id' => $s->sale_id,
                    'reference_number' => $s->receipt_number,
                    'date' => $s->transaction_date ?? $s->created_at ?? now(),
                    'qty' => $s->qty,
                    'unit_id' => $s->unit_id ?? null,
                    'conversion_factor' => max(1, (int) ($s->conversion_factor ?? 1)),
                    'base_qty' => $baseQty,
                    'stock_before' => null,
                    'stock_after' => null,
                    'notes' => 'Penjualan Kasir (POS) - Pelanggan: '.($s->customer_name ?? 'Umum'),
                    'created_at' => $s->created_at ?? now(),
                    'updated_at' => $s->updated_at ?? now(),
                ]);
            }
        }

        // 3. Backfill dari Stock Opname yang sudah disesuaikan
        if (Schema::hasTable('stock_opnames') && Schema::hasTable('stock_opname_items')) {
            $selects = [
                'stock_opnames.id as opname_id',
                'stock_opnames.opname_number',
                'stock_opnames.opname_date',
                'stock_opnames.adjusted_at',
                'stock_opnames.user_id',
                'stock_opname_items.product_id',
                'stock_opname_items.product_batch_id',
                'stock_opname_items.system_stock',
                'stock_opname_items.physical_stock',
                'stock_opname_items.difference_qty',
                'stock_opname_items.reason',
            ];
            if (Schema::hasColumn('stock_opnames', 'adjusted_by')) {
                $selects[] = 'stock_opnames.adjusted_by';
            }

            $opnames = DB::table('stock_opnames')
                ->join('stock_opname_items', 'stock_opnames.id', '=', 'stock_opname_items.stock_opname_id')
                ->where('stock_opnames.status', 'adjusted')
                ->where('stock_opname_items.difference_qty', '!=', 0)
                ->select($selects)
                ->get();

            foreach ($opnames as $op) {
                $isSurplus = $op->difference_qty > 0;
                $diff = abs((int) $op->difference_qty);
                DB::table('stock_movements')->insert([
                    'product_id' => $op->product_id,
                    'product_batch_id' => $op->product_batch_id ?? null,
                    'user_id' => $op->adjusted_by ?? $op->user_id ?? null,
                    'type' => $isSurplus ? 'in' : 'out',
                    'reference_type' => 'stock_opname',
                    'reference_id' => $op->opname_id,
                    'reference_number' => $op->opname_number,
                    'date' => $op->adjusted_at ?? $op->opname_date ?? now(),
                    'qty' => $diff,
                    'unit_id' => null,
                    'conversion_factor' => 1,
                    'base_qty' => $diff,
                    'stock_before' => (int) $op->system_stock,
                    'stock_after' => (int) $op->physical_stock,
                    'notes' => 'Penyesuaian Stok Opname: '.($op->reason ?? ($isSurplus ? 'Temuan Fisik Lebih' : 'Fisik Berkurang / Rusak / Hilang')),
                    'created_at' => $op->adjusted_at ?? now(),
                    'updated_at' => $op->adjusted_at ?? now(),
                ]);
            }
        }

        // 4. Rekonstruksi saldo berjalan (stock_before & stock_after) untuk seluruh pergerakan historis
        if (Schema::hasTable('products') && Schema::hasTable('stock_movements')) {
            $products = DB::table('products')->get(['id', 'current_stock']);
            foreach ($products as $p) {
                $movements = DB::table('stock_movements')
                    ->where('product_id', $p->id)
                    ->orderBy('date', 'desc')
                    ->orderBy('id', 'desc')
                    ->get(['id', 'type', 'base_qty']);

                if ($movements->isEmpty()) {
                    continue;
                }

                $runningStock = (int) $p->current_stock;
                foreach ($movements as $m) {
                    $after = $runningStock;
                    if ($m->type === 'in') {
                        $before = $after - (int) $m->base_qty;
                    } else {
                        $before = $after + (int) $m->base_qty;
                    }
                    $runningStock = $before;

                    DB::table('stock_movements')->where('id', $m->id)->update([
                        'stock_before' => $before,
                        'stock_after' => $after,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
