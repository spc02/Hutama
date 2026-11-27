<?php

namespace App\Core\Support;

use App\Modules\Tenant\Models\Tenant;
use App\Modules\Business\Models\Branch;

class TenantContext
{
    protected static ?Tenant $currentTenant = null;
    protected static ?Branch $currentBranch = null;

    public static function setTenant(?Tenant $tenant): void
    {
        static::$currentTenant = $tenant;
    }

    public static function getTenant(): ?Tenant
    {
        if (static::$currentTenant) {
            return static::$currentTenant;
        }

        if (static::$currentBranch && static::$currentBranch->tenant) {
            static::$currentTenant = static::$currentBranch->tenant;
            return static::$currentTenant;
        }

        if (auth()->check()) {
            $user = auth()->user();
            if ($user->tenant) {
                static::$currentTenant = $user->tenant;
                return static::$currentTenant;
            }
            if ($user->is_super_admin) {
                static::$currentTenant = Tenant::first();
                return static::$currentTenant;
            }
        }

        return null;
    }

    public static function getTenantId(): ?int
    {
        return static::getTenant()?->id ?? (auth()->check() ? (auth()->user()->tenant_id ?? (auth()->user()->is_super_admin ? Tenant::value('id') : null)) : null);
    }

    public static function setBranch(?Branch $branch): void
    {
        static::$currentBranch = $branch;
        if ($branch && $branch->tenant && !static::$currentTenant) {
            static::$currentTenant = $branch->tenant;
        }
    }

    public static function getBranch(): ?Branch
    {
        if (static::$currentBranch) {
            return static::$currentBranch;
        }

        if (auth()->check()) {
            $user = auth()->user();
            if ($user->currentBranch) {
                static::$currentBranch = $user->currentBranch;
                return static::$currentBranch;
            }
            if ($activeBranchId = session('active_branch_id')) {
                $branch = Branch::with('tenant')->where('id', $activeBranchId)->where('is_active', true)->first();
                if ($branch) {
                    static::$currentBranch = $branch;
                    return static::$currentBranch;
                }
            }
            if ($user->is_super_admin) {
                static::$currentBranch = Branch::with('tenant')->where('is_active', true)->first();
                return static::$currentBranch;
            }
        }

        return null;
    }

    public static function getBranchId(): ?int
    {
        return static::getBranch()?->id ?? (auth()->check() ? (auth()->user()->current_branch_id ?? (auth()->user()->is_super_admin ? Branch::where('is_active', true)->value('id') : null)) : null);
    }

    public static function isSuperAdmin(): bool
    {
        return auth()->check() && (bool) auth()->user()->is_super_admin;
    }
}
