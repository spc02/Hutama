<?php

namespace App\Providers;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\User\Services\AccessControlService;
use App\Policies\CashierShiftPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, fn () => new TenantContext);
        $this->app->scoped(AccessControlService::class, fn () => new AccessControlService);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8));

        RateLimiter::for('login', function (Request $request) {
            $email = Str::transliterate(Str::lower((string) $request->input('email', '')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(CashierShift::class, CashierShiftPolicy::class);

        View::composer('layouts.app', function ($view) {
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
