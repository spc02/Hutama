<?php

namespace App\Core\Middleware;

use App\Core\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantContextMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            $user = auth()->user();

            // 1. Resolve active branch
            $requestedBranchId = $request->header('X-Branch-Id') ?? $request->input('active_branch_id') ?? session('active_branch_id');
            $branch = null;

            if ($requestedBranchId && $user->canAccessBranch((int) $requestedBranchId)) {
                $branch = \App\Modules\Business\Models\Branch::with('tenant')->where('id', $requestedBranchId)->where('is_active', true)->first();
            }

            if (!$branch && $user->currentBranch) {
                $branch = $user->currentBranch;
            }

            if (!$branch && $user->branches()->exists()) {
                $branch = $user->branches()->where('is_active', true)->first();
            }

            if (!$branch && $user->is_super_admin) {
                $branch = \App\Modules\Business\Models\Branch::with('tenant')->where('is_active', true)->first();
            }

            TenantContext::setBranch($branch);
            if ($branch) {
                session(['active_branch_id' => $branch->id]);
            }

            // 2. Resolve active tenant
            $tenant = $user->tenant;
            if (!$tenant && $branch?->tenant) {
                $tenant = $branch->tenant;
            }
            if (!$tenant && $user->is_super_admin) {
                $tenant = \App\Modules\Tenant\Models\Tenant::first();
            }

            TenantContext::setTenant($tenant);
        }

        return $next($request);
    }
}
