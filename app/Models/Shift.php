<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'start_time',
        'end_time',
        'starting_cash',
        'cash_sales',
        'non_cash_sales',
        'total_sales',
        'expected_cash',
        'actual_cash',
        'cash_difference',
        'transactions_count',
        'status', // 'open' or 'closed'
        'notes',
        'closing_notes',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'starting_cash' => 'decimal:2',
        'cash_sales' => 'decimal:2',
        'non_cash_sales' => 'decimal:2',
        'total_sales' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'actual_cash' => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'transactions_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status === 'open';
    }

    /**
     * Recalculate sales totals and expected cash for this shift
     */
    public function recalculateTotals(): void
    {
        $cashTotal = (float) $this->sales()->where('payment_method', 'cash')->sum('total_amount');
        $nonCashTotal = (float) $this->sales()->whereIn('payment_method', ['qris', 'transfer'])->sum('total_amount');
        $allSalesTotal = (float) $this->sales()->sum('total_amount');
        $trxCount = (int) $this->sales()->count();
        $expectedCash = $this->starting_cash + $cashTotal;

        $this->cash_sales = $cashTotal;
        $this->non_cash_sales = $nonCashTotal;
        $this->total_sales = $allSalesTotal;
        $this->transactions_count = $trxCount;
        $this->expected_cash = $expectedCash;

        if ($this->actual_cash !== null) {
            $this->cash_difference = $this->actual_cash - $expectedCash;
        }

        $this->save();
    }
}
