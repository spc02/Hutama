<?php

namespace App\Modules\Purchasing\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Supplier;
use App\Modules\Product\Models\Product;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Requests\StoreOrderRequest;
use App\Modules\Purchasing\Services\PurchaseOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected PurchaseOrderService $purchaseOrderService
    ) {}

    public function index(Request $request): View
    {
        $branchId = TenantContext::getBranchId();
        $statusFilter = (string) $request->input('status', 'all');

        $baseCountQuery = PurchaseOrder::where('branch_id', $branchId);
        $statusCounts = [
            'all' => (clone $baseCountQuery)->count(),
            'baru_dibuat' => (clone $baseCountQuery)->whereIn('status', ['draft', 'sent'])->count(),
            'diproses' => (clone $baseCountQuery)->where('status', 'received_partial')->count(),
            'diterima' => (clone $baseCountQuery)->whereIn('status', ['received', 'received_full'])->count(),
        ];

        $orders = PurchaseOrder::with(['supplier', 'user', 'items.product'])
            ->where('branch_id', $branchId)
            ->when($statusFilter === 'baru_dibuat', fn ($q) => $q->whereIn('status', ['draft', 'sent']))
            ->when($statusFilter === 'diproses', fn ($q) => $q->where('status', 'received_partial'))
            ->when($statusFilter === 'diterima', fn ($q) => $q->whereIn('status', ['received', 'received_full']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('modules.purchasing.orders', compact('orders', 'statusFilter', 'statusCounts'));
    }

    public function updateStatus(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $order->branch_id !== (int) $branchId, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:draft,sent,received_partial,received_full'],
        ]);

        $order->update(['status' => $validated['status']]);

        return back()->with('success', "Status Surat Pesanan {$order->po_number} berhasil diperbarui.");
    }

    public function create(): View
    {
        $products = Product::with('baseUnit:id,code,name')
            ->orderBy('name')
            ->get(['id', 'name', 'buy_price', 'base_unit_id']);
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('modules.purchasing.orders_create', compact('products', 'suppliers'));
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();

        DB::transaction(function () use ($validated, $tenantId, $branchId, $userId): void {
            $this->purchaseOrderService->createOrder(
                $tenantId,
                $branchId,
                $userId,
                (int) $validated['supplier_id'],
                $validated['order_date'],
                $validated['expected_delivery_date'] ?? null,
                $validated['notes'] ?? null,
                $validated['items']
            );
        });

        return redirect()->route('purchasing.orders')->with('success', 'Surat Pesanan (PO) berhasil dibuat dan siap diunduh (PDF / Excel).');
    }

    public function pdf(PurchaseOrder $order): View
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $order->branch_id !== (int) $branchId, 403);

        $order->load(['supplier', 'user', 'items.product.baseUnit', 'items.unit']);
        $branch = Branch::find($branchId);

        return view('modules.purchasing.orders_pdf', compact('order', 'branch'));
    }

    public function excel(PurchaseOrder $order): Response
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $order->branch_id !== (int) $branchId, 403);

        $order->load(['supplier', 'user', 'items.product.baseUnit', 'items.unit']);
        $branch = Branch::find($branchId);
        $safePo = Str::slug($order->po_number);
        $filename = "Surat-Pesanan-{$safePo}.xls";

        return response()
            ->view('modules.purchasing.orders_excel', compact('order', 'branch'))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->header('Cache-Control', 'max-age=0');
    }
}
