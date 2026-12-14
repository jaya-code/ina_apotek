<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'product_batch_id',
        'user_id',
        'type', // in, out
        'reference_type', // purchase, sale, stock_opname, manual_adjustment
        'reference_id',
        'reference_number',
        'date',
        'qty',
        'unit_id',
        'conversion_factor',
        'base_qty',
        'stock_before',
        'stock_after',
        'notes',
    ];

    protected $casts = [
        'date' => 'datetime',
        'qty' => 'integer',
        'conversion_factor' => 'integer',
        'base_qty' => 'integer',
        'stock_before' => 'integer',
        'stock_after' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productBatch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'in' ? 'Barang Masuk' : 'Barang Keluar';
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return $this->type === 'in' ? 'badge-success' : 'badge-danger';
    }

    public function getReferenceTypeLabelAttribute(): string
    {
        return match ($this->reference_type) {
            'purchase' => 'Faktur Pembelian PBF',
            'sale' => 'Penjualan Kasir (POS)',
            'stock_opname' => 'Stok Opname',
            'manual_adjustment' => 'Penyesuaian Manual',
            default => ucfirst(str_replace('_', ' ', $this->reference_type ?? '-')),
        };
    }

    public function getReferenceUrlAttribute(): ?string
    {
        if (! $this->reference_id) {
            return null;
        }

        try {
            return match ($this->reference_type) {
                'purchase' => route('purchases.show', $this->reference_id),
                'sale' => route('sales.show', $this->reference_id),
                'stock_opname' => route('stock-opnames.show', $this->reference_id),
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    public function getFormattedQtyBreakdownAttribute(): string
    {
        $unitName = $this->unit?->name ?? 'Pcs';
        $baseUnitName = $this->product?->unit?->short_name ?? $this->product?->unit?->name ?? 'pcs';

        if ($this->conversion_factor > 1) {
            return "{$this->qty} {$unitName} (@{$this->conversion_factor} {$baseUnitName} = {$this->base_qty} {$baseUnitName})";
        }

        return "{$this->base_qty} {$baseUnitName}";
    }

    public function scopeForProduct(Builder $query, int|string $productId): Builder
    {
        return $query->where('product_id', $productId);
    }

    public function scopeIn(Builder $query): Builder
    {
        return $query->where('type', 'in');
    }

    public function scopeOut(Builder $query): Builder
    {
        return $query->where('type', 'out');
    }

    public function scopeFilterDate(Builder $query, ?string $startDate, ?string $endDate): Builder
    {
        if ($startDate) {
            $query->whereDate('date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('date', '<=', $endDate);
        }

        return $query;
    }
}
