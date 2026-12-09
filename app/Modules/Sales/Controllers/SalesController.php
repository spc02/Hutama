<?php

namespace App\Modules\Sales\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\HR\Models\Employee;
use App\Modules\HR\Models\HrAttendance;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Product\Models\Product;
use App\Modules\Purchasing\Models\PurchaseDefecta;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\HeldCart;
use App\Modules\Sales\Models\MissedSale;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Sales\Models\Voucher;
use App\Modules\Sales\Models\WaBroadcast;
use App\Modules\Sales\Requests\CheckoutRequest;
use App\Modules\Sales\Requests\CloseShiftRequest;
use App\Modules\Sales\Requests\HoldCartRequest;
use App\Modules\Sales\Requests\OpenShiftRequest;
use App\Modules\Sales\Requests\PayReceivableRequest;
use App\Modules\Sales\Requests\StoreMissedSaleRequest;
use App\Modules\Sales\Requests\StoreReturnRequest;
use App\Modules\Sales\Requests\StoreVoucherRequest;
use App\Modules\Sales\Requests\ValidateVoucherRequest;
use App\Modules\Sales\Services\SalesService;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class SalesController extends Controller
{
    public function __construct(
        protected SalesService $salesService
    ) {}

    public function pos(Request $request): View
    {
        $activeBranch = TenantContext::getBranch();
        $branchId = $activeBranch->id ?? TenantContext::getBranchId();
        $user = auth()->user();

        // Check active shift
        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->latest()
            ->first();

        $products = $this->posProductQuery($branchId)
            ->limit(20)
            ->get();

        $selectedPrescription = null;
        if ($prescriptionId = $request->input('prescription_id')) {
            $selectedPrescription = Prescription::with([
                'items.product:id,base_unit_id,name,sell_price',
                'items.product.baseUnit:id,code',
                'items.product.batches' => fn ($q) => $q->where('branch_id', $branchId)->where('status', 'active'),
            ])->find($prescriptionId);
        }

        $selectedCustomer = null;
        if ($selectedPrescription && $selectedPrescription->patient_name) {
            $selectedCustomer = Customer::where('is_active', true)
                ->where('name', $selectedPrescription->patient_name)
                ->first(['id', 'name', 'phone', 'member_level']);
        }

        $prescriptions = Prescription::where('branch_id', $branchId)
            ->whereIn('status', ['pending', 'validated'])
            ->latest()
            ->limit(30)
            ->get(['id', 'prescription_number', 'patient_name']);

        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $heldCarts = HeldCart::where('branch_id', $branchId)->latest()->get();
        $activeVouchers = Voucher::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
        $qrisStatic = PharmacySetting::getValue($tenantId, 'qris_static_payload', $branchId, '');

        $branchEmployees = Employee::where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'position']);

        $activeClockIn = HrAttendance::where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->whereDate('attendance_date', now()->toDateString())
            ->whereNotNull('clock_in')
            ->whereNull('clock_out')
            ->with('employee:id,name')
            ->latest('clock_in')
            ->first();

        $defaultStaffName = $activeClockIn?->employee?->name
            ?? ($activeShift?->staff_name ?: ($branchEmployees->first()?->name ?? $user->name));

        return view('modules.sales.pos', compact(
            'activeBranch',
            'activeShift',
            'products',
            'selectedCustomer',
            'prescriptions',
            'selectedPrescription',
            'heldCarts',
            'activeVouchers',
            'qrisStatic',
            'branchEmployees',
            'defaultStaffName'
        ));
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        $customers = Customer::where('is_active', true)
            ->when($query !== '', function ($q) use ($query): void {
                $q->where(function ($sub) use ($query): void {
                    $sub->where('name', 'like', "%{$query}%")
                        ->orWhere('phone', 'like', "%{$query}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'phone', 'member_level'])
            ->map(fn (Customer $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone ?? '',
                'member_level' => strtoupper($c->member_level ?? 'Reguler'),
            ])
            ->values();

        return response()->json(['items' => $customers]);
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $branchId = TenantContext::getBranchId();
        $query = trim((string) $request->query('q', ''));
        $mode = $request->query('mode', 'all') === 'barcode' ? 'barcode' : 'all';

        $products = $this->posProductQuery($branchId, $query, $mode)
            ->limit(20)
            ->get()
            ->map(function (Product $prod): array {
                return [
                    'id' => $prod->id,
                    'name' => $prod->name,
                    'code' => $prod->code,
                    'barcode' => $prod->barcode ?? '',
                    'generic_name' => $prod->generic_name ?? '',
                    'drug_class' => $prod->drug_class ?? 'bebas',
                    'sell_price' => (float) $prod->sell_price,
                    'unit_code' => $prod->baseUnit->code ?? 'PCS',
                    'stock' => (float) ($prod->getAttribute('branch_stock') ?? 0),
                ];
            })
            ->values();

        return response()->json([
            'items' => $products,
        ]);
    }

    /**
     * Build scoped query for active POS products and active branch stock.
     *
     * @return Builder<Product>
     */
    protected function posProductQuery(int $branchId, string $search = '', string $mode = 'all'): Builder
    {
        $builder = Product::query()
            ->select(['id', 'base_unit_id', 'code', 'barcode', 'name', 'generic_name', 'drug_class', 'sell_price'])
            ->with(['baseUnit:id,code'])
            ->withSum([
                'batches as branch_stock' => fn ($bq) => $bq
                    ->where('branch_id', $branchId)
                    ->where('status', 'active')
                    ->where('current_stock', '>', 0),
            ], 'current_stock')
            ->where('is_active', true);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $builder->where(function (Builder $sub) use ($like, $mode) {
                $sub->where('code', 'like', $like)
                    ->orWhere('barcode', 'like', $like);

                if ($mode !== 'barcode') {
                    $sub->orWhere('name', 'like', $like)
                        ->orWhere('generic_name', 'like', $like);
                }
            });

            $builder->orderByRaw('CASE WHEN barcode = ? OR code = ? THEN 0 ELSE 1 END', [$search, $search]);
        }

        return $builder->orderBy('name');
    }

    public function checkout(CheckoutRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        try {
            $sale = $this->salesService->checkout($validated);

            if (! empty($validated['held_cart_id'])) {
                HeldCart::where('id', $validated['held_cart_id'])->delete();
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil disimpan.',
                    'invoice_number' => $sale->invoice_number,
                    'sale_id' => $sale->id,
                    'grand_total' => (float) $sale->grand_total,
                    'amount_paid' => (float) $sale->amount_paid,
                    'change_due' => (float) $sale->change_due,
                    'payment_status' => $sale->payment_status,
                    'balance_due' => (float) $sale->balance_due,
                    'receipt_url' => route('sales.receipt', $sale->id),
                    'etiket_url' => route('sales.etiket', $sale->id),
                ]);
            }

            return redirect()->route('sales.index')->with('success', "Transaksi berhasil diposting. No Faktur: {$sale->invoice_number}");
        } catch (BusinessRuleException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);
            $generic = 'Terjadi kesalahan sistem, silakan hubungi admin.';
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $generic,
                ], 500);
            }

            return back()->with('error', $generic)->withInput();
        }
    }

    public function index(Request $request): View
    {
        $branchId = TenantContext::getBranchId() ?? auth()->user()->current_branch_id;

        $query = Sale::with(['cashier', 'customer', 'prescription:id,prescription_number,patient_name', 'items.product:id,name,code'])
            ->withCount(['returns' => fn ($rq) => $rq->whereIn('status', ['approved', 'completed'])])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $search = trim((string) ($request->input('search', $request->input('q', ''))));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('invoice_number', 'like', $like)
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', $like))
                    ->orWhereHas('prescription', fn ($pq) => $pq->where('patient_name', 'like', $like)->orWhere('prescription_number', 'like', $like))
                    ->orWhereHas('items.product', fn ($iq) => $iq->where('name', 'like', $like)->orWhere('code', 'like', $like));
            });
        }

        $paymentStatus = (string) $request->input('payment_status', '');
        if (in_array($paymentStatus, ['paid', 'partial', 'unpaid'], true)) {
            $query->where('payment_status', $paymentStatus);
        }

        $saleType = (string) $request->input('sale_type', '');
        if (in_array($saleType, ['prescription', 'regular'], true)) {
            $query->where('sale_type', $saleType);
        }

        $startDate = (string) $request->input('start_date', '');
        if ($startDate !== '') {
            $query->where('sale_date', '>=', $startDate . ' 00:00:00');
        }

        $endDate = (string) $request->input('end_date', '');
        if ($endDate !== '') {
            $query->where('sale_date', '<=', $endDate . ' 23:59:59');
        }

        if ($request->boolean('only_returns')) {
            $query->whereHas('returns', fn ($rq) => $rq->whereIn('status', ['approved', 'completed']));
        }

        $sales = $query->latest('sale_date')->paginate(15)->withQueryString();

        return view('modules.sales.index', compact('sales', 'search', 'paymentStatus', 'saleType', 'startDate', 'endDate'));
    }

    public function receipt(Sale $sale): View
    {
        $sale->load(['cashier', 'customer', 'branch', 'items.product.baseUnit', 'prescription.doctor']);
        $tenant = TenantContext::getTenant();
        $pharmacist = Pharmacist::where('branch_id', $sale->branch_id)->where('is_active', true)->first();
        $receiptHeader = PharmacySetting::getValue($sale->tenant_id, 'receipt_header', $sale->branch_id, '');
        $receiptFooter = PharmacySetting::getValue($sale->tenant_id, 'receipt_footer', $sale->branch_id, 'Terima kasih atas kepercayaan Anda');

        return view('modules.sales.receipt', compact('sale', 'tenant', 'pharmacist', 'receiptHeader', 'receiptFooter'));
    }

    public function shifts(): View
    {
        $branchId = TenantContext::getBranchId();
        $shifts = CashierShift::with(['cashier'])
            ->where('branch_id', $branchId)
            ->latest('started_at')
            ->paginate(15);

        $activeShift = CashierShift::where('user_id', auth()->id())
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->latest()
            ->first();

        return view('modules.sales.shifts', compact('shifts', 'activeShift'));
    }

    public function showOpenShift(): View
    {
        return view('modules.sales.shifts_open');
    }

    public function showCloseShift(CashierShift $shift): View
    {
        Gate::authorize('close', $shift);

        return view('modules.sales.shifts_close', compact('shift'));
    }

    public function openShift(OpenShiftRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId();

        if (! $tenantId || ! $branchId) {
            $branch = TenantContext::getBranch() ?? Branch::where('is_active', true)->first();
            $branchId = $branchId ?? $branch?->id;
            $tenantId = $tenantId ?? $branch->tenant_id ?? Tenant::value('id');
        }

        if (! $branchId || ! $tenantId) {
            return back()->with('error', 'Cabang aktif belum dipilih atau belum ada cabang yang terdaftar.');
        }

        // Close any dangling shift
        CashierShift::where('user_id', $user->id)
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->update(['status' => 'closed', 'ended_at' => now()]);

        CashierShift::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'shift_name' => $validated['shift_name'],
            'staff_name' => isset($validated['staff_name']) && trim($validated['staff_name']) !== '' ? trim($validated['staff_name']) : $user->name,
            'started_at' => now(),
            'starting_cash' => (float) $validated['starting_cash'],
            'expected_cash' => (float) $validated['starting_cash'],
            'status' => 'open',
        ]);

        return redirect()->route('sales.pos')->with('success', 'Shift kasir baru berhasil dibuka.');
    }

    public function closeShift(CloseShiftRequest $request, CashierShift $shift): RedirectResponse
    {
        Gate::authorize('close', $shift);

        $validated = $request->validated();

        $actualCash = (float) $validated['actual_cash'];
        $expectedCash = $shift->starting_cash + $shift->cash_in - $shift->cash_out;
        $difference = $actualCash - $expectedCash;

        $shift->update([
            'ended_at' => now(),
            'actual_cash' => $actualCash,
            'expected_cash' => $expectedCash,
            'difference' => $difference,
            'notes' => $validated['notes'] ?? null,
            'status' => 'closed',
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift kasir berhasil ditutup dan direkonsiliasi.');
    }

    // --- RETUR PENJUALAN DARI PASIEN ---
    public function returns(Request $request): View
    {
        $branchId = TenantContext::getBranchId();

        $returns = SaleReturn::with(['sale', 'cashier', 'items.product', 'items.batch'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.sales.returns', compact('returns'));
    }

    public function createReturn(): View
    {
        $branchId = TenantContext::getBranchId();

        $sales = Sale::with(['customer', 'items.product.baseUnit', 'items.batch'])
            ->where('branch_id', $branchId)
            ->latest()
            ->take(30)
            ->get();

        $stockByProduct = ProductBatch::where('branch_id', $branchId)
            ->where('status', 'active')
            ->where('current_stock', '>', 0)
            ->where('expired_date', '>=', now()->toDateString())
            ->selectRaw('product_id, SUM(current_stock) as total_stock')
            ->groupBy('product_id')
            ->pluck('total_stock', 'product_id');

        $catalogProducts = Product::with(['baseUnit:id,code,name'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'sell_price', 'base_unit_id'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'code' => $p->code,
                'unit' => $p->baseUnit->code ?? 'PCS',
                'sell_price' => (float) $p->sell_price,
                'stock' => (float) ($stockByProduct[$p->id] ?? 0),
            ])
            ->values();

        return view('modules.sales.returns_create', compact('sales', 'catalogProducts'));
    }

    public function storeReturn(StoreReturnRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $saleReturn = $this->salesService->processReturn($validated, auth()->id());

            return redirect()->route('sales.returns')->with('success', "Retur penjualan berhasil diproses [No: {$saleReturn->return_number}]. Stok obat telah dikembalikan.");
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.')->withInput();
        }
    }

    // --- CETAK ETIKET ATURAN PAKAI OBAT DARI TRANSAKSI ---
    public function etiket(Sale $sale): View
    {
        $sale->load(['items.product.baseUnit', 'customer', 'prescription.doctor', 'prescription.items']);
        $tenant = TenantContext::getTenant();
        $branch = TenantContext::getBranch();
        $pharmacist = Pharmacist::where('branch_id', $sale->branch_id)->where('is_active', true)->first();

        return view('modules.sales.etiket', compact('sale', 'tenant', 'branch', 'pharmacist'));
    }

    // --- HOLD / SIMPAN KERANJANG SEMENTARA ---
    public function holdCart(HoldCartRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId();

        $totalEstimate = collect($validated['items'])->sum(fn ($i) => ((float) ($i['quantity'] ?? 0)) * ((float) ($i['price'] ?? $i['unit_price'] ?? 0)));

        $held = HeldCart::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'label' => $validated['customer_label'] ?? 'Pasien Antri #'.now()->format('Hi'),
            'customer_id' => $validated['customer_id'] ?? null,
            'items' => $validated['items'],
            'discount_amount' => (float) ($validated['discount_amount'] ?? 0),
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Keranjang disimpan sementara.',
                'held_cart' => [
                    'id' => $held->id,
                    'label' => $held->label,
                    'items' => $held->items,
                    'total_estimate' => $totalEstimate,
                ],
            ]);
        }

        return back()->with('success', 'Keranjang berhasil disimpan sementara.');
    }

    public function destroyHeldCart(Request $request, HeldCart $heldCart): JsonResponse|RedirectResponse
    {
        $heldCart->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Keranjang tersimpan dihapus.');
    }

    public function validateVoucher(ValidateVoucherRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
            $result = $this->salesService->resolveVoucher(
                $validated['code'],
                (float) $validated['subtotal'],
                $tenantId
            );

            return response()->json([
                'success' => true,
                'code' => $result['voucher']->code,
                'name' => $result['voucher']->name,
                'discount' => (float) $result['discount'],
                'message' => "Voucher {$result['voucher']->code} diterapkan (-Rp ".number_format($result['discount'], 0, ',', '.').').',
            ]);
        } catch (BusinessRuleException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem, silakan hubungi admin.',
            ], 500);
        }
    }

    // --- PIUTANG PELANGGAN & PELUNASAN ---
    public function receivables(Request $request): View
    {
        $branchId = TenantContext::getBranchId();
        $statusFilter = $request->input('status', 'open');

        $query = Sale::with(['customer', 'cashier', 'receivablePayments'])
            ->where('branch_id', $branchId)
            ->where(function ($q) {
                $q->where('payment_method', 'credit')
                    ->orWhere('balance_due', '>', 0);
            });

        if ($statusFilter === 'open') {
            $query->where('balance_due', '>', 0);
        } elseif ($statusFilter === 'paid') {
            $query->where('balance_due', '<=', 0);
        }

        $receivables = $query->latest('sale_date')->paginate(15);
        $totalOutstanding = (float) Sale::where('branch_id', $branchId)->where('balance_due', '>', 0)->sum('balance_due');

        return view('modules.sales.receivables', compact('receivables', 'totalOutstanding', 'statusFilter'));
    }

    public function payReceivableForm(Sale $sale): View
    {
        $sale->load(['customer', 'receivablePayments.user']);

        return view('modules.sales.receivables_pay', compact('sale'));
    }

    public function payReceivable(PayReceivableRequest $request, Sale $sale): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $payment = $this->salesService->payReceivable($sale, $validated, auth()->id());

            return redirect()->route('sales.receivables')->with('success', "Pembayaran piutang {$sale->invoice_number} berhasil dicatat [#PYR-{$payment->id}].");
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.')->withInput();
        }
    }

    // --- CATAT OBAT KOSONG / PERMINTAAN PASIEN ---
    public function missedSales(Request $request): View
    {
        $branchId = TenantContext::getBranchId();
        $missedSales = MissedSale::with(['user'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(20);

        return view('modules.sales.missed', compact('missedSales'));
    }

    public function createMissedSale(Request $request): View
    {
        $products = Product::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'sell_price']);
        $prefillName = $request->input('name', '');

        return view('modules.sales.missed_create', compact('products', 'prefillName'));
    }

    public function storeMissedSale(StoreMissedSaleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId();
        $productName = $validated['requested_name'];
        $qty = (float) $validated['qty_requested'];

        $missed = MissedSale::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'product_name' => $productName,
            'requested_qty' => $qty,
            'customer_contact' => $validated['patient_contact'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'open',
        ]);

        $matchedProduct = ! empty($validated['product_id'])
            ? Product::find($validated['product_id'])
            : Product::where('name', 'like', "%{$productName}%")->first();

        if ($request->boolean('send_to_defecta') && $matchedProduct) {
            PurchaseDefecta::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'product_id' => $matchedProduct->id,
                'suggested_qty' => max(10, $qty),
                'requested_qty' => max(1, $qty),
                'status' => 'pending',
                'notes' => "Permintaan pasien kosong: {$missed->product_name}",
                'user_id' => $user->id,
            ]);
            $missed->update(['status' => 'defecta']);
        }

        return redirect()->route('sales.missed')->with('success', 'Permintaan obat kosong berhasil dicatat.');
    }

    public function convertMissedToDefecta(MissedSale $missedSale): RedirectResponse
    {
        $matchedProduct = Product::where('name', 'like', "%{$missedSale->product_name}%")->first();
        if (! $matchedProduct) {
            return back()->with('error', 'Obat belum ditemukan di Master Produk. Tambahkan produk di Master Obat terlebih dahulu.');
        }

        PurchaseDefecta::create([
            'tenant_id' => $missedSale->tenant_id,
            'branch_id' => $missedSale->branch_id,
            'product_id' => $matchedProduct->id,
            'suggested_qty' => max(10, (float) $missedSale->requested_qty),
            'requested_qty' => max(1, (float) $missedSale->requested_qty),
            'status' => 'pending',
            'notes' => "Dari Catatan Obat Kosong: {$missedSale->product_name}",
            'user_id' => auth()->id(),
        ]);

        $missedSale->update(['status' => 'defecta']);

        return back()->with('success', 'Berhasil dimasukkan ke Daftar Defecta untuk diorder ke PBF.');
    }

    // --- PROMO, VOUCHER & WA BLAST ---
    public function vouchers(Request $request): View
    {
        $section = (string) $request->query('section', 'voucher');
        if (! in_array($section, ['promo-ed', 'broadcast-wa', 'voucher'], true)) {
            $section = 'voucher';
        }

        $branchId = TenantContext::getBranchId();
        $vouchers = $section === 'voucher'
            ? Voucher::latest()->paginate(20)->withQueryString()
            : ($section === 'broadcast-wa' ? Voucher::where('is_active', true)->latest()->get() : collect());

        $customers = $section === 'broadcast-wa'
            ? Customer::where('is_active', true)->orderBy('name')->limit(100)->get()
            : collect();

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $waTemplate = $section === 'broadcast-wa'
            ? PharmacySetting::getValue(
                $tenantId,
                'wa_promo_template',
                $branchId,
                'Halo {nama_pelanggan}, ada Promo Apotek Hutama! Gunakan kode voucher {kode_voucher} ({nama_promo}) untuk potongan {diskon}. Berlaku s/d {berlaku_sampai}.'
            )
            : '';

        $expiryPromoRecommendations = collect();
        if ($section === 'promo-ed') {
            $today = now()->startOfDay();
            $expiryCutoff = now()->addDays(180)->endOfDay();

            $expiryPromoRecommendations = ProductBatch::with(['product.baseUnit'])
                ->where('branch_id', $branchId)
                ->where('status', 'active')
                ->where('current_stock', '>', 0)
                ->whereNotNull('expired_date')
                ->whereBetween('expired_date', [$today->toDateString(), $expiryCutoff->toDateString()])
                ->orderBy('expired_date')
                ->limit(30)
                ->get()
                ->map(function (ProductBatch $batch) use ($today): ?array {
                    $product = $batch->product;
                    if (! $product) {
                        return null;
                    }

                    $daysLeft = (int) $today->diffInDays($batch->expired_date->copy()->startOfDay(), false);
                    $suggestedDiscount = match (true) {
                        $daysLeft <= 30 => 30,
                        $daysLeft <= 90 => 20,
                        default => 10,
                    };

                    $urgency = match (true) {
                        $daysLeft <= 30 => 'critical',
                        $daysLeft <= 90 => 'warning',
                        default => 'notice',
                    };

                    $sellPrice = (float) $product->sell_price;
                    $promoPrice = $sellPrice > 0 ? round($sellPrice * (1 - ($suggestedDiscount / 100))) : 0.0;
                    $cleanCode = substr((string) preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $product->code)), 0, 6);
                    $suggestedCode = 'ED'.($cleanCode !== '' ? $cleanCode : $product->id).$batch->expired_date->format('my');

                    return [
                        'batch_id' => $batch->id,
                        'batch_number' => $batch->batch_number,
                        'expired_date' => $batch->expired_date,
                        'days_left' => $daysLeft,
                        'urgency' => $urgency,
                        'stock' => (float) $batch->current_stock,
                        'unit_code' => $product->baseUnit->code ?? 'Pcs',
                        'product_name' => $product->name,
                        'product_code' => $product->code,
                        'sell_price' => $sellPrice,
                        'promo_price' => $promoPrice,
                        'suggested_discount' => $suggestedDiscount,
                        'suggested_code' => $suggestedCode,
                        'suggested_name' => sprintf('Promo ED %s (%s)', $product->name, $batch->expired_date->format('d/m/Y')),
                        'valid_until' => $batch->expired_date->toDateString(),
                    ];
                })
                ->filter()
                ->values();
        }

        $waMemberCount = 0;
        $waAllCount = 0;
        $broadcastHistory = collect();

        if ($section === 'broadcast-wa') {
            $baseWaQuery = Customer::where('is_active', true)
                ->whereNotNull('phone')
                ->where('phone', '!=', '');

            $waAllCount = (clone $baseWaQuery)->count();
            $waMemberCount = (clone $baseWaQuery)
                ->whereNotIn('member_level', ['reguler', 'umum', ''])
                ->count();
            $broadcastHistory = WaBroadcast::with('user:id,name')->latest()->limit(20)->get();
        }

        return view('modules.sales.vouchers', compact(
            'section',
            'vouchers',
            'customers',
            'waTemplate',
            'expiryPromoRecommendations',
            'waMemberCount',
            'waAllCount',
            'broadcastHistory'
        ));
    }

    public function sendBroadcastWa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_group' => ['required', 'in:members,all'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId() ?? $user->current_branch_id;

        $query = Customer::where('is_active', true)
            ->whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($validated['target_group'] === 'members') {
            $query->whereNotIn('member_level', ['reguler', 'umum', '']);
        }

        $customers = $query->orderBy('name')->get(['id', 'name', 'phone', 'member_level']);

        if ($customers->isEmpty()) {
            return redirect()
                ->route('marketing.vouchers', ['section' => 'broadcast-wa'])
                ->with('error', 'Tidak ada pelanggan ber-WhatsApp pada target yang dipilih.');
        }

        $recipients = [];
        $sentCount = 0;
        $failedCount = 0;

        foreach ($customers as $c) {
            $digits = preg_replace('/[^0-9]/', '', (string) $c->phone);
            if (strlen($digits) < 9) {
                $failedCount++;

                continue;
            }
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            }

            $personalized = str_replace(
                ['{nama}', '{nama_pelanggan}'],
                [$c->name, $c->name],
                $validated['message']
            );

            $recipients[] = [
                'name' => $c->name,
                'phone' => $digits,
                'wa_url' => 'https://wa.me/'.$digits.'?text='.rawurlencode($personalized),
            ];
            $sentCount++;
        }

        $targetLabel = $validated['target_group'] === 'members'
            ? "Member saja ({$sentCount} pelanggan ber-WA)"
            : "Semua pelanggan ber-WA ({$sentCount})";

        $broadcast = WaBroadcast::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'target_group' => $validated['target_group'],
            'target_label' => $targetLabel,
            'message' => $validated['message'],
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'recipients' => $recipients,
        ]);

        return redirect()
            ->route('marketing.vouchers', ['section' => 'broadcast-wa'])
            ->with('success', "Broadcast WA disiapkan untuk {$sentCount} pelanggan.")
            ->with('latest_broadcast_id', $broadcast->id);
    }

    public function createVoucher(Request $request): View
    {
        $prefill = [
            'code' => (string) $request->query('code', ''),
            'name' => (string) $request->query('name', ''),
            'discount_type' => in_array($request->query('discount_type'), ['percent', 'fixed'], true)
                ? (string) $request->query('discount_type')
                : 'percent',
            'discount_value' => (string) $request->query('discount_value', '10'),
            'valid_until' => (string) $request->query('valid_until', ''),
        ];

        return view('modules.sales.vouchers_create', compact('prefill'));
    }

    public function storeVoucher(StoreVoucherRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $code = strtoupper(trim($validated['code']));

        if (Voucher::where('tenant_id', $tenantId)->where('code', $code)->exists()) {
            return back()->with('error', "Kode voucher {$code} sudah terdaftar.")->withInput();
        }

        Voucher::create([
            'tenant_id' => $tenantId,
            'code' => $code,
            'name' => $validated['name'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => (float) $validated['discount_value'],
            'min_purchase' => (float) ($validated['min_purchase'] ?? 0),
            'valid_until' => $validated['valid_until'] ?? null,
            'max_usage' => isset($validated['max_usage']) ? (int) $validated['max_usage'] : null,
            'is_active' => true,
        ]);

        return redirect()->route('marketing.vouchers')->with('success', "Voucher {$code} berhasil dibuat.");
    }

    public function toggleVoucher(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with('success', "Status voucher {$voucher->code} diperbarui.");
    }
}
