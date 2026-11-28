<?php

namespace App\Modules\User\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AuditLog\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = (bool) $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Update last login
            $user->update(['last_login_at' => now()]);

            // Set default active branch if user has branches
            if ($user->branches()->exists()) {
                $defaultBranch = $user->branches()->wherePivot('is_default', true)->first()
                    ?? $user->branches()->first();
                if ($defaultBranch) {
                    session(['active_branch_id' => $defaultBranch->id]);
                    $user->update(['current_branch_id' => $defaultBranch->id]);
                }
            }

            // Record audit log
            ActivityLog::create([
                'tenant_id' => $user->tenant_id,
                'branch_id' => $user->current_branch_id,
                'user_id' => $user->id,
                'module' => 'User',
                'action' => 'login',
                'description' => sprintf('Pengguna %s [%s] berhasil login', $user->name, $user->email),
                'properties' => ['user_agent' => $request->userAgent()],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            ActivityLog::create([
                'tenant_id' => $user->tenant_id,
                'branch_id' => $user->current_branch_id,
                'user_id' => $user->id,
                'module' => 'User',
                'action' => 'logout',
                'description' => sprintf('Pengguna %s [%s] logout', $user->name, $user->email),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function switchBranch(Request $request): RedirectResponse
    {
        $request->validate([
            'branch_id' => ['required', 'integer'],
        ]);

        $user = Auth::user();
        $branchId = (int) $request->input('branch_id');

        if ($user && $user->canAccessBranch($branchId)) {
            session(['active_branch_id' => $branchId]);
            $user->update(['current_branch_id' => $branchId]);

            return back()->with('success', 'Cabang aktif berhasil diubah.');
        }

        return back()->with('error', 'Anda tidak memiliki hak akses ke cabang tersebut.');
    }

    public function credentialsPdf(): View
    {
        abort_unless((bool) config('app.demo_credentials', false), 404);

        return view('auth.credentials_pdf', [
            'demoPassword' => (string) config('app.demo_password', 'password'),
        ]);
    }
}
