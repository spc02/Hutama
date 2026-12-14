<?php

namespace App\Modules\Reporting\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\Supplier;
use App\Modules\Business\Models\WorkShift;
use App\Modules\HR\Models\Employee;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductClass;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\SupplierPayment;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Sales\Models\SaleReceivablePayment;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Sales\Models\SaleReturnItem;
use App\Modules\User\Services\AccessControlService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportingController extends Controller
{
    /**
     * Maximum number of days a single report request may cover.
     * Reports load every transaction in the range into memory, so an unbounded range
     * (e.g. a full year) can exhaust the shared-hosting memory/CPU limit and take the site down.
     */
    private const MAX_REPORT_RANGE_DAYS = 92;

    /**
     * Caps a report date range to MAX_REPORT_RANGE_DAYS, counting from the start date.
     * Unparseable or reversed ranges are returned unchanged so existing behaviour is kept.
     *
     * @return array{0: string, 1: string}
     */
    private function clampReportRange(mixed $startDate, mixed $endDate): array
    {
        $startDate = (string) $startDate;
        $endDate = (string) $endDate;

        try {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->startOfDay();
        } catch (\Throwable) {
            return [$startDate, $endDate];
        }

        if ($end->lt($start)) {
            return [$startDate, $endDate];
        }

        $maxEnd = $start->copy()->addDays(self::MAX_REPORT_RANGE_DAYS - 1);
        if ($end->gt($maxEnd)) {
            session()->now('error', sprintf(
                'Rentang laporan dibatasi maksimal %d hari agar server tetap ringan. Data ditampilkan %s s/d %s — pilih periode berikutnya untuk melihat sisanya.',
                self::MAX_REPORT_RANGE_DAYS,
                $start->format('d/m/Y'),
                $maxEnd->format('d/m/Y')
            ));

            return [$start->toDateString(), $maxEnd->toDateString()];
        }

        return [$start->toDateString(), $end->toDateString()];
    }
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
        [$startDate, $endDate] = $this->clampReportRange($startDate, $endDate);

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

    /** @return array<int, int> */
    private function resolveOpClassIds(int $tenantId): array
    {
        return ProductClass::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get(['id', 'code', 'name'])
            ->filter(function (ProductClass $pc): bool {
                $code = strtoupper(trim((string) ($pc->code ?? '')));
                $name = strtolower(trim((string) ($pc->name ?? '')));

                if ($code === 'OP') {
                    return true;
                }

                if ($code !== '') {
                    return false;
                }

                return $name === 'obat prioritas' || $name === 'op';
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function buildSalesReportData(Request $request): array
    {
        $branch = TenantContext::getBranch();
        $branchId = $branch->id ?? TenantContext::getBranchId();
        $tenantId = $branch->tenant_id ?? TenantContext::getTenantId();
        $startDate = $request->input('start_date', now()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        [$startDate, $endDate] = $this->clampReportRange($startDate, $endDate);
        $selectedStaff = trim((string) $request->input('staff', 'all'));
        if ($selectedStaff === '') {
            $selectedStaff = 'all';
        }
        $productQuery = trim((string) $request->input('product_q', ''));
        $invoiceQuery = trim((string) $request->input('invoice_no', ''));
        $selectedCustomer = (string) $request->input('customer_id', 'all');
        $selectedDoctor = (string) $request->input('doctor_id', 'all');
        $selectedPaymentMethod = (string) $request->input('payment_method', 'all');
        $selectedProductClass = trim((string) $request->input('product_class', 'all'));
        if ($selectedProductClass === '') {
            $selectedProductClass = 'all';
        }
        $selectedShift = trim((string) $request->input('shift', 'all'));
        if ($selectedShift === '') {
            $selectedShift = 'all';
        }
        $activeTab = (string) $request->input('tab', 'transactions');
        if (! in_array($activeTab, ['transactions', 'products', 'staff'], true)) {
            $activeTab = 'transactions';
        }

        $isCostLocked = AccessControlService::isCostLocked(auth()->user());

        $resolveStaffName = static function (Sale $sale): string {
            $directStaff = trim((string) ($sale->staff_name ?? ''));
            $shiftStaff = trim((string) ($sale->cashierShift?->staff_name ?? ''));
            $cashierName = trim((string) ($sale->cashier?->name ?? ''));
            $name = $directStaff !== '' ? $directStaff : ($shiftStaff !== '' ? $shiftStaff : $cashierName);

            return $name !== '' ? $name : 'Tanpa Nama';
        };

        $unfilteredSales = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
            ->when($invoiceQuery !== '', fn ($q) => $q->where('invoice_number', 'like', "%{$invoiceQuery}%"))
            ->when($selectedCustomer !== 'all' && $selectedCustomer !== '', fn ($q) => $q->where('customer_id', (int) $selectedCustomer))
            ->when($selectedPaymentMethod !== 'all' && $selectedPaymentMethod !== '', fn ($q) => $q->where('payment_method', $selectedPaymentMethod))
            ->when($selectedDoctor !== 'all' && $selectedDoctor !== '', fn ($q) => $q->whereHas('prescription', fn ($pq) => $pq->where('doctor_id', (int) $selectedDoctor)))
            ->with(['cashier:id,name', 'cashierShift:id,staff_name', 'prescription:id,doctor_id'])
            ->get(['id', 'user_id', 'cashier_shift_id', 'customer_id', 'prescription_id', 'invoice_number', 'staff_name', 'work_shift_name', 'sale_date', 'payment_method', 'subtotal', 'discount_amount', 'tax_amount', 'grand_total']);

        $shiftOptions = $unfilteredSales
            ->pluck('work_shift_name')
            ->map(fn ($v): string => trim((string) $v))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $shiftScopedSales = $selectedShift === 'all'
            ? $unfilteredSales
            : $unfilteredSales->filter(fn (Sale $s): bool => trim((string) ($s->work_shift_name ?? '')) === $selectedShift)->values();

        $unfilteredItemStats = $shiftScopedSales->isNotEmpty()
            ? SaleItem::whereIn('sale_id', $shiftScopedSales->pluck('id'))
                ->select('sale_id', DB::raw('SUM(quantity * cost_price) as total_hpp'), DB::raw('SUM(quantity) as total_qty'))
                ->groupBy('sale_id')
                ->get()
                ->keyBy('sale_id')
            : collect();

        $returnsBySale = $shiftScopedSales->isNotEmpty()
            ? SaleReturn::whereIn('status', ['approved', 'completed'])
                ->whereIn('sale_id', $shiftScopedSales->pluck('id'))
                ->select('sale_id', DB::raw('SUM(total_amount) as refunded_total'))
                ->groupBy('sale_id')
                ->pluck('refunded_total', 'sale_id')
            : collect();

        $allPeriodOmzet = (float) $shiftScopedSales->sum(
            fn (Sale $s): float => max(0.0, (float) $s->grand_total - (float) ($returnsBySale[$s->id] ?? 0))
        );

        $staffBreakdown = $shiftScopedSales
            ->groupBy($resolveStaffName)
            ->map(function ($group, string $staffName) use ($unfilteredItemStats, $returnsBySale, $allPeriodOmzet): object {
                $txCount = $group->count();
                $grossOmzet = (float) $group->sum('grand_total');
                $returnTotal = (float) $group->sum(fn (Sale $s): float => (float) ($returnsBySale[$s->id] ?? 0));
                $omzet = max(0.0, $grossOmzet - $returnTotal);
                $discountTotal = (float) $group->sum('discount_amount');
                $cashAmount = (float) $group->where('payment_method', 'cash')->sum('grand_total');
                $qrisAmount = (float) $group->where('payment_method', 'qris')->sum('grand_total');
                $otherAmount = max(0.0, $grossOmzet - $cashAmount - $qrisAmount);
                $nonCashAmount = $grossOmzet - $cashAmount;
                $hpp = (float) $group->sum(fn (Sale $s): float => (float) ($unfilteredItemStats[$s->id]->total_hpp ?? 0));
                $itemQty = (float) $group->sum(fn (Sale $s): float => (float) ($unfilteredItemStats[$s->id]->total_qty ?? 0));
                $margin = $omzet - $hpp;
                $marginPct = $omzet > 0 ? round(($margin / $omzet) * 100, 1) : 0.0;
                $avgBasket = $txCount > 0 ? round($omzet / $txCount, 0) : 0.0;
                $sharePct = $allPeriodOmzet > 0 ? round(($omzet / $allPeriodOmzet) * 100, 1) : 0.0;
                $shiftsLabel = $group->pluck('work_shift_name')
                    ->map(fn ($v): string => trim((string) $v))
                    ->filter()
                    ->unique()
                    ->values()
                    ->implode(', ');

                return (object) [
                    'staff_name' => $staffName,
                    'shifts_label' => $shiftsLabel !== '' ? $shiftsLabel : '-',
                    'tx_count' => $txCount,
                    'item_qty' => $itemQty,
                    'discount_total' => $discountTotal,
                    'return_total' => $returnTotal,
                    'cash_amount' => $cashAmount,
                    'qris_amount' => $qrisAmount,
                    'other_amount' => $otherAmount,
                    'non_cash_amount' => $nonCashAmount,
                    'gross_omzet' => $grossOmzet,
                    'omzet' => $omzet,
                    'share_pct' => $sharePct,
                    'hpp' => $hpp,
                    'margin' => $margin,
                    'margin_pct' => $marginPct,
                    'avg_basket' => $avgBasket,
                ];
            })
            ->sortByDesc('omzet')
            ->values();

        if ($selectedStaff !== 'all') {
            $staffBreakdown = $staffBreakdown
                ->filter(fn (object $row): bool => $row->staff_name === $selectedStaff)
                ->values();
        }

        $staffDailyBreakdown = $shiftScopedSales
            ->when($selectedStaff !== 'all', fn ($c) => $c->filter(fn (Sale $s): bool => $resolveStaffName($s) === $selectedStaff))
            ->groupBy(fn (Sale $s): string => $s->sale_date->toDateString().'|'.$resolveStaffName($s))
            ->map(function ($group) use ($resolveStaffName, $unfilteredItemStats, $returnsBySale): object {
                $first = $group->first();
                $txCount = $group->count();
                $grossOmzet = (float) $group->sum('grand_total');
                $returnTotal = (float) $group->sum(fn (Sale $s): float => (float) ($returnsBySale[$s->id] ?? 0));
                $omzet = max(0.0, $grossOmzet - $returnTotal);
                $hpp = (float) $group->sum(fn (Sale $s): float => (float) ($unfilteredItemStats[$s->id]->total_hpp ?? 0));
                $itemQty = (float) $group->sum(fn (Sale $s): float => (float) ($unfilteredItemStats[$s->id]->total_qty ?? 0));
                $margin = $omzet - $hpp;
                $minTime = $group->sortBy('sale_date')->first()?->sale_date;
                $maxTime = $group->sortByDesc('sale_date')->first()?->sale_date;

                return (object) [
                    'date' => $first->sale_date->toDateString(),
                    'staff_name' => $resolveStaffName($first),
                    'first_time' => $minTime ? $minTime->format('H:i') : '-',
                    'last_time' => $maxTime ? $maxTime->format('H:i') : '-',
                    'tx_count' => $txCount,
                    'item_qty' => $itemQty,
                    'return_total' => $returnTotal,
                    'omzet' => $omzet,
                    'hpp' => $hpp,
                    'margin' => $margin,
                    'margin_pct' => $omzet > 0 ? round(($margin / $omzet) * 100, 1) : 0.0,
                ];
            })
            ->sortBy([['date', 'desc'], ['omzet', 'desc']])
            ->values();

        $branchEmployees = Employee::where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->pluck('name');

        $staffOptions = $branchEmployees->isNotEmpty()
            ? $branchEmployees
                ->merge($shiftScopedSales->pluck('staff_name'))
                ->map(fn ($v): string => trim((string) $v))
                ->filter()
                ->unique()
                ->sort()
                ->values()
            : $staffBreakdown->pluck('staff_name')
                ->map(fn ($v): string => trim((string) $v))
                ->filter()
                ->unique()
                ->sort()
                ->values();

        $matchingSaleIds = ($selectedStaff !== 'all' || $selectedShift !== 'all' || $invoiceQuery !== '' || ($selectedCustomer !== 'all' && $selectedCustomer !== '') || ($selectedDoctor !== 'all' && $selectedDoctor !== '') || ($selectedPaymentMethod !== 'all' && $selectedPaymentMethod !== ''))
            ? $shiftScopedSales
                ->filter(fn (Sale $s): bool => $selectedStaff === 'all' || $resolveStaffName($s) === $selectedStaff)
                ->pluck('id')
                ->all()
            : null;

        $baseQuery = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);

        if ($matchingSaleIds !== null) {
            $baseQuery->whereIn('id', $matchingSaleIds);
        }

        $totalSales = (float) (clone $baseQuery)->sum('grand_total');
        $totalTransactions = (int) (clone $baseQuery)->count();

        $paymentBreakdown = (clone $baseQuery)
            ->select('payment_method', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(grand_total) as total_amount'))
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $salesList = (clone $baseQuery)
            ->with(['customer', 'cashier', 'cashierShift', 'items.product.baseUnit', 'items.product.productClass'])
            ->latest('sale_date')
            ->get();

        $hppBySale = $salesList->isNotEmpty()
            ? SaleItem::whereIn('sale_id', $salesList->pluck('id'))
                ->select('sale_id', DB::raw('SUM(quantity * cost_price) as total_hpp'))
                ->groupBy('sale_id')
                ->pluck('total_hpp', 'sale_id')
            : collect();

        $totalHpp = (float) $hppBySale->sum();
        $totalReturns = (float) $salesList->sum(fn (Sale $s): float => (float) ($returnsBySale[$s->id] ?? 0));
        $netSales = max(0.0, $totalSales - $totalReturns);
        $totalMargin = $netSales - $totalHpp;
        $marginPercent = $netSales > 0 ? round(($totalMargin / $netSales) * 100, 1) : 0.0;

        $productClassOptions = ProductClass::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $opClassIds = $this->resolveOpClassIds($tenantId);
        $opBonusTiers = $this->getKpiOpBonusTiers($tenantId);
        $returnItemsBySaleItem = $salesList->isNotEmpty()
            ? SaleReturnItem::query()
                ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                ->whereIn('sale_returns.status', ['approved', 'completed'])
                ->whereIn('sale_returns.sale_id', $salesList->pluck('id'))
                ->whereNotNull('sale_return_items.sale_item_id')
                ->groupBy('sale_return_items.sale_item_id')
                ->select(
                    'sale_return_items.sale_item_id',
                    DB::raw('SUM(sale_return_items.quantity) as ret_qty'),
                    DB::raw('SUM(sale_return_items.subtotal) as ret_amount')
                )
                ->get()
                ->keyBy('sale_item_id')
            : collect();

        $allClassNetSales = $netSales;
        $opGrossSales = 0.0;
        $opReturns = 0.0;
        $opHpp = 0.0;
        $opHppReturns = 0.0;

        $itemStatsById = [];
        foreach ($salesList as $sObj) {
            $saleGross = (float) $sObj->grand_total;
            $saleRawSubtotal = (float) $sObj->subtotal;
            $saleScale = $saleRawSubtotal > 0 ? ($saleGross / $saleRawSubtotal) : 1.0;
            $saleRetSum = (float) ($returnsBySale[$sObj->id] ?? 0);
            $itemRetSum = (float) $sObj->items->sum(fn ($it): float => (float) ($returnItemsBySaleItem[$it->id]->ret_amount ?? 0));
            $unmappedRet = max(0.0, $saleRetSum - $itemRetSum);

            foreach ($sObj->items as $it) {
                $itGross = round((float) $it->subtotal * $saleScale, 2);
                $itRet = (float) ($returnItemsBySaleItem[$it->id]->ret_amount ?? 0);
                if ($unmappedRet > 0 && $saleGross > 0) {
                    $itRet += round($unmappedRet * ($itGross / $saleGross), 2);
                }
                $itRetQty = (float) ($returnItemsBySaleItem[$it->id]->ret_qty ?? 0);
                $itHpp = round((float) $it->quantity * (float) $it->cost_price, 2);
                $itHppRet = round($itRetQty * (float) $it->cost_price, 2);
                $itNet = max(0.0, $itGross - $itRet);

                $itemStatsById[$it->id] = [
                    'gross' => $itGross,
                    'return' => $itRet,
                    'net' => $itNet,
                    'hpp' => $itHpp,
                    'hpp_return' => $itHppRet,
                    'item_discount' => (float) ($it->discount_amount ?? 0),
                ];

                $pcId = $it->product?->product_class_id;
                if ($pcId !== null && in_array((int) $pcId, $opClassIds, true)) {
                    $opGrossSales += $itGross;
                    $opReturns += $itRet;
                    $opHpp += $itHpp;
                    $opHppReturns += $itHppRet;
                }
            }
        }

        $opNetSales = max(0.0, $opGrossSales - $opReturns);
        $opMargin = $opNetSales - $opHpp;
        $opPercentage = $allClassNetSales > 0 ? round(($opNetSales / $allClassNetSales) * 100, 2) : 0.0;

        $topProductsQuery = SaleItem::select(
            'product_id',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(subtotal) as total_revenue'),
            DB::raw('SUM(quantity * cost_price) as total_hpp')
        )
            ->whereHas('sale', function ($sq) use ($branchId, $startDate, $endDate, $matchingSaleIds): void {
                $sq->where('branch_id', $branchId)
                    ->where('status', 'completed')
                    ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);
                if ($matchingSaleIds !== null) {
                    $sq->whereIn('id', $matchingSaleIds);
                }
            });

        if ($productQuery !== '') {
            $topProductsQuery->whereHas('product', function ($pq) use ($productQuery): void {
                $pq->where('name', 'like', "%{$productQuery}%")
                    ->orWhere('code', 'like', "%{$productQuery}%");
            });
        }

        $topProducts = $topProductsQuery
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->with('product.baseUnit')
            ->when($productQuery === '', fn ($q) => $q->take(10))
            ->get();

        $productStaffBreakdown = collect();
        if ($productQuery !== '') {
            $matchedItems = SaleItem::with(['product.baseUnit', 'sale.cashier', 'sale.cashierShift'])
                ->whereHas('sale', function ($sq) use ($branchId, $startDate, $endDate, $matchingSaleIds): void {
                    $sq->where('branch_id', $branchId)
                        ->where('status', 'completed')
                        ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);
                    if ($matchingSaleIds !== null) {
                        $sq->whereIn('id', $matchingSaleIds);
                    }
                })
                ->whereHas('product', function ($pq) use ($productQuery): void {
                    $pq->where('name', 'like', "%{$productQuery}%")
                        ->orWhere('code', 'like', "%{$productQuery}%");
                })
                ->get();

            $productStaffBreakdown = $matchedItems
                ->groupBy(function (SaleItem $it) use ($resolveStaffName): string {
                    return $it->product_id.'|'.$resolveStaffName($it->sale);
                })
                ->map(function ($group) use ($resolveStaffName): object {
                    $first = $group->first();
                    $staffName = $resolveStaffName($first->sale);

                    return (object) [
                        'product_name' => $first->product->name ?? '-',
                        'unit_code' => $first->product->baseUnit->code ?? 'PCS',
                        'staff_name' => $staffName,
                        'tx_count' => $group->pluck('sale_id')->unique()->count(),
                        'total_qty' => (float) $group->sum('quantity'),
                        'total_revenue' => (float) $group->sum('subtotal'),
                    ];
                })
                ->sortByDesc('tx_count')
                ->values();
        }

        $totalAdditionalDiscount = (float) $salesList->sum('discount_amount');
        $totalTax = (float) $salesList->sum('tax_amount');
        $totalItemDiscount = $salesList->isNotEmpty()
            ? (float) SaleItem::whereIn('sale_id', $salesList->pluck('id'))->sum('discount_amount')
            : 0.0;
        $hppReturns = $salesList->isNotEmpty()
            ? (float) SaleReturnItem::query()
                ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                ->leftJoin('sale_items', 'sale_items.id', '=', 'sale_return_items.sale_item_id')
                ->whereIn('sale_returns.status', ['approved', 'completed'])
                ->whereIn('sale_returns.sale_id', $salesList->pluck('id'))
                ->selectRaw('COALESCE(SUM(sale_return_items.quantity * COALESCE(sale_items.cost_price, 0)), 0) as total_hpp_ret')
                ->value('total_hpp_ret')
            : 0.0;

        $periodDays = max(1, Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1);
        $activeSaleDays = $salesList->map(fn (Sale $s): string => $s->sale_date->toDateString())->unique()->count();
        $avgSalesPerDay = round($netSales / $periodDays, 2);
        $avgTransactionValue = $totalTransactions > 0 ? round($netSales / $totalTransactions, 2) : 0.0;

        $selectedProductClassLabel = 'Semua Kategori';
        $filteredItemsBySale = [];
        $filteredRowMetricsBySale = [];

        if ($selectedProductClass !== 'all') {
            $filterClassIds = null;
            if ($selectedProductClass === 'uncategorized') {
                $selectedProductClassLabel = 'Tidak Berkategori';
            } elseif (is_numeric($selectedProductClass)) {
                $matchedPc = $productClassOptions->firstWhere('id', (int) $selectedProductClass);
                $filterClassIds = [(int) $selectedProductClass];
                $selectedProductClassLabel = $matchedPc
                    ? trim(($matchedPc->code ? "{$matchedPc->code} — " : '').$matchedPc->name)
                    : 'Kategori #'.$selectedProductClass;
            } else {
                $matchedPcs = $productClassOptions->filter(
                    fn (ProductClass $pc): bool => strcasecmp(trim((string) $pc->code), $selectedProductClass) === 0
                        || strcasecmp(trim((string) $pc->name), $selectedProductClass) === 0
                );
                $filterClassIds = $matchedPcs->pluck('id')->map(fn ($id): int => (int) $id)->all();
                $firstPc = $matchedPcs->first();
                $selectedProductClassLabel = $firstPc
                    ? trim(($firstPc->code ? "{$firstPc->code} — " : '').$firstPc->name)
                    : strtoupper($selectedProductClass);
            }

            $filteredSales = collect();
            $catTotalSales = 0.0;
            $catTotalReturns = 0.0;
            $catTotalHpp = 0.0;
            $catHppReturns = 0.0;
            $catItemDiscount = 0.0;
            $catAdditionalDiscount = 0.0;
            $catTax = 0.0;
            $catPaymentTotals = [];

            foreach ($salesList as $sObj) {
                $matchedItems = $sObj->items->filter(function ($it) use ($selectedProductClass, $filterClassIds): bool {
                    $pcId = $it->product?->product_class_id;
                    if ($selectedProductClass === 'uncategorized') {
                        return $pcId === null;
                    }

                    return $pcId !== null && in_array((int) $pcId, $filterClassIds ?? [], true);
                })->values();

                if ($matchedItems->isEmpty()) {
                    continue;
                }

                $rowGross = 0.0;
                $rowReturn = 0.0;
                $rowNet = 0.0;
                $rowHpp = 0.0;
                $rowHppRet = 0.0;
                $rowItemDisc = 0.0;

                foreach ($matchedItems as $it) {
                    $st = $itemStatsById[$it->id] ?? ['gross' => 0.0, 'return' => 0.0, 'net' => 0.0, 'hpp' => 0.0, 'hpp_return' => 0.0, 'item_discount' => 0.0];
                    $rowGross += $st['gross'];
                    $rowReturn += $st['return'];
                    $rowNet += $st['net'];
                    $rowHpp += $st['hpp'];
                    $rowHppRet += $st['hpp_return'];
                    $rowItemDisc += $st['item_discount'];
                }

                $saleGross = (float) $sObj->grand_total;
                $ratio = $saleGross > 0 ? min(1.0, $rowGross / $saleGross) : 0.0;
                $catAdditionalDiscount += round((float) $sObj->discount_amount * $ratio, 2);
                $catTax += round((float) $sObj->tax_amount * $ratio, 2);

                $pm = (string) ($sObj->payment_method ?? 'cash');
                if (! isset($catPaymentTotals[$pm])) {
                    $catPaymentTotals[$pm] = (object) ['payment_method' => $pm, 'total_count' => 0, 'total_amount' => 0.0];
                }
                $catPaymentTotals[$pm]->total_count++;
                $catPaymentTotals[$pm]->total_amount += $rowGross;

                $catTotalSales += $rowGross;
                $catTotalReturns += $rowReturn;
                $catTotalHpp += $rowHpp;
                $catHppReturns += $rowHppRet;
                $catItemDiscount += $rowItemDisc;

                $filteredItemsBySale[$sObj->id] = $matchedItems;
                $filteredRowMetricsBySale[$sObj->id] = [
                    'gross' => $rowGross,
                    'return' => $rowReturn,
                    'net' => $rowNet,
                    'hpp' => $rowHpp,
                    'margin' => $rowNet - $rowHpp,
                ];
                $filteredSales->push($sObj);
            }

            $salesList = $filteredSales;
            $totalSales = round($catTotalSales, 2);
            $totalReturns = round($catTotalReturns, 2);
            $netSales = max(0.0, $totalSales - $totalReturns);
            $totalHpp = round($catTotalHpp, 2);
            $hppReturns = round($catHppReturns, 2);
            $totalMargin = $netSales - $totalHpp;
            $marginPercent = $netSales > 0 ? round(($totalMargin / $netSales) * 100, 1) : 0.0;
            $totalTransactions = $salesList->count();
            $totalAdditionalDiscount = round($catAdditionalDiscount, 2);
            $totalItemDiscount = round($catItemDiscount, 2);
            $totalTax = round($catTax, 2);
            $paymentBreakdown = collect($catPaymentTotals);
            $activeSaleDays = $salesList->map(fn (Sale $s): string => $s->sale_date->toDateString())->unique()->count();
            $avgSalesPerDay = round($netSales / $periodDays, 2);
            $avgTransactionValue = $totalTransactions > 0 ? round($netSales / $totalTransactions, 2) : 0.0;
        }

        $selectedCategoryPercentage = $allClassNetSales > 0 ? round(($netSales / $allClassNetSales) * 100, 2) : 0.0;
        $customerOptions = Customer::where('is_active', true)->orderBy('name')->take(200)->get(['id', 'name']);
        $doctorOptions = Doctor::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return compact(
            'branch',
            'startDate',
            'endDate',
            'selectedStaff',
            'selectedShift',
            'productQuery',
            'invoiceQuery',
            'selectedCustomer',
            'selectedDoctor',
            'selectedPaymentMethod',
            'selectedProductClass',
            'selectedProductClassLabel',
            'productClassOptions',
            'allClassNetSales',
            'selectedCategoryPercentage',
            'opClassIds',
            'opGrossSales',
            'opReturns',
            'opNetSales',
            'opHpp',
            'opHppReturns',
            'opMargin',
            'opPercentage',
            'filteredItemsBySale',
            'filteredRowMetricsBySale',
            'customerOptions',
            'doctorOptions',
            'activeTab',
            'isCostLocked',
            'staffOptions',
            'shiftOptions',
            'staffBreakdown',
            'staffDailyBreakdown',
            'productStaffBreakdown',
            'totalSales',
            'totalReturns',
            'totalAdditionalDiscount',
            'totalItemDiscount',
            'totalTax',
            'hppReturns',
            'netSales',
            'returnsBySale',
            'totalHpp',
            'totalMargin',
            'marginPercent',
            'periodDays',
            'activeSaleDays',
            'avgSalesPerDay',
            'avgTransactionValue',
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

    /**
     * @return array<string, mixed>
     */
    private function buildProductSalesData(Request $request, bool $paginate = true): array
    {
        $branchId = TenantContext::getBranchId();
        $branch = TenantContext::getBranch();
        $isCostLocked = AccessControlService::isCostLocked(auth()->user());

        $startDate = (string) $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = (string) $request->input('end_date', now()->toDateString());
        [$startDate, $endDate] = $this->clampReportRange($startDate, $endDate);
        $startTime = trim((string) $request->input('start_time', ''));
        $endTime = trim((string) $request->input('end_time', ''));
        $selectedStaff = trim((string) $request->input('staff', 'all'));
        if ($selectedStaff === '') {
            $selectedStaff = 'all';
        }
        $search = trim((string) $request->input('q', ''));
        $perPage = (int) $request->input('per_page', 25);
        if (! in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        $resolveStaffName = static function (Sale $sale): string {
            $directStaff = trim((string) ($sale->staff_name ?? ''));
            $shiftStaff = trim((string) ($sale->cashierShift?->staff_name ?? ''));
            $cashierName = trim((string) ($sale->cashier?->name ?? ''));
            $name = $directStaff !== '' ? $directStaff : ($shiftStaff !== '' ? $shiftStaff : $cashierName);

            return $name !== '' ? $name : 'Tanpa Nama';
        };

        $periodSales = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->with(['cashier:id,name', 'cashierShift:id,staff_name'])
            ->get(['id', 'user_id', 'cashier_shift_id', 'staff_name', 'sale_date']);

        $staffOptions = $periodSales
            ->map($resolveStaffName)
            ->filter(fn (string $n): bool => $n !== '' && $n !== 'Tanpa Nama')
            ->unique()
            ->sort()
            ->values();

        $filteredSales = $periodSales->filter(function (Sale $s) use ($startTime, $endTime, $selectedStaff, $resolveStaffName): bool {
            if ($selectedStaff !== 'all' && $resolveStaffName($s) !== $selectedStaff) {
                return false;
            }
            $saleHi = $s->sale_date?->format('H:i') ?? '00:00';
            if ($startTime !== '' && $endTime !== '') {
                return $startTime <= $endTime
                    ? ($saleHi >= $startTime && $saleHi <= $endTime)
                    : ($saleHi >= $startTime || $saleHi <= $endTime);
            }
            if ($startTime !== '' && $saleHi < $startTime) {
                return false;
            }
            if ($endTime !== '' && $saleHi > $endTime) {
                return false;
            }

            return true;
        })->values();

        $filteredSaleIds = $filteredSales->pluck('id')->all();
        $staffBySaleId = $filteredSales->mapWithKeys(fn (Sale $s): array => [$s->id => $resolveStaffName($s)]);

        $saleItemsList = $filteredSaleIds !== []
            ? SaleItem::query()
                ->whereIn('sale_id', $filteredSaleIds)
                ->get(['sale_id', 'product_id', 'quantity', 'subtotal', 'cost_price'])
            : collect();

        $saleRows = $saleItemsList
            ->groupBy('product_id')
            ->map(function ($group) use ($staffBySaleId): object {
                $staffList = $group
                    ->pluck('sale_id')
                    ->map(fn ($sid) => (string) ($staffBySaleId->get($sid) ?? ''))
                    ->filter(fn (string $n): bool => $n !== '' && $n !== 'Tanpa Nama')
                    ->unique()
                    ->values()
                    ->implode(', ');

                return (object) [
                    'freq_sales' => $group->pluck('sale_id')->unique()->count(),
                    'qty_sold' => (float) $group->sum('quantity'),
                    'gross_sales' => (float) $group->sum('subtotal'),
                    'gross_cost' => (float) $group->sum(fn ($it): float => (float) $it->quantity * (float) $it->cost_price),
                    'staff_names' => $staffList !== '' ? $staffList : '—',
                ];
            });

        $hasSubFilter = $selectedStaff !== 'all' || $startTime !== '' || $endTime !== '';
        $returnQuery = SaleReturnItem::query()
            ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
            ->leftJoin('sale_items', 'sale_items.id', '=', 'sale_return_items.sale_item_id')
            ->where('sale_returns.branch_id', $branchId)
            ->whereIn('sale_returns.status', ['approved', 'completed'])
            ->whereBetween('sale_returns.return_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        if ($hasSubFilter) {
            $returnQuery->whereIn('sale_returns.sale_id', $filteredSaleIds !== [] ? $filteredSaleIds : [-1]);
        }

        $returnRows = $returnQuery
            ->groupBy('sale_return_items.product_id')
            ->selectRaw('sale_return_items.product_id, SUM(sale_return_items.quantity) as qty_return, SUM(sale_return_items.subtotal) as return_amount, SUM(sale_return_items.quantity * COALESCE(sale_items.cost_price, 0)) as return_cost')
            ->get()
            ->keyBy('product_id');

        $productIds = $saleRows->keys()->merge($returnRows->keys())->unique()->values();

        $stockByProduct = $productIds->isNotEmpty()
            ? ProductBatch::where('branch_id', $branchId)
                ->where('status', 'active')
                ->where('current_stock', '>', 0)
                ->whereIn('product_id', $productIds->all())
                ->selectRaw('product_id, SUM(current_stock) as total_stock')
                ->groupBy('product_id')
                ->pluck('total_stock', 'product_id')
            : collect();

        $productsQuery = Product::with('baseUnit:id,code,name')
            ->whereIn('id', $productIds->isNotEmpty() ? $productIds->all() : [-1]);

        if ($search !== '') {
            $like = '%' . $search . '%';
            $productsQuery->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('barcode', 'like', $like);
            });
        }

        $products = $productsQuery->get()->keyBy('id');

        $allRows = $products->map(function (Product $prod) use ($saleRows, $returnRows, $stockByProduct) {
            $s = $saleRows->get($prod->id);
            $r = $returnRows->get($prod->id);

            $freqSales = (int) ($s->freq_sales ?? 0);
            $qtySold = (float) ($s->qty_sold ?? 0);
            $grossSales = (float) ($s->gross_sales ?? 0);
            $grossCost = (float) ($s->gross_cost ?? 0);
            $staffNames = (string) ($s->staff_names ?? '—');

            $qtyReturn = (float) ($r->qty_return ?? 0);
            $returnAmount = (float) ($r->return_amount ?? 0);
            $returnCost = (float) ($r->return_cost ?? 0);

            $netSales = $grossSales - $returnAmount;
            $netCost = max(0.0, $grossCost - $returnCost);
            $profit = $netSales - $netCost;
            $remainingStock = (float) ($stockByProduct[$prod->id] ?? 0);

            return (object) [
                'product_id' => $prod->id,
                'name' => $prod->name,
                'code' => $prod->code,
                'unit_name' => $prod->baseUnit->name ?? ($prod->baseUnit->code ?? 'PCS'),
                'staff_names' => $staffNames,
                'freq_sales' => $freqSales,
                'qty_sold' => $qtySold,
                'gross_sales' => $grossSales,
                'qty_return' => $qtyReturn,
                'return_amount' => $returnAmount,
                'net_sales' => $netSales,
                'net_cost' => $netCost,
                'profit' => $profit,
                'remaining_stock' => $remainingStock,
            ];
        })->sortByDesc('gross_sales')->values();

        $summary = [
            'total_products' => $allRows->count(),
            'total_gross_sales' => (float) $allRows->sum('gross_sales'),
            'total_return_amount' => (float) $allRows->sum('return_amount'),
            'total_net_sales' => (float) $allRows->sum('net_sales'),
            'total_net_cost' => (float) $allRows->sum('net_cost'),
            'total_profit' => (float) $allRows->sum('profit'),
        ];

        $rows = $allRows;
        if ($paginate) {
            $page = max(1, (int) $request->input('page', 1));
            $rows = new \Illuminate\Pagination\LengthAwarePaginator(
                $allRows->forPage($page, $perPage)->values(),
                $allRows->count(),
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
        }

        return compact(
            'branch',
            'startDate',
            'endDate',
            'startTime',
            'endTime',
            'selectedStaff',
            'staffOptions',
            'search',
            'perPage',
            'rows',
            'summary',
            'isCostLocked'
        );
    }

    public function productSales(Request $request): View
    {
        return view('modules.reporting.product_sales', $this->buildProductSalesData($request, true));
    }

    public function exportProductSalesExcel(Request $request): Response
    {
        $data = $this->buildProductSalesData($request, false);
        $branchSlug = Str::slug($data['branch']->name ?? 'apotek');
        $filename = "Laporan-Penjualan-Per-Produk-{$branchSlug}-{$data['startDate']}-sd-{$data['endDate']}.xls";

        return response()
            ->view('modules.reporting.product_sales_excel', $data)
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
        $workShifts = WorkShift::ensureDefaults($tenantId)->where('is_active', true)->values();
        $selectedBranchId = $request->input('branch_id', 'all');
        $selectedShiftId = $request->input('shift_id', 'all');
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        [$startDate, $endDate] = $this->clampReportRange($startDate, $endDate);
        $startTime = trim((string) $request->input('start_time', ''));
        $endTime = trim((string) $request->input('end_time', ''));

        $filterTimeStart = null;
        $filterTimeEnd = null;
        $selectedShiftLabel = 'Semua Jam Shift';

        if ($selectedShiftId !== 'all' && $selectedShiftId !== 'custom') {
            $matchedWs = $workShifts->firstWhere('id', (int) $selectedShiftId);
            if ($matchedWs) {
                $filterTimeStart = $matchedWs->start_time;
                $filterTimeEnd = $matchedWs->end_time;
                $selectedShiftLabel = $matchedWs->label;
            }
        } elseif ($startTime !== '' && $endTime !== '') {
            $filterTimeStart = $startTime;
            $filterTimeEnd = $endTime;
            $selectedShiftId = 'custom';
            $selectedShiftLabel = "Jam {$startTime} - {$endTime}";
        }

        $salesList = Sale::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->where('status', 'completed')
            ->whereBetween('sale_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
            ->with(['cashier', 'cashierShift', 'branch', 'customer', 'items.product.productClass'])
            ->latest('sale_date')
            ->get();

        if ($filterTimeStart && $filterTimeEnd) {
            $salesList = $salesList->filter(function ($s) use ($filterTimeStart, $filterTimeEnd, $selectedShiftId, $selectedShiftLabel) {
                // Prioritize actual shift recorded from clock-in handoff when filtering by a named shift
                if ($selectedShiftId !== 'custom' && ! empty($s->work_shift_name)) {
                    return $s->work_shift_name === $selectedShiftLabel;
                }

                $t = $s->sale_date->format('H:i');
                if ($filterTimeStart <= $filterTimeEnd) {
                    return $t >= $filterTimeStart && $t < $filterTimeEnd;
                }

                // Overnight shift (e.g. 21:00 - 07:00)
                return $t >= $filterTimeStart || $t < $filterTimeEnd;
            })->values();
        }

        $returnsBySale = SaleReturn::withoutGlobalScopes()
            ->whereIn('status', ['approved', 'completed'])
            ->whereIn('sale_id', $salesList->pluck('id'))
            ->select('sale_id', DB::raw('SUM(total_amount) as refunded_total'))
            ->groupBy('sale_id')
            ->pluck('refunded_total', 'sale_id');

        $hppBySale = $salesList->isNotEmpty()
            ? SaleItem::whereIn('sale_id', $salesList->pluck('id'))
                ->select('sale_id', DB::raw('SUM(quantity * cost_price) as total_hpp'))
                ->groupBy('sale_id')
                ->pluck('total_hpp', 'sale_id')
            : collect();

        $opClassIds = $this->resolveOpClassIds($tenantId);
        $opBonusTiers = $this->getKpiOpBonusTiers($tenantId);
        $returnItemsBySaleItem = $salesList->isNotEmpty()
            ? SaleReturnItem::query()
                ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                ->whereIn('sale_returns.status', ['approved', 'completed'])
                ->whereIn('sale_returns.sale_id', $salesList->pluck('id'))
                ->whereNotNull('sale_return_items.sale_item_id')
                ->groupBy('sale_return_items.sale_item_id')
                ->select(
                    'sale_return_items.sale_item_id',
                    DB::raw('SUM(sale_return_items.quantity) as ret_qty'),
                    DB::raw('SUM(sale_return_items.subtotal) as ret_amount')
                )
                ->get()
                ->keyBy('sale_item_id')
            : collect();

        $netSalesList = $salesList->map(function ($s) use ($returnsBySale, $hppBySale, $returnItemsBySaleItem, $opClassIds) {
            $refunded = (float) ($returnsBySale[$s->id] ?? 0);
            $netTotal = max(0.0, (float) $s->grand_total - $refunded);
            $hppTotal = (float) ($hppBySale[$s->id] ?? 0);
            $directStaff = trim((string) ($s->staff_name ?? ''));
            $shiftStaff = trim((string) ($s->cashierShift?->staff_name ?? ''));
            $s->staff_display_name = $directStaff !== '' ? $directStaff : ($shiftStaff !== '' ? $shiftStaff : ($s->cashier->name ?? 'Kasir'));
            $s->net_grand_total = $netTotal;
            $s->hpp_total = $hppTotal;
            $s->margin_total = $netTotal - $hppTotal;
            $s->is_fully_refunded = $refunded >= (float) $s->grand_total && (float) $s->grand_total > 0;

            $saleGross = (float) $s->grand_total;
            $saleRawSubtotal = (float) $s->subtotal;
            $saleScale = $saleRawSubtotal > 0 ? ($saleGross / $saleRawSubtotal) : 1.0;
            $itemRetSum = (float) $s->items->sum(fn ($it): float => (float) ($returnItemsBySaleItem[$it->id]->ret_amount ?? 0));
            $unmappedRet = max(0.0, $refunded - $itemRetSum);

            $opOmzet = 0.0;
            $opHpp = 0.0;
            $opQty = 0.0;
            $hasOp = false;

            foreach ($s->items as $it) {
                $pcId = $it->product?->product_class_id;
                if ($pcId === null || ! in_array((int) $pcId, $opClassIds, true)) {
                    continue;
                }
                $hasOp = true;
                $itGross = round((float) $it->subtotal * $saleScale, 2);
                $itRet = (float) ($returnItemsBySaleItem[$it->id]->ret_amount ?? 0);
                if ($unmappedRet > 0 && $saleGross > 0) {
                    $itRet += round($unmappedRet * ($itGross / $saleGross), 2);
                }
                $itRetQty = (float) ($returnItemsBySaleItem[$it->id]->ret_qty ?? 0);
                $opOmzet += max(0.0, $itGross - $itRet);
                $opHpp += round((float) $it->quantity * (float) $it->cost_price, 2);
                $opQty += max(0.0, (float) $it->quantity - $itRetQty);
            }

            $s->op_omzet = round($opOmzet, 2);
            $s->op_hpp = round($opHpp, 2);
            $s->op_margin = round($opOmzet - $opHpp, 2);
            $s->op_qty = round($opQty, 2);
            $s->has_op = $hasOp;

            return $s;
        })->filter(fn ($s) => ! $s->is_fully_refunded)->values();

        $totalOmzet = (float) $netSalesList->sum('net_grand_total');
        $totalHpp = (float) $netSalesList->sum('hpp_total');
        $totalMargin = $totalOmzet - $totalHpp;
        $overallMarginPct = $totalOmzet > 0 ? round(($totalMargin / $totalOmzet) * 100, 1) : 0.0;
        $totalOpOmzet = round((float) $netSalesList->sum('op_omzet'), 2);
        $totalOpHpp = round((float) $netSalesList->sum('op_hpp'), 2);
        $totalOpMargin = round($totalOpOmzet - $totalOpHpp, 2);
        $overallOpPct = $totalOmzet > 0 ? round(($totalOpOmzet / $totalOmzet) * 100, 2) : 0.0;
        $hasOpProducts = $opClassIds !== [];
        $totalTrx = $netSalesList->count();
        $overallUnitCost = $totalTrx > 0 ? ($totalOmzet / $totalTrx) : 0.0;

        $cashierSummary = $netSalesList
            ->groupBy(fn ($s) => strtolower($s->staff_display_name).'|'.($s->branch_id ?? 0))
            ->map(function ($group) use ($totalOmzet, $opBonusTiers) {
                $first = $group->first();
                $omzet = (float) $group->sum('net_grand_total');
                $hpp = (float) $group->sum('hpp_total');
                $margin = $omzet - $hpp;
                $marginPct = $omzet > 0 ? round(($margin / $omzet) * 100, 1) : 0.0;
                $trx = $group->count();
                $cash = (float) $group->where('payment_method', 'cash')->sum('net_grand_total');
                $qris = (float) $group->where('payment_method', 'qris')->sum('net_grand_total');
                $other = max(0, $omzet - $cash - $qris);
                $unitCost = $trx > 0 ? ($omzet / $trx) : 0.0;

                $opOmzet = round((float) $group->sum('op_omzet'), 2);
                $opHpp = round((float) $group->sum('op_hpp'), 2);
                $opMargin = round($opOmzet - $opHpp, 2);
                $opMarginPct = $opOmzet > 0 ? round(($opMargin / $opOmzet) * 100, 1) : 0.0;
                $opPct = $omzet > 0 ? round(($opOmzet / $omzet) * 100, 2) : 0.0;
                $opQty = round((float) $group->sum('op_qty'), 2);
                $opTrxCount = $group->where('has_op', true)->count();
                $tierMatch = $this->resolveOpBonusTier($opPct, $opBonusTiers);

                return [
                    'cashier_name' => $first->staff_display_name,
                    'branch_name' => $first->branch->name ?? '-',
                    'trx_count' => $trx,
                    'cash_total' => $cash,
                    'qris_total' => $qris,
                    'other_total' => $other,
                    'total_omzet' => $omzet,
                    'total_hpp' => $hpp,
                    'total_margin' => $margin,
                    'margin_pct' => $marginPct,
                    'op_trx_count' => $opTrxCount,
                    'op_qty' => $opQty,
                    'op_omzet' => $opOmzet,
                    'op_hpp' => $opHpp,
                    'op_margin' => $opMargin,
                    'op_margin_pct' => $opMarginPct,
                    'op_pct' => $opPct,
                    'op_bonus_tier' => $tierMatch['label'],
                    'op_bonus' => $tierMatch['bonus'],
                    'avg_basket' => $unitCost,
                    'unit_cost' => $unitCost,
                    'share_pct' => $totalOmzet > 0 ? round(($omzet / $totalOmzet) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('total_omzet')
            ->values();

        $totalOpBonus = round((float) $cashierSummary->sum('op_bonus'), 2);

        $unitCostDailyRows = $netSalesList
            ->groupBy(fn ($s) => $s->sale_date->toDateString().'|'.strtolower($s->staff_display_name).'|'.($s->branch_id ?? 0))
            ->map(function ($group) {
                $first = $group->first();
                $rev = (float) $group->sum('net_grand_total');
                $hpp = (float) $group->sum('hpp_total');
                $margin = $rev - $hpp;
                $cnt = $group->count();

                return [
                    'date' => $first->sale_date->toDateString(),
                    'sales_name' => $first->staff_display_name,
                    'branch_name' => $first->branch->name ?? '-',
                    'total_revenue' => $rev,
                    'total_hpp' => $hpp,
                    'total_margin' => $margin,
                    'margin_pct' => $rev > 0 ? round(($margin / $rev) * 100, 1) : 0.0,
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
                $hpp = (float) $group->sum('hpp_total');
                $margin = $omzet - $hpp;
                $trx = $group->count();

                return [
                    'branch_name' => $first->branch->name ?? '-',
                    'branch_code' => $first->branch->code ?? '-',
                    'trx_count' => $trx,
                    'total_omzet' => $omzet,
                    'total_hpp' => $hpp,
                    'total_margin' => $margin,
                    'margin_pct' => $omzet > 0 ? round(($margin / $omzet) * 100, 1) : 0.0,
                    'unit_cost' => $trx > 0 ? ($omzet / $trx) : 0.0,
                    'share_pct' => $totalOmzet > 0 ? round(($omzet / $totalOmzet) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('total_omzet')
            ->values();

        $dailySaleDetails = $netSalesList->map(function ($s) {
            $itemParts = $s->items->map(function ($item) {
                $name = $item->product->name ?? 'Obat';
                $qty = rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.');

                return "{$name} ({$qty})";
            });
            $itemsSummary = $itemParts->take(3)->implode(', ');
            if ($itemParts->count() > 3) {
                $itemsSummary .= ' +'.($itemParts->count() - 3).' item lainnya';
            }

            $rev = (float) $s->net_grand_total;
            $hpp = (float) $s->hpp_total;
            $margin = (float) $s->margin_total;

            return [
                'date_str' => $s->sale_date->toDateString(),
                'date_formatted' => $s->sale_date->format('d/m/Y'),
                'time_str' => $s->sale_date->format('H:i'),
                'invoice_number' => $s->invoice_number,
                'cashier_name' => $s->staff_display_name,
                'branch_name' => $s->branch->name ?? '-',
                'customer_name' => $s->customer->name ?? 'Pelanggan Umum',
                'is_member' => (bool) $s->customer_id,
                'member_level' => $s->customer->member_level ?? null,
                'member_code' => $s->customer->code ?? null,
                'payment_method' => strtoupper((string) ($s->payment_method ?? 'CASH')),
                'items_summary' => $itemsSummary !== '' ? $itemsSummary : '-',
                'notes' => $s->notes,
                'revenue' => $rev,
                'hpp' => $hpp,
                'margin' => $margin,
                'margin_pct' => $rev > 0 ? round(($margin / $rev) * 100, 1) : 0.0,
            ];
        })->values();

        $shiftSummary = $netSalesList
            ->groupBy(function ($s) use ($workShifts) {
                if (! empty($s->work_shift_name)) {
                    return $s->work_shift_name;
                }

                $t = $s->sale_date->format('H:i');
                foreach ($workShifts as $ws) {
                    $inRange = $ws->start_time <= $ws->end_time
                        ? ($t >= $ws->start_time && $t < $ws->end_time)
                        : ($t >= $ws->start_time || $t < $ws->end_time);
                    if ($inRange) {
                        return $ws->label;
                    }
                }

                return 'Di Luar Jam Shift';
            })
            ->map(function ($group, $shiftLabel) use ($totalOmzet) {
                $omzet = (float) $group->sum('net_grand_total');
                $hpp = (float) $group->sum('hpp_total');
                $margin = $omzet - $hpp;
                $trx = $group->count();

                return [
                    'shift_label' => $shiftLabel,
                    'trx_count' => $trx,
                    'total_omzet' => $omzet,
                    'total_hpp' => $hpp,
                    'total_margin' => $margin,
                    'margin_pct' => $omzet > 0 ? round(($margin / $omzet) * 100, 1) : 0.0,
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
            'workShifts',
            'selectedBranchId',
            'selectedBranchName',
            'selectedShiftId',
            'selectedShiftLabel',
            'startDate',
            'endDate',
            'startTime',
            'endTime',
            'totalOmzet',
            'totalHpp',
            'totalMargin',
            'overallMarginPct',
            'totalOpOmzet',
            'totalOpHpp',
            'totalOpMargin',
            'overallOpPct',
            'hasOpProducts',
            'opBonusTiers',
            'totalOpBonus',
            'totalTrx',
            'overallUnitCost',
            'cashierSummary',
            'unitCostDailyRows',
            'branchSummary',
            'shiftSummary',
            'dailySaleDetails'
        );
    }

    /** @return array<int, array{min_pct: float, max_pct: ?float, bonus: float, label: string}> */
    private function defaultKpiOpBonusTiers(): array
    {
        return [
            ['min_pct' => 27.00, 'max_pct' => 30.00, 'bonus' => 50000.0, 'label' => '27% - 30%'],
            ['min_pct' => 30.01, 'max_pct' => 35.00, 'bonus' => 100000.0, 'label' => '30,01% - 35%'],
            ['min_pct' => 35.01, 'max_pct' => 40.00, 'bonus' => 150000.0, 'label' => '35,01% - 40%'],
            ['min_pct' => 40.01, 'max_pct' => null, 'bonus' => 175000.0, 'label' => '>= 40,01%'],
        ];
    }

    /** @return array<int, array{min_pct: float, max_pct: ?float, bonus: float, label: string}> */
    private function getKpiOpBonusTiers(int $tenantId): array
    {
        $raw = PharmacySetting::getValue($tenantId, 'kpi_op_bonus_tiers');
        if (! $raw) {
            return $this->defaultKpiOpBonusTiers();
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || count($decoded) === 0) {
            return $this->defaultKpiOpBonusTiers();
        }

        return collect($decoded)
            ->map(function ($row): array {
                $min = round((float) ($row['min_pct'] ?? 0), 2);
                $max = isset($row['max_pct']) && $row['max_pct'] !== '' && $row['max_pct'] !== null
                    ? round((float) $row['max_pct'], 2)
                    : null;
                $bonus = round(max(0.0, (float) ($row['bonus'] ?? 0)), 2);
                $minFmt = str_replace('.', ',', rtrim(rtrim(number_format($min, 2, '.', ''), '0'), '.'));
                $maxFmt = $max !== null ? str_replace('.', ',', rtrim(rtrim(number_format($max, 2, '.', ''), '0'), '.')) : null;
                $label = $maxFmt !== null ? "{$minFmt}% - {$maxFmt}%" : ">= {$minFmt}%";

                return [
                    'min_pct' => $min,
                    'max_pct' => $max,
                    'bonus' => $bonus,
                    'label' => $label,
                ];
            })
            ->sortBy('min_pct')
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{min_pct: float, max_pct: ?float, bonus: float, label: string}>  $tiers
     * @return array{label: string, bonus: float}
     */
    private function resolveOpBonusTier(float $opPct, array $tiers): array
    {
        $sorted = collect($tiers)->sortByDesc('min_pct')->values();

        foreach ($sorted as $tier) {
            $min = (float) $tier['min_pct'];
            $max = $tier['max_pct'];
            if ($opPct + 0.0001 >= $min && ($max === null || $opPct - 0.0001 <= (float) $max)) {
                return [
                    'label' => (string) $tier['label'],
                    'bonus' => (float) $tier['bonus'],
                ];
            }
        }

        $lowestMin = (float) (collect($tiers)->min('min_pct') ?? 27.0);
        $lowestFmt = str_replace('.', ',', rtrim(rtrim(number_format($lowestMin, 2, '.', ''), '0'), '.'));

        return [
            'label' => "Belum Capai (< {$lowestFmt}%)",
            'bonus' => 0.0,
        ];
    }

    public function updateKpiBonusTiers(Request $request)
    {
        $user = auth()->user();
        $canViewAll = (bool) ($user?->is_super_admin || $user?->hasPermissionToAccessAllBranches());
        abort_unless($canViewAll, 403, 'Hanya Owner yang dapat mengubah skema bonus KPI.');

        $tenantId = TenantContext::getTenantId();

        if ($request->boolean('reset_default')) {
            PharmacySetting::setValue($tenantId, 'kpi_op_bonus_tiers', null);

            return back()->with('success', 'Skema tier bonus OP dikembalikan ke default.');
        }

        $validated = $request->validate([
            'tiers' => ['required', 'array', 'min:1', 'max:10'],
            'tiers.*.min_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'tiers.*.max_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tiers.*.bonus' => ['required', 'numeric', 'min:0'],
        ]);

        $clean = collect($validated['tiers'])
            ->map(fn (array $t): array => [
                'min_pct' => round((float) $t['min_pct'], 2),
                'max_pct' => isset($t['max_pct']) && $t['max_pct'] !== '' && $t['max_pct'] !== null ? round((float) $t['max_pct'], 2) : null,
                'bonus' => round((float) $t['bonus'], 2),
            ])
            ->sortBy('min_pct')
            ->values()
            ->all();

        PharmacySetting::setValue($tenantId, 'kpi_op_bonus_tiers', json_encode($clean));

        return back()->with('success', 'Skema tier bonus OP berhasil disimpan.');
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
        [$startDate, $endDate] = $this->clampReportRange($startDate, $endDate);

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

        // Deduct completed/approved refunds/returns once per sale_id and exclude full refunds
        $returnsBySale = SaleReturn::withoutGlobalScopes()
            ->whereIn('status', ['approved', 'completed'])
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
        [$startDate, $endDate] = $this->clampReportRange($startDate, $endDate);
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

    public function cashFlow(Request $request): View
    {
        $data = $this->buildCashFlowData($request);

        return view('modules.reporting.cash_flow', $data);
    }

    public function exportCashFlowExcel(Request $request): Response
    {
        $data = $this->buildCashFlowData($request, true);
        $branch = $data['activeBranch'];
        $branchSlug = Str::slug($branch instanceof Branch ? $branch->name : 'apotek');
        $filename = "Laporan-Arus-Kas-{$branchSlug}-{$data['startDate']}-sd-{$data['endDate']}.xls";

        return response()
            ->view('modules.reporting.cash_flow_excel', $data)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->header('Cache-Control', 'max-age=0');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCashFlowData(Request $request, bool $forExport = false): array
    {
        $branchId = TenantContext::getBranchId();
        $activeBranch = Branch::find($branchId);

        $startDate = trim((string) $request->query('start_date', now()->toDateString()));
        $endDate = trim((string) $request->query('end_date', now()->toDateString()));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = now()->toDateString();
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = now()->toDateString();
        }
        if ($endDate < $startDate) {
            $endDate = $startDate;
        }
        [$startDate, $endDate] = $this->clampReportRange($startDate, $endDate);

        $startAt = "{$startDate} 00:00:00";
        $endAt = "{$endDate} 23:59:59";

        // 0. Hitung Saldo Awal sebelum $startDate
        $priorCashSales = (float) Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('payment_method', '!=', 'credit')
            ->where('sale_date', '<', $startAt)
            ->sum('grand_total');
        $priorReceivables = (float) SaleReceivablePayment::where('branch_id', $branchId)
            ->where('payment_date', '<', $startDate)
            ->sum('amount');
        $priorCashPurchases = (float) PurchaseInvoice::where('branch_id', $branchId)
            ->where('payment_type', 'tunai')
            ->where('invoice_date', '<', $startDate)
            ->sum('grand_total');
        $priorSupplierPayments = (float) SupplierPayment::where('branch_id', $branchId)
            ->where('payment_date', '<', $startDate)
            ->sum('amount');
        $priorCashReturns = (float) SaleReturn::where('branch_id', $branchId)
            ->whereIn('status', ['approved', 'completed'])
            ->where('refund_method', 'cash')
            ->where('return_date', '<', $startDate)
            ->sum('total_amount');

        $expenseAccountIds = ChartOfAccount::where('category', 'expense')
            ->where('code', '!=', '5-1001')
            ->where('code', 'not like', '5-%')
            ->pluck('id')
            ->all();

        $priorExpenses = empty($expenseAccountIds)
            ? 0.0
            : (float) JournalEntryLine::whereIn('chart_of_account_id', $expenseAccountIds)
                ->where('debit', '>', 0)
                ->whereHas('entry', fn ($q) => $q->where('branch_id', $branchId)->where('entry_date', '<', $startDate))
                ->sum('debit');

        $openingBalance = ($priorCashSales + $priorReceivables) - ($priorExpenses + $priorCashPurchases + $priorSupplierPayments + $priorCashReturns);

        // 1. Uang Masuk: Penjualan Tunai & Non-Tunai
        $salesBase = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', [$startAt, $endAt]);

        $cashSalesTotal = (float) (clone $salesBase)->where('payment_method', 'cash')->sum('grand_total');
        $nonCashSalesTotal = (float) (clone $salesBase)->whereIn('payment_method', ['qris', 'debit', 'transfer'])->sum('grand_total');

        // 2. Uang Masuk: Pelunasan Piutang Pelanggan
        $receivablesBase = SaleReceivablePayment::where('branch_id', $branchId)
            ->whereBetween('payment_date', [$startDate, $endDate]);

        $cashReceivableTotal = (float) (clone $receivablesBase)->where('payment_method', 'cash')->sum('amount');
        $nonCashReceivableTotal = (float) (clone $receivablesBase)->where('payment_method', '!=', 'cash')->sum('amount');

        // 3. Uang Keluar: Biaya Operasional (akun beban 6-xxxx cabang aktif)
        $expenseQuery = empty($expenseAccountIds)
            ? null
            : JournalEntryLine::with(['entry.user', 'account'])
                ->whereIn('chart_of_account_id', $expenseAccountIds)
                ->where('debit', '>', 0)
                ->whereHas('entry', function ($q) use ($branchId, $startDate, $endDate): void {
                    $q->where('branch_id', $branchId)
                        ->whereBetween('entry_date', [$startDate, $endDate]);
                });

        $expenseTotal = $expenseQuery ? (float) (clone $expenseQuery)->sum('debit') : 0.0;

        // 4. Uang Keluar: Pembelian PBF Tunai & Pembayaran Hutang PBF
        $cashPurchaseBase = PurchaseInvoice::where('branch_id', $branchId)
            ->where('payment_type', 'tunai')
            ->whereBetween('invoice_date', [$startDate, $endDate]);
        $cashPurchaseTotal = (float) (clone $cashPurchaseBase)->sum('grand_total');

        $supplierPayBase = SupplierPayment::where('branch_id', $branchId)
            ->whereBetween('payment_date', [$startDate, $endDate]);
        $supplierPayTotal = (float) (clone $supplierPayBase)->sum('amount');

        $pbfOutTotal = $cashPurchaseTotal + $supplierPayTotal;

        // 5. Uang Keluar: Retur Penjualan Tunai
        $cashReturnQuery = SaleReturn::where('branch_id', $branchId)
            ->whereIn('status', ['approved', 'completed'])
            ->where('refund_method', 'cash')
            ->whereBetween('return_date', [$startDate, $endDate]);
        $cashReturnTotal = (float) (clone $cashReturnQuery)->sum('total_amount');

        $totalCashIn = $cashSalesTotal + $cashReceivableTotal;
        $totalNonCashIn = $nonCashSalesTotal + $nonCashReceivableTotal;
        $totalInflow = $totalCashIn + $totalNonCashIn;
        $totalOutflow = $expenseTotal + $pbfOutTotal + $cashReturnTotal;
        $netCashFlow = $totalInflow - $totalOutflow;

        // 6. Rekap Shift Kasir di periode ini
        $shifts = CashierShift::with('cashier:id,name')
            ->where('branch_id', $branchId)
            ->whereBetween('started_at', [$startAt, $endAt])
            ->latest('started_at')
            ->limit(20)
            ->get();

        // 7. Gabungan rincian aliran kas operasional (maks. 60 terbaru)
        $entries = collect();

        $rowLimit = $forExport ? 500 : 60;
        $salesLimit = $forExport ? 300 : 30;
        $otherLimit = $forExport ? 200 : 25;

        (clone $salesBase)
            ->where('payment_method', '!=', 'credit')
            ->with('cashier:id,name')
            ->latest('sale_date')
            ->limit($salesLimit)
            ->get(['id', 'invoice_number', 'sale_date', 'payment_method', 'grand_total', 'user_id'])
            ->each(function (Sale $s) use ($entries): void {
                $isCash = $s->payment_method === 'cash';
                $entries->push([
                    'time' => $s->sale_date->format('d/m H:i'),
                    'sort_key' => $s->sale_date->timestamp,
                    'direction' => 'in',
                    'is_cash' => $isCash,
                    'badge' => $isCash ? 'MASUK • Tunai' : 'MASUK • '.strtoupper((string) $s->payment_method),
                    'description' => 'Penjualan '.$s->invoice_number,
                    'staff' => $s->cashier->name ?? '-',
                    'amount' => (float) $s->grand_total,
                ]);
            });

        (clone $receivablesBase)
            ->with(['sale:id,invoice_number', 'user:id,name'])
            ->latest('id')
            ->limit(20)
            ->get()
            ->each(function (SaleReceivablePayment $p) use ($entries): void {
                $isCash = $p->payment_method === 'cash';
                $sale = $p->sale;
                $inv = $sale instanceof Sale ? $sale->invoice_number : '-';
                $entries->push([
                    'time' => $p->created_at ? $p->created_at->format('d/m H:i') : '-',
                    'sort_key' => $p->created_at ? $p->created_at->timestamp : 0,
                    'direction' => 'in',
                    'is_cash' => $isCash,
                    'badge' => $isCash ? 'MASUK • Piutang Tunai' : 'MASUK • Piutang '.strtoupper((string) $p->payment_method),
                    'description' => 'Pelunasan Piutang '.$inv,
                    'staff' => $p->user->name ?? '-',
                    'amount' => (float) $p->amount,
                ]);
            });

        if ($expenseQuery) {
            (clone $expenseQuery)
                ->latest('id')
                ->limit($otherLimit)
                ->get()
                ->each(function (JournalEntryLine $line) use ($entries): void {
                    $entry = $line->entry;
                    $account = $line->account;
                    $accName = $account instanceof ChartOfAccount ? $account->name : 'Biaya Operasional';
                    $entryDesc = $entry instanceof JournalEntry ? $entry->description : $accName;
                    $desc = trim((string) ($line->memo ?: $entryDesc));
                    $entryUser = $entry instanceof JournalEntry ? $entry->user : null;
                    $staffName = $entryUser instanceof User ? $entryUser->name : '-';
                    $entries->push([
                        'time' => ($entry instanceof JournalEntry && $entry->created_at) ? $entry->created_at->format('d/m H:i') : '-',
                        'sort_key' => ($entry instanceof JournalEntry && $entry->created_at) ? $entry->created_at->timestamp : 0,
                        'direction' => 'out',
                        'is_cash' => true,
                        'badge' => 'KELUAR • Biaya',
                        'description' => $accName.' — '.$desc,
                        'staff' => $staffName,
                        'amount' => (float) $line->debit,
                    ]);
                });
        }

        (clone $cashPurchaseBase)
            ->with(['supplier:id,name', 'user:id,name'])
            ->latest('id')
            ->limit(20)
            ->get()
            ->each(function (PurchaseInvoice $inv) use ($entries): void {
                $sup = $inv->supplier;
                $supName = $sup instanceof Supplier ? $sup->name : 'PBF';
                $u = $inv->user;
                $staffName = $u instanceof User ? $u->name : '-';
                $entries->push([
                    'time' => $inv->created_at ? $inv->created_at->format('d/m H:i') : '-',
                    'sort_key' => $inv->created_at ? $inv->created_at->timestamp : 0,
                    'direction' => 'out',
                    'is_cash' => true,
                    'badge' => 'KELUAR • Belanja Tunai',
                    'description' => 'Faktur Tunai '.$inv->supplier_invoice_number.' ('.$supName.')',
                    'staff' => $staffName,
                    'amount' => (float) $inv->grand_total,
                ]);
            });

        (clone $supplierPayBase)
            ->with(['supplier:id,name', 'user:id,name'])
            ->latest('id')
            ->limit(20)
            ->get()
            ->each(function (SupplierPayment $sp) use ($entries): void {
                $sup = $sp->supplier;
                $supName = $sup instanceof Supplier ? $sup->name : 'PBF';
                $u = $sp->user;
                $staffName = $u instanceof User ? $u->name : '-';
                $entries->push([
                    'time' => $sp->created_at ? $sp->created_at->format('d/m H:i') : '-',
                    'sort_key' => $sp->created_at ? $sp->created_at->timestamp : 0,
                    'direction' => 'out',
                    'is_cash' => $sp->payment_method === 'cash',
                    'badge' => 'KELUAR • Bayar PBF',
                    'description' => 'Pelunasan Hutang '.$sp->payment_number.' ('.$supName.')',
                    'staff' => $staffName,
                    'amount' => (float) $sp->amount,
                ]);
            });

        (clone $cashReturnQuery)
            ->with(['cashier:id,name'])
            ->latest('id')
            ->limit(15)
            ->get()
            ->each(function (SaleReturn $ret) use ($entries): void {
                $entries->push([
                    'time' => $ret->created_at ? $ret->created_at->format('d/m H:i') : '-',
                    'sort_key' => $ret->created_at ? $ret->created_at->timestamp : 0,
                    'direction' => 'out',
                    'is_cash' => true,
                    'badge' => 'KELUAR • Retur Tunai',
                    'description' => 'Retur '.$ret->return_number.' ('.$ret->reason.')',
                    'staff' => $ret->cashier->name ?? '-',
                    'amount' => (float) $ret->total_amount,
                ]);
            });

        $cashEntries = $entries->sortBy('sort_key')->take($rowLimit)->values();
        $runningBalance = $openingBalance;
        $cashEntries = $cashEntries->map(function (array $row) use (&$runningBalance): array {
            $debet = $row['direction'] === 'in' ? (float) $row['amount'] : 0.0;
            $kredit = $row['direction'] === 'out' ? (float) $row['amount'] : 0.0;
            $runningBalance += ($debet - $kredit);
            $row['bukti'] = $row['direction'] === 'in'
                ? ($row['is_cash'] ? 'KM' : 'KM (Non-Tunai)')
                : 'KK';
            $row['debet'] = $debet;
            $row['kredit'] = $kredit;
            $row['saldo'] = $runningBalance;

            return $row;
        });
        $endingBalance = $openingBalance + $netCashFlow;

        return compact(
            'activeBranch',
            'startDate',
            'endDate',
            'openingBalance',
            'endingBalance',
            'totalCashIn',
            'totalNonCashIn',
            'totalInflow',
            'totalOutflow',
            'netCashFlow',
            'cashSalesTotal',
            'cashReceivableTotal',
            'nonCashSalesTotal',
            'nonCashReceivableTotal',
            'expenseTotal',
            'pbfOutTotal',
            'cashReturnTotal',
            'shifts',
            'cashEntries'
        );
    }
}
