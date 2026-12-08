<?php

namespace App\Modules\Sales\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Prescription\Models\Prescription;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property float|null $net_grand_total
 * @property float|null $net_revenue
 * @property bool|null $is_fully_refunded
 * @property string|null $age_bucket
 * @property int|null $overdue_days
 */
class Sale extends Model
{
    use Auditable, BelongsToBranch, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'cashier_shift_id',
        'user_id',
        'staff_name',
        'work_shift_name',
        'customer_id',
        'prescription_id',
        'invoice_number',
        'sale_date',
        'due_date',
        'sale_type',
        'subtotal',
        'discount_amount',
        'voucher_code',
        'tax_amount',
        'grand_total',
        'amount_paid',
        'change_due',
        'balance_due',
        'payment_method',
        'payment_status',
        'payment_details',
        'status',
        'notes',
    ];

    protected $casts = [
        'sale_date' => 'datetime',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'change_due' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'payment_details' => 'array',
    ];

    /**
     * @return HasMany<SaleReceivablePayment, $this>
     */
    public function receivablePayments(): HasMany
    {
        return $this->hasMany(SaleReceivablePayment::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasMany<SaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<CashierShift, $this>
     */
    public function cashierShift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Prescription, $this>
     */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    /**
     * @return HasMany<SaleReturn, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }
}
