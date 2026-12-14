<?php

namespace App\Models;

use App\Services\StockMovementService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'invoice_date',
        'pbf_id',
        'is_consignment',
        'due_date',
        'payment_status',
        'subtotal',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'grand_total',
        'notes',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'is_consignment' => 'boolean',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Purchase $purchase) {
            app(StockMovementService::class)->deletePurchaseMovements($purchase->id);
        });
    }

    public function pbf(): BelongsTo
    {
        return $this->belongsTo(Pbf::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->payment_status === 'unpaid' && $this->due_date->isPast();
    }

    public function getTotalQtyReceivedAttribute(): int
    {
        return (int) $this->items->sum('qty');
    }

    public function getTotalQtySoldAttribute(): int
    {
        return (int) $this->items->sum('qty_sold');
    }

    public function getTotalQtyRemainingAttribute(): int
    {
        return (int) $this->items->sum('qty_remaining');
    }

    public function getTotalLakuHppAttribute(): float
    {
        return (float) $this->items->sum('subtotal_laku');
    }

    public function getTotalSisaHppAttribute(): float
    {
        return (float) $this->items->sum('subtotal_sisa');
    }

    public function getConsignmentBillAmountAttribute(): float
    {
        if (! $this->is_consignment) {
            return (float) $this->grand_total;
        }

        $totalLakuHpp = $this->total_laku_hpp;
        if ((float) $this->subtotal > 0 && (float) $this->grand_total != (float) $this->subtotal) {
            $ratio = (float) $this->grand_total / (float) $this->subtotal;

            return round($totalLakuHpp * $ratio, 2);
        }

        return (float) $totalLakuHpp;
    }

    public function getUnpaidBillAmountAttribute(): float
    {
        if ($this->payment_status === 'paid') {
            return 0.00;
        }

        if ($this->is_consignment) {
            return $this->consignment_bill_amount;
        }

        return (float) $this->grand_total;
    }

    public function canBeEdited(): bool
    {
        return $this->created_at && $this->created_at->isToday();
    }

    public function getEditRestrictionReasonAttribute(): ?string
    {
        if ($this->canBeEdited()) {
            return null;
        }

        return 'Faktur hanya dapat diubah pada hari yang sama saat faktur ditambahkan ('.($this->created_at ? $this->created_at->format('d/m/Y') : '-').').';
    }
}
