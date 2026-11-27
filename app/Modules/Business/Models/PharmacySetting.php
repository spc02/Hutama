<?php

namespace App\Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacySetting extends Model
{
    protected $fillable = [
        'tenant_id',
        'branch_id',
        'setting_key',
        'setting_value',
    ];

    public static function getValue(int $tenantId, string $key, ?int $branchId = null, ?string $default = null): ?string
    {
        if ($branchId) {
            $branchVal = static::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('setting_key', $key)
                ->value('setting_value');
            if ($branchVal !== null) {
                return $branchVal;
            }
        }

        return static::where('tenant_id', $tenantId)
            ->whereNull('branch_id')
            ->where('setting_key', $key)
            ->value('setting_value') ?? $default;
    }

    public static function setValue(int $tenantId, string $key, ?string $value, ?int $branchId = null): void
    {
        static::updateOrCreate(
            ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'setting_key' => $key],
            ['setting_value' => $value]
        );
    }
}
