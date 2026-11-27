<?php

namespace App\Modules\Sales\Models;

use App\Core\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'discount_type',
        'discount_value',
        'min_purchase',
        'valid_until',
        'usage_count',
        'max_usage',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'valid_until' => 'date',
        'usage_count' => 'integer',
        'max_usage' => 'integer',
        'is_active' => 'boolean',
    ];
}
