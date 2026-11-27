<?php

namespace App\Modules\Accounting\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\FixedAsset;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Accounting\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class AccountingController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    public function coa(): View
    {
        $accounts = ChartOfAccount::orderBy('code')->paginate(20);

        return view('modules.accounting.coa', compact('accounts'));
    }

    public function createCoa(): View
    {
        return view('modules.accounting.coa_create');
    }

    public function storeCoa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:asset,liability,equity,revenue,expense'],
            'normal_balance' => ['required', 'in:debit,credit'],
        ]);

        $validated['tenant_id'] = TenantContext::getTenantId();
        $validated['is_active'] = true;

        ChartOfAccount::create($validated);

        return redirect()->route('accounting.coa')->with('success', "Akun COA [{$validated['code']}] {$validated['name']} berhasil ditambahkan.");
    }

    public function journals(Request $request): View
    {
        $branchId = TenantContext::getBranchId();
        $query = JournalEntry::with(['lines.account', 'user'])
            ->where('branch_id', $branchId);

        if ($search = $request->input('search')) {
            $query->where('entry_number', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        }

        $journals = $query->latest('entry_date')->paginate(15);

        return view('modules.accounting.journals', compact('journals'));
    }

    public function createJournal(): View
    {
        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();

        return view('modules.accounting.journals_create', compact('accounts'));
    }

    public function storeJournal(Request $request): RedirectResponse
    {
        $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'entry_date' => ['required', 'date'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_code' => ['required', 'string'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->accountingService->postJournal(
                description: $request->input('description'),
                lines: $request->input('lines'),
                referenceType: 'manual_voucher',
                entryDate: $request->input('entry_date')
            );

            return redirect()->route('accounting.journals')->with('success', 'Voucher jurnal umum berhasil diposting dan terverifikasi balance (Debit = Kredit).');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.')->withInput();
        }
    }

    public function ledger(Request $request): View
    {
        $accounts = ChartOfAccount::orderBy('code')->get();
        $selectedAccountId = $request->input('account_id', $accounts->first()?->id);

        $selectedAccount = ChartOfAccount::find($selectedAccountId);
        $lines = JournalEntryLine::with(['entry'])
            ->where('chart_of_account_id', $selectedAccountId)
            ->latest()
            ->paginate(25);

        return view('modules.accounting.ledger', compact('accounts', 'selectedAccount', 'lines'));
    }

    // --- NERACA SALDO (TRIAL BALANCE) ---
    public function trialBalance(Request $request): View
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $accounts = ChartOfAccount::orderBy('code')->get();
        $lines = JournalEntryLine::with('entry')
            ->whereHas('entry', fn ($q) => $q->whereBetween('entry_date', [$startDate, $endDate]))
            ->get()
            ->groupBy('chart_of_account_id');

        $rows = [];
        $totalDebitCol = 0.0;
        $totalCreditCol = 0.0;

        foreach ($accounts as $acc) {
            $accLines = $lines->get($acc->id, collect());
            $sumDebit = (float) $accLines->sum('debit');
            $sumCredit = (float) $accLines->sum('credit');
            $net = $sumDebit - $sumCredit;

            $balDebit = $net > 0 ? $net : 0.0;
            $balCredit = $net < 0 ? abs($net) : 0.0;

            if ($sumDebit > 0 || $sumCredit > 0) {
                $totalDebitCol += $balDebit;
                $totalCreditCol += $balCredit;
                $rows[] = [
                    'account' => $acc,
                    'mut_debit' => $sumDebit,
                    'mut_credit' => $sumCredit,
                    'bal_debit' => $balDebit,
                    'bal_credit' => $balCredit,
                ];
            }
        }

        return view('modules.accounting.trial_balance', compact('rows', 'startDate', 'endDate', 'totalDebitCol', 'totalCreditCol'));
    }

    // --- LAPORAN ARUS KAS (CASH FLOW) ---
    public function cashFlow(Request $request): View
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $cashAccounts = ChartOfAccount::whereIn('code', ['1-1001', '1-1002'])->pluck('id')->all();

        $priorLines = JournalEntryLine::whereIn('chart_of_account_id', $cashAccounts)
            ->whereHas('entry', fn ($q) => $q->where('entry_date', '<', $startDate))
            ->get();
        $openingCash = (float) ($priorLines->sum('debit') - $priorLines->sum('credit'));

        $periodLines = JournalEntryLine::with(['entry', 'account'])
            ->whereIn('chart_of_account_id', $cashAccounts)
            ->whereHas('entry', fn ($q) => $q->whereBetween('entry_date', [$startDate, $endDate]))
            ->orderByDesc('id')
            ->get();

        $totalInflow = (float) $periodLines->sum('debit');
        $totalOutflow = (float) $periodLines->sum('credit');
        $netCashFlow = $totalInflow - $totalOutflow;
        $endingCash = $openingCash + $netCashFlow;

        return view('modules.accounting.cash_flow', compact(
            'startDate',
            'endDate',
            'openingCash',
            'totalInflow',
            'totalOutflow',
            'netCashFlow',
            'endingCash',
            'periodLines'
        ));
    }

    // --- CATATAN BIAYA OPERASIONAL (EXPENSES) ---
    public function expenses(Request $request): View
    {
        $expenseAccounts = ChartOfAccount::where('category', 'expense')->orderBy('code')->get();
        $expenseAccountIds = $expenseAccounts->pluck('id')->all();

        $expenseLines = JournalEntryLine::with(['entry', 'account'])
            ->whereIn('chart_of_account_id', $expenseAccountIds)
            ->where('debit', '>', 0)
            ->latest()
            ->paginate(20);

        $totalMonthlyExpense = (float) JournalEntryLine::whereIn('chart_of_account_id', $expenseAccountIds)
            ->whereHas('entry', fn ($q) => $q->whereBetween('entry_date', [now()->startOfMonth()->toDateString(), now()->toDateString()]))
            ->sum('debit');

        return view('modules.accounting.expenses', compact('expenseLines', 'expenseAccounts', 'totalMonthlyExpense'));
    }

    public function createExpense(): View
    {
        $expenseAccounts = ChartOfAccount::where('category', 'expense')->orderBy('code')->get();

        return view('modules.accounting.expenses_create', compact('expenseAccounts'));
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $request->validate([
            'entry_date' => ['required', 'date'],
            'expense_account_code' => ['required', 'string'],
            'payment_source' => ['required', 'in:1-1001,1-1002'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        try {
            $amount = (float) $request->input('amount');
            $this->accountingService->postJournal(
                description: 'Biaya Operasional: '.$request->input('description'),
                lines: [
                    ['account_code' => $request->input('expense_account_code'), 'debit' => $amount, 'credit' => 0, 'memo' => $request->input('description')],
                    ['account_code' => $request->input('payment_source'), 'debit' => 0, 'credit' => $amount, 'memo' => 'Pengeluaran Kas Biaya'],
                ],
                referenceType: 'Expense',
                entryDate: $request->input('entry_date')
            );

            return redirect()->route('accounting.expenses')->with('success', 'Biaya operasional berhasil dicatat dan dijurnal.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.')->withInput();
        }
    }

    // --- AKTIVA TETAP & PENYUSUTAN (FIXED ASSETS) ---
    public function fixedAssets(): View
    {
        $assets = FixedAsset::with('branch')->latest()->paginate(20);
        $totalAssetBookValue = FixedAsset::where('status', 'active')->get()->sum(fn ($a) => max(0, (float) $a->acquisition_cost - (float) $a->accumulated_depreciation));

        return view('modules.accounting.fixed_assets', compact('assets', 'totalAssetBookValue'));
    }

    public function createFixedAsset(): View
    {
        return view('modules.accounting.fixed_assets_create');
    }

    public function storeFixedAsset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'acquisition_date' => ['required', 'date'],
            'acquisition_cost' => ['required', 'numeric', 'min:1'],
            'useful_life_months' => ['required', 'integer', 'min:1', 'max:600'],
            'post_journal' => ['nullable', 'boolean'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $branchId = TenantContext::getBranchId();

        DB::transaction(function () use ($validated, $request, $tenantId, $branchId) {
            $asset = FixedAsset::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'asset_code' => strtoupper(trim($validated['code'])),
                'name' => $validated['name'],
                'category' => $validated['category'],
                'purchase_date' => $validated['acquisition_date'],
                'acquisition_cost' => (float) $validated['acquisition_cost'],
                'useful_life_months' => (int) $validated['useful_life_months'],
                'accumulated_depreciation' => 0,
                'status' => 'active',
            ]);

            if ($request->boolean('post_journal')) {
                ChartOfAccount::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => '1-2001'],
                    ['name' => 'Aktiva Tetap & Peralatan Apotek', 'category' => 'asset', 'normal_balance' => 'debit', 'is_active' => true]
                );
                $this->accountingService->postJournal(
                    description: "Perolehan Aktiva Tetap [{$asset->asset_code}] {$asset->name}",
                    lines: [
                        ['account_code' => '1-2001', 'debit' => (float) $asset->acquisition_cost, 'credit' => 0, 'memo' => $asset->name],
                        ['account_code' => '1-1002', 'debit' => 0, 'credit' => (float) $asset->acquisition_cost, 'memo' => 'Pembayaran Aktiva Tetap'],
                    ],
                    referenceType: 'FixedAsset',
                    referenceId: $asset->id,
                    entryDate: $validated['acquisition_date'],
                    tenantId: $tenantId,
                    branchId: $branchId
                );
            }
        });

        return redirect()->route('accounting.fixed_assets')->with('success', 'Aktiva tetap berhasil didaftarkan.');
    }

    public function depreciateFixedAsset(FixedAsset $fixedAsset): RedirectResponse
    {
        $currentMonth = now()->format('Y-m');
        $charge = 0.0;

        try {
            DB::transaction(function () use ($fixedAsset, $currentMonth, &$charge) {
                $lockedAsset = FixedAsset::where('tenant_id', $fixedAsset->tenant_id)
                    ->lockForUpdate()
                    ->findOrFail($fixedAsset->id);

                if ($lockedAsset->last_depreciated_month === $currentMonth) {
                    throw new BusinessRuleException("Aktiva tetap {$lockedAsset->name} sudah disusutkan untuk periode bulan {$currentMonth}.");
                }

                $depreciable = max(0, (float) $lockedAsset->acquisition_cost);
                $remaining = max(0, $depreciable - (float) $lockedAsset->accumulated_depreciation);
                if ($remaining <= 0) {
                    throw new BusinessRuleException('Nilai aktiva tetap ini sudah disusutkan penuh.');
                }

                $monthlyDep = $lockedAsset->useful_life_months > 0 ? round($depreciable / $lockedAsset->useful_life_months, 2) : $remaining;
                $charge = min($remaining, $monthlyDep);
                $tenantId = $lockedAsset->tenant_id;

                ChartOfAccount::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => '6-1003'],
                    ['name' => 'Beban Penyusutan Aktiva Tetap', 'category' => 'expense', 'normal_balance' => 'debit', 'is_active' => true]
                );
                ChartOfAccount::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => '1-2002'],
                    ['name' => 'Akumulasi Penyusutan Aktiva Tetap', 'category' => 'asset', 'normal_balance' => 'credit', 'is_active' => true]
                );

                $lockedAsset->update([
                    'accumulated_depreciation' => (float) $lockedAsset->accumulated_depreciation + $charge,
                    'last_depreciated_month' => $currentMonth,
                ]);

                $this->accountingService->postJournal(
                    description: "Penyusutan Bulanan [{$lockedAsset->asset_code}] {$lockedAsset->name}",
                    lines: [
                        ['account_code' => '6-1003', 'debit' => $charge, 'credit' => 0, 'memo' => "Penyusutan {$lockedAsset->name}"],
                        ['account_code' => '1-2002', 'debit' => 0, 'credit' => $charge, 'memo' => "Akumulasi Penyusutan {$lockedAsset->name}"],
                    ],
                    referenceType: 'FixedAssetDep',
                    referenceId: $lockedAsset->id,
                    entryDate: now()->toDateString(),
                    tenantId: $tenantId,
                    branchId: $lockedAsset->branch_id
                );
            });
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.');
        }

        return back()->with('success', 'Penyusutan Rp '.number_format($charge, 0, ',', '.')." untuk {$fixedAsset->name} berhasil dijurnal.");
    }
}
