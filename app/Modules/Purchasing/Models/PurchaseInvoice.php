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

/**
 * @property string|null $age_bucket
 * @property int|null $overdue_days
 */
class PurchaseInvoice extends Model
{
    use Auditable, BelongsToBranch, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'receiving_location',
        'supplier_id',
        'sales_name',
        'purchase_order_id',
        'invoice_number',
        'supplier_invoice_number',
        'invoice_date',
        'received_at',
        'due_date',
        'payment_type',
        'payment_term_days',
        'subtotal',
        'discount_type',
        'discount_percent',
        'discount_1',
        'discount_2',
        'discount_3',
        'discount_amount',
        'discount_reduces_hpp',
        'default_ppn_percent',
        'tax_amount',
        'cashback_amount',
        'other_cost_amount',
        'grand_total',
        'amount_paid',
        'balance_due',
        'payment_status',
        'user_id',
        'notes',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'received_at' => 'datetime',
        'due_date' => 'date',
        'payment_term_days' => 'integer',
        'subtotal' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_1' => 'decimal:2',
        'discount_2' => 'decimal:2',
        'discount_3' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'discount_reduces_hpp' => 'boolean',
        'default_ppn_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'cashback_amount' => 'decimal:2',
        'other_cost_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance_due' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return HasMany<PurchaseInvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    /**
     * @return HasMany<SupplierPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
