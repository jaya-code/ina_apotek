<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOpnameService
{
    /**
     * Create a new stock opname session with initial system stock snapshots.
     */
    public function createSession(array $data, int $userId): StockOpname
    {
        return DB::transaction(function () use ($data, $userId) {
            $categoryId = ! empty($data['category_id']) ? (int) $data['category_id'] : null;
            $opnameDate = ! empty($data['opname_date']) ? Carbon::parse($data['opname_date']) : Carbon::now();

            $opname = StockOpname::create([
                'opname_number' => StockOpname::generateOpnameNumber(),
                'opname_date' => $opnameDate,
                'user_id' => $userId,
                'category_id' => $categoryId,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            // Determine which products to include
            $query = Product::where('is_active', true);

            if (! empty($data['product_ids']) && is_array($data['product_ids'])) {
                $query->whereIn('id', $data['product_ids']);
            } elseif ($categoryId) {
                $query->where('category_id', $categoryId);
            }

            $products = $query->with(['unit', 'productUnits.unit', 'batches' => function ($q) {
                $q->where('stock', '>', 0)->orderBy('expired_date', 'asc');
            }])->get();

            $totalItems = 0;
            foreach ($products as $product) {
                $systemStock = (int) $product->current_stock;
                $hpp = (float) ($product->last_hpp > 0 ? $product->last_hpp : round($product->selling_price * 0.8, 2));

                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'product_id' => $product->id,
                    'product_batch_id' => $product->batches->first()?->id,
                    'system_stock' => $systemStock,
                    'physical_stock' => $systemStock, // default to system stock initially
                    'difference_qty' => 0,
                    'hpp' => $hpp,
                    'difference_value' => 0,
                    'reason' => null,
                    'notes' => null,
                ]);

                $totalItems++;
            }

            $opname->update([
                'total_items' => $totalItems,
                'matched_items' => $totalItems,
                'difference_items' => 0,
                'total_difference_qty' => 0,
                'total_difference_value' => 0,
            ]);

            return $opname;
        });
    }

    /**
     * Update physical counts and difference reasons for draft opname items.
     */
    public function updateDraftItems(StockOpname $opname, array $itemsData): void
    {
        if (! $opname->isDraft()) {
            throw ValidationException::withMessages([
                'status' => ['Sesi stok opname ini sudah selesai atau dibatalkan sehingga tidak dapat diubah lagi.'],
            ]);
        }

        DB::transaction(function () use ($opname, $itemsData) {
            foreach ($itemsData as $itemId => $data) {
                $item = StockOpnameItem::where('stock_opname_id', $opname->id)->find($itemId);
                if (! $item) {
                    continue;
                }

                $physicalStock = max(0, (int) ($data['physical_stock'] ?? 0));

                // Saat hasil hitung fisik baru diinput, ambil ulang stok sistem saat ini.
                // Penjualan yang terjadi sejak sesi dibuat tidak boleh dihitung sebagai selisih,
                // karena barangnya memang sudah keluar sebelum dihitung.
                if ($physicalStock !== (int) $item->physical_stock) {
                    $item->system_stock = (int) Product::whereKey($item->product_id)->value('current_stock');
                }

                $differenceQty = $physicalStock - $item->system_stock;
                $differenceVal = round($differenceQty * $item->hpp, 2);

                $item->update([
                    'system_stock' => $item->system_stock,
                    'physical_stock' => $physicalStock,
                    'difference_qty' => $differenceQty,
                    'difference_value' => $differenceVal,
                    'reason' => ! empty($data['reason']) ? trim($data['reason']) : null,
                    'notes' => ! empty($data['notes']) ? trim($data['notes']) : null,
                ]);
            }

            $this->recalculateSummary($opname);
        });
    }

    /**
     * Apply stock adjustments: deduct from batches using FEFO or add to batch, then sync product stock.
     */
    public function applyAdjustment(StockOpname $opname, int $userId): void
    {
        if (! $opname->isDraft()) {
            throw ValidationException::withMessages([
                'status' => ['Sesi stok opname ini sudah disesuaikan atau dibatalkan.'],
            ]);
        }

        DB::transaction(function () use ($opname, $userId) {
            $itemsWithDifference = $opname->items()->where('difference_qty', '!=', 0)->with('product')->get();

            foreach ($itemsWithDifference as $item) {
                $product = $item->product;
                $diffQty = $item->difference_qty;

                if ($product->current_stock < 0) {
                    // Kasus khusus: stok sistem sebelumnya minus (transaksi sebelum faktur)
                    if ($item->physical_stock > 0) {
                        $latestBatch = ProductBatch::where('product_id', $product->id)
                            ->orderBy('expired_date', 'desc')
                            ->first();

                        if ($latestBatch) {
                            $latestBatch->stock = $item->physical_stock;
                            $latestBatch->save();
                        } else {
                            ProductBatch::create([
                                'product_id' => $product->id,
                                'batch_no' => 'SO-'.date('Ymd').'-'.$opname->id,
                                'expired_date' => Carbon::now()->addYear(),
                                'stock' => $item->physical_stock,
                                'initial_stock' => $item->physical_stock,
                                'purchase_price' => $item->hpp,
                                'hpp' => $item->hpp,
                                'selling_price' => $product->selling_price,
                            ]);
                        }
                        $product->current_stock = $item->physical_stock;
                        $product->save();
                    } else {
                        ProductBatch::where('product_id', $product->id)->update(['stock' => 0]);
                        $product->current_stock = 0;
                        $product->save();
                    }
                } elseif ($diffQty < 0) {
                    // Fisik < Sistem (Stok Hilang / Rusak / Expired): Kurangi stok batch FEFO
                    $neededDeduct = abs($diffQty);

                    $batches = ProductBatch::where('product_id', $product->id)
                        ->where('stock', '>', 0)
                        ->orderBy('expired_date', 'asc')
                        ->get();

                    foreach ($batches as $batch) {
                        if ($neededDeduct <= 0) {
                            break;
                        }

                        $deduct = min($batch->stock, $neededDeduct);
                        $batch->stock -= $deduct;
                        $batch->save();

                        $neededDeduct -= $deduct;
                    }
                    $product->syncStock();
                } elseif ($diffQty > 0) {
                    // Fisik > Sistem (Stok Lebih / Temuan): Tambah ke batch terbaru atau buat batch penyesuaian baru
                    $surplusQty = $diffQty;

                    $latestBatch = ProductBatch::where('product_id', $product->id)
                        ->orderBy('expired_date', 'desc')
                        ->first();

                    if ($latestBatch) {
                        $latestBatch->stock += $surplusQty;
                        $latestBatch->save();
                    } else {
                        ProductBatch::create([
                            'product_id' => $product->id,
                            'batch_no' => 'SO-'.date('Ymd').'-'.$opname->id,
                            'expired_date' => Carbon::now()->addYear(),
                            'stock' => $surplusQty,
                            'initial_stock' => $surplusQty,
                            'purchase_price' => $item->hpp,
                            'hpp' => $item->hpp,
                            'selling_price' => $product->selling_price,
                        ]);
                    }
                    $product->syncStock();
                } else {
                    $product->syncStock();
                }

                // Catat riwayat pergerakan stok penyesuaian stok opname
                app(StockMovementService::class)->recordOpnameItem(
                    $opname,
                    $item,
                    (int) $diffQty,
                    (int) $item->system_stock,
                    (int) $item->physical_stock,
                    $userId
                );
            }

            // Lock opname session as adjusted
            $this->recalculateSummary($opname);
            $opname->update([
                'status' => 'adjusted',
                'adjusted_at' => Carbon::now(),
                'adjusted_by' => $userId,
            ]);
        });
    }

    /**
     * Cancel an ongoing draft stock opname session.
     */
    public function cancelSession(StockOpname $opname): void
    {
        if (! $opname->isDraft()) {
            throw ValidationException::withMessages([
                'status' => ['Hanya sesi stok opname berstatus Draft yang dapat dibatalkan.'],
            ]);
        }

        $opname->update(['status' => 'cancelled']);
    }

    /**
     * Recalculate summary totals on the StockOpname record.
     */
    protected function recalculateSummary(StockOpname $opname): void
    {
        $totalItems = $opname->items()->count();
        $matchedItems = $opname->items()->where('difference_qty', 0)->count();
        $diffItems = $opname->items()->where('difference_qty', '!=', 0)->count();
        $totalDiffQty = (int) $opname->items()->sum('difference_qty');
        $totalDiffVal = (float) $opname->items()->sum('difference_value');

        $opname->update([
            'total_items' => $totalItems,
            'matched_items' => $matchedItems,
            'difference_items' => $diffItems,
            'total_difference_qty' => $totalDiffQty,
            'total_difference_value' => $totalDiffVal,
        ]);
    }
}
