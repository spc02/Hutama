<?php

namespace App\Modules\Sales\Models;

use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Models\User;
use App\Modules\Business\Models\Customer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyCareRecord extends Model
{
    use BelongsToBranch, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'service_date',
        'service_time',
        'service_type',
        'customer_id',
        'patient_name',
        'patient_age',
        'patient_gender',
        'patient_phone',
        'complaint',
        'pharmacist_assessment',
        'action_taken',
        'medicine_info',
        'follow_up_date',
        'staff_name',
        'user_id',
    ];

    protected $casts = [
        'service_date' => 'date',
        'follow_up_date' => 'date',
        'patient_age' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
