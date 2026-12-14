<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'unit_id',
        'barcode',
        'conversion_factor',
        'selling_price',
        'foreigner_price',
        'is_base',
    ];

    protected $casts = [
        'conversion_factor' => 'integer',
        'selling_price' => 'decimal:2',
        'foreigner_price' => 'decimal:2',
        'is_base' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Get effective selling price for this packaging unit.
     * If explicit selling_price is not set, calculate from base selling_price * conversion_factor.
     */
    public function getEffectiveSellingPriceAttribute(): float
    {
        if ($this->selling_price !== null && $this->selling_price > 0) {
            return (float) $this->selling_price;
        }

        $basePrice = (float) ($this->product?->selling_price ?? 0);

        return round($basePrice * $this->conversion_factor, 2);
    }

    /**
     * Get effective foreigner price for this packaging unit.
     * If explicit foreigner_price is not set, calculate from product's effective_foreigner_price * conversion_factor.
     */
    public function getEffectiveForeignerPriceAttribute(): float
    {
        if ($this->foreigner_price !== null && $this->foreigner_price > 0) {
            return (float) $this->foreigner_price;
        }

        $baseForeignerPrice = (float) ($this->product?->effective_foreigner_price ?? 0);

        return round($baseForeignerPrice * $this->conversion_factor, 2);
    }

    /**
     * Get readable label, e.g. "Dus (isi 100 tab)" or "Strip (isi 10 tab)"
     */
    public function getDisplayNameAttribute(): string
    {
        $unitName = $this->unit?->name ?? 'Unit';
        if ($this->conversion_factor <= 1 || $this->is_base) {
            return $unitName;
        }

        $baseUnitName = $this->product?->unit?->short_name ?? $this->product?->unit?->name ?? 'satuan terkecil';

        return "{$unitName} (isi {$this->conversion_factor} {$baseUnitName})";
    }
}
