<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'barcode',
        'name',
        'category_id',
        'unit_id',
        'custom_margin',
        'last_purchase_price',
        'last_hpp',
        'selling_price',
        'foreigner_price',
        'current_stock',
        'min_stock',
        'is_consignment',
        'consignor_pbf_id',
        'is_active',
        'description',
    ];

    protected $casts = [
        'custom_margin' => 'decimal:2',
        'last_purchase_price' => 'decimal:2',
        'last_hpp' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'foreigner_price' => 'decimal:2',
        'current_stock' => 'integer',
        'min_stock' => 'integer',
        'is_consignment' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function consignorPbf(): BelongsTo
    {
        return $this->belongsTo(Pbf::class, 'consignor_pbf_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function productUnits(): HasMany
    {
        return $this->hasMany(ProductUnit::class)->with('unit')->orderBy('conversion_factor', 'asc');
    }

    public function stockOpnameItems(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->orderBy('date', 'desc')->orderBy('id', 'desc');
    }

    /**
     * Get a list of all available packaging units for this product.
     * Guaranteed to include the base unit (factor = 1).
     *
     * @return array<int, array{
     *     id: int|null,
     *     unit_id: int|null,
     *     name: string,
     *     short_name: string,
     *     display_name: string,
     *     conversion_factor: int,
     *     selling_price: float,
     *     is_base: bool
     * }>
     */
    public function getAvailableUnitsAttribute(): array
    {
        $baseUnit = $this->unit;
        $baseUnitId = $this->unit_id;
        $baseName = $baseUnit?->name ?? 'Satuan';
        $baseShort = $baseUnit?->short_name ?? $baseName;
        $baseSellingPrice = (float) $this->selling_price;

        $units = [];
        $hasBaseUnit = false;

        $productUnits = $this->relationLoaded('productUnits') ? $this->productUnits : $this->productUnits()->with('unit')->get();
        if ($productUnits->isNotEmpty()) {
            foreach ($productUnits as $pu) {
                $isBase = (bool) $pu->is_base || $pu->conversion_factor === 1 || ($baseUnitId && $pu->unit_id == $baseUnitId);
                if ($isBase) {
                    $hasBaseUnit = true;
                }

                $uName = $pu->unit?->name ?? 'Unit';
                $uShort = $pu->unit?->short_name ?? $uName;
                $factor = (int) $pu->conversion_factor;
                $barcode = $pu->barcode ?? ($isBase ? $this->barcode : null);

                $units[] = [
                    'id' => $pu->id,
                    'unit_id' => $pu->unit_id,
                    'barcode' => $barcode,
                    'name' => $uName,
                    'short_name' => $uShort,
                    'display_name' => $factor > 1 ? "{$uName} (isi {$factor} {$baseShort})" : "{$uName} (Satuan Terkecil)",
                    'conversion_factor' => $factor,
                    'purchase_price' => round((float) $this->last_purchase_price * $factor, 2),
                    'selling_price' => (float) $pu->effective_selling_price,
                    'foreigner_price' => (float) $pu->effective_foreigner_price,
                    'is_base' => $isBase,
                ];
            }
        }

        if (! $hasBaseUnit) {
            array_unshift($units, [
                'id' => null,
                'unit_id' => $baseUnitId,
                'barcode' => $this->barcode,
                'name' => $baseName,
                'short_name' => $baseShort,
                'display_name' => "{$baseName} (Satuan Terkecil)",
                'conversion_factor' => 1,
                'purchase_price' => (float) $this->last_purchase_price,
                'selling_price' => $baseSellingPrice,
                'foreigner_price' => (float) $this->effective_foreigner_price,
                'is_base' => true,
            ]);
        }

        usort($units, fn ($a, $b) => $a['conversion_factor'] <=> $b['conversion_factor']);

        return $units;
    }

    /**
     * Get human-readable multi-unit stock representation, e.g. "500 Tablet (5 Dus / 50 Strip)"
     */
    public function getFormattedStockBreakdownAttribute(): string
    {
        $baseShort = $this->unit?->short_name ?? $this->unit?->name ?? 'Pcs';
        $stock = (int) $this->current_stock;

        if ($stock < 0) {
            return "{$stock} {$baseShort} (Minus)";
        }

        if ($stock === 0) {
            return "0 {$baseShort}";
        }

        $units = $this->available_units;

        $higherUnits = array_values(array_filter($units, fn ($u) => $u['conversion_factor'] > 1));
        if (empty($higherUnits)) {
            return "{$stock} {$baseShort}";
        }

        usort($higherUnits, fn ($a, $b) => $b['conversion_factor'] <=> $a['conversion_factor']);

        $conversions = [];
        foreach ($higherUnits as $hu) {
            $qtyInUnit = floor($stock / $hu['conversion_factor']);
            $conversions[] = "{$qtyInUnit} {$hu['name']}";
        }

        return "{$stock} {$baseShort} (setara ".implode(' / ', $conversions).')';
    }

    /**
     * Get effective foreigner price for this product.
     * If foreigner_price is explicitly set, use it.
     * Otherwise fallback to selling_price * (1 + foreigner_markup_percent / 100).
     */
    public function getEffectiveForeignerPriceAttribute(): float
    {
        if ($this->foreigner_price !== null && $this->foreigner_price > 0) {
            return (float) $this->foreigner_price;
        }

        $markupPercent = (float) Setting::get('foreigner_markup_percent', 50.00);
        $basePrice = (float) $this->selling_price;

        return round($basePrice * (1 + ($markupPercent / 100)), 2);
    }

    /**
     * Get the applicable margin for this product (Product custom -> Category default -> System default)
     */
    public function getEffectiveMarginAttribute(): float
    {
        if ($this->custom_margin !== null && $this->custom_margin > 0) {
            return (float) $this->custom_margin;
        }

        if ($this->category && $this->category->default_margin !== null && $this->category->default_margin > 0) {
            return (float) $this->category->default_margin;
        }

        return (float) Setting::get('default_margin', 20.00);
    }

    /**
     * Recalculate and update current stock from active batches
     */
    public function syncStock(): void
    {
        $totalStock = (int) $this->batches()->where('stock', '>', 0)->sum('stock');
        if ($this->current_stock < 0 && $totalStock === 0) {
            return;
        }
        $this->update(['current_stock' => $totalStock]);
    }
}
