<?php

namespace App\Core\Support;

use App\Modules\Business\Models\Branch;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Services\AccessControlService;

class TenantContext
{
    protected ?Tenant $currentTenant = null;

    protected ?Branch $currentBranch = null;

    protected static function instance(): self
    {
        return app(self::class);
    }

    public static function reset(): void
    {
        $instance = static::instance();
        $instance->currentTenant = null;
        $instance->currentBranch = null;
        AccessControlService::clearMemo();
    }

    public static function setTenant(?Tenant $tenant): void
    {
        static::instance()->currentTenant = $tenant;
    }

    public static function getTenant(): ?Tenant
    {
        $instance = static::instance();

        if ($instance->currentTenant) {
            return $instance->currentTenant;
        }

        if ($instance->currentBranch && $instance->currentBranch->relationLoaded('tenant') && $instance->currentBranch->tenant) {
            $instance->currentTenant = $instance->currentBranch->tenant;

            return $instance->currentTenant;
        }

        if ($instance->currentBranch && $instance->currentBranch->tenant_id) {
            $instance->currentTenant = Tenant::find($instance->currentBranch->tenant_id);

            return $instance->currentTenant;
        }

        if (auth()->check()) {
            $user = auth()->user();
            if ($user->tenant) {
                $instance->currentTenant = $user->tenant;

                return $instance->currentTenant;
            }
        }

        return null;
    }

    public static function getTenantId(): ?int
    {
        return static::getTenant()?->id ?? (auth()->check() ? auth()->user()->tenant_id : null);
    }

    public static function setBranch(?Branch $branch): void
    {
        $instance = static::instance();
        $instance->currentBranch = $branch;

        if ($branch && $branch->tenant && ! $instance->currentTenant) {
            $instance->currentTenant = $branch->tenant;
        }
    }

    public static function getBranch(): ?Branch
    {
        $instance = static::instance();

        if ($instance->currentBranch) {
            return $instance->currentBranch;
        }

        if (auth()->check()) {
            $user = auth()->user();
            if ($activeBranchId = session('active_branch_id')) {
                $branch = Branch::withoutGlobalScopes()->with('tenant')->where('id', $activeBranchId)->where('is_active', true)->first();
                if ($branch && $user->canAccessBranch((int) $branch->id)) {
                    $instance->currentBranch = $branch;

                    return $instance->currentBranch;
                }
            }
            if ($user->currentBranch) {
                $instance->currentBranch = $user->currentBranch;

                return $instance->currentBranch;
            }
            if ($user->is_super_admin) {
                $instance->currentBranch = Branch::withoutGlobalScopes()->with('tenant')->where('is_active', true)->first();

                return $instance->currentBranch;
            }
        }

        return null;
    }

    public static function getBranchId(): ?int
    {
        return static::getBranch()?->id ?? (auth()->check() ? auth()->user()->current_branch_id : null);
    }

    public static function isSuperAdmin(): bool
    {
        return auth()->check() && (bool) auth()->user()->is_super_admin;
    }
}
