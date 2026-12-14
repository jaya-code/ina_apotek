<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'batch_no',
        'expired_date',
        'stock',
        'purchase_price',
        'hpp',
        'selling_price',
    ];

    protected $casts = [
        'expired_date' => 'date',
        'stock' => 'integer',
        'purchase_price' => 'decimal:2',
        'hpp' => 'decimal:2',
        'selling_price' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->orderBy('date', 'desc')->orderBy('id', 'desc');
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        if (! $this->expired_date) {
            return false;
        }

        return $this->expired_date->isFuture() && $this->expired_date->diffInDays(now()) <= 90;
    }

    public function getIsExpiredAttribute(): bool
    {
        if (! $this->expired_date) {
            return false;
        }

        return $this->expired_date->isPast();
    }
}
