<?php

namespace App\Modules\Purchasing\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Models\User;
use App\Modules\Business\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReturn extends Model
{
    use Auditable, BelongsToBranch, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'return_number',
        'purchase_invoice_id',
        'supplier_id',
        'user_id',
        'return_date',
        'total_return_amount',
        'compensation_type',
        'replacement_received',
        'exchange_notes',
        'replacement_total',
        'price_difference',
        'replacement_items',
        'deduct_ap',
        'reason',
        'status',
    ];

    protected $casts = [
        'return_date' => 'date',
        'total_return_amount' => 'decimal:2',
        'replacement_total' => 'decimal:2',
        'price_difference' => 'decimal:2',
        'replacement_items' => 'array',
        'deduct_ap' => 'boolean',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }
}
