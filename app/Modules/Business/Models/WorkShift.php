<?php

namespace App\Modules\Business\Models;

use App\Core\Traits\Auditable;
use App\Core\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class WorkShift extends Model
{
    use Auditable, BelongsToTenant;

    public const MAX_SHIFTS = 3;

    protected $fillable = [
        'tenant_id',
        'name',
        'start_time',
        'end_time',
        'late_tolerance_minutes',
        'is_active',
    ];

    protected $casts = [
        'late_tolerance_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    public function getLabelAttribute(): string
    {
        return "{$this->name} ({$this->start_time} - {$this->end_time})";
    }

    /**
     * @return Collection<int, self>
     */
    public static function ensureDefaults(int $tenantId): Collection
    {
        $shifts = static::where('tenant_id', $tenantId)->orderBy('start_time')->get();

        if ($shifts->isEmpty()) {
            static::create([
                'tenant_id' => $tenantId,
                'name' => 'Shift Pagi',
                'start_time' => '07:00',
                'end_time' => '14:00',
                'late_tolerance_minutes' => 15,
                'is_active' => true,
            ]);
            static::create([
                'tenant_id' => $tenantId,
                'name' => 'Shift Siang',
                'start_time' => '14:00',
                'end_time' => '21:00',
                'late_tolerance_minutes' => 15,
                'is_active' => true,
            ]);

            $shifts = static::where('tenant_id', $tenantId)->orderBy('start_time')->get();
        }

        return $shifts;
    }
}
