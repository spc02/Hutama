<?php

namespace App\Modules\Product\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToTenant;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'product_category_id',
        'margin_category_id',
        'product_class_id',
        'base_unit_id',
        'code',
        'barcode',
        'name',
        'generic_name',
        'dosage_form',
        'buy_price',
        'sell_price',
        'prescription_price',
        'wholesale_price',
        'margin_percentage',
        'min_stock',
        'max_stock',
        'rack_location',
        'requires_prescription',
        'drug_class',
        'is_active',
        'is_consignment',
    ];

    protected $casts = [
        'buy_price' => 'decimal:2',
        'sell_price' => 'decimal:2',
        'prescription_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'margin_percentage' => 'decimal:2',
        'min_stock' => 'decimal:2',
        'max_stock' => 'decimal:2',
        'requires_prescription' => 'boolean',
        'is_consignment' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function marginCategory(): BelongsTo
    {
        return $this->belongsTo(MarginCategory::class, 'margin_category_id');
    }

    public function productClass(): BelongsTo
    {
        return $this->belongsTo(ProductClass::class, 'product_class_id');
    }

    /**
     * @return BelongsTo<ProductUnit, $this>
     */
    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'base_unit_id');
    }

    /**
     * @return HasMany<ProductUnitConversion, $this>
     */
    public function unitConversions(): HasMany
    {
        return $this->hasMany(ProductUnitConversion::class);
    }

    /**
     * @return HasMany<ProductBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    /**
     * @return HasMany<ProductBatch, $this>
     */
    public function activeBatches(): HasMany
    {
        return $this->hasMany(ProductBatch::class)
            ->where('status', 'active')
            ->where('current_stock', '>', 0)
            ->orderBy('expired_date', 'asc'); // FEFO priority
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getTotalStockAttribute(): float
    {
        if ($this->relationLoaded('activeBatches')) {
            return (float) $this->activeBatches->sum('current_stock');
        }

        if ($this->relationLoaded('batches')) {
            return (float) $this->batches->where('status', 'active')->sum('current_stock');
        }

        return (float) $this->batches()->where('status', 'active')->sum('current_stock');
    }
}
