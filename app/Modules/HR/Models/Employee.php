<?php

namespace App\Modules\HR\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToTenant;
use App\Models\User;
use App\Modules\Business\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'user_id',
        'employee_code',
        'name',
        'position',
        'phone',
        'default_shift',
        'base_salary',
        'allowance',
        'join_date',
        'is_active',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'allowance' => 'decimal:2',
        'join_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(HrAttendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(HrLeave::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(HrPayroll::class);
    }
}
