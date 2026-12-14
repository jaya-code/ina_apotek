<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shift_id',
        'receipt_number',
        'submission_token',
        'transaction_date',
        'customer_name',
        'customer_phone',
        'customer_type',
        'total_amount',
        'total_hpp',
        'gross_profit',
        'discount_amount',
        'payment_method',
        'paid_amount',
        'change_amount',
        'notes',
    ];

    protected $casts = [
        'transaction_date' => 'datetime',
        'total_amount' => 'decimal:2',
        'total_hpp' => 'decimal:2',
        'gross_profit' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * Generate a guaranteed unique receipt number
     */
    public static function generateReceiptNumber(): string
    {
        $prefix = 'TRX-'.date('Ymd').'-';

        $lastSale = self::where('receipt_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;
        if ($lastSale && preg_match('/-(\d+)$/', $lastSale->receipt_number, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $receiptNumber = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = self::where('receipt_number', $receiptNumber)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $receiptNumber;
    }

    public function isForeigner(): bool
    {
        return $this->customer_type === 'foreigner';
    }

    /**
     * Get clean WhatsApp link for customer phone
     */
    public function getWhatsappUrlAttribute(): ?string
    {
        if (empty($this->customer_phone)) {
            return null;
        }

        $cleaned = preg_replace('/[^0-9]/', '', (string) $this->customer_phone);

        if (empty($cleaned)) {
            return null;
        }

        if (str_starts_with($cleaned, '0')) {
            $cleaned = '62'.substr($cleaned, 1);
        } elseif (str_starts_with($cleaned, '8')) {
            $cleaned = '62'.$cleaned;
        }

        return "https://wa.me/{$cleaned}";
    }
}
