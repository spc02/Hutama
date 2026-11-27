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
use App\Modules\Sales\Models\Sale;
use App\Modules\User\Services\AccessControlService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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

    public function storeSupplier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'npwp' => ['nullable', 'string', 'max:50'],
            'payment_term_days' => ['nullable', 'integer', 'min:0'],
        ]);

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

    public function storeCustomer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string'],
            'member_level' => ['nullable', 'string', 'in:reguler,silver,gold,vip'],
        ]);

        $tenantId = TenantContext::getTenantId();
        $validated['code'] = 'CST-'.rand(10000, 99999);
        $validated['member_level'] = $validated['member_level'] ?? 'reguler';
        $validated['loyalty_points'] = 0;
        $validated['is_active'] = true;
        $validated['tenant_id'] = $tenantId;

        Customer::create($validated);

        return redirect()->route('customers.index')->with('success', "Pelanggan '{$validated['name']}' berhasil didaftarkan.");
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

    public function storeDoctor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sip_number' => ['nullable', 'string', 'max:100'],
            'specialization' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string'],
        ]);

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

    public function storePharmacist(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'stra_number' => ['required', 'string', 'max:100'],
            'sipa_number' => ['required', 'string', 'max:100'],
            'branch_id' => ['required', 'exists:branches,id'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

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

    public function storeBranch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'sia_number' => ['nullable', 'string', 'max:100'],
        ]);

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
            $targetAmount = (float) ($targetRow?->target_amount ?? 0);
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
                'notes' => $targetRow?->notes ?? '',
            ];
        })->sortByDesc('achievement_pct')->values();

        return view('modules.business.targets', compact('yearMonth', 'branches', 'savedTargets', 'scoreboard'));
    }

    public function storeTarget(Request $request): RedirectResponse
    {
        $request->validate([
            'year_month' => ['required', 'date_format:Y-m'],
            'targets' => ['required', 'array'],
            'targets.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $yearMonth = $request->input('year_month');
        $notes = $request->input('notes', []);

        foreach ($request->input('targets', []) as $branchId => $amount) {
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

    // --- KUSTOMISASI LANJUTAN (STRUK, QRIS STATIS, TEMPLATE WA) ---
    public function customization(): View
    {
        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $canPayment = AccessControlService::can($user, 'settings.payment');
        $canIntegrations = AccessControlService::can($user, 'settings.integrations');

        $settings = [
            'receipt_header' => PharmacySetting::getValue($tenantId, 'receipt_header', null, 'Melayani Dengan Hati & Profesional'),
            'receipt_footer' => PharmacySetting::getValue($tenantId, 'receipt_footer', null, 'Terima kasih atas kepercayaan Anda. Semoga Lekas Sembuh & Sehat Selalu.'),
            'wa_promo_template' => PharmacySetting::getValue($tenantId, 'wa_promo_template', null, 'Halo {nama_pelanggan}, ada Promo Apotek Hutama! Gunakan kode voucher {kode_voucher} ({nama_promo}) untuk potongan {diskon}. Berlaku s/d {berlaku_sampai}.'),
            'wa_report_template' => PharmacySetting::getValue($tenantId, 'wa_report_template', null, 'Laporan Harian Apotek Hutama - Tanggal {tanggal}: Omzet {omzet}, Transaksi {trx}.'),
        ];

        if ($canPayment) {
            $settings['qris_static_payload'] = PharmacySetting::getValue($tenantId, 'qris_static_payload', null, '');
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

        return view('modules.business.customization', compact('settings', 'canPayment', 'canIntegrations'));
    }

    public function saveCustomization(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $canPayment = AccessControlService::can($user, 'settings.payment');
        $canIntegrations = AccessControlService::can($user, 'settings.integrations');

        abort_if(
            ! $canPayment && $request->has('qris_static_payload'),
            403,
            'Anda tidak memiliki izin untuk mengubah pengaturan pembayaran QRIS.'
        );

        abort_if(
            ! $canIntegrations && $request->hasAny([
                'groq_api_key',
                'groq_text_model',
                'groq_vision_model',
                'gemini_api_key',
                'gemini_model',
                'openai_api_key',
                'openai_model',
                'ai_provider_order',
            ]),
            403,
            'Anda tidak memiliki izin untuk mengubah pengaturan API Key AI.'
        );

        $validated = $request->validate([
            'receipt_header' => ['nullable', 'string', 'max:255'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'qris_static_payload' => ['nullable', 'string', 'max:1000'],
            'wa_promo_template' => ['nullable', 'string', 'max:1000'],
            'wa_report_template' => ['nullable', 'string', 'max:1000'],
            'groq_api_key' => ['nullable', 'string', 'max:2000'],
            'groq_text_model' => ['nullable', 'string', 'max:150'],
            'groq_vision_model' => ['nullable', 'string', 'max:150'],
            'gemini_api_key' => ['nullable', 'string', 'max:2000'],
            'gemini_model' => ['nullable', 'string', 'max:150'],
            'openai_api_key' => ['nullable', 'string', 'max:2000'],
            'openai_model' => ['nullable', 'string', 'max:150'],
            'ai_provider_order' => ['nullable', 'string', 'max:100'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;

        foreach (['receipt_header', 'receipt_footer', 'wa_promo_template', 'wa_report_template'] as $key) {
            PharmacySetting::setValue($tenantId, $key, trim((string) ($validated[$key] ?? '')));
        }

        if ($canPayment && array_key_exists('qris_static_payload', $validated)) {
            PharmacySetting::setValue($tenantId, 'qris_static_payload', trim((string) ($validated['qris_static_payload'] ?? '')));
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

        return redirect()->route('settings.customization')->with('success', 'Pengaturan kustomisasi berhasil disimpan.');
    }
}
