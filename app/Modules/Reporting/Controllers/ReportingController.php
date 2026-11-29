<?php

namespace App\Modules\Reporting\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Business\Models\Branch;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Product\Models\Product;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Sales\Models\SaleReturn;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportingController extends Controller
{
    /** @return array<string, mixed> */
    private function buildDailyReportData(Request $request): array
    {
        $branch = TenantContext::getBranch();
        $branchId = $branch->id ?? TenantContext::getBranchId();

        $month = trim((string) $request->input('month', ''));
        if ($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $parsedMonth = Carbon::createFromFormat('Y-m', $month);
            $startDate = $parsedMonth->copy()->startOfMonth()->toDateString();
            $endDate = $parsedMonth->copy()->endOfMonth()->toDateString();
        } else {
            $startDate = $request->input('start_date', now()->toDateString());
            $endDate = $request->input('end_date', now()->toDateString());
        }

        $channel = trim((string) $request->input('channel', 'all'));
        $keyword = trim((string) $request->input('q', ''));
        $effectiveFilter = $keyword !== '' ? $keyword : (in_array($channel, ['shopee', 'tokopedia', 'online'], true) ? $channel : '');

        // 1. Penjualan (Sales)
        $salesList = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
            ->with(['customer', 'cashier'])
            ->latest('sale_date')
            ->get();

        $totalSales = (float) $salesList->sum('grand_total');
        $totalTransactions = $salesList->count();
        $cashSales = (float) $salesList->where('payment_method', 'cash')->sum('grand_total');
        $qrisSales = (float) $salesList->where('payment_method', 'qris')->sum('grand_total');
        $otherSales = max(0.0, $totalSales - $cashSales - $qrisSales);

        // 2. Pengeluaran Operasional (Hanya akun beban operasional 6-xxxx, tidak termasuk HPP 5-1001)
        $expenseAccountIds = ChartOfAccount::where('category', 'expense')
            ->where('code', '!=', '5-1001')
            ->where('code', 'not like', '5-%')
            ->pluck('id')
            ->all();
        $expenseQuery = JournalEntryLine::with(['entry', 'account'])
            ->whereIn('chart_of_account_id', $expenseAccountIds)
            ->where('debit', '>', 0)
            ->whereHas('entry', function ($q) use ($branchId, $startDate, $endDate) {
                $q->where('branch_id', $branchId)
                    ->whereBetween('entry_date', [$startDate, $endDate]);
            });

        if ($effectiveFilter !== '') {
            $like = '%'.$effectiveFilter.'%';
            $expenseQuery->where(function ($q) use ($like) {
                $q->where('memo', 'like', $like)
                    ->orWhereHas('entry', fn ($eq) => $eq->where('description', 'like', $like))
                    ->orWhereHas('account', fn ($aq) => $aq->where('name', 'like', $like));
            });
        }

        $expenseLines = $expenseQuery->latest('id')->get();
        $totalExpenses = (float) $expenseLines->sum('debit');

        // 3. Pembelian Produk (Purchase Invoices: PBF vs Marketplace/Shopee)
        $isMarketplaceSupplier = static function (?string $supplierName): bool {
            $lower = strtolower((string) $supplierName);

            return str_contains($lower, 'shopee')
                || str_contains($lower, 'tokopedia')
                || str_contains($lower, 'lazada')
                || str_contains($lower, 'bukalapak')
                || str_contains($lower, 'blibli')
                || str_contains($lower, 'marketplace')
                || str_contains($lower, 'online');
        };

        $purchaseQuery = PurchaseInvoice::with(['supplier'])
            ->where('branch_id', $branchId)
            ->whereBetween('invoice_date', [$startDate, $endDate]);

        if ($effectiveFilter !== '') {
            $like = '%'.$effectiveFilter.'%';
            $purchaseQuery->where(function ($q) use ($like) {
                $q->where('invoice_number', 'like', $like)
                    ->orWhere('supplier_invoice_number', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', $like));
            });
        }

        $purchaseList = $purchaseQuery->latest('invoice_date')->get();
        $totalPurchases = (float) $purchaseList->sum('grand_total');
        $totalMarketplacePurchases = (float) $purchaseList->filter(fn ($inv) => $isMarketplaceSupplier($inv->supplier?->name))->sum('grand_total');
        $totalPbfPurchases = max(0.0, $totalPurchases - $totalMarketplacePurchases);
        $totalShopeeExpenses = $totalMarketplacePurchases;
        $totalCashPurchases = (float) $purchaseList->where('payment_type', 'cash')->sum('grand_total');

        $netCashFlow = $totalSales - $totalExpenses - $totalCashPurchases;

        // 4. Rekap Per Hari (Daily Breakdown)
        $dailyMap = [];
        $ensureDate = function (string $date) use (&$dailyMap): void {
            if (! isset($dailyMap[$date])) {
                $dailyMap[$date] = [
                    'date' => $date,
                    'sales_count' => 0,
                    'sales_total' => 0.0,
                    'expense_total' => 0.0,
                    'shopee_total' => 0.0,
                    'pbf_total' => 0.0,
                    'purchase_total' => 0.0,
                    'cash_purchase_total' => 0.0,
                    'net_total' => 0.0,
                ];
            }
        };

        foreach ($salesList as $sale) {
            $d = $sale->sale_date->toDateString();
            $ensureDate($d);
            $dailyMap[$d]['sales_count']++;
            $dailyMap[$d]['sales_total'] += (float) $sale->grand_total;
        }

        foreach ($expenseLines as $line) {
            $entry = $line->entry;
            $d = $entry instanceof JournalEntry ? $entry->entry_date->toDateString() : $startDate;
            $ensureDate($d);
            $dailyMap[$d]['expense_total'] += (float) $line->debit;
        }

        foreach ($purchaseList as $inv) {
            $d = $inv->invoice_date->toDateString();
            $ensureDate($d);
            $amt = (float) $inv->grand_total;
            $dailyMap[$d]['purchase_total'] += $amt;
            if ($isMarketplaceSupplier($inv->supplier?->name)) {
                $dailyMap[$d]['shopee_total'] += $amt;
            } else {
                $dailyMap[$d]['pbf_total'] += $amt;
            }
            if ($inv->payment_type === 'cash') {
                $dailyMap[$d]['cash_purchase_total'] += $amt;
            }
        }

        foreach ($dailyMap as $d => $row) {
            $dailyMap[$d]['net_total'] = $row['sales_total'] - $row['expense_total'] - $row['cash_purchase_total'];
        }

        krsort($dailyMap);
        $dailyRows = array_values($dailyMap);

        return compact(
            'branch',
            'startDate',
            'endDate',
            'month',
            'channel',
            'keyword',
            'salesList',
            'totalSales',
            'totalTransactions',
            'cashSales',
            'qrisSales',
            'otherSales',
            'expenseLines',
            'totalExpenses',
            'totalShopeeExpenses',
            'purchaseList',
            'totalPurchases',
            'totalMarketplacePurchases',
            'totalPbfPurchases',
            'totalCashPurchases',
            'netCashFlow',
            'dailyRows'
        );
    }

    public function daily(Request $request): View
    {
        return view('modules.reporting.daily', $this->buildDailyReportData($request));
    }

    public function exportDailyExcel(Request $request): Response
    {
        $data = $this->buildDailyReportData($request);
        $branchSlug = Str::slug($data['branch']->name ?? 'apotek');
        $filename = "Laporan-Harian-{$branchSlug}-{$data['startDate']}-sd-{$data['endDate']}.xls";

        return response()
            ->view('modules.reporting.daily_excel', $data)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->header('Cache-Control', 'max-age=0');
    }

    private function buildSalesReportData(Request $request): array
    {
        $branch = TenantContext::getBranch();
        $branchId = $branch->id ?? TenantContext::getBranchId();
        $startDate = $request->input('start_date', now()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $baseQuery = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);

        $totalSales = (float) (clone $baseQuery)->sum('grand_total');
        $totalTransactions = (int) (clone $baseQuery)->count();

        $paymentBreakdown = (clone $baseQuery)
            ->select('payment_method', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(grand_total) as total_amount'))
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $salesList = (clone $baseQuery)
            ->with(['customer', 'cashier', 'items.product.baseUnit'])
            ->latest('sale_date')
            ->get();

        $hppBySale = $salesList->isNotEmpty()
            ? SaleItem::whereIn('sale_id', $salesList->pluck('id'))
                ->select('sale_id', DB::raw('SUM(quantity * cost_price) as total_hpp'))
                ->groupBy('sale_id')
                ->pluck('total_hpp', 'sale_id')
            : collect();

        $totalHpp = (float) $hppBySale->sum();
        $totalMargin = $totalSales - $totalHpp;
        $marginPercent = $totalSales > 0 ? round(($totalMargin / $totalSales) * 100, 1) : 0.0;

        $topProducts = SaleItem::select(
            'product_id',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(subtotal) as total_revenue'),
            DB::raw('SUM(quantity * cost_price) as total_hpp')
        )
            ->whereHas('sale', function ($sq) use ($branchId, $startDate, $endDate) {
                $sq->where('branch_id', $branchId)
                    ->where('status', 'completed')
                    ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->with('product.baseUnit')
            ->take(10)
            ->get();

        return compact(
            'branch',
            'startDate',
            'endDate',
            'totalSales',
            'totalHpp',
            'totalMargin',
            'marginPercent',
            'hppBySale',
            'totalTransactions',
            'paymentBreakdown',
            'salesList',
            'topProducts'
        );
    }

    public function sales(Request $request): View
    {
        return view('modules.reporting.sales', $this->buildSalesReportData($request));
    }

    public function exportSalesExcel(Request $request): Response
    {
        $data = $this->buildSalesReportData($request);
        $branchSlug = Str::slug($data['branch']->name ?? 'apotek');
        $filename = "Laporan-Penjualan-{$branchSlug}-{$data['startDate']}-sd-{$data['endDate']}.xls";

        return response()
            ->view('modules.reporting.sales_excel', $data)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->header('Cache-Control', 'max-age=0');
    }

    private function buildKpiData(Request $request): array
    {
        $user = auth()->user();
        $canViewAll = (bool) ($user?->is_super_admin || $user?->hasPermissionToAccessAllBranches());
        abort_unless($canViewAll, 403, 'Halaman Penilaian KPI hanya dapat diakses oleh Owner.');

        $tenantId = TenantContext::getTenantId();
        $branches = Branch::where('tenant_id', $tenantId)->where('is_active', true)->orderBy('id')->get();
        $selectedBranchId = $request->input('branch_id', 'all');
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $salesList = Sale::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->where('status', 'completed')
            ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
            ->with(['cashier', 'branch'])
            ->get();

        $returnsBySale = SaleReturn::withoutGlobalScopes()
            ->where('status', 'completed')
            ->whereIn('sale_id', $salesList->pluck('id'))
            ->select('sale_id', DB::raw('SUM(total_amount) as refunded_total'))
            ->groupBy('sale_id')
            ->pluck('refunded_total', 'sale_id');

        $netSalesList = $salesList->map(function ($s) use ($returnsBySale) {
            $refunded = (float) ($returnsBySale[$s->id] ?? 0);
            $netTotal = max(0.0, (float) $s->grand_total - $refunded);
            $s->net_grand_total = $netTotal;
            $s->is_fully_refunded = $refunded >= (float) $s->grand_total && (float) $s->grand_total > 0;

            return $s;
        })->filter(fn ($s) => ! $s->is_fully_refunded)->values();

        $totalOmzet = (float) $netSalesList->sum('net_grand_total');
        $totalTrx = $netSalesList->count();
        $overallUnitCost = $totalTrx > 0 ? ($totalOmzet / $totalTrx) : 0.0;

        $cashierSummary = $netSalesList
            ->groupBy(fn ($s) => ($s->user_id ?? 0).'|'.($s->branch_id ?? 0))
            ->map(function ($group) use ($totalOmzet) {
                $first = $group->first();
                $omzet = (float) $group->sum('net_grand_total');
                $trx = $group->count();
                $cash = (float) $group->where('payment_method', 'cash')->sum('net_grand_total');
                $qris = (float) $group->where('payment_method', 'qris')->sum('net_grand_total');
                $other = max(0, $omzet - $cash - $qris);
                $unitCost = $trx > 0 ? ($omzet / $trx) : 0.0;

                return [
                    'cashier_name' => $first->cashier->name ?? 'Kasir',
                    'branch_name' => $first->branch->name ?? '-',
                    'trx_count' => $trx,
                    'cash_total' => $cash,
                    'qris_total' => $qris,
                    'other_total' => $other,
                    'total_omzet' => $omzet,
                    'avg_basket' => $unitCost,
                    'unit_cost' => $unitCost,
                    'share_pct' => $totalOmzet > 0 ? round(($omzet / $totalOmzet) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('total_omzet')
            ->values();

        $unitCostDailyRows = $netSalesList
            ->groupBy(fn ($s) => $s->sale_date->toDateString().'|'.($s->user_id ?? 0))
            ->map(function ($group) {
                $first = $group->first();
                $rev = (float) $group->sum('net_grand_total');
                $cnt = $group->count();

                return [
                    'date' => $first->sale_date->toDateString(),
                    'sales_name' => $first->cashier->name ?? 'Kasir',
                    'total_revenue' => $rev,
                    'trx_count' => $cnt,
                    'unit_cost' => $cnt > 0 ? ($rev / $cnt) : 0.0,
                ];
            })
            ->sortBy([['date', 'desc'], ['sales_name', 'asc']])
            ->values();

        $branchSummary = $netSalesList
            ->groupBy('branch_id')
            ->map(function ($group) use ($totalOmzet) {
                $first = $group->first();
                $omzet = (float) $group->sum('net_grand_total');
                $trx = $group->count();

                return [
                    'branch_name' => $first->branch->name ?? '-',
                    'branch_code' => $first->branch->code ?? '-',
                    'trx_count' => $trx,
                    'total_omzet' => $omzet,
                    'unit_cost' => $trx > 0 ? ($omzet / $trx) : 0.0,
                    'share_pct' => $totalOmzet > 0 ? round(($omzet / $totalOmzet) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('total_omzet')
            ->values();

        $selectedBranchName = $selectedBranchId === 'all'
            ? 'Semua Cabang (All)'
            : ($branches->firstWhere('id', (int) $selectedBranchId)->name ?? 'Cabang');

        return compact(
            'branches',
            'selectedBranchId',
            'selectedBranchName',
            'startDate',
            'endDate',
            'totalOmzet',
            'totalTrx',
            'overallUnitCost',
            'cashierSummary',
            'unitCostDailyRows',
            'branchSummary'
        );
    }

    public function kpi(Request $request): View
    {
        return view('modules.reporting.kpi', $this->buildKpiData($request));
    }

    public function exportKpiExcel(Request $request): Response
    {
        $data = $this->buildKpiData($request);
        $scopeSlug = $data['selectedBranchId'] === 'all' ? 'all-cabang' : Str::slug($data['selectedBranchName']);
        $filename = "Laporan-KPI-{$scopeSlug}-{$data['startDate']}-sd-{$data['endDate']}.xls";

        return response()
            ->view('modules.reporting.kpi_excel', $data)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->header('Cache-Control', 'max-age=0');
    }

    public function inventory(): View
    {
        $branchId = TenantContext::getBranchId();

        $totalStockValuation = ProductBatch::where('branch_id', $branchId)
            ->where('status', 'active')
            ->select(DB::raw('SUM(current_stock * buy_price) as valuation'))
            ->value('valuation') ?? 0;

        $nearExpiredCount = ProductBatch::where('branch_id', $branchId)
            ->where('expired_date', '<=', now()->addMonths(3))
            ->where('expired_date', '>=', now())
            ->where('current_stock', '>', 0)
            ->count();

        $expiredCount = ProductBatch::where('branch_id', $branchId)
            ->where('expired_date', '<', now())
            ->where('current_stock', '>', 0)
            ->count();

        $lowStockProducts = Product::whereHas('batches', function ($bq) use ($branchId) {
            $bq->where('branch_id', $branchId);
        })
            ->get()
            ->filter(fn ($p) => $p->total_stock <= $p->min_stock);

        return view('modules.reporting.inventory', compact('totalStockValuation', 'nearExpiredCount', 'expiredCount', 'lowStockProducts'));
    }

    public function financial(): View
    {
        $tenantId = TenantContext::getTenantId();

        // Sample calculated financial metrics from posted double-entry journals
        $totalRevenue = DB::table('journal_entry_lines')
            ->join('chart_of_accounts', 'journal_entry_lines.chart_of_account_id', '=', 'chart_of_accounts.id')
            ->where('chart_of_accounts.tenant_id', $tenantId)
            ->where('chart_of_accounts.category', 'revenue')
            ->sum(DB::raw('journal_entry_lines.credit - journal_entry_lines.debit'));

        $totalHpp = DB::table('journal_entry_lines')
            ->join('chart_of_accounts', 'journal_entry_lines.chart_of_account_id', '=', 'chart_of_accounts.id')
            ->where('chart_of_accounts.tenant_id', $tenantId)
            ->where('chart_of_accounts.code', '5-1001')
            ->sum(DB::raw('journal_entry_lines.debit - journal_entry_lines.credit'));

        $grossProfit = $totalRevenue - $totalHpp;

        return view('modules.reporting.financial', compact('totalRevenue', 'totalHpp', 'grossProfit'));
    }

    /**
     * Laporan Pendapatan & Unit Cost (Average Transaction Value / ATV) per Tanggal dan Sales.
     */
    public function buildRevenueUnitCostData(Request $request): array
    {
        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $canViewAllBranches = (bool) ($user?->is_super_admin || $user?->hasPermissionToAccessAllBranches());
        $activeBranchId = TenantContext::getBranchId();

        $branches = Branch::where('tenant_id', $tenantId)->where('is_active', true)->orderBy('id')->get();
        $selectedBranchId = $canViewAllBranches
            ? $request->input('branch_id', 'all')
            : (string) $activeBranchId;

        $specificDate = trim((string) $request->input('date', ''));
        $monthFilter = trim((string) $request->input('month', ''));
        $filterMode = $request->input('filter_mode', '');

        if ($specificDate !== '' && ($filterMode === 'date' || (! $request->filled('start_date') && ! $request->filled('month')))) {
            $startDate = $specificDate;
            $endDate = $specificDate;
            $filterMode = 'date';
        } elseif ($monthFilter !== '' && ($filterMode === 'month' || (! $request->filled('start_date') && $specificDate === ''))) {
            $parsed = Carbon::createFromFormat('Y-m', $monthFilter);
            $startDate = $parsed->copy()->startOfMonth()->toDateString();
            $endDate = $parsed->copy()->endOfMonth()->toDateString();
            $filterMode = 'month';
        } else {
            $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
            $endDate = $request->input('end_date', now()->toDateString());
            if ($specificDate !== '' && $request->input('filter_mode') === 'date') {
                $startDate = $specificDate;
                $endDate = $specificDate;
            }
            $filterMode = $filterMode ?: 'range';
        }

        $selectedUserId = $request->input('user_id', '');
        $searchEmployee = trim((string) $request->input('search', ''));

        $salesEmployees = User::where('tenant_id', $tenantId)->orderBy('name')->get(['id', 'name']);

        $query = Sale::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
            ->with(['cashier', 'branch']);

        if ($selectedBranchId !== 'all' && $selectedBranchId !== '') {
            $query->where('branch_id', (int) $selectedBranchId);
        }
        if ($selectedUserId !== '') {
            $query->where('user_id', (int) $selectedUserId);
        }
        if ($searchEmployee !== '') {
            $query->whereHas('cashier', fn ($q) => $q->where('name', 'like', "%{$searchEmployee}%"));
        }

        $rawSales = $query->get();

        // Deduct completed refunds/returns once per sale_id and exclude full refunds
        $returnsBySale = SaleReturn::withoutGlobalScopes()
            ->where('status', 'completed')
            ->whereIn('sale_id', $rawSales->pluck('id'))
            ->select('sale_id', DB::raw('SUM(total_amount) as refunded_total'))
            ->groupBy('sale_id')
            ->pluck('refunded_total', 'sale_id');

        $validSales = $rawSales->map(function ($s) use ($returnsBySale) {
            $refunded = (float) ($returnsBySale[$s->id] ?? 0);
            $netRevenue = max(0.0, (float) $s->grand_total - $refunded);
            $s->net_revenue = $netRevenue;
            $s->is_fully_refunded = $refunded >= (float) $s->grand_total && (float) $s->grand_total > 0;

            return $s;
        })->filter(fn ($s) => ! $s->is_fully_refunded)->values();

        // Overall summary: overallUnitCost = totalRevenue / totalTransactions (NOT simple mean of averages)
        $totalRevenue = (float) $validSales->sum('net_revenue');
        $totalTransactions = $validSales->count();
        $overallUnitCost = $totalTransactions > 0 ? ($totalRevenue / $totalTransactions) : 0.0;
        $activeSalesCount = $validSales->pluck('user_id')->filter()->unique()->count();

        // Daily per-sales aggregation
        $rows = $validSales
            ->groupBy(fn ($s) => $s->sale_date->toDateString().'|'.($s->user_id ?? 0))
            ->map(function ($group) {
                $first = $group->first();
                $rev = (float) $group->sum('net_revenue');
                $trxCount = $group->count();
                $unitCost = $trxCount > 0 ? ($rev / $trxCount) : 0.0;

                return [
                    'date' => $first->sale_date->toDateString(),
                    'user_id' => $first->user_id,
                    'sales_name' => $first->cashier->name ?? 'Kasir',
                    'total_revenue' => $rev,
                    'trx_count' => $trxCount,
                    'unit_cost' => $unitCost,
                ];
            })
            ->sortBy([['date', 'desc'], ['sales_name', 'asc']])
            ->values();

        return compact(
            'rows',
            'totalRevenue',
            'totalTransactions',
            'overallUnitCost',
            'activeSalesCount',
            'branches',
            'selectedBranchId',
            'canViewAllBranches',
            'salesEmployees',
            'selectedUserId',
            'searchEmployee',
            'specificDate',
            'monthFilter',
            'startDate',
            'endDate',
            'filterMode'
        );
    }

    public function revenue(Request $request): View
    {
        return view('modules.reporting.revenue', $this->buildRevenueUnitCostData($request));
    }

    // --- PELAPORAN REGULASI BPOM / KEMENKES (NARKOTIKA, PSIKOTROPIKA/SIPNAP, PREKURSOR, OOT) ---
    private function buildRegulatoryData(Request $request): array
    {
        $drugClass = $request->input('drug_class', 'all');
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $activeBranch = TenantContext::getBranch();
        $branchId = $request->input('branch_id', $activeBranch->id ?? TenantContext::getBranchId());

        $branches = Branch::where('is_active', true)->orderBy('id')->get();
        $allowedClasses = ['narkotika', 'psikotropika', 'prekursor', 'oot'];
        $targetClasses = in_array($drugClass, $allowedClasses, true) ? [$drugClass] : $allowedClasses;

        $products = Product::with(['baseUnit', 'category'])
            ->whereIn('drug_class', $targetClasses)
            ->orderBy('drug_class')
            ->orderBy('name')
            ->get();

        $productIds = $products->pluck('id')->all();

        $movementsQuery = StockMovement::with(['product.baseUnit', 'batch', 'user'])
            ->whereIn('product_id', $productIds)
            ->whereBetween('created_at', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);

        $batchQuery = ProductBatch::whereIn('product_id', $productIds);

        if ($branchId !== 'all' && $branchId) {
            $movementsQuery->where('branch_id', $branchId);
            $batchQuery->where('branch_id', $branchId);
        }

        $movements = $movementsQuery->latest()->get();
        $endingByProduct = $batchQuery->get()->groupBy('product_id')->map(fn ($g) => (float) $g->sum('current_stock'));
        $groupedMovements = $movements->groupBy('product_id');

        $rows = $products->map(function ($prod) use ($endingByProduct, $groupedMovements) {
            $mvs = $groupedMovements->get($prod->id, collect());
            $inQty = (float) $mvs->sum('quantity_in');
            $outQty = (float) $mvs->sum('quantity_out');
            $ending = (float) ($endingByProduct[$prod->id] ?? 0);
            $starting = max(0, $ending - $inQty + $outQty);

            return [
                'product' => $prod,
                'starting_stock' => $starting,
                'inbound_qty' => $inQty,
                'outbound_qty' => $outQty,
                'ending_stock' => $ending,
            ];
        });

        return compact('rows', 'movements', 'drugClass', 'startDate', 'endDate', 'branchId', 'branches');
    }

    public function regulatory(Request $request): View
    {
        return view('modules.reporting.regulatory', $this->buildRegulatoryData($request));
    }

    public function exportRegulatoryExcel(Request $request): Response
    {
        $data = $this->buildRegulatoryData($request);
        $filename = "Laporan-Regulasi-BPOM-{$data['drugClass']}-{$data['startDate']}-sd-{$data['endDate']}.xls";

        return response()
            ->view('modules.reporting.regulatory_excel', $data)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->header('Cache-Control', 'max-age=0');
    }

    // --- KELOMPOK JATUH TEMPO 30 / 60 / 90 HARI (AGEING PIUTANG & HUTANG PBF) ---
    public function ageing(Request $request): View
    {
        $asOfStr = $request->input('as_of', now()->toDateString());
        $asOf = Carbon::parse($asOfStr)->startOfDay();
        $branchId = TenantContext::getBranchId();

        $bucketTemplate = [
            'current' => 0.0,
            'd1_30' => 0.0,
            'd31_60' => 0.0,
            'd61_90' => 0.0,
            'd90_plus' => 0.0,
            'total' => 0.0,
        ];

        $classifyBucket = function (?Carbon $dueDate) use ($asOf): array {
            if (! $dueDate) {
                return ['bucket' => 'current', 'overdue_days' => 0];
            }
            $days = (int) $dueDate->copy()->startOfDay()->diffInDays($asOf, false);
            if ($days <= 0) {
                return ['bucket' => 'current', 'overdue_days' => 0];
            }
            if ($days <= 30) {
                return ['bucket' => 'd1_30', 'overdue_days' => $days];
            }
            if ($days <= 60) {
                return ['bucket' => 'd31_60', 'overdue_days' => $days];
            }
            if ($days <= 90) {
                return ['bucket' => 'd61_90', 'overdue_days' => $days];
            }

            return ['bucket' => 'd90_plus', 'overdue_days' => $days];
        };

        // 1. Piutang Pelanggan (Receivables)
        $receivableSummary = $bucketTemplate;
        $receivables = Sale::with(['customer', 'branch'])
            ->where('branch_id', $branchId)
            ->where('balance_due', '>', 0)
            ->orderBy('due_date')
            ->get()
            ->map(function ($s) use ($classifyBucket, &$receivableSummary) {
                $cls = $classifyBucket($s->due_date);
                $amt = (float) $s->balance_due;
                $receivableSummary[$cls['bucket']] += $amt;
                $receivableSummary['total'] += $amt;
                $s->age_bucket = $cls['bucket'];
                $s->overdue_days = $cls['overdue_days'];

                return $s;
            });

        // 2. Hutang PBF / Supplier (Payables)
        $payableSummary = $bucketTemplate;
        $payables = PurchaseInvoice::with(['supplier', 'branch'])
            ->where('branch_id', $branchId)
            ->where('balance_due', '>', 0)
            ->orderBy('due_date')
            ->get()
            ->map(function ($inv) use ($classifyBucket, &$payableSummary) {
                $cls = $classifyBucket($inv->due_date);
                $amt = (float) $inv->balance_due;
                $payableSummary[$cls['bucket']] += $amt;
                $payableSummary['total'] += $amt;
                $inv->age_bucket = $cls['bucket'];
                $inv->overdue_days = $cls['overdue_days'];

                return $inv;
            });

        return view('modules.reporting.ageing', compact(
            'asOfStr',
            'receivableSummary',
            'receivables',
            'payableSummary',
            'payables'
        ));
    }
}
