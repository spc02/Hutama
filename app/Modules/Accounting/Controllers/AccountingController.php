<?php

namespace App\Modules\Accounting\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\FixedAsset;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Accounting\Requests\StoreCoaRequest;
use App\Modules\Accounting\Requests\StoreExpenseRequest;
use App\Modules\Accounting\Requests\StoreFixedAssetRequest;
use App\Modules\Accounting\Requests\StoreJournalRequest;
use App\Modules\Accounting\Services\AccountingService;
use Carbon\Carbon;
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

    public function storeCoa(StoreCoaRequest $request): RedirectResponse
    {
        $validated = $request->validated();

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

    public function storeJournal(StoreJournalRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->accountingService->postJournal(
                description: $validated['description'],
                lines: $validated['lines'],
                referenceType: 'manual_voucher',
                entryDate: $validated['entry_date']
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
        $expenseAccounts = ChartOfAccount::where('category', 'expense')
            ->where('code', '!=', '5-1001')
            ->where('code', 'not like', '5-%')
            ->orderBy('code')
            ->get();
        $expenseAccountIds = $expenseAccounts->pluck('id')->all();

        $month = trim((string) $request->input('month', ''));
        if ($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $parsedMonth = Carbon::createFromFormat('Y-m', $month);
            $startDate = $parsedMonth->copy()->startOfMonth()->toDateString();
            $endDate = $parsedMonth->copy()->endOfMonth()->toDateString();
        } else {
            $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
            $endDate = $request->input('end_date', now()->toDateString());
        }
        $search = trim((string) $request->input('q', ''));

        $baseQuery = JournalEntryLine::with(['entry', 'account'])
            ->whereIn('chart_of_account_id', $expenseAccountIds)
            ->where('debit', '>', 0)
            ->whereHas('entry', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('entry_date', [$startDate, $endDate]);
            });

        if ($search !== '') {
            $like = '%'.$search.'%';
            $baseQuery->where(function ($q) use ($like) {
                $q->where('memo', 'like', $like)
                    ->orWhereHas('entry', fn ($eq) => $eq->where('description', 'like', $like))
                    ->orWhereHas('account', fn ($aq) => $aq->where('name', 'like', $like));
            });
        }

        $totalFilteredExpense = (float) (clone $baseQuery)->sum('debit');
        $totalShopeeExpense = (float) JournalEntryLine::whereIn('chart_of_account_id', $expenseAccountIds)
            ->where('debit', '>', 0)
            ->whereHas('entry', fn ($q) => $q->whereBetween('entry_date', [$startDate, $endDate]))
            ->where(function ($q) {
                $q->where('memo', 'like', '%shopee%')
                    ->orWhereHas('entry', fn ($eq) => $eq->where('description', 'like', '%shopee%'));
            })
            ->sum('debit');

        $expenseLines = $baseQuery->latest()->paginate(20)->withQueryString();

        $totalMonthlyExpense = (float) JournalEntryLine::whereIn('chart_of_account_id', $expenseAccountIds)
            ->whereHas('entry', fn ($q) => $q->whereBetween('entry_date', [now()->startOfMonth()->toDateString(), now()->toDateString()]))
            ->sum('debit');

        return view('modules.accounting.expenses', compact(
            'expenseLines',
            'expenseAccounts',
            'totalMonthlyExpense',
            'totalFilteredExpense',
            'totalShopeeExpense',
            'startDate',
            'endDate',
            'month',
            'search'
        ));
    }

    public function createExpense(): View
    {
        $expenseAccounts = ChartOfAccount::where('category', 'expense')
            ->where('code', '!=', '5-1001')
            ->where('code', 'not like', '5-%')
            ->orderBy('code')
            ->get();

        return view('modules.accounting.expenses_create', compact('expenseAccounts'));
    }

    public function storeExpense(StoreExpenseRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $amount = (float) $validated['amount'];
            $channel = trim((string) ($validated['channel'] ?? ''));
            $rawDescription = trim((string) $validated['description']);
            $finalDescription = ($channel !== '' && ! str_contains(strtolower($rawDescription), strtolower($channel)))
                ? "[{$channel}] {$rawDescription}"
                : $rawDescription;

            $this->accountingService->postJournal(
                description: 'Biaya Operasional: '.$finalDescription,
                lines: [
                    ['account_code' => $validated['expense_account_code'], 'debit' => $amount, 'credit' => 0, 'memo' => $finalDescription],
                    ['account_code' => $validated['payment_source'], 'debit' => 0, 'credit' => $amount, 'memo' => 'Pengeluaran Kas Biaya'],
                ],
                referenceType: 'Expense',
                entryDate: $validated['entry_date']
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

    public function storeFixedAsset(StoreFixedAssetRequest $request): RedirectResponse
    {
        $validated = $request->validated();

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

    public function incomeStatement(Request $request): View
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $rows = DB::table('chart_of_accounts as coa')
            ->leftJoin('journal_entry_lines as jel', 'coa.id', '=', 'jel.chart_of_account_id')
            ->leftJoin('journal_entries as je', function ($join) use ($startDate, $endDate) {
                $join->on('jel.journal_entry_id', '=', 'je.id')
                    ->where('je.status', '=', 'posted')
                    ->whereBetween('je.entry_date', [$startDate, $endDate]);
            })
            ->where('coa.tenant_id', $tenantId)
            ->whereIn('coa.category', ['revenue', 'cogs', 'expense'])
            ->select(
                'coa.code',
                'coa.name',
                'coa.category',
                DB::raw('COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jel.debit ELSE 0 END), 0) as total_debit'),
                DB::raw('COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jel.credit ELSE 0 END), 0) as total_credit')
            )
            ->groupBy('coa.id', 'coa.code', 'coa.name', 'coa.category')
            ->orderBy('coa.code')
            ->get();

        $revenues = $rows->where('category', 'revenue')->map(fn ($r) => [
            'code' => $r->code,
            'name' => $r->name,
            'amount' => (float) $r->total_credit - (float) $r->total_debit,
        ])->filter(fn ($r) => abs($r['amount']) > 0)->values();

        $cogsItems = $rows->filter(fn ($r) => $r->category === 'cogs' || str_starts_with($r->code, '5-'))->map(fn ($r) => [
            'code' => $r->code,
            'name' => $r->name,
            'amount' => (float) $r->total_debit - (float) $r->total_credit,
        ])->filter(fn ($r) => abs($r['amount']) > 0)->values();

        $expenses = $rows->filter(fn ($r) => $r->category === 'expense' && ! str_starts_with($r->code, '5-'))->map(fn ($r) => [
            'code' => $r->code,
            'name' => $r->name,
            'amount' => (float) $r->total_debit - (float) $r->total_credit,
        ])->filter(fn ($r) => abs($r['amount']) > 0)->values();

        $totalRevenue = (float) $revenues->sum('amount');
        $totalCogs = (float) $cogsItems->sum('amount');
        $grossProfit = $totalRevenue - $totalCogs;
        $totalExpenses = (float) $expenses->sum('amount');
        $netProfit = $grossProfit - $totalExpenses;

        return view('modules.accounting.income_statement', compact(
            'startDate',
            'endDate',
            'revenues',
            'cogsItems',
            'expenses',
            'totalRevenue',
            'totalCogs',
            'grossProfit',
            'totalExpenses',
            'netProfit'
        ));
    }

    public function balanceSheet(Request $request): View
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $asOfDate = $request->input('as_of_date', now()->toDateString());

        $rows = DB::table('chart_of_accounts as coa')
            ->leftJoin('journal_entry_lines as jel', 'coa.id', '=', 'jel.chart_of_account_id')
            ->leftJoin('journal_entries as je', function ($join) use ($asOfDate) {
                $join->on('jel.journal_entry_id', '=', 'je.id')
                    ->where('je.status', '=', 'posted')
                    ->where('je.entry_date', '<=', $asOfDate);
            })
            ->where('coa.tenant_id', $tenantId)
            ->select(
                'coa.code',
                'coa.name',
                'coa.category',
                DB::raw('COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jel.debit ELSE 0 END), 0) as total_debit'),
                DB::raw('COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jel.credit ELSE 0 END), 0) as total_credit')
            )
            ->groupBy('coa.id', 'coa.code', 'coa.name', 'coa.category')
            ->orderBy('coa.code')
            ->get();

        $assets = $rows->where('category', 'asset')->map(fn ($r) => [
            'code' => $r->code,
            'name' => $r->name,
            'amount' => (float) $r->total_debit - (float) $r->total_credit,
        ])->filter(fn ($r) => abs($r['amount']) > 0)->values();

        $liabilities = $rows->where('category', 'liability')->map(fn ($r) => [
            'code' => $r->code,
            'name' => $r->name,
            'amount' => (float) $r->total_credit - (float) $r->total_debit,
        ])->filter(fn ($r) => abs($r['amount']) > 0)->values();

        $equities = $rows->where('category', 'equity')->map(fn ($r) => [
            'code' => $r->code,
            'name' => $r->name,
            'amount' => (float) $r->total_credit - (float) $r->total_debit,
        ])->filter(fn ($r) => abs($r['amount']) > 0)->values();

        $totalRevenue = $rows->where('category', 'revenue')->sum(fn ($r) => (float) $r->total_credit - (float) $r->total_debit);
        $totalExpenseAndCogs = $rows->whereIn('category', ['cogs', 'expense'])->sum(fn ($r) => (float) $r->total_debit - (float) $r->total_credit);
        $currentEarnings = $totalRevenue - $totalExpenseAndCogs;

        $totalAssets = (float) $assets->sum('amount');
        $totalLiabilities = (float) $liabilities->sum('amount');
        $totalEquity = (float) $equities->sum('amount') + $currentEarnings;
        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquity;

        return view('modules.accounting.balance_sheet', compact(
            'asOfDate',
            'assets',
            'liabilities',
            'equities',
            'currentEarnings',
            'totalAssets',
            'totalLiabilities',
            'totalEquity',
            'totalLiabilitiesAndEquity'
        ));
    }
}
