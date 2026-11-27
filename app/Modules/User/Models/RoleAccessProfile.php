<?php

namespace App\Modules\User\Models;

use App\Core\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleAccessProfile extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'role_id',
        'lock_cost_margin',
        'menu_mode',
        'permissions',
        'hidden_columns',
        'dashboard_blocks',
    ];

    protected $casts = [
        'lock_cost_margin' => 'boolean',
        'permissions' => 'array',
        'hidden_columns' => 'array',
        'dashboard_blocks' => 'array',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
