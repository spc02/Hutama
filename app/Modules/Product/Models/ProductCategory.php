<?php

namespace App\Modules\Product\Models;

use App\Core\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = ['tenant_id', 'code', 'name', 'parent_id'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
