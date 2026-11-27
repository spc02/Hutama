<?php

namespace App\Modules\Inventory\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Modules\Product\Models\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBatch extends Model
{
    use Auditable, BelongsToBranch, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'product_id',
        'batch_number',
        'expired_date',
        'buy_price',
        'current_stock',
        'initial_stock',
        'status',
    ];

    protected $casts = [
        'expired_date' => 'date',
        'buy_price' => 'decimal:2',
        'current_stock' => 'decimal:2',
        'initial_stock' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isNearExpired(int $months = 3): bool
    {
        return $this->expired_date->isFuture() && $this->expired_date->diffInMonths(now()) <= $months;
    }

    public function isExpired(): bool
    {
        return $this->expired_date->isPast();
    }
}
