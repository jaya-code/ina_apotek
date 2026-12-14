<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'product_id',
        'product_batch_id',
        'unit_id',
        'batch_no',
        'expired_date',
        'qty',
        'conversion_factor',
        'base_qty',
        'purchase_price',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'hpp',
        'base_hpp',
        'margin_percent',
        'selling_price',
        'subtotal',
    ];

    protected $casts = [
        'expired_date' => 'date',
        'qty' => 'integer',
        'conversion_factor' => 'integer',
        'base_qty' => 'integer',
        'purchase_price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'hpp' => 'decimal:2',
        'base_hpp' => 'decimal:2',
        'margin_percent' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productBatch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function getEffectiveConversionFactorAttribute(): int
    {
        return max(1, (int) ($this->conversion_factor ?? 1));
    }

    public function getEffectiveBaseQtyAttribute(): int
    {
        return $this->base_qty > 0 ? (int) $this->base_qty : ((int) $this->qty * $this->effective_conversion_factor);
    }

    public function getEffectiveBaseHppAttribute(): float
    {
        if ($this->base_hpp > 0) {
            return (float) $this->base_hpp;
        }

        return round((float) $this->hpp / $this->effective_conversion_factor, 2);
    }

    public function getBaseQtySoldAttribute(): int
    {
        $batch = $this->productBatch;

        if (! $batch) {
            $batch = ProductBatch::where('product_id', $this->product_id)
                ->where('batch_no', $this->batch_no)
                ->first();
        }

        if (! $batch) {
            return 0;
        }

        if ($batch->relationLoaded('saleItems')) {
            $sold = (int) $batch->saleItems->sum(fn ($si) => $si->base_qty > 0 ? $si->base_qty : $si->qty);
        } else {
            $sold = (int) SaleItem::where('product_batch_id', $batch->id)
                ->selectRaw('COALESCE(SUM(CASE WHEN base_qty > 0 THEN base_qty ELSE qty END), 0) as total')
                ->value('total');
        }

        return min($this->effective_base_qty, max(0, $sold));
    }

    public function getQtySoldAttribute(): int
    {
        $factor = $this->effective_conversion_factor;

        return (int) floor($this->base_qty_sold / $factor);
    }

    public function getQtyRemainingAttribute(): int
    {
        return max(0, $this->qty - $this->qty_sold);
    }

    public function getBaseQtyRemainingAttribute(): int
    {
        return max(0, $this->effective_base_qty - $this->base_qty_sold);
    }

    public function getSubtotalLakuAttribute(): float
    {
        return round($this->base_qty_sold * $this->effective_base_hpp, 2);
    }

    public function getSubtotalSisaAttribute(): float
    {
        return round($this->base_qty_remaining * $this->effective_base_hpp, 2);
    }
}
