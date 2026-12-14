<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'product_id',
        'product_batch_id',
        'unit_id',
        'qty',
        'conversion_factor',
        'base_qty',
        'price',
        'hpp',
        'discount_amount',
        'subtotal',
        'subtotal_hpp',
        'subtotal_profit',
    ];

    protected $casts = [
        'qty' => 'integer',
        'conversion_factor' => 'integer',
        'base_qty' => 'integer',
        'price' => 'decimal:2',
        'hpp' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'subtotal_hpp' => 'decimal:2',
        'subtotal_profit' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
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
}
