<?php

namespace App\Modules\Prescription\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToBranch;
use App\Core\Traits\BelongsToTenant;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Sales\Models\Sale;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Prescription extends Model
{
    use HasFactory, BelongsToTenant, BelongsToBranch, Auditable;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'doctor_id',
        'pharmacist_id',
        'prescription_number',
        'prescription_date',
        'patient_name',
        'patient_age',
        'patient_gender',
        'patient_address',
        'status',
        'pharmacist_notes',
        'validated_at',
    ];

    protected $casts = [
        'prescription_date' => 'date',
        'validated_at' => 'datetime',
        'patient_age' => 'integer',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function pharmacist(): BelongsTo
    {
        return $this->belongsTo(Pharmacist::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class);
    }
}
