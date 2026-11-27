<?php

namespace App\Core\Database;

use App\Core\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BranchScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (TenantContext::isSuperAdmin()) {
            return;
        }

        $user = auth()->user();
        if (!$user) {
            return;
        }

        // If user is restricted to a specific branch
        $branchId = TenantContext::getBranchId();

        if ($branchId !== null && !$user->hasPermissionToAccessAllBranches()) {
            $builder->where($model->qualifyColumn('branch_id'), $branchId);
        }
    }
}
