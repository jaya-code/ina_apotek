<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    use HasFactory;

    protected $fillable = [
        'opname_number',
        'opname_date',
        'user_id',
        'category_id',
        'status',
        'total_items',
        'matched_items',
        'difference_items',
        'total_difference_qty',
        'total_difference_value',
        'adjusted_at',
        'adjusted_by',
        'notes',
    ];

    protected $casts = [
        'opname_date' => 'date',
        'adjusted_at' => 'datetime',
        'total_items' => 'integer',
        'matched_items' => 'integer',
        'difference_items' => 'integer',
        'total_difference_qty' => 'integer',
        'total_difference_value' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function adjuster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isAdjusted(): bool
    {
        return $this->status === 'adjusted';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft (Menunggu Hitung)',
            'adjusted' => 'Selesai (Stok Disesuaikan)',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'badge-warning',
            'adjusted' => 'badge-success',
            'cancelled' => 'badge-danger',
            default => 'badge-secondary',
        };
    }

    /**
     * Generate unique Opname Number: SO-YYYYMMDD-0001
     */
    public static function generateOpnameNumber(): string
    {
        $prefix = 'SO-'.date('Ymd').'-';
        $last = self::where('opname_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $nextNum = 1;
        if ($last && preg_match('/-(\d+)$/', $last->opname_number, $matches)) {
            $nextNum = ((int) $matches[1]) + 1;
        }

        do {
            $number = $prefix.str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
            $exists = self::where('opname_number', $number)->exists();
            if ($exists) {
                $nextNum++;
            }
        } while ($exists);

        return $number;
    }
}
