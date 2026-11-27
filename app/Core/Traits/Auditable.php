<?php

namespace App\Core\Traits;

use App\Core\Support\TenantContext;
use App\Modules\AuditLog\Models\ActivityLog;
use Illuminate\Support\Facades\Log;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model): void {
            static::recordAuditLog('created', $model);
        });

        static::updated(function ($model): void {
            static::recordAuditLog('updated', $model);
        });

        static::deleted(function ($model): void {
            static::recordAuditLog('deleted', $model);
        });
    }

    protected static function recordAuditLog(string $action, $model): void
    {
        try {
            $changes = match ($action) {
                'created' => ['attributes' => $model->getAttributes()],
                'updated' => ['old' => $model->getOriginal(), 'new' => $model->getChanges()],
                'deleted' => ['attributes' => $model->getOriginal()],
                default => [],
            };

            $sanitized = static::stripSensitiveFields($changes);

            ActivityLog::create([
                'tenant_id' => TenantContext::getTenantId(),
                'branch_id' => TenantContext::getBranchId(),
                'user_id' => auth()->id(),
                'module' => class_basename($model),
                'action' => $action,
                'description' => sprintf('%s model %s [%s]', ucfirst($action), class_basename($model), $model->getKey()),
                'subject_type' => get_class($model),
                'subject_id' => (string) $model->getKey(),
                'properties' => $sanitized,
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Audit log failed: '.$e->getMessage());
        }
    }

    /**
     * Recursively strip sensitive fields from audit payloads across attributes/old/new.
     *
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    protected static function stripSensitiveFields(array $data): array
    {
        $exactSensitive = [
            'password',
            'password_confirmation',
            'remember_token',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'api_key',
            'api_secret',
            'secret',
            'access_token',
            'refresh_token',
        ];

        $result = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $isSensitive = in_array($lowerKey, $exactSensitive, true)
                || str_contains($lowerKey, 'password')
                || str_ends_with($lowerKey, '_secret')
                || str_ends_with($lowerKey, '_token')
                || str_ends_with($lowerKey, '_api_key');

            if ($isSensitive) {
                continue;
            }

            if (is_array($value)) {
                $result[$key] = static::stripSensitiveFields($value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
