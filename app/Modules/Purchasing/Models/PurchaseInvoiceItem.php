<?php

namespace App\Modules\Purchasing\Models;

use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductUnit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $resolved_batch_id
 * @property float|null $available_stock
 */
class PurchaseInvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_invoice_id',
        'product_id',
        'unit_id',
        'conversion_factor',
        'batch_number',
        'expired_date',
        'quantity',
        'base_quantity',
        'buy_price',
        'hpp_per_base_unit',
        'discount_percentage',
        'tax_percentage',
        'hpp_acquisition',
        'subtotal',
        'notes',
    ];

    protected $casts = [
        'expired_date' => 'date',
        'conversion_factor' => 'decimal:4',
        'quantity' => 'decimal:2',
        'base_quantity' => 'decimal:2',
        'buy_price' => 'decimal:2',
        'hpp_per_base_unit' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'tax_percentage' => 'decimal:2',
        'hpp_acquisition' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    /**
     * @return BelongsTo<PurchaseInvoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    /**
     * @return BelongsTo<ProductBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }
}
