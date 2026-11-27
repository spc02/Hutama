<?php

namespace App\Providers;

use App\Modules\Business\Models\Branch;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (auth()->check()) {
                $user = auth()->user();
                $tenantId = $user->tenant_id ?? 1;

                $availableBranches = ($user->is_super_admin || $user->hasPermissionToAccessAllBranches())
                    ? Branch::where('tenant_id', $tenantId)->where('is_active', true)->get()
                    : $user->branches()->where('is_active', true)->get();

                if ($availableBranches->isEmpty() && $user->is_super_admin) {
                    $availableBranches = Branch::where('is_active', true)->get();
                }

                $view->with('availableBranches', $availableBranches);
                $view->with('aclUser', $user);
                $view->with('aclCostLocked', AccessControlService::isCostLocked($user));
                $view->with('aclMenuMode', AccessControlService::getMenuMode($user));
            }
        });
    }
}
