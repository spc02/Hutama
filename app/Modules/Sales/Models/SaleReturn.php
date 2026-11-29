<?php

namespace App\Modules\Sales\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleReturn extends Model
{
    use Auditable, BelongsToBranch, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'sale_id',
        'return_number',
        'return_date',
        'total_amount',
        'compensation_type',
        'exchange_notes',
        'replacement_total',
        'price_difference',
        'replacement_items',
        'refund_method',
        'user_id',
        'reason',
        'status',
    ];

    protected $casts = [
        'return_date' => 'datetime',
        'total_amount' => 'decimal:2',
        'replacement_total' => 'decimal:2',
        'price_difference' => 'decimal:2',
        'replacement_items' => 'array',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }
}
