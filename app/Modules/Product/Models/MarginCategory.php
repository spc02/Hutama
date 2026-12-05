<?php

namespace App\Modules\Product\Models;

use App\Core\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarginCategory extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'markup_main',
        'markup_prescription',
        'markup_wholesale',
        'is_active',
    ];

    protected $casts = [
        'markup_main' => 'decimal:2',
        'markup_prescription' => 'decimal:2',
        'markup_wholesale' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'margin_category_id');
    }
}
