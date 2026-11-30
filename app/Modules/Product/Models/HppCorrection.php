<?php

namespace App\Modules\Product\Models;

use App\Core\Traits\BelongsToTenant;
use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Inventory\Models\ProductBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HppCorrection extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'product_id',
        'product_batch_id',
        'old_hpp',
        'new_hpp',
        'reason',
        'user_id',
    ];

    protected $casts = [
        'old_hpp' => 'decimal:2',
        'new_hpp' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
