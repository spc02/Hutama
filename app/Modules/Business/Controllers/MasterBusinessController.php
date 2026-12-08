<?php

namespace App\Modules\Business\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\SalesTarget;
use App\Modules\Business\Models\Supplier;
use App\Modules\Business\Models\WorkShift;
use App\Modules\Business\Requests\SaveCustomizationRequest;
use App\Modules\Business\Requests\StoreBranchRequest;
use App\Modules\Business\Requests\StoreCustomerRequest;
use App\Modules\Business\Requests\StoreDoctorRequest;
use App\Modules\Business\Requests\StorePharmacistRequest;
use App\Modules\Business\Requests\StoreSupplierRequest;
use App\Modules\Business\Requests\StoreTargetRequest;
use App\Modules\Business\Services\DatabaseBackupService;
use App\Modules\Sales\Models\Sale;
use App\Modules\User\Services\AccessControlService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MasterBusinessController extends Controller
{
    // --- SUPPLIERS ---
    public function suppliers(): View
    {
        $suppliers = Supplier::latest()->paginate(15);

        return view('modules.business.suppliers', compact('suppliers'));
    }

    public function createSupplier(): View
    {
        return view('modules.business.suppliers_create');
    }

    public function storeSupplier(StoreSupplierRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId();
        $code = 'SPL-'.strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['name']), 0, 4)).'-'.rand(100, 999);
        $validated['code'] = $code;
        $validated['is_active'] = true;
        $validated['tenant_id'] = $tenantId;

        Supplier::create($validated);

        return redirect()->route('suppliers.index')->with('success', "Supplier '{$validated['name']}' berhasil ditambahkan.");
    }

    // --- CUSTOMERS ---
    public function customers(): View
    {
        $customers = Customer::latest()->paginate(15);

        return view('modules.business.customers', compact('customers'));
    }

    public function createCustomer(): View
    {
        return view('modules.business.customers_create');
    }

    public function storeCustomer(StoreCustomerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId();
        $validated['code'] = 'CST-'.rand(10000, 99999);
        $validated['member_level'] = $validated['member_level'] ?? 'reguler';
        $validated['loyalty_points'] = 0;
        $validated['is_active'] = true;
        $validated['tenant_id'] = $tenantId;

        Customer::create($validated);

        return redirect()->route('customers.index')->with('success', "Pelanggan '{$validated['name']}' berhasil didaftarkan.");
    }

    public function customerPoints(Request $request): View
    {
        $customers = Customer::when($request->filled('search'), function ($q) use ($request) {
            $s = '%'.$request->string('search').'%';
            $q->where('name', 'like', $s)->orWhere('phone', 'like', $s)->orWhere('code', 'like', $s);
        })
            ->orderByDesc('loyalty_points')
            ->paginate(20)
            ->withQueryString();

        return view('modules.business.customer_points', compact('customers'));
    }

    public function adjustCustomerPoints(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'action_type' => ['required', 'in:add,redeem'],
            'points' => ['required', 'integer', 'min:1'],
            'member_level' => ['nullable', 'string', 'max:30'],
        ]);

        $pts = (int) $validated['points'];
        $current = (int) $customer->loyalty_points;
        $newPoints = $validated['action_type'] === 'add'
            ? $current + $pts
            : max(0, $current - $pts);

        $customer->update([
            'loyalty_points' => $newPoints,
            'member_level' => $validated['member_level'] ?: $customer->member_level,
        ]);

        $label = $validated['action_type'] === 'add' ? "+{$pts} poin ditambahkan" : "{$pts} poin ditukarkan";

        return back()->with('success', "Poin {$customer->name} diperbarui ({$label}, saldo sekarang: {$newPoints} poin).");
    }

    // --- DOCTORS ---
    public function doctors(): View
    {
        $doctors = Doctor::latest()->paginate(15);

        return view('modules.business.doctors', compact('doctors'));
    }

    public function createDoctor(): View
    {
        return view('modules.business.doctors_create');
    }

    public function storeDoctor(StoreDoctorRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['tenant_id'] = TenantContext::getTenantId();
        $validated['is_active'] = true;

        Doctor::create($validated);

        return redirect()->route('doctors.index')->with('success', "Dokter '{$validated['name']}' berhasil ditambahkan.");
    }

    // --- PHARMACISTS ---
    public function pharmacists(): View
    {
        $pharmacists = Pharmacist::with(['user', 'branch'])->latest()->paginate(15);

        return view('modules.business.pharmacists', compact('pharmacists'));
    }

    public function createPharmacist(): View
    {
        $branches = Branch::where('is_active', true)->get();
        $users = User::all();

        return view('modules.business.pharmacists_create', compact('branches', 'users'));
    }

    public function storePharmacist(StorePharmacistRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['tenant_id'] = TenantContext::getTenantId();
        $validated['is_active'] = true;

        Pharmacist::create($validated);

        return redirect()->route('pharmacists.index')->with('success', "Apoteker penanggung jawab '{$validated['name']}' berhasil didaftarkan.");
    }

    // --- BRANCHES ---
    public function branches(): View
    {
        $branches = Branch::withCount('users')->latest()->paginate(15);

        return view('modules.business.branches', compact('branches'));
    }

    public function createBranch(): View
    {
        return view('modules.business.branches_create');
    }

    public function storeBranch(StoreBranchRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['tenant_id'] = TenantContext::getTenantId();
        $validated['is_active'] = true;
        $validated['is_main'] = false;

        $branch = Branch::create($validated);

        // Attach current user to new branch
        auth()->user()->branches()->attach($branch->id);

        return redirect()->route('branches.index')->with('success', "Cabang outlet '{$validated['name']}' berhasil dibuka.");
    }

    // --- TARGET PENJUALAN BULANAN & LOMBA CABANG ---
    public function targets(Request $request): View
    {
        $yearMonth = $request->input('month', now()->format('Y-m'));
        $monthStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth()->toDateTimeString();
        $monthEnd = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth()->toDateTimeString();

        $branches = Branch::where('is_active', true)->orderBy('id')->get();
        $savedTargets = SalesTarget::where('month', $yearMonth)->get()->keyBy('branch_id');

        $salesByBranch = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$monthStart, $monthEnd])
            ->get()
            ->groupBy('branch_id');

        $scoreboard = $branches->map(function ($b) use ($savedTargets, $salesByBranch) {
            $targetRow = $savedTargets->get($b->id);
            $targetAmount = (float) ($targetRow->target_amount ?? 0);
            $branchSales = $salesByBranch->get($b->id, collect());
            $actualOmzet = (float) $branchSales->sum('grand_total');
            $trxCount = $branchSales->count();
            $pct = $targetAmount > 0 ? round(($actualOmzet / $targetAmount) * 100, 1) : 0;

            return [
                'branch' => $b,
                'target' => $targetAmount,
                'actual' => $actualOmzet,
                'trx_count' => $trxCount,
                'achievement_pct' => $pct,
                'notes' => $targetRow->notes ?? '',
            ];
        })->sortByDesc('achievement_pct')->values();

        return view('modules.business.targets', compact('yearMonth', 'branches', 'savedTargets', 'scoreboard'));
    }

    public function storeTarget(StoreTargetRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $yearMonth = $validated['year_month'];
        $notes = $validated['notes'] ?? [];

        foreach ($validated['targets'] as $branchId => $amount) {
            SalesTarget::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'branch_id' => (int) $branchId,
                    'month' => $yearMonth,
                ],
                [
                    'target_amount' => (float) ($amount ?? 0),
                    'notes' => $notes[$branchId] ?? null,
                ]
            );
        }

        return redirect()->route('targets.index', ['month' => $yearMonth])
            ->with('success', "Target penjualan bulan {$yearMonth} berhasil disimpan.");
    }

    // --- KUSTOMISASI LANJUTAN (STRUK & WA, PAJAK & PAYROLL, QRIS, AI) ---
    public function customization(Request $request, DatabaseBackupService $backupService): View
    {
        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $canPayment = AccessControlService::can($user, 'settings.payment');
        $canIntegrations = AccessControlService::can($user, 'settings.integrations');
        $canBackup = $canIntegrations || $user->is_super_admin || $user->hasPermissionToAccessAllBranches();

        $allowedTabs = ['struk', 'pajak'];
        if ($canPayment) {
            $allowedTabs[] = 'qris';
        }
        if ($canIntegrations) {
            $allowedTabs[] = 'ai';
        }
        if ($canBackup) {
            $allowedTabs[] = 'backup';
        }
        $tab = (string) $request->query('tab', 'struk');
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'struk';
        }

        $canAllBranches = $user->is_super_admin || $user->hasPermissionToAccessAllBranches();
        $branches = $canAllBranches
            ? Branch::where('tenant_id', $tenantId)->where('is_active', true)->orderBy('id')->get()
            : $user->branches()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('id')->get();

        $requestedBranchId = $request->query('branch_id') ? (int) $request->query('branch_id') : null;
        $selectedBranchId = ($requestedBranchId && $branches->contains('id', $requestedBranchId))
            ? $requestedBranchId
            : (TenantContext::getBranchId() ?? $user->current_branch_id ?? $branches->first()?->id);

        $settings = [
            'receipt_header' => PharmacySetting::getValue($tenantId, 'receipt_header', $selectedBranchId, 'Melayani Dengan Hati & Profesional'),
            'receipt_footer' => PharmacySetting::getValue($tenantId, 'receipt_footer', $selectedBranchId, 'Terima kasih atas kepercayaan Anda. Semoga Lekas Sembuh & Sehat Selalu.'),
            'wa_promo_template' => PharmacySetting::getValue($tenantId, 'wa_promo_template', $selectedBranchId, 'Halo {nama_pelanggan}, ada Promo Apotek Hutama! Gunakan kode voucher {kode_voucher} ({nama_promo}) untuk potongan {diskon}. Berlaku s/d {berlaku_sampai}.'),
            'wa_report_template' => PharmacySetting::getValue($tenantId, 'wa_report_template', $selectedBranchId, 'Laporan Harian Apotek Hutama - Tanggal {tanggal}: Omzet {omzet}, Transaksi {trx}.'),
            'sales_ppn_rate' => PharmacySetting::getValue($tenantId, 'sales_ppn_rate', $selectedBranchId, '0'),
            'hr_late_deduction_per_day' => PharmacySetting::getValue($tenantId, 'hr_late_deduction_per_day', $selectedBranchId, '0'),
            'pos_require_open_shift' => PharmacySetting::getValue($tenantId, 'pos_require_open_shift', $selectedBranchId, '0'),
        ];

        if ($canPayment) {
            $settings['qris_static_payload'] = PharmacySetting::getValue($tenantId, 'qris_static_payload', $selectedBranchId, '');
        }

        if ($canIntegrations) {
            $groqRaw = PharmacySetting::getDecryptedValue($tenantId, 'groq_api_key', null, (string) config('services.groq.api_key', ''));
            $geminiRaw = PharmacySetting::getDecryptedValue($tenantId, 'gemini_api_key', null, (string) config('services.gemini.api_key', ''));
            $openaiRaw = PharmacySetting::getDecryptedValue($tenantId, 'openai_api_key', null, (string) config('services.openai.api_key', ''));

            $settings['groq_api_key_masked'] = PharmacySetting::maskSecret($groqRaw);
            $settings['groq_text_model'] = PharmacySetting::getValue($tenantId, 'groq_text_model', null, (string) config('services.groq.text_model', 'openai/gpt-oss-120b'));
            $settings['groq_vision_model'] = PharmacySetting::getValue($tenantId, 'groq_vision_model', null, (string) config('services.groq.vision_model', 'qwen/qwen3.8-27b'));
            $settings['gemini_api_key_masked'] = PharmacySetting::maskSecret($geminiRaw);
            $settings['gemini_model'] = PharmacySetting::getValue($tenantId, 'gemini_model', null, (string) config('services.gemini.model', 'gemini-2.5-flash'));
            $settings['openai_api_key_masked'] = PharmacySetting::maskSecret($openaiRaw);
            $settings['openai_model'] = PharmacySetting::getValue($tenantId, 'openai_model', null, (string) config('services.openai.model', 'gpt-4o-mini'));
            $settings['ai_provider_order'] = PharmacySetting::getValue($tenantId, 'ai_provider_order', null, 'groq,gemini,openai');
        }

        $backupConfig = $canBackup ? $backupService->getConfig($tenantId) : [];
        $localBackups = $canBackup ? $backupService->listLocalBackups($tenantId) : [];

        return view('modules.business.customization', compact('settings', 'canPayment', 'canIntegrations', 'canBackup', 'backupConfig', 'localBackups', 'tab', 'branches', 'selectedBranchId'));
    }

    public function saveCustomization(SaveCustomizationRequest $request): RedirectResponse
    {
        $user = auth()->user();
        $canPayment = AccessControlService::can($user, 'settings.payment');
        $canIntegrations = AccessControlService::can($user, 'settings.integrations');
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $canAllBranches = $user->is_super_admin || $user->hasPermissionToAccessAllBranches();
        $allowedBranchIds = $canAllBranches
            ? Branch::where('tenant_id', $tenantId)->pluck('id')->all()
            : $user->branches()->where('tenant_id', $tenantId)->pluck('id')->all();

        $requestedBranchId = ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        if ($requestedBranchId && ! in_array($requestedBranchId, $allowedBranchIds, true)) {
            abort(403, 'Anda tidak memiliki akses ke cabang yang dipilih.');
        }

        $targetBranchId = $requestedBranchId ?? TenantContext::getBranchId() ?? $user->current_branch_id;

        foreach (['receipt_header', 'receipt_footer', 'wa_promo_template', 'wa_report_template'] as $key) {
            if (array_key_exists($key, $validated)) {
                PharmacySetting::setValue($tenantId, $key, trim((string) ($validated[$key] ?? '')), $targetBranchId);
            }
        }

        if (array_key_exists('sales_ppn_rate', $validated) && $validated['sales_ppn_rate'] !== null && $validated['sales_ppn_rate'] !== '') {
            PharmacySetting::setValue($tenantId, 'sales_ppn_rate', (string) max(0, (float) $validated['sales_ppn_rate']), $targetBranchId);
        }

        if (array_key_exists('hr_late_deduction_per_day', $validated) && $validated['hr_late_deduction_per_day'] !== null && $validated['hr_late_deduction_per_day'] !== '') {
            PharmacySetting::setValue($tenantId, 'hr_late_deduction_per_day', (string) max(0, (float) $validated['hr_late_deduction_per_day']), $targetBranchId);
        }

        if (array_key_exists('pos_require_open_shift', $validated) && $validated['pos_require_open_shift'] !== null && $validated['pos_require_open_shift'] !== '') {
            PharmacySetting::setValue($tenantId, 'pos_require_open_shift', $validated['pos_require_open_shift'] === '1' ? '1' : '0', $targetBranchId);
        }

        if ($canPayment && array_key_exists('qris_static_payload', $validated)) {
            PharmacySetting::setValue($tenantId, 'qris_static_payload', trim((string) ($validated['qris_static_payload'] ?? '')), $targetBranchId);
        }

        if ($canIntegrations) {
            foreach (['groq_text_model', 'groq_vision_model', 'gemini_model', 'openai_model', 'ai_provider_order'] as $key) {
                if (array_key_exists($key, $validated)) {
                    PharmacySetting::setValue($tenantId, $key, trim((string) ($validated[$key] ?? '')));
                }
            }

            // Empty input preserves the existing encrypted API key
            foreach (['groq_api_key', 'gemini_api_key', 'openai_api_key'] as $secretKey) {
                $submittedSecret = trim((string) ($validated[$secretKey] ?? ''));
                if ($submittedSecret !== '') {
                    PharmacySetting::setEncryptedValue($tenantId, $secretKey, $submittedSecret);
                }
            }
        }

        $canBackup = $canIntegrations || $user->is_super_admin || $user->hasPermissionToAccessAllBranches();
        if ($canBackup && ($validated['active_tab'] ?? '') === 'backup') {
            $destinations = $validated['backup_destinations'] ?? ['local'];
            if (! is_array($destinations) || $destinations === []) {
                $destinations = ['local'];
            }

            PharmacySetting::setValue($tenantId, 'backup_enabled', ! empty($validated['backup_enabled']) ? '1' : '0');
            PharmacySetting::setValue($tenantId, 'backup_frequency', (string) ($validated['backup_frequency'] ?? 'daily'));
            PharmacySetting::setValue($tenantId, 'backup_day_of_week', (string) ($validated['backup_day_of_week'] ?? 0));
            PharmacySetting::setValue($tenantId, 'backup_time', (string) ($validated['backup_time'] ?? '02:00'));
            PharmacySetting::setValue($tenantId, 'backup_retention', (string) max(1, (int) ($validated['backup_retention'] ?? 7)));
            PharmacySetting::setValue($tenantId, 'backup_destinations', json_encode(array_values($destinations)));
            PharmacySetting::setValue($tenantId, 'backup_email', trim((string) ($validated['backup_email'] ?? '')));
            PharmacySetting::setValue($tenantId, 'backup_gdrive_mode', (string) ($validated['backup_gdrive_mode'] ?? 'webhook'));
            PharmacySetting::setValue($tenantId, 'backup_gdrive_webhook_url', trim((string) ($validated['backup_gdrive_webhook_url'] ?? '')));
            PharmacySetting::setValue($tenantId, 'backup_gdrive_folder_id', trim((string) ($validated['backup_gdrive_folder_id'] ?? '')));
            PharmacySetting::setValue($tenantId, 'backup_custom_path', trim((string) ($validated['backup_custom_path'] ?? '')));

            $serviceAccountJson = trim((string) ($validated['backup_gdrive_service_account_json'] ?? ''));
            if ($serviceAccountJson !== '') {
                PharmacySetting::setEncryptedValue($tenantId, 'backup_gdrive_service_account_json', $serviceAccountJson);
            }
        }

        $redirectParams = [];
        if (! empty($validated['active_tab'])) {
            $redirectParams['tab'] = $validated['active_tab'];
        }
        if ($requestedBranchId) {
            $redirectParams['branch_id'] = $requestedBranchId;
        }

        return redirect()->route('settings.customization', $redirectParams)->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function runBackupNow(DatabaseBackupService $backupService): RedirectResponse
    {
        $user = auth()->user();
        if (! AccessControlService::can($user, 'settings.integrations') && ! $user->is_super_admin && ! $user->hasPermissionToAccessAllBranches()) {
            abort(403, 'Anda tidak memiliki izin untuk menjalankan backup database.');
        }

        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $result = $backupService->createBackup($tenantId, false);

        $flashType = $result['status'] === 'failed' ? 'error' : 'success';

        return redirect()
            ->route('settings.customization', ['tab' => 'backup'])
            ->with($flashType, 'Backup selesai (' . strtoupper($result['status']) . '): ' . $result['message']);
    }

    public function downloadBackup(string $filename, DatabaseBackupService $backupService): BinaryFileResponse|RedirectResponse
    {
        $user = auth()->user();
        if (! AccessControlService::can($user, 'settings.integrations') && ! $user->is_super_admin && ! $user->hasPermissionToAccessAllBranches()) {
            abort(403, 'Anda tidak memiliki izin untuk mengunduh file backup.');
        }

        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $path = $backupService->getLocalBackupPath($tenantId, $filename);
        if (! $path) {
            return redirect()
                ->route('settings.customization', ['tab' => 'backup'])
                ->with('error', 'File backup tidak ditemukan.');
        }

        return response()->download($path, basename($path));
    }

    public function deleteBackup(string $filename, DatabaseBackupService $backupService): RedirectResponse
    {
        $user = auth()->user();
        if (! AccessControlService::can($user, 'settings.integrations') && ! $user->is_super_admin && ! $user->hasPermissionToAccessAllBranches()) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus file backup.');
        }

        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $deleted = $backupService->deleteLocalBackup($tenantId, $filename);

        return redirect()
            ->route('settings.customization', ['tab' => 'backup'])
            ->with($deleted ? 'success' : 'error', $deleted ? 'File backup berhasil dihapus.' : 'File backup tidak ditemukan.');
    }

    // --- MASTER SHIFT KERJA (MAKSIMAL 3 SHIFT) ---
    public function workShifts(): View
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $shifts = WorkShift::ensureDefaults($tenantId);
        $maxShifts = WorkShift::MAX_SHIFTS;

        return view('modules.business.work_shifts', compact('shifts', 'maxShifts'));
    }

    public function storeWorkShift(Request $request): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;

        if (WorkShift::where('tenant_id', $tenantId)->count() >= WorkShift::MAX_SHIFTS) {
            return back()->with('error', 'Maksimal hanya boleh '.WorkShift::MAX_SHIFTS.' shift kerja. Silakan ubah atau hapus shift yang sudah ada.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'end_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'late_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
        ]);

        WorkShift::create([
            'tenant_id' => $tenantId,
            'name' => trim($validated['name']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'late_tolerance_minutes' => (int) ($validated['late_tolerance_minutes'] ?? 15),
            'is_active' => true,
        ]);

        return back()->with('success', "Shift '{$validated['name']}' berhasil ditambahkan.");
    }

    public function updateWorkShift(Request $request, WorkShift $workShift): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        abort_unless((int) $workShift->tenant_id === (int) $tenantId, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'end_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'late_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $workShift->update([
            'name' => trim($validated['name']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'late_tolerance_minutes' => (int) ($validated['late_tolerance_minutes'] ?? 15),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Shift '{$workShift->name}' berhasil diperbarui.");
    }

    public function destroyWorkShift(WorkShift $workShift): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        abort_unless((int) $workShift->tenant_id === (int) $tenantId, 403);

        if (WorkShift::where('tenant_id', $tenantId)->count() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 shift aktif.');
        }

        $name = $workShift->name;
        $workShift->delete();

        return back()->with('success', "Shift '{$name}' berhasil dihapus.");
    }
}
