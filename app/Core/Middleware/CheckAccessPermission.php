<?php

namespace App\Core\Middleware;

use App\Modules\User\Services\AccessControlService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAccessPermission
{
    public function handle(Request $request, Closure $next, string $permissionKey): Response
    {
        $user = auth()->user();

        if (!AccessControlService::can($user, $permissionKey)) {
            $reason = AccessControlService::isCostLocked($user) && in_array($permissionKey, ['accounting.view', 'reports.financial', 'reports.inventory', 'reports.kpi'], true)
                ? 'Akses ditolak: Kunci Angka Modal & Keuangan aktif untuk peran Anda.'
                : 'Akses ditolak: Peran Anda tidak diberi izin untuk membuka menu ini.';

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $reason], 403);
            }

            return redirect()->route('dashboard')->with('error', $reason);
        }

        return $next($request);
    }
}
