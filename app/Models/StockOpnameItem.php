<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_opname_id',
        'product_id',
        'product_batch_id',
        'system_stock',
        'physical_stock',
        'difference_qty',
        'hpp',
        'difference_value',
        'reason',
        'notes',
    ];

    protected $casts = [
        'system_stock' => 'integer',
        'physical_stock' => 'integer',
        'difference_qty' => 'integer',
        'hpp' => 'decimal:2',
        'difference_value' => 'decimal:2',
    ];

    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    public function isDifference(): bool
    {
        return $this->difference_qty !== 0;
    }

    public function isSurplus(): bool
    {
        return $this->difference_qty > 0;
    }

    public function isDeficit(): bool
    {
        return $this->difference_qty < 0;
    }
}
