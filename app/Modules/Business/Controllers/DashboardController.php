<?php

namespace App\Modules\Business\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Business\Models\SalesTarget;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $tenant = TenantContext::getTenant();
        $activeBranch = TenantContext::getBranch();

        // Accessible branches for branch switcher
        $availableBranches = $user->is_super_admin || $user->hasPermissionToAccessAllBranches()
            ? Branch::where('is_active', true)->get()
            : $user->branches()->where('is_active', true)->get();

        // Summary counts
        $totalBranches = Branch::count();
        $totalSuppliers = Supplier::count();
        $totalCustomers = Customer::count();
        $totalDoctors = Doctor::count();
        $totalPharmacists = Pharmacist::count();

        // Check active cashier shift for current user
        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest()
            ->first();

        // Today's operational data
        $today = now()->toDateString();
        $todaySalesCount = Sale::whereDate('sale_date', $today)->where('status', 'completed')->count();
        $todaySalesAmount = Sale::whereDate('sale_date', $today)->where('status', 'completed')->sum('grand_total');
        $todayPrescriptionsCount = Prescription::whereDate('prescription_date', $today)->count();

        // Recent 5 sales
        $recentSales = Sale::with(['customer', 'cashier'])
            ->latest('id')
            ->take(5)
            ->get();

        // Low stock alerts (stock <= min_stock)
        $lowStockProducts = Product::where('is_active', true)
            ->with(['batches' => function ($q) {
                $q->where('status', 'active');
            }])
            ->get()
            ->filter(fn ($p) => $p->total_stock <= $p->min_stock)
            ->take(5);

        // Near-Expiry Batches (< 90 days)
        $nearExpiryBatches = ProductBatch::with('product')
            ->where('current_stock', '>', 0)
            ->whereDate('expired_date', '<=', now()->addDays(90))
            ->orderBy('expired_date', 'asc')
            ->take(5)
            ->get();

        // Target Bulanan & Lomba Cabang (month berjalan)
        $monthKey = now()->format('Y-m');
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();
        $activeTargets = SalesTarget::where('month', $monthKey)->get()->keyBy('branch_id');
        $monthSalesByBranch = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$monthStart, $monthEnd])
            ->get()
            ->groupBy('branch_id');

        $branchTargetScoreboard = $availableBranches->map(function ($b) use ($activeTargets, $monthSalesByBranch) {
            $t = (float) ($activeTargets->get($b->id)->target_amount ?? 0);
            $act = (float) $monthSalesByBranch->get($b->id, collect())->sum('grand_total');

            return [
                'branch' => $b,
                'target' => $t,
                'actual' => $act,
                'pct' => $t > 0 ? round(($act / $t) * 100, 1) : 0,
            ];
        })->sortByDesc('pct')->values();

        return view('dashboard', compact(
            'user',
            'tenant',
            'activeBranch',
            'availableBranches',
            'totalBranches',
            'totalSuppliers',
            'totalCustomers',
            'totalDoctors',
            'totalPharmacists',
            'activeShift',
            'todaySalesCount',
            'todaySalesAmount',
            'todayPrescriptionsCount',
            'recentSales',
            'lowStockProducts',
            'nearExpiryBatches',
            'branchTargetScoreboard'
        ));
    }

    public function charts(): View
    {
        $activeBranch = TenantContext::getBranch();
        $branchId = $activeBranch->id ?? TenantContext::getBranchId();
        $tenantId = TenantContext::getTenantId();

        // 1. Daily sales trend (last 14 days)
        $startDate = now()->subDays(13)->startOfDay();
        $rawDaily = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('sale_date', '>=', $startDate)
            ->select(DB::raw('DATE(sale_date) as date_key'), DB::raw('SUM(grand_total) as total'), DB::raw('COUNT(*) as trx_count'))
            ->groupBy('date_key')
            ->toBase()
            ->get()
            ->keyBy('date_key');

        $dailyTrend = collect();
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $key = $d->toDateString();
            $row = $rawDaily->get($key);
            $dailyTrend->push([
                'label' => $d->format('d/m'),
                'full_date' => $d->format('d M Y'),
                'total' => (float) ($row->total ?? 0),
                'count' => (int) ($row->trx_count ?? 0),
            ]);
        }

        // 2. Payment method breakdown (last 30 days)
        $paymentStats = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('sale_date', '>=', now()->subDays(30))
            ->select('payment_method', DB::raw('SUM(grand_total) as total'), DB::raw('COUNT(*) as trx_count'))
            ->groupBy('payment_method')
            ->get();

        // 3. Top 7 products (last 30 days)
        $topProducts = SaleItem::select('product_id', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(subtotal) as revenue'))
            ->whereHas('sale', fn ($q) => $q->where('branch_id', $branchId)->where('status', 'completed')->where('sale_date', '>=', now()->subDays(30)))
            ->groupBy('product_id')
            ->orderByDesc('revenue')
            ->with('product.baseUnit')
            ->take(7)
            ->get();

        // 4. Branch comparison (last 30 days across tenant)
        $branchComparison = Branch::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get()
            ->map(function ($b) {
                $omzet = (float) Sale::withoutGlobalScopes()
                    ->where('branch_id', $b->id)
                    ->where('status', 'completed')
                    ->where('sale_date', '>=', now()->subDays(30))
                    ->sum('grand_total');
                $trx = (int) Sale::withoutGlobalScopes()
                    ->where('branch_id', $b->id)
                    ->where('status', 'completed')
                    ->where('sale_date', '>=', now()->subDays(30))
                    ->count();

                return ['name' => $b->name, 'code' => $b->code, 'omzet' => $omzet, 'trx' => $trx];
            });

        return view('dashboard_charts', compact(
            'activeBranch',
            'dailyTrend',
            'paymentStats',
            'topProducts',
            'branchComparison'
        ));
    }

    public function ai(): View
    {
        $activeBranch = TenantContext::getBranch();
        $branchId = $activeBranch->id ?? TenantContext::getBranchId();

        // 1. Velocity & Stockout Prediction (30 days)
        $salesVelocity = SaleItem::select('product_id', DB::raw('SUM(quantity) as qty_30d'))
            ->whereHas('sale', fn ($q) => $q->where('branch_id', $branchId)->where('status', 'completed')->where('sale_date', '>=', now()->subDays(30)))
            ->groupBy('product_id')
            ->toBase()
            ->get()
            ->keyBy('product_id');

        $products = Product::where('is_active', true)
            ->select(['id', 'base_unit_id', 'code', 'name', 'min_stock', 'sell_price', 'buy_price'])
            ->with([
                'baseUnit:id,code,name',
                'batches' => fn ($q) => $q->select(['id', 'product_id', 'branch_id', 'status', 'current_stock', 'expired_date'])
                    ->where('branch_id', $branchId)
                    ->where('status', 'active'),
            ])
            ->get();

        $restockPredictions = $products->map(function ($p) use ($salesVelocity) {
            $sold30 = (float) ($salesVelocity->get($p->id)->qty_30d ?? 0);
            $avgDaily = $sold30 / 30;
            $stock = (float) $p->total_stock;
            $daysLeft = $avgDaily > 0 ? round($stock / $avgDaily, 1) : ($stock <= $p->min_stock ? 0 : 999);
            $recommendedOrder = max(0, ceil(($avgDaily * 14) - $stock), max(0, $p->min_stock * 2 - $stock));

            return [
                'product' => $p,
                'stock' => $stock,
                'sold_30d' => $sold30,
                'avg_daily' => round($avgDaily, 2),
                'days_left' => $daysLeft,
                'recommended_order' => $recommendedOrder,
            ];
        })->filter(fn ($r) => $r['days_left'] <= 14 || $r['stock'] <= $r['product']->min_stock)
            ->sortBy('days_left')
            ->take(8)
            ->values();

        // 2. Dead stock (active stock > 0 but 0 sales in 30 days)
        $deadStock = $products->filter(function ($p) use ($salesVelocity) {
            return $p->total_stock > 0 && ($salesVelocity->get($p->id)->qty_30d ?? 0) == 0;
        })->take(6)->values();

        // 3. Expiry Risk Analysis (< 90 days)
        $expiryRisks = ProductBatch::with('product.baseUnit')
            ->where('branch_id', $branchId)
            ->where('current_stock', '>', 0)
            ->whereDate('expired_date', '<=', now()->addDays(90))
            ->orderBy('expired_date', 'asc')
            ->take(6)
            ->get()
            ->map(function ($b) {
                $daysToExp = now()->startOfDay()->diffInDays($b->expired_date, false);
                $potentialLoss = (float) $b->current_stock * (float) $b->buy_price;

                return ['batch' => $b, 'days_to_exp' => $daysToExp, 'potential_loss' => $potentialLoss];
            });

        // 4. Week-over-week growth & Peak hour
        $thisWeekOmzet = (float) Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('sale_date', '>=', now()->subDays(6)->startOfDay())
            ->sum('grand_total');
        $lastWeekOmzet = (float) Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', [now()->subDays(13)->startOfDay(), now()->subDays(7)->endOfDay()])
            ->sum('grand_total');
        $growthPct = $lastWeekOmzet > 0 ? round((($thisWeekOmzet - $lastWeekOmzet) / $lastWeekOmzet) * 100, 1) : ($thisWeekOmzet > 0 ? 100 : 0);

        $peakHr = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('sale_date', '>=', now()->subDays(30))
            ->pluck('sale_date')
            ->map(fn ($dt) => (int) Carbon::parse($dt)->format('H'))
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first();
        $peakHour = $peakHr !== null ? sprintf('%02d:00 - %02d:59', $peakHr, $peakHr) : 'Belum ada data';

        return view('dashboard_ai', compact(
            'activeBranch',
            'restockPredictions',
            'deadStock',
            'expiryRisks',
            'thisWeekOmzet',
            'lastWeekOmzet',
            'growthPct',
            'peakHour'
        ));
    }
}
