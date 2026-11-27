<?php

namespace App\Core\Database;

use App\Core\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        // Don't apply tenant filtering if running in console (e.g. queue/scheduler without tenant context),
        // or if super admin is viewing cross-tenant platform data explicitly.
        if (TenantContext::isSuperAdmin() && !TenantContext::getTenantId()) {
            return;
        }

        $tenantId = TenantContext::getTenantId();

        if ($tenantId !== null) {
            $builder->where($model->qualifyColumn('tenant_id'), $tenantId);
        }
    }
}
