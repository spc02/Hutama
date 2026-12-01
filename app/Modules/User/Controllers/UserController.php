<?php

namespace App\Modules\User\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use App\Modules\AuditLog\Models\ActivityLog;
use App\Modules\Business\Models\Branch;
use App\Modules\User\Models\Role;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $tenantId = TenantContext::getTenantId();
        $isSuperAdmin = auth()->user()->is_super_admin;

        $query = User::with(['roles', 'branches', 'currentBranch']);
        if (! $isSuperAdmin) {
            $query->where('tenant_id', $tenantId);
        }

        $users = $query->latest()->paginate(15);

        return view('modules.user.index', compact('users'));
    }

    public function create(): View
    {
        $actor = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $actor->tenant_id;

        $rolesQuery = Role::where('tenant_id', $tenantId)
            ->whereNotIn('slug', ['super-admin', 'apoteker']);

        $canAssignPrivileged = $actor->is_super_admin || $actor->hasRole(['tenant-owner', 'tenant-admin', 'super-admin']);
        if (! $canAssignPrivileged) {
            $rolesQuery->whereNotIn('slug', ['tenant-owner', 'tenant-admin', 'supervisor']);
        }

        $roles = $rolesQuery->orderBy('id')->get();
        $branches = Branch::where('tenant_id', $tenantId)->where('is_active', true)->get();

        return view('modules.user.create', compact('roles', 'branches'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;

        $user = User::create([
            'tenant_id' => $tenantId,
            'current_branch_id' => $validated['branch_id'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => 'active',
        ]);

        $user->roles()->attach($validated['role_id']);
        $user->branches()->attach($validated['branch_id'], ['is_default' => true]);

        return redirect()->route('users.index')->with('success', "Pengguna {$user->name} berhasil didaftarkan.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun sendiri yang sedang aktif.');
        }

        Gate::authorize('toggleStatus', $user);

        $newStatus = ($user->status === 'active' || $user->status === '') ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);
        $statusText = $newStatus === 'active' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Status akun {$user->name} berhasil {$statusText}.");
    }

    // --- PUSAT HAK AKSES, KUNCI MODAL & VISIBILITAS KOLOM/BLOK ---
    public function accessControl(Request $request): View
    {
        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id ?? 1;

        // Owner/Super Admin sees all non-owner roles; Supervisor cannot edit supervisor itself
        $rolesQuery = Role::whereNotIn('slug', ['super-admin', 'tenant-owner', 'tenant-admin', 'apoteker'])->orderBy('id');
        if ($user->hasRole('supervisor') && ! $user->is_super_admin && ! $user->hasRole(['tenant-owner', 'super-admin'])) {
            $rolesQuery->where('slug', '!=', 'supervisor');
        }
        $roles = $rolesQuery->get();

        $selectedRoleId = (int) $request->input('role', $roles->first()?->id);
        $selectedRole = $roles->firstWhere('id', $selectedRoleId) ?? $roles->first();
        $activeTab = in_array($request->input('tab'), ['menu', 'kolom', 'blok'], true) ? $request->input('tab') : 'menu';

        $profile = $selectedRole ? AccessControlService::getProfileForRole($selectedRole) : null;
        $hasSupervisorRole = Role::where('slug', 'supervisor')->exists();
        $canCreateSupervisor = $user->is_super_admin || $user->hasRole(['tenant-owner', 'super-admin']);

        $permissionCatalog = AccessControlService::permissionCatalog();
        $columnCatalog = AccessControlService::columnCatalog();
        $dashboardBlocks = AccessControlService::dashboardBlockCatalog();
        $selectedTable = $request->input('table', array_key_first($columnCatalog));
        if (! isset($columnCatalog[$selectedTable])) {
            $selectedTable = array_key_first($columnCatalog);
        }

        return view('modules.user.access_control', compact(
            'roles',
            'selectedRole',
            'activeTab',
            'profile',
            'hasSupervisorRole',
            'canCreateSupervisor',
            'permissionCatalog',
            'columnCatalog',
            'dashboardBlocks',
            'selectedTable'
        ));
    }

    public function toggleAccessSetting(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'action' => ['required', 'in:permission,lock_cost,menu_mode,column,block,reset_table_columns,reset_all_columns'],
            'key' => ['nullable', 'string', 'max:100'],
            'table' => ['nullable', 'string', 'max:100'],
            'value' => ['nullable'],
        ]);

        $actor = auth()->user();
        $role = Role::findOrFail($request->input('role_id'));

        if (in_array($role->slug, ['super-admin', 'tenant-owner', 'tenant-admin'], true)) {
            return response()->json(['success' => false, 'message' => 'Role Pemilik/Super Admin tidak dapat dibatasi.'], 403);
        }
        if ($role->slug === 'supervisor' && $actor->hasRole('supervisor') && ! $actor->is_super_admin && ! $actor->hasRole(['tenant-owner', 'super-admin'])) {
            return response()->json(['success' => false, 'message' => 'Supervisor tidak dapat mengubah peran Supervisor sendiri.'], 403);
        }

        $profile = AccessControlService::getProfileForRole($role);
        $action = $request->input('action');
        $key = (string) $request->input('key', '');
        $val = $request->input('value');
        $logDesc = '';

        if ($action === 'permission') {
            $perms = $profile->permissions ?? [];
            $perms[$key] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            $profile->update(['permissions' => $perms]);
            $logDesc = "Ubah izin '{$key}' untuk peran {$role->name} menjadi ".($perms[$key] ? 'AKTIF' : 'NONAKTIF');
        } elseif ($action === 'lock_cost') {
            $locked = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            $profile->update(['lock_cost_margin' => $locked]);
            $logDesc = ($locked ? 'Mengunci' : 'Membuka kunci')." angka modal/HPP/margin untuk peran {$role->name}";
        } elseif ($action === 'menu_mode') {
            $mode = $val === 'full' ? 'full' : 'simple';
            $profile->update(['menu_mode' => $mode]);
            $logDesc = "Mengubah mode menu bawaan peran {$role->name} ke ".strtoupper($mode);
        } elseif ($action === 'column') {
            $table = (string) $request->input('table');
            $hiddenCols = $profile->hidden_columns ?? [];
            $tableHidden = $hiddenCols[$table] ?? [];
            $visible = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            if ($visible) {
                $tableHidden = array_values(array_diff($tableHidden, [$key]));
            } elseif (! in_array($key, $tableHidden, true)) {
                $tableHidden[] = $key;
            }
            $hiddenCols[$table] = $tableHidden;
            $profile->update(['hidden_columns' => $hiddenCols]);
            $logDesc = "Ubah visibilitas kolom '{$table}.{$key}' untuk peran {$role->name}: ".($visible ? 'TAMPIL' : 'SEMBUNYIKAN');
        } elseif ($action === 'block') {
            $blocks = $profile->dashboard_blocks ?? [];
            $blocks[$key] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            $profile->update(['dashboard_blocks' => $blocks]);
            $logDesc = "Ubah blok dashboard '{$key}' untuk peran {$role->name}: ".($blocks[$key] ? 'TAMPIL' : 'SEMBUNYIKAN');
        } elseif ($action === 'reset_table_columns') {
            $table = (string) $request->input('table');
            $hiddenCols = $profile->hidden_columns ?? [];
            unset($hiddenCols[$table]);
            $profile->update(['hidden_columns' => $hiddenCols]);
            $logDesc = "Menampilkan kembali semua kolom tabel '{$table}' untuk peran {$role->name}";
        } elseif ($action === 'reset_all_columns') {
            $profile->update(['hidden_columns' => []]);
            $logDesc = "Reset semua visibilitas kolom halaman ke bawaan untuk peran {$role->name}";
        }

        AccessControlService::clearMemo();

        ActivityLog::create([
            'tenant_id' => $role->tenant_id,
            'branch_id' => TenantContext::getBranchId(),
            'user_id' => $actor->id,
            'module' => 'AccessControl',
            'action' => 'update',
            'description' => $logDesc,
            'subject_type' => Role::class,
            'subject_id' => $role->id,
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $logDesc]);
        }

        return back()->with('success', $logDesc);
    }

    public function createSupervisorRole(): RedirectResponse
    {
        $actor = auth()->user();
        if (! $actor->is_super_admin && ! $actor->hasRole(['tenant-owner', 'super-admin'])) {
            return back()->with('error', 'Hanya Pemilik / Super Admin yang dapat membuat peran Supervisor.');
        }

        $tenantId = TenantContext::getTenantId() ?? $actor->tenant_id ?? 1;
        $role = Role::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => 'supervisor'],
            ['name' => 'Supervisor', 'description' => 'Delegasi Pengatur Hak Akses & Pengawas Operasional', 'is_system' => false]
        );
        AccessControlService::getProfileForRole($role);

        ActivityLog::create([
            'tenant_id' => $tenantId,
            'branch_id' => TenantContext::getBranchId(),
            'user_id' => $actor->id,
            'module' => 'AccessControl',
            'action' => 'create',
            'description' => 'Membuat peran Supervisor untuk delegasi kontrol hak akses',
            'subject_type' => Role::class,
            'subject_id' => $role->id,
        ]);

        return redirect()->route('settings.access_control', ['role' => $role->id])
            ->with('success', 'Peran Supervisor berhasil dibuat.');
    }

    public function switchMenuMode(Request $request): RedirectResponse
    {
        $mode = $request->input('mode') === 'simple' ? 'simple' : 'full';
        session(['user_menu_mode' => $mode]);

        return back();
    }
}
