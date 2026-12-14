<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BepSimulation extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'simulation_date',
        'fixed_costs',
        'operational_costs',
        'target_sales',
        'target_units',
        'profit_margin',
        'bep_rupiah',
        'bep_units',
        'notes',
    ];

    protected $casts = [
        'simulation_date' => 'date',
        'fixed_costs' => 'decimal:2',
        'operational_costs' => 'decimal:2',
        'target_sales' => 'decimal:2',
        'target_units' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'bep_rupiah' => 'decimal:2',
        'bep_units' => 'decimal:2',
    ];
}
