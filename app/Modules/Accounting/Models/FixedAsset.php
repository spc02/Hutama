<?php

namespace App\Modules\Accounting\Models;

use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Modules\Business\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FixedAsset extends Model
{
    use BelongsToBranch, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'asset_code',
        'name',
        'category',
        'purchase_date',
        'acquisition_cost',
        'useful_life_months',
        'accumulated_depreciation',
        'last_depreciated_month',
        'status',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'acquisition_cost' => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
