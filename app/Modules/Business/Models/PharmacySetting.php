<?php

namespace App\Modules\Business\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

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

    public static function getDecryptedValue(int $tenantId, string $key, ?int $branchId = null, ?string $default = null): ?string
    {
        $raw = static::getValue($tenantId, $key, $branchId);
        if ($raw === null || $raw === '') {
            return $default;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException) {
            // Backward compatibility if a legacy setting row was stored before encryption was introduced
            return $raw;
        }
    }

    public static function setEncryptedValue(int $tenantId, string $key, ?string $value, ?int $branchId = null): void
    {
        $clean = trim((string) $value);
        $stored = $clean === '' ? '' : Crypt::encryptString($clean);

        static::setValue($tenantId, $key, $stored, $branchId);
    }

    public static function maskSecret(?string $value): string
    {
        $clean = trim((string) $value);
        if ($clean === '') {
            return '';
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $clean) ?: [])));
        $masked = array_map(function (string $secret): string {
            $len = strlen($secret);
            if ($len <= 4) {
                return str_repeat('•', max(4, $len));
            }

            return '••••••••'.substr($secret, -4);
        }, $lines);

        return implode("\n", $masked);
    }
}
