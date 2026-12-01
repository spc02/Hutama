<?php

namespace App\Modules\HR\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToTenant;
use App\Models\User;
use App\Modules\Business\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrPayroll extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'employee_id',
        'period_month',
        'base_salary',
        'allowance',
        'bonus_overtime',
        'deduction_kasbon',
        'late_deduction',
        'net_salary',
        'present_days',
        'late_days',
        'status',
        'paid_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'allowance' => 'decimal:2',
        'bonus_overtime' => 'decimal:2',
        'deduction_kasbon' => 'decimal:2',
        'late_deduction' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'present_days' => 'integer',
        'late_days' => 'integer',
        'paid_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
