<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pbf extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'address',
        'phone',
        'email',
        'pic',
        'npwp',
        'payment_term_days',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'payment_term_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function consignmentProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'consignor_pbf_id');
    }

    public function getTerminLabelAttribute(): string
    {
        if ($this->payment_term_days === 0) {
            return 'Cash / COD';
        }

        return "Tempo {$this->payment_term_days} Hari";
    }
}
