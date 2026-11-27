<?php

namespace App\Modules\Sales\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Product\Models\Product;
use App\Modules\Purchasing\Models\PurchaseDefecta;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\HeldCart;
use App\Modules\Sales\Models\MissedSale;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Sales\Models\Voucher;
use App\Modules\Sales\Services\SalesService;
use App\Modules\Tenant\Models\Tenant;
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
        $branchId = TenantContext::getBranchId();
        $user = auth()->user();

        // Check active shift
        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->latest()
            ->first();

        $products = Product::with(['baseUnit', 'activeBatches'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $prescriptions = Prescription::where('branch_id', $branchId)
            ->where('status', 'validated')
            ->latest()
            ->get();

        $selectedPrescription = null;
        if ($prescriptionId = $request->input('prescription_id')) {
            $selectedPrescription = Prescription::with(['items.product.baseUnit'])->find($prescriptionId);
        }

        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $heldCarts = HeldCart::where('branch_id', $branchId)->latest()->get();
        $activeVouchers = Voucher::where('is_active', true)->orderBy('code')->get();
        $qrisStatic = PharmacySetting::getValue($tenantId, 'qris_static_payload', $branchId, '');

        return view('modules.sales.pos', compact(
            'activeShift',
            'products',
            'customers',
            'prescriptions',
            'selectedPrescription',
            'heldCarts',
            'activeVouchers',
            'qrisStatic'
        ));
    }

    public function checkout(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'payment_details' => ['nullable', 'array'],
            'due_date' => ['nullable', 'date'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'held_cart_id' => ['nullable', 'integer'],
        ]);

        try {
            $sale = $this->salesService->checkout($request->all());

            if ($heldCartId = $request->input('held_cart_id')) {
                HeldCart::where('id', $heldCartId)->delete();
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
        $branchId = TenantContext::getBranchId();

        $query = Sale::with(['cashier', 'customer', 'items.product'])
            ->where('branch_id', $branchId);

        if ($search = $request->input('search')) {
            $query->where('invoice_number', 'like', "%{$search}%");
        }

        $sales = $query->latest('sale_date')->paginate(15);

        return view('modules.sales.index', compact('sales'));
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

    public function openShift(Request $request): RedirectResponse
    {
        $request->validate([
            'starting_cash' => ['required', 'numeric', 'min:0'],
            'shift_name' => ['required', 'string', 'max:50'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId();

        if (! $tenantId || ! $branchId) {
            $branch = TenantContext::getBranch() ?? Branch::where('is_active', true)->first();
            $branchId = $branchId ?? $branch?->id;
            $tenantId = $tenantId ?? $branch?->tenant_id ?? Tenant::value('id');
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
            'shift_name' => $request->input('shift_name'),
            'started_at' => now(),
            'starting_cash' => (float) $request->input('starting_cash'),
            'expected_cash' => (float) $request->input('starting_cash'),
            'status' => 'open',
        ]);

        return redirect()->route('sales.pos')->with('success', 'Shift kasir baru berhasil dibuka.');
    }

    public function closeShift(Request $request, CashierShift $shift): RedirectResponse
    {
        Gate::authorize('close', $shift);

        $request->validate([
            'actual_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $actualCash = (float) $request->input('actual_cash');
        $expectedCash = $shift->starting_cash + $shift->cash_in - $shift->cash_out;
        $difference = $actualCash - $expectedCash;

        $shift->update([
            'ended_at' => now(),
            'actual_cash' => $actualCash,
            'expected_cash' => $expectedCash,
            'difference' => $difference,
            'notes' => $request->input('notes'),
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

        return view('modules.sales.returns_create', compact('sales'));
    }

    public function storeReturn(Request $request): RedirectResponse
    {
        $request->validate([
            'sale_id' => ['required', 'exists:sales,id'],
            'refund_method' => ['required', 'in:cash,transfer'],
            'reason' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => ['required', 'exists:sale_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.refund_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $saleReturn = $this->salesService->processReturn($request->all(), auth()->id());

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
        $sale->load(['items.product.baseUnit', 'customer', 'prescription.doctor']);
        $tenant = TenantContext::getTenant();
        $branch = TenantContext::getBranch();
        $pharmacist = Pharmacist::where('branch_id', $sale->branch_id)->where('is_active', true)->first();

        return view('modules.sales.etiket', compact('sale', 'tenant', 'branch', 'pharmacist'));
    }

    // --- HOLD / SIMPAN KERANJANG SEMENTARA ---
    public function holdCart(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'customer_label' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId();

        $totalEstimate = collect($request->input('items'))->sum(fn ($i) => ((float) ($i['quantity'] ?? 0)) * ((float) ($i['price'] ?? $i['unit_price'] ?? 0)));

        $held = HeldCart::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'label' => $request->input('customer_label') ?: 'Pasien Antri #'.now()->format('Hi'),
            'customer_id' => $request->input('customer_id') ?: null,
            'items' => $request->input('items'),
            'discount_amount' => (float) ($request->input('discount_amount') ?? 0),
            'notes' => $request->input('notes'),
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

    public function validateVoucher(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
            $result = $this->salesService->resolveVoucher(
                $request->input('code'),
                (float) $request->input('subtotal'),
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

    public function payReceivable(Request $request, Sale $sale): RedirectResponse
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:cash,transfer,qris,debit'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $payment = $this->salesService->payReceivable($sale, $request->all(), auth()->id());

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

    public function storeMissedSale(Request $request): RedirectResponse
    {
        $request->validate([
            'requested_name' => ['required', 'string', 'max:150'],
            'product_id' => ['nullable', 'exists:products,id'],
            'qty_requested' => ['required', 'numeric', 'min:0.01'],
            'patient_contact' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId();
        $productName = $request->input('requested_name');
        $qty = (float) $request->input('qty_requested');

        $missed = MissedSale::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'product_name' => $productName,
            'requested_qty' => $qty,
            'customer_contact' => $request->input('patient_contact'),
            'notes' => $request->input('notes'),
            'status' => 'open',
        ]);

        $matchedProduct = $request->filled('product_id')
            ? Product::find($request->input('product_id'))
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
    public function vouchers(): View
    {
        $vouchers = Voucher::latest()->paginate(20);
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $waTemplate = PharmacySetting::getValue(
            $tenantId,
            'wa_promo_template',
            null,
            'Halo {nama_pelanggan}, ada Promo Apotek Hutama! Gunakan kode voucher {kode_voucher} ({nama_promo}) untuk potongan {diskon}. Berlaku s/d {berlaku_sampai}.'
        );

        return view('modules.sales.vouchers', compact('vouchers', 'customers', 'waTemplate'));
    }

    public function createVoucher(): View
    {
        return view('modules.sales.vouchers_create');
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:120'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],
            'max_usage' => ['nullable', 'integer', 'min:1'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $code = strtoupper(trim($request->input('code')));

        if (Voucher::where('tenant_id', $tenantId)->where('code', $code)->exists()) {
            return back()->with('error', "Kode voucher {$code} sudah terdaftar.")->withInput();
        }

        Voucher::create([
            'tenant_id' => $tenantId,
            'code' => $code,
            'name' => $request->input('name'),
            'discount_type' => $request->input('discount_type'),
            'discount_value' => (float) $request->input('discount_value'),
            'min_purchase' => (float) ($request->input('min_purchase') ?? 0),
            'valid_until' => $request->input('valid_until') ?: null,
            'max_usage' => $request->filled('max_usage') ? $request->integer('max_usage') : null,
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
