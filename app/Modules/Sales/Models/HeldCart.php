<?php

namespace App\Modules\Sales\Models;

use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Modules\Business\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeldCart extends Model
{
    use BelongsToTenant, BelongsToBranch;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'user_id',
        'label',
        'customer_id',
        'items',
        'discount_amount',
        'notes',
    ];

    protected $casts = [
        'items' => 'array',
        'discount_amount' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
