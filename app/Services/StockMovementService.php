<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class StockMovementService
{
    /**
     * Record a general stock movement.
     */
    public function record(
        int $productId,
        ?int $productBatchId,
        string $type, // 'in' or 'out'
        string $referenceType, // 'purchase', 'sale', 'stock_opname', 'manual_adjustment'
        ?int $referenceId,
        ?string $referenceNumber,
        int $qty,
        ?int $unitId,
        int $conversionFactor,
        int $baseQty,
        ?int $stockBefore,
        ?int $stockAfter,
        ?string $notes = null,
        ?int $userId = null,
        ?Carbon $date = null
    ): StockMovement {
        return StockMovement::create([
            'product_id' => $productId,
            'product_batch_id' => $productBatchId,
            'user_id' => $userId ?? Auth::id(),
            'type' => $type,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reference_number' => $referenceNumber,
            'date' => $date ?? Carbon::now(),
            'qty' => $qty,
            'unit_id' => $unitId,
            'conversion_factor' => max(1, $conversionFactor),
            'base_qty' => $baseQty,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'notes' => $notes,
        ]);
    }

    /**
     * Record movement from Purchase Item.
     */
    public function recordPurchaseItem(
        Purchase $purchase,
        PurchaseItem $item,
        ?int $stockBefore = null,
        ?int $stockAfter = null
    ): StockMovement {
        $pbfName = $purchase->pbf?->name ?? 'Supplier';
        $baseQty = $item->base_qty > 0 ? (int) $item->base_qty : ((int) $item->qty * max(1, (int) $item->conversion_factor));

        return $this->record(
            productId: $item->product_id,
            productBatchId: $item->product_batch_id,
            type: 'in',
            referenceType: 'purchase',
            referenceId: $purchase->id,
            referenceNumber: $purchase->invoice_number,
            qty: $item->qty,
            unitId: $item->unit_id,
            conversionFactor: max(1, (int) $item->conversion_factor),
            baseQty: $baseQty,
            stockBefore: $stockBefore,
            stockAfter: $stockAfter,
            notes: "Faktur Pembelian PBF: {$pbfName} (No. Batch: {$item->batch_no})",
            userId: Auth::id(),
            date: $purchase->invoice_date ? Carbon::parse($purchase->invoice_date) : Carbon::now()
        );
    }

    /**
     * Delete existing movements for a purchase (useful on edit or delete).
     */
    public function deletePurchaseMovements(int $purchaseId): void
    {
        StockMovement::where('reference_type', 'purchase')
            ->where('reference_id', $purchaseId)
            ->delete();
    }

    /**
     * Record movement from Sale Item.
     */
    public function recordSaleItem(
        Sale $sale,
        SaleItem $item,
        ?int $stockBefore = null,
        ?int $stockAfter = null
    ): StockMovement {
        $customerName = $sale->customer_name ?: 'Umum';
        $batchNo = $item->productBatch?->batch_no ?? 'Non-Batch';
        $baseQty = $item->base_qty > 0 ? (int) $item->base_qty : ((int) $item->qty * max(1, (int) $item->conversion_factor));

        return $this->record(
            productId: $item->product_id,
            productBatchId: $item->product_batch_id,
            type: 'out',
            referenceType: 'sale',
            referenceId: $sale->id,
            referenceNumber: $sale->receipt_number,
            qty: $item->qty,
            unitId: $item->unit_id,
            conversionFactor: max(1, (int) $item->conversion_factor),
            baseQty: $baseQty,
            stockBefore: $stockBefore,
            stockAfter: $stockAfter,
            notes: "Penjualan Kasir (POS) - Pelanggan: {$customerName} (Batch: {$batchNo})",
            userId: $sale->user_id ?? Auth::id(),
            date: $sale->transaction_date ? Carbon::parse($sale->transaction_date) : Carbon::now()
        );
    }

    /**
     * Record movement from Stock Opname Adjustment.
     */
    public function recordOpnameItem(
        StockOpname $opname,
        StockOpnameItem $item,
        int $diffQty,
        int $stockBefore,
        int $stockAfter,
        ?int $adjustedBy = null
    ): ?StockMovement {
        if ($diffQty === 0) {
            return null;
        }

        $isSurplus = $diffQty > 0;
        $absDiff = abs($diffQty);
        $type = $isSurplus ? 'in' : 'out';
        $reason = $item->reason ?: ($isSurplus ? 'Penyesuaian Fisik Lebih' : 'Penyesuaian Fisik Kurang / Rusak / Hilang');

        return $this->record(
            productId: $item->product_id,
            productBatchId: $item->product_batch_id,
            type: $type,
            referenceType: 'stock_opname',
            referenceId: $opname->id,
            referenceNumber: $opname->opname_number,
            qty: $absDiff,
            unitId: null,
            conversionFactor: 1,
            baseQty: $absDiff,
            stockBefore: $stockBefore,
            stockAfter: $stockAfter,
            notes: "Stok Opname #{$opname->opname_number}: {$reason}",
            userId: $adjustedBy ?? $opname->user_id ?? Auth::id(),
            date: $opname->adjusted_at ? Carbon::parse($opname->adjusted_at) : Carbon::now()
        );
    }
}
