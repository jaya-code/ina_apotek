<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\SaleItem;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        protected ?StockMovementService $stockMovementService = null
    ) {
        $this->stockMovementService = $stockMovementService ?? app(StockMovementService::class);
    }

    /**
     * Calculate item-level HPP, Margin, and Selling Price
     *
     * @param array{
     *     purchase_price: float|int,
     *     discount_percent?: float|int|null,
     *     discount_amount?: float|int|null,
     *     tax_percent?: float|int|null,
     *     margin_percent: float|int
     * } $data
     * @return array{
     *     discount_amount: float,
     *     tax_amount: float,
     *     hpp: float,
     *     selling_price: float
     * }
     */
    public function calculateItemPricing(array $data): array
    {
        $purchasePrice = (float) ($data['purchase_price'] ?? 0);
        $discountPercent = (float) ($data['discount_percent'] ?? 0);
        $discountAmount = (float) ($data['discount_amount'] ?? 0);
        $taxPercent = (float) ($data['tax_percent'] ?? 0);
        $marginPercent = (float) ($data['margin_percent'] ?? 0);

        if ($discountPercent > 0 && $discountAmount <= 0) {
            $discountAmount = round(($purchasePrice * $discountPercent) / 100, 2);
        }

        $priceAfterDiscount = max(0, $purchasePrice - $discountAmount);

        $taxAmount = 0;
        if ($taxPercent > 0) {
            $taxAmount = round(($priceAfterDiscount * $taxPercent) / 100, 2);
        }

        // HPP Otomatis = (Harga Beli - Diskon) + PPN
        $hpp = round($priceAfterDiscount + $taxAmount, 2);

        // Harga Jual: Jika secara eksplisit dikirim dari form faktur, gunakan harga tersebut
        if (isset($data['selling_price']) && (float) $data['selling_price'] > 0) {
            $sellingPrice = (float) $data['selling_price'];
        } else {
            // Harga Jual Otomatis = HPP * (1 + Margin / 100) dengan aturan pembulatan apotek
            $rawSellingPrice = $hpp * (1 + ($marginPercent / 100));
            $roundingStep = (int) Setting::get('selling_price_rounding', 0);
            $sellingPrice = ($roundingStep > 1)
                ? (float) (ceil($rawSellingPrice / $roundingStep) * $roundingStep)
                : round($rawSellingPrice, 2);
        }

        return [
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'hpp' => $hpp,
            'selling_price' => $sellingPrice,
        ];
    }

    /**
     * Process and store a complete purchase invoice from PBF
     *
     * @param  array<int, array>  $itemsData
     */
    public function createPurchase(array $headerData, array $itemsData): Purchase
    {
        return DB::transaction(function () use ($headerData, $itemsData) {
            $isConsignment = (bool) ($headerData['is_consignment'] ?? false);

            $purchase = Purchase::create([
                'invoice_number' => $headerData['invoice_number'],
                'invoice_date' => $headerData['invoice_date'],
                'pbf_id' => $headerData['pbf_id'],
                'is_consignment' => $isConsignment,
                'due_date' => $headerData['due_date'],
                'payment_status' => $headerData['payment_status'] ?? 'unpaid',
                'notes' => $headerData['notes'] ?? null,
                'subtotal' => 0,
                'discount_amount' => (float) ($headerData['discount_amount'] ?? 0),
                'tax_percent' => (float) ($headerData['tax_percent'] ?? 0),
                'tax_amount' => 0,
                'grand_total' => 0,
            ]);

            $totalSubtotal = 0;

            foreach ($itemsData as $item) {
                $qty = (int) $item['qty'];
                $unitId = $item['unit_id'] ?? null;
                $conversionFactor = (int) ($item['conversion_factor'] ?? 0);

                if ($conversionFactor <= 0) {
                    if ($unitId) {
                        $pu = ProductUnit::where('product_id', $item['product_id'])
                            ->where('unit_id', $unitId)
                            ->first();
                        $conversionFactor = $pu ? (int) $pu->conversion_factor : 1;
                    } else {
                        $conversionFactor = 1;
                    }
                }
                $conversionFactor = max(1, $conversionFactor);
                $baseQty = $qty * $conversionFactor;

                $purchasePrice = (float) $item['purchase_price'];
                $discountPercent = (float) ($item['discount_percent'] ?? 0);
                $discountAmount = (float) ($item['discount_amount'] ?? 0);
                $taxPercent = (float) ($item['tax_percent'] ?? 0);
                $marginPercent = (float) ($item['margin_percent'] ?? 20);

                $pricing = $this->calculateItemPricing([
                    'purchase_price' => $purchasePrice,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'tax_percent' => $taxPercent,
                    'margin_percent' => $marginPercent,
                    'selling_price' => $item['selling_price'] ?? null,
                ]);

                $priceAfterDiscount = max(0, $purchasePrice - $pricing['discount_amount']);
                $subtotal = round($priceAfterDiscount * $qty, 2);
                $totalSubtotal += $subtotal;
                $totalItemTax = ($totalItemTax ?? 0) + round($pricing['tax_amount'] * $qty, 2);

                // Hitung harga & HPP per satuan terkecil (Base Unit) untuk alokasi stok batch
                $basePurchasePrice = round($purchasePrice / $conversionFactor, 4);
                $baseHpp = round($pricing['hpp'] / $conversionFactor, 4);
                $baseSellingPrice = round($pricing['selling_price'] / $conversionFactor, 2);

                // Create or Update ProductBatch (Stok dan HPP selalu disimpan dalam Satuan Terkecil)
                $productBatch = ProductBatch::create([
                    'product_id' => $item['product_id'],
                    'batch_no' => $item['batch_no'],
                    'expired_date' => $item['expired_date'],
                    'stock' => $baseQty,
                    'purchase_price' => $basePurchasePrice,
                    'hpp' => $baseHpp,
                    'selling_price' => $baseSellingPrice,
                ]);

                // Create PurchaseItem
                $purchaseItem = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'product_batch_id' => $productBatch->id,
                    'unit_id' => $unitId,
                    'batch_no' => $item['batch_no'],
                    'expired_date' => $item['expired_date'],
                    'qty' => $qty,
                    'conversion_factor' => $conversionFactor,
                    'base_qty' => $baseQty,
                    'purchase_price' => $purchasePrice,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $pricing['discount_amount'],
                    'tax_percent' => $taxPercent,
                    'tax_amount' => $pricing['tax_amount'],
                    'hpp' => $pricing['hpp'],
                    'base_hpp' => $baseHpp,
                    'margin_percent' => $marginPercent,
                    'selling_price' => $pricing['selling_price'],
                    'subtotal' => $subtotal,
                ]);

                // Update Product information (disimpan dalam satuan terkecil)
                $product = Product::find($item['product_id']);
                if ($product) {
                    $stockBefore = (int) $product->current_stock;
                    $product->last_purchase_price = $basePurchasePrice;
                    $product->last_hpp = $baseHpp;
                    $product->selling_price = $baseSellingPrice;
                    if ($marginPercent > 0) {
                        $product->custom_margin = $marginPercent;
                    }
                    if ($isConsignment) {
                        $product->is_consignment = true;
                        $product->consignor_pbf_id = $headerData['pbf_id'];
                    }
                    $product->save();

                    // Sinkronisasi unit dasar dan multi-unit di product_units
                    if ($product->unit_id) {
                        ProductUnit::where('product_id', $product->id)
                            ->where('is_base', true)
                            ->update([
                                'selling_price' => $baseSellingPrice,
                            ]);
                    }
                    if ($unitId && $unitId != $product->unit_id) {
                        ProductUnit::where('product_id', $product->id)
                            ->where('unit_id', $unitId)
                            ->update([
                                'selling_price' => $pricing['selling_price'],
                            ]);
                    }

                    // Jika stok sebelumnya minus (terjual sebelum faktur masuk), potong batch baru sesuai hutang stok
                    $this->settleNegativeStock($product, $productBatch);

                    $product->syncStock();

                    // Catat riwayat pergerakan stok (Barang Masuk)
                    $this->stockMovementService->recordPurchaseItem(
                        $purchase,
                        $purchaseItem,
                        $stockBefore,
                        (int) $product->current_stock
                    );
                }
            }

            // Calculate overall invoice taxes and grand total
            $invoiceTaxAmount = 0;
            if ($purchase->tax_percent > 0) {
                $invoiceTaxAmount = round((($totalSubtotal - $purchase->discount_amount) * $purchase->tax_percent) / 100, 2);
            } else {
                $invoiceTaxAmount = round($totalItemTax ?? 0, 2);
            }
            $grandTotal = max(0, $totalSubtotal - $purchase->discount_amount + $invoiceTaxAmount);

            $purchase->update([
                'subtotal' => $totalSubtotal,
                'tax_amount' => $invoiceTaxAmount,
                'grand_total' => $grandTotal,
            ]);

            return $purchase->fresh(['pbf', 'items.product', 'items.unit']);
        });
    }

    /**
     * Offset a product's negative stock (sold before the invoice arrived) against an incoming batch,
     * and link the sale items that had no batch to that batch.
     */
    protected function settleNegativeStock(Product $product, ProductBatch $batch): void
    {
        if ($product->current_stock >= 0 || $batch->stock <= 0) {
            return;
        }

        $offset = min($batch->stock, abs($product->current_stock));
        $batch->stock -= $offset;
        $batch->save();

        $unassignedSaleItems = SaleItem::where('product_id', $product->id)
            ->whereNull('product_batch_id')
            ->orderBy('created_at', 'asc')
            ->get();

        $remainingOffset = $offset;
        foreach ($unassignedSaleItems as $saleItem) {
            if ($remainingOffset <= 0) {
                break;
            }
            $saleItem->update(['product_batch_id' => $batch->id]);
            $remainingOffset -= $saleItem->base_qty;
        }

        $product->current_stock += $offset;
        $product->save();
    }

    /**
     * Delete a purchase invoice and take its received stock back out of the batches.
     *
     * Refused when any item of the invoice has already been sold, because that stock
     * can no longer be returned to the supplier.
     */
    public function deletePurchase(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $purchase->load(['items.product', 'items.productBatch']);

            foreach ($purchase->items as $item) {
                if ($item->base_qty_sold > 0) {
                    throw ValidationException::withMessages([
                        'purchase' => ["Faktur {$purchase->invoice_number} tidak dapat dihapus karena obat '{$item->product?->name}' sudah terjual sebanyak {$item->qty_sold} unit di kasir."],
                    ]);
                }
            }

            $affectedProductIds = collect();

            foreach ($purchase->items as $item) {
                $affectedProductIds->push($item->product_id);

                $batch = $item->productBatch ? ProductBatch::lockForUpdate()->find($item->product_batch_id) : null;
                if (! $batch) {
                    continue;
                }

                $batch->stock = max(0, $batch->stock - $item->effective_base_qty);
                if ($batch->stock === 0 && SaleItem::where('product_batch_id', $batch->id)->doesntExist()) {
                    $batch->delete();
                } else {
                    $batch->save();
                }
            }

            $purchase->delete();

            foreach ($affectedProductIds->unique() as $productId) {
                Product::find($productId)?->syncStock();
            }
        });
    }

    /**
     * Update an existing purchase invoice from PBF
     *
     * @param  array<int, array>  $itemsData
     */
    public function updatePurchase(Purchase $purchase, array $headerData, array $itemsData): Purchase
    {
        if (! $purchase->canBeEdited()) {
            throw ValidationException::withMessages([
                'purchase' => ['Faktur pembelian hanya dapat diubah pada hari yang sama saat faktur ditambahkan.'],
            ]);
        }

        return DB::transaction(function () use ($purchase, $headerData, $itemsData) {
            $isConsignment = (bool) ($headerData['is_consignment'] ?? false);

            $purchase->load(['items.productBatch']);
            $existingItems = $purchase->items->keyBy('id');
            $submittedIds = collect($itemsData)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();

            $affectedProductIds = collect();

            // Reset catatan mutasi faktur ini agar sinkron dengan item yang diperbarui
            $this->stockMovementService->deletePurchaseMovements($purchase->id);

            // 1. Handle deleted items (present in DB, but not in submitted items)
            foreach ($existingItems as $existingItem) {
                if (! in_array($existingItem->id, $submittedIds)) {
                    // Check if items from this batch have been sold
                    if ($existingItem->base_qty_sold > 0) {
                        throw ValidationException::withMessages([
                            'items' => ["Obat '{$existingItem->product?->name}' tidak dapat dihapus dari faktur karena sudah terjual sebanyak {$existingItem->qty_sold} unit di kasir."],
                        ]);
                    }

                    $affectedProductIds->push($existingItem->product_id);

                    // Revert batch stock
                    $batch = $existingItem->productBatch;
                    if ($batch) {
                        $batch->stock -= $existingItem->effective_base_qty;
                        if ($batch->stock <= 0 && SaleItem::where('product_batch_id', $batch->id)->doesntExist()) {
                            $batch->delete();
                        } else {
                            $batch->save();
                        }
                    }

                    $existingItem->delete();
                }
            }

            // 2. Process submitted items (updates or new additions)
            $totalSubtotal = 0;

            foreach ($itemsData as $item) {
                $itemId = ! empty($item['id']) ? (int) $item['id'] : null;
                $productId = (int) $item['product_id'];
                $affectedProductIds->push($productId);

                $qty = (int) $item['qty'];
                $unitId = $item['unit_id'] ?? null;
                $conversionFactor = (int) ($item['conversion_factor'] ?? 0);

                if ($conversionFactor <= 0) {
                    if ($unitId) {
                        $pu = ProductUnit::where('product_id', $productId)
                            ->where('unit_id', $unitId)
                            ->first();
                        $conversionFactor = $pu ? (int) $pu->conversion_factor : 1;
                    } else {
                        $conversionFactor = 1;
                    }
                }
                $conversionFactor = max(1, $conversionFactor);
                $baseQty = $qty * $conversionFactor;

                $purchasePrice = (float) $item['purchase_price'];
                $discountPercent = (float) ($item['discount_percent'] ?? 0);
                $discountAmount = (float) ($item['discount_amount'] ?? 0);
                $taxPercent = (float) ($item['tax_percent'] ?? 0);
                $marginPercent = (float) ($item['margin_percent'] ?? 20);

                $pricing = $this->calculateItemPricing([
                    'purchase_price' => $purchasePrice,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'tax_percent' => $taxPercent,
                    'margin_percent' => $marginPercent,
                    'selling_price' => $item['selling_price'] ?? null,
                ]);

                $priceAfterDiscount = max(0, $purchasePrice - $pricing['discount_amount']);
                $subtotal = round($priceAfterDiscount * $qty, 2);
                $totalSubtotal += $subtotal;
                $totalItemTax = ($totalItemTax ?? 0) + round($pricing['tax_amount'] * $qty, 2);

                $basePurchasePrice = round($purchasePrice / $conversionFactor, 4);
                $baseHpp = round($pricing['hpp'] / $conversionFactor, 4);
                $baseSellingPrice = round($pricing['selling_price'] / $conversionFactor, 2);

                $existingItem = ($itemId && isset($existingItems[$itemId])) ? $existingItems[$itemId] : null;

                // If existing item has different product_id, treat as delete + new
                if ($existingItem && $existingItem->product_id != $productId) {
                    if ($existingItem->base_qty_sold > 0) {
                        throw ValidationException::withMessages([
                            'items' => ["Obat '{$existingItem->product?->name}' tidak dapat diganti karena sudah ada penjualan di kasir."],
                        ]);
                    }
                    $affectedProductIds->push($existingItem->product_id);
                    $oldBatch = $existingItem->productBatch;
                    if ($oldBatch) {
                        $oldBatch->stock -= $existingItem->effective_base_qty;
                        if ($oldBatch->stock <= 0 && SaleItem::where('product_batch_id', $oldBatch->id)->doesntExist()) {
                            $oldBatch->delete();
                        } else {
                            $oldBatch->save();
                        }
                    }
                    $existingItem->delete();
                    $existingItem = null;
                }

                if ($existingItem) {
                    // Update existing purchase item and batch
                    $batch = $existingItem->productBatch;
                    $diffBaseQty = $baseQty - $existingItem->effective_base_qty;

                    if ($batch) {
                        if ($batch->stock + $diffBaseQty < 0) {
                            $maxReduction = $batch->stock;
                            throw ValidationException::withMessages([
                                'items' => ["Jumlah obat '{$existingItem->product?->name}' tidak dapat dikurangi sebanyak itu karena sisa stok hanya {$maxReduction} unit."],
                            ]);
                        }

                        $batch->update([
                            'batch_no' => $item['batch_no'],
                            'expired_date' => $item['expired_date'],
                            'stock' => $batch->stock + $diffBaseQty,
                            'purchase_price' => $basePurchasePrice,
                            'hpp' => $baseHpp,
                            'selling_price' => $baseSellingPrice,
                        ]);
                    } else {
                        $batch = ProductBatch::create([
                            'product_id' => $productId,
                            'batch_no' => $item['batch_no'],
                            'expired_date' => $item['expired_date'],
                            'stock' => $baseQty,
                            'purchase_price' => $basePurchasePrice,
                            'hpp' => $baseHpp,
                            'selling_price' => $baseSellingPrice,
                        ]);
                    }

                    $existingItem->update([
                        'product_batch_id' => $batch->id,
                        'unit_id' => $unitId,
                        'batch_no' => $item['batch_no'],
                        'expired_date' => $item['expired_date'],
                        'qty' => $qty,
                        'conversion_factor' => $conversionFactor,
                        'base_qty' => $baseQty,
                        'purchase_price' => $purchasePrice,
                        'discount_percent' => $discountPercent,
                        'discount_amount' => $pricing['discount_amount'],
                        'tax_percent' => $taxPercent,
                        'tax_amount' => $pricing['tax_amount'],
                        'hpp' => $pricing['hpp'],
                        'base_hpp' => $baseHpp,
                        'margin_percent' => $marginPercent,
                        'selling_price' => $pricing['selling_price'],
                        'subtotal' => $subtotal,
                    ]);
                } else {
                    // New item added during edit
                    $productBatch = ProductBatch::create([
                        'product_id' => $productId,
                        'batch_no' => $item['batch_no'],
                        'expired_date' => $item['expired_date'],
                        'stock' => $baseQty,
                        'purchase_price' => $basePurchasePrice,
                        'hpp' => $baseHpp,
                        'selling_price' => $baseSellingPrice,
                    ]);

                    PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'product_id' => $productId,
                        'product_batch_id' => $productBatch->id,
                        'unit_id' => $unitId,
                        'batch_no' => $item['batch_no'],
                        'expired_date' => $item['expired_date'],
                        'qty' => $qty,
                        'conversion_factor' => $conversionFactor,
                        'base_qty' => $baseQty,
                        'purchase_price' => $purchasePrice,
                        'discount_percent' => $discountPercent,
                        'discount_amount' => $pricing['discount_amount'],
                        'tax_percent' => $taxPercent,
                        'tax_amount' => $pricing['tax_amount'],
                        'hpp' => $pricing['hpp'],
                        'base_hpp' => $baseHpp,
                        'margin_percent' => $marginPercent,
                        'selling_price' => $pricing['selling_price'],
                        'subtotal' => $subtotal,
                    ]);
                }

                // Update product master pricing
                $product = Product::find($productId);
                if ($product) {
                    $product->last_purchase_price = $basePurchasePrice;
                    $product->last_hpp = $baseHpp;
                    $product->selling_price = $baseSellingPrice;
                    if ($marginPercent > 0) {
                        $product->custom_margin = $marginPercent;
                    }
                    if ($isConsignment) {
                        $product->is_consignment = true;
                        $product->consignor_pbf_id = $headerData['pbf_id'];
                    }
                    $product->save();

                    // Sinkronisasi unit dasar dan multi-unit di product_units
                    if ($product->unit_id) {
                        ProductUnit::where('product_id', $product->id)
                            ->where('is_base', true)
                            ->update([
                                'selling_price' => $baseSellingPrice,
                            ]);
                    }
                    if ($unitId && $unitId != $product->unit_id) {
                        ProductUnit::where('product_id', $product->id)
                            ->where('unit_id', $unitId)
                            ->update([
                                'selling_price' => $pricing['selling_price'],
                            ]);
                    }
                }
            }

            // Lunasi stok minus dengan batch faktur ini, lalu sinkronkan stok produk.
            // Tanpa ini syncStock() menimpa stok minus dengan total batch sehingga obat yang
            // terjual sebelum faktur masuk ikut terhitung lagi sebagai stok.
            foreach ($affectedProductIds->unique() as $pId) {
                $p = Product::find($pId);
                if (! $p) {
                    continue;
                }

                $invoiceBatchIds = PurchaseItem::where('purchase_id', $purchase->id)
                    ->where('product_id', $pId)
                    ->pluck('product_batch_id')
                    ->filter();

                foreach (ProductBatch::whereIn('id', $invoiceBatchIds)->where('stock', '>', 0)->orderBy('expired_date')->get() as $invoiceBatch) {
                    $this->settleNegativeStock($p, $invoiceBatch);
                }

                $p->syncStock();
            }

            // Calculate overall invoice taxes and grand total
            $invoiceDiscount = (float) ($headerData['discount_amount'] ?? 0);
            $taxPercent = (float) ($headerData['tax_percent'] ?? 0);
            $invoiceTaxAmount = 0;
            if ($taxPercent > 0) {
                $invoiceTaxAmount = round((($totalSubtotal - $invoiceDiscount) * $taxPercent) / 100, 2);
            } else {
                $invoiceTaxAmount = round($totalItemTax ?? 0, 2);
            }
            $grandTotal = max(0, $totalSubtotal - $invoiceDiscount + $invoiceTaxAmount);

            // Update Purchase header
            $purchase->update([
                'invoice_number' => $headerData['invoice_number'],
                'invoice_date' => $headerData['invoice_date'],
                'pbf_id' => $headerData['pbf_id'],
                'is_consignment' => $isConsignment,
                'due_date' => $headerData['due_date'],
                'payment_status' => $headerData['payment_status'] ?? 'unpaid',
                'notes' => $headerData['notes'] ?? null,
                'subtotal' => $totalSubtotal,
                'discount_amount' => $invoiceDiscount,
                'tax_percent' => $taxPercent,
                'tax_amount' => $invoiceTaxAmount,
                'grand_total' => $grandTotal,
            ]);

            // Catat ulang pergerakan stok untuk setiap item faktur yang aktif
            $purchase->load(['items', 'pbf']);
            foreach ($purchase->items as $pItem) {
                $p = Product::find($pItem->product_id);
                $currStock = $p ? (int) $p->current_stock : null;
                $this->stockMovementService->recordPurchaseItem(
                    $purchase,
                    $pItem,
                    $currStock,
                    $currStock
                );
            }

            return $purchase->fresh(['pbf', 'items.product', 'items.unit']);
        });
    }
}
