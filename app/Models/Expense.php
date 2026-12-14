<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'expense_date',
        'type', // fixed or operational
        'category',
        'title',
        'amount',
        'notes',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'fixed' ? 'Biaya Tetap (Fixed Cost)' : 'Biaya Operasional / Variabel';
    }
}
