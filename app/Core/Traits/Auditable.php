<?php

namespace App\Core\Traits;

use App\Core\Support\TenantContext;
use App\Modules\AuditLog\Models\ActivityLog;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            static::recordAuditLog('created', $model);
        });

        static::updated(function ($model) {
            static::recordAuditLog('updated', $model);
        });

        static::deleted(function ($model) {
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
                default => []
            };

            // Remove sensitive fields
            unset($changes['password'], $changes['remember_token']);

            ActivityLog::create([
                'tenant_id' => TenantContext::getTenantId(),
                'branch_id' => TenantContext::getBranchId(),
                'user_id' => auth()->id(),
                'module' => class_basename($model),
                'action' => $action,
                'description' => sprintf('%s model %s [%s]', ucfirst($action), class_basename($model), $model->getKey()),
                'subject_type' => get_class($model),
                'subject_id' => (string) $model->getKey(),
                'properties' => $changes,
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Silently log or ignore audit log failure so core business transaction doesn't fail
            \Illuminate\Support\Facades\Log::error('Audit log failed: ' . $e->getMessage());
        }
    }
}
