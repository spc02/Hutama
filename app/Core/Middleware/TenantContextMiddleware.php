<?php

namespace App\Core\Middleware;

use App\Core\Support\TenantContext;
use App\Modules\Business\Models\Branch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantContextMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            $user = auth()->user();
            TenantContext::reset();

            // 1. Resolve tenant from user first so subsequent queries never leak previous state
            $tenant = $user->tenant;
            if ($tenant) {
                TenantContext::setTenant($tenant);
            }

            // 2. Resolve active branch
            $requestedBranchId = $request->header('X-Branch-Id') ?? $request->input('active_branch_id') ?? session('active_branch_id');
            $branch = null;

            if ($requestedBranchId && $user->canAccessBranch((int) $requestedBranchId)) {
                $branch = Branch::withoutGlobalScopes()->with('tenant')->where('id', $requestedBranchId)->where('is_active', true)->first();
            }

            if (! $branch && $user->currentBranch) {
                $branch = $user->currentBranch;
            }

            if (! $branch && $user->branches()->exists()) {
                $branch = $user->branches()->where('is_active', true)->first();
            }

            if (! $branch && $user->is_super_admin) {
                $branch = Branch::withoutGlobalScopes()->with('tenant')->where('is_active', true)->first();
            }

            // For super-admin without direct tenant_id, adopt tenant from the chosen active branch (no arbitrary Tenant::first() fallback)
            if (! $tenant && $branch?->tenant) {
                $tenant = $branch->tenant;
                TenantContext::setTenant($tenant);
            }

            TenantContext::setBranch($branch);
            if ($branch) {
                session(['active_branch_id' => $branch->id]);
            }
        }

        return $next($request);
    }
}
