<?php

namespace App\Modules\Purchasing\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Modules\Business\Models\Supplier;
use App\Modules\Product\Models\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseDefecta extends Model
{
    use Auditable, BelongsToBranch, BelongsToTenant, HasFactory;

    protected $table = 'purchase_defestas';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'product_id',
        'suggested_qty',
        'requested_qty',
        'preferred_supplier_id',
        'status',
        'notes',
        'user_id',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function preferredSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'preferred_supplier_id');
    }
}
