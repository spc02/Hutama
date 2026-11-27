<?php

namespace App\Modules\Purchasing\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Product\Models\ProductUnitConversion;
use App\Modules\Purchasing\Models\PurchaseDefecta;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\PurchaseOrderItem;
use App\Modules\Purchasing\Models\PurchaseReturn;
use App\Modules\Purchasing\Models\SupplierPayment;
use App\Modules\Purchasing\Services\InvoiceTextParserService;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PurchasingController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected AccountingService $accountingService
    ) {}

    // --- 1. BUKU DEFECTA ---
    public function defecta(): View
    {
        $branchId = TenantContext::getBranchId();
        $defestas = PurchaseDefecta::with(['product.baseUnit', 'preferredSupplier'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.purchasing.defecta', compact('defestas'));
    }

    public function createDefecta(): View
    {
        $products = Product::with('baseUnit')->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('modules.purchasing.defecta_create', compact('products', 'suppliers'));
    }

    public function createOrderFromDefecta(Request $request): View|RedirectResponse
    {
        $branchId = TenantContext::getBranchId();
        $rawIds = $request->input('ids', '');
        $ids = is_array($rawIds) ? $rawIds : array_filter(explode(',', (string) $rawIds));

        $defectas = PurchaseDefecta::with(['product.baseUnit', 'preferredSupplier'])
            ->where('branch_id', $branchId)
            ->where('status', 'pending')
            ->when(! empty($ids), fn ($q) => $q->whereIn('id', $ids))
            ->get();

        if ($defectas->isEmpty()) {
            return redirect()->route('purchasing.defecta')->with('error', 'Tidak ada item defecta pending yang dipilih.');
        }

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('modules.purchasing.defecta_to_order', compact('defectas', 'suppliers'));
    }

    public function storeDefecta(Request $request): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();

        if ($request->has('items')) {
            $validated = $request->validate([
                'default_notes' => ['nullable', 'string', 'max:255'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.product_id' => ['required', 'exists:products,id'],
                'items.*.requested_qty' => ['required', 'numeric', 'min:0.01'],
                'items.*.preferred_supplier_id' => ['nullable', 'exists:suppliers,id'],
                'items.*.notes' => ['nullable', 'string', 'max:255'],
            ]);

            $defaultNotes = $validated['default_notes'] ?? null;
            $createdCount = 0;
            $mergedCount = 0;

            DB::transaction(function () use ($validated, $tenantId, $branchId, $userId, $defaultNotes, &$createdCount, &$mergedCount) {
                foreach ($validated['items'] as $row) {
                    $notes = ($row['notes'] ?? '') !== '' ? $row['notes'] : $defaultNotes;
                    $wasMerged = $this->upsertPendingDefecta(
                        $tenantId,
                        $branchId,
                        $userId,
                        (int) $row['product_id'],
                        (float) $row['requested_qty'],
                        ! empty($row['preferred_supplier_id']) ? (int) $row['preferred_supplier_id'] : null,
                        $notes
                    );
                    if ($wasMerged) {
                        $mergedCount++;
                    } else {
                        $createdCount++;
                    }
                }
            });

            $msg = "{$createdCount} item baru ditambahkan ke Buku Defecta.";
            if ($mergedCount > 0) {
                $msg .= " {$mergedCount} item digabungkan ke defecta pending yang sudah ada.";
            }

            return redirect()->route('purchasing.defecta')->with('success', trim($msg));
        }

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'requested_qty' => ['required', 'numeric', 'min:0.01'],
            'preferred_supplier_id' => ['nullable', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $wasMerged = DB::transaction(fn () => $this->upsertPendingDefecta(
            $tenantId,
            $branchId,
            $userId,
            (int) $validated['product_id'],
            (float) $validated['requested_qty'],
            ! empty($validated['preferred_supplier_id']) ? (int) $validated['preferred_supplier_id'] : null,
            $validated['notes'] ?? null
        ));

        $product = Product::findOrFail($validated['product_id']);
        $message = $wasMerged
            ? "Jumlah item {$product->name} berhasil digabungkan ke defecta pending yang sudah ada."
            : "Item {$product->name} berhasil ditambahkan ke Buku Defecta.";

        return redirect()->route('purchasing.defecta')->with('success', $message);
    }

    /**
     * Insert a pending defecta or merge quantity if the same product already has a pending defecta in this branch.
     */
    private function upsertPendingDefecta(
        int $tenantId,
        int $branchId,
        int $userId,
        int $productId,
        float $requestedQty,
        ?int $preferredSupplierId,
        ?string $notes
    ): bool {
        $existing = PurchaseDefecta::where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->where('status', 'pending')
            ->lockForUpdate()
            ->first();

        if ($existing) {
            $existing->requested_qty = (float) $existing->requested_qty + $requestedQty;
            if ($preferredSupplierId && ! $existing->preferred_supplier_id) {
                $existing->preferred_supplier_id = $preferredSupplierId;
            }
            if ($notes && $existing->notes !== $notes) {
                $existing->notes = trim(($existing->notes ? $existing->notes.' | ' : '').$notes);
            }
            $existing->save();

            return true;
        }

        $product = Product::findOrFail($productId);
        PurchaseDefecta::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'product_id' => $product->id,
            'suggested_qty' => max(0, $product->min_stock - $product->total_stock),
            'requested_qty' => $requestedQty,
            'preferred_supplier_id' => $preferredSupplierId,
            'status' => 'pending',
            'notes' => $notes,
            'user_id' => $userId,
        ]);

        return false;
    }

    public function autoGenerateDefecta(): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();
        $today = now()->toDateString();
        $nearExpiryCutoff = now()->addDays(30)->toDateString();

        // Filter 1: Anti-dobel dari Defecta pending & PO aktif di cabang ini
        $existingPendingProductIds = PurchaseDefecta::where('branch_id', $branchId)
            ->where('status', 'pending')
            ->pluck('product_id')
            ->all();

        $activePoProductIds = PurchaseOrderItem::whereHas('order', function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)
                ->whereIn('status', ['draft', 'sent', 'received_partial']);
        })->pluck('product_id')->all();

        $excludedIds = array_flip(array_merge($existingPendingProductIds, $activePoProductIds));

        // Hitung stok layak jual per produk di cabang ini (abaikan batch expired)
        $usableStocks = ProductBatch::where('branch_id', $branchId)
            ->where('status', 'active')
            ->where('current_stock', '>', 0)
            ->where('expired_date', '>', $today)
            ->selectRaw('product_id, SUM(current_stock) as total_usable')
            ->groupBy('product_id')
            ->pluck('total_usable', 'product_id');

        $nearExpiryStocks = ProductBatch::where('branch_id', $branchId)
            ->where('status', 'active')
            ->where('current_stock', '>', 0)
            ->where('expired_date', '>', $today)
            ->where('expired_date', '<=', $nearExpiryCutoff)
            ->selectRaw('product_id, SUM(current_stock) as total_near_exp')
            ->groupBy('product_id')
            ->pluck('total_near_exp', 'product_id');

        // Kecepatan penjualan 30 hari terakhir per produk
        $salesVelocity30d = SaleItem::whereHas('sale', function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)
                ->where('sale_date', '>=', now()->subDays(30));
        })
            ->selectRaw('product_id, SUM(quantity) as total_sold')
            ->groupBy('product_id')
            ->pluck('total_sold', 'product_id');

        // Rekomendasi PBF termurah dari riwayat Faktur & PO
        $cheapestSuppliers = [];
        $invRows = PurchaseInvoiceItem::with('invoice:id,supplier_id')
            ->whereHas('invoice')
            ->get(['product_id', 'purchase_invoice_id', 'buy_price']);

        foreach ($invRows as $row) {
            $supId = $row->invoice?->supplier_id;
            if (! $supId) {
                continue;
            }
            $pid = $row->product_id;
            $price = (float) $row->buy_price;
            if (! isset($cheapestSuppliers[$pid]) || $price < $cheapestSuppliers[$pid]['price']) {
                $cheapestSuppliers[$pid] = ['supplier_id' => $supId, 'price' => $price];
            }
        }

        $products = Product::where('is_active', true)->orderBy('name')->get();
        $createdCount = 0;

        DB::transaction(function () use (
            $products,
            $excludedIds,
            $usableStocks,
            $nearExpiryStocks,
            $salesVelocity30d,
            $cheapestSuppliers,
            $tenantId,
            $branchId,
            $userId,
            &$createdCount
        ) {
            foreach ($products as $product) {
                if (isset($excludedIds[$product->id])) {
                    continue;
                }

                $minStock = (float) $product->min_stock;
                if ($minStock <= 0) {
                    continue;
                }

                $usable = (float) ($usableStocks[$product->id] ?? 0);
                if ($usable > $minStock) {
                    continue;
                }

                $sold30d = (float) ($salesVelocity30d[$product->id] ?? 0);
                $maxStock = (float) $product->max_stock;
                $targetStock = max($maxStock, ceil($sold30d), $minStock * 2);
                $suggestedQty = max(1, (int) ceil($targetStock - $usable));

                $nearExp = (float) ($nearExpiryStocks[$product->id] ?? 0);
                $noteParts = [
                    sprintf('Otomatis: Stok layak %s <= Min %s', rtrim(rtrim(number_format($usable, 2, '.', ''), '0'), '.'), rtrim(rtrim(number_format($minStock, 2, '.', ''), '0'), '.')),
                ];
                if ($sold30d > 0) {
                    $noteParts[] = 'Terjual 30h: '.(int) ceil($sold30d);
                }
                if ($nearExp > 0) {
                    $noteParts[] = 'ED <30h: '.(int) $nearExp;
                }

                PurchaseDefecta::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'suggested_qty' => $suggestedQty,
                    'requested_qty' => $suggestedQty,
                    'preferred_supplier_id' => $cheapestSuppliers[$product->id]['supplier_id'] ?? null,
                    'status' => 'pending',
                    'notes' => implode(' | ', $noteParts),
                    'user_id' => $userId,
                ]);
                $createdCount++;
            }
        });

        if ($createdCount === 0) {
            return redirect()->route('purchasing.defecta')
                ->with('success', 'Semua stok obat aman di atas batas minimum atau sudah masuk ke Defecta / PO aktif.');
        }

        return redirect()->route('purchasing.defecta')
            ->with('success', "{$createdCount} item dengan stok menipis berhasil ditambahkan ke Buku Defecta beserta rekomendasi PBF termurah.");
    }

    public function defectaToOrder(Request $request): RedirectResponse
    {
        $request->validate([
            'defecta_ids' => ['required', 'array', 'min:1'],
            'defecta_ids.*' => ['required', 'exists:purchase_defestas,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.supplier_id' => ['nullable', 'exists:suppliers,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.buy_price' => ['required', 'numeric', 'min:0'],
        ]);

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();
        $fallbackSupplierId = $request->input('supplier_id') ? (int) $request->input('supplier_id') : null;
        $defectaIds = array_values(array_unique(array_map('intval', $request->input('defecta_ids', []))));

        // Group items by supplier_id (1 PO per Supplier PBF)
        $groupedBySupplier = [];
        foreach ($request->input('items', []) as $item) {
            $itemSupplierId = ! empty($item['supplier_id']) ? (int) $item['supplier_id'] : $fallbackSupplierId;
            if (! $itemSupplierId) {
                return back()->with('error', 'Setiap item wajib memiliki Supplier / PBF sebelum Surat Pesanan diterbitkan.')->withInput();
            }
            $groupedBySupplier[$itemSupplierId][] = $item;
        }

        try {
            $createdPoNumbers = DB::transaction(function () use ($request, $tenantId, $branchId, $userId, $defectaIds, $groupedBySupplier) {
                $lockedDefectas = PurchaseDefecta::where('branch_id', $branchId)
                    ->whereIn('id', $defectaIds)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->get();

                if ($lockedDefectas->count() !== count($defectaIds)) {
                    throw new BusinessRuleException('Sebagian item defecta sudah diproses menjadi PO sebelumnya.');
                }

                $poNumbers = [];
                foreach ($groupedBySupplier as $supplierId => $supplierItems) {
                    $po = $this->createPurchaseOrder(
                        $tenantId,
                        $branchId,
                        $userId,
                        (int) $supplierId,
                        $request->input('order_date'),
                        $request->input('expected_delivery_date'),
                        $request->input('notes'),
                        $supplierItems
                    );
                    $poNumbers[] = $po->po_number;
                }

                PurchaseDefecta::whereIn('id', $lockedDefectas->pluck('id'))
                    ->update(['status' => 'ordered']);

                return $poNumbers;
            });

            $poList = implode(', ', $createdPoNumbers);
            $count = count($createdPoNumbers);

            return redirect()->route('purchasing.orders')
                ->with('success', "{$count} Surat Pesanan ({$poList}) berhasil dibuat otomatis dari Buku Defecta.");
        } catch (BusinessRuleException $e) {
            return redirect()->route('purchasing.defecta')->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('purchasing.defecta')->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.');
        }
    }

    // --- 2. SURAT PESANAN (PO) ---
    public function orders(): View
    {
        $branchId = TenantContext::getBranchId();
        $orders = PurchaseOrder::with(['supplier', 'user', 'items.product'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.purchasing.orders', compact('orders'));
    }

    public function createOrder(): View
    {
        $products = Product::with('baseUnit')->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('modules.purchasing.orders_create', compact('products', 'suppliers'));
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.buy_price' => ['required', 'numeric', 'min:0'],
        ]);

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();

        DB::transaction(function () use ($request, $tenantId, $branchId, $userId) {
            $this->createPurchaseOrder(
                $tenantId,
                $branchId,
                $userId,
                (int) $request->input('supplier_id'),
                $request->input('order_date'),
                $request->input('expected_delivery_date'),
                $request->input('notes'),
                $request->input('items')
            );
        });

        return redirect()->route('purchasing.orders')->with('success', 'Surat Pesanan (PO) berhasil dibuat dan siap diunduh (PDF / Excel).');
    }

    public function orderPdf(PurchaseOrder $order): View
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $order->branch_id !== (int) $branchId, 403);

        $order->load(['supplier', 'user', 'items.product.baseUnit', 'items.unit']);
        $branch = Branch::find($branchId);

        return view('modules.purchasing.orders_pdf', compact('order', 'branch'));
    }

    public function orderExcel(PurchaseOrder $order): Response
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

    private function createPurchaseOrder(
        int $tenantId,
        int $branchId,
        int $userId,
        int $supplierId,
        string $orderDate,
        ?string $expectedDeliveryDate,
        ?string $notes,
        array $itemsInput
    ): PurchaseOrder {
        $poNumber = DocumentNumberGenerator::generate('po', $tenantId, $branchId, 'PO');

        $subtotal = 0;
        $orderItems = [];

        foreach ($itemsInput as $item) {
            $product = Product::findOrFail($item['product_id']);
            $qty = (float) $item['quantity'];
            $price = (float) $item['buy_price'];
            $lineTotal = $qty * $price;
            $subtotal += $lineTotal;

            $orderItems[] = [
                'product_id' => $product->id,
                'unit_id' => $product->base_unit_id,
                'quantity_ordered' => $qty,
                'quantity_received' => 0,
                'buy_price' => $price,
                'discount_percentage' => 0,
                'subtotal' => $lineTotal,
            ];
        }

        $po = PurchaseOrder::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'supplier_id' => $supplierId,
            'po_number' => $poNumber,
            'order_date' => $orderDate,
            'expected_delivery_date' => $expectedDeliveryDate,
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => $subtotal,
            'status' => 'sent',
            'user_id' => $userId,
            'notes' => $notes,
        ]);

        foreach ($orderItems as $oItem) {
            $po->items()->create($oItem);
        }

        return $po;
    }

    // --- 3. FAKTUR PEMBELIAN & PENERIMAAN BARANG ---
    public function invoices(): View
    {
        $branchId = TenantContext::getBranchId();
        $invoices = PurchaseInvoice::with(['supplier', 'items.product'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.purchasing.invoices', compact('invoices'));
    }

    public function createInvoice(Request $request, InvoiceTextParserService $parser): View
    {
        $branchId = TenantContext::getBranchId();
        $activeBranch = Branch::find($branchId);
        $products = Product::with(['baseUnit', 'unitConversions.fromUnit', 'unitConversions.toUnit'])
            ->orderBy('name')
            ->get();
        $allUnits = ProductUnit::orderBy('name')->get(['id', 'name', 'code']);
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $pendingPOs = PurchaseOrder::with(['supplier', 'items.product.baseUnit', 'items.unit'])
            ->where('branch_id', $branchId)
            ->whereIn('status', ['sent', 'received_partial'])
            ->latest()
            ->get();

        $scannedItems = session('scanned_faktur_items', []);
        $scannedInvoiceNumber = session('scanned_invoice_number', '');
        $scannedSupplierId = session('scanned_supplier_id', '');
        $selectedPoId = (string) $request->query('po_id', '');
        $aiStatus = $parser->aiStatus();

        return view('modules.purchasing.invoices_create', compact(
            'activeBranch',
            'products',
            'allUnits',
            'suppliers',
            'pendingPOs',
            'scannedItems',
            'scannedInvoiceNumber',
            'scannedSupplierId',
            'selectedPoId',
            'aiStatus'
        ));
    }

    public function storeInvoice(Request $request): RedirectResponse
    {
        $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'sales_name' => ['nullable', 'string', 'max:100'],
            'supplier_invoice_number' => ['required', 'string', 'max:100'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'invoice_date' => ['required', 'date'],
            'receiving_location' => ['required', 'string', 'max:100'],
            'payment_type' => ['required', 'in:kredit,tunai'],
            'payment_term_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'due_date' => ['required', 'date'],
            'discount_type' => ['nullable', 'in:percent,tiered'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_3' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_reduces_hpp' => ['nullable', 'boolean'],
            'default_ppn_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cashback_amount' => ['nullable', 'numeric', 'min:0'],
            'other_cost_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'exists:product_units,id'],
            'items.*.conversion_factor' => ['nullable', 'numeric', 'min:0.0001'],
            'items.*.batch_number' => ['required', 'string', 'max:100'],
            'items.*.expired_date' => ['required', 'date', 'after:today'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.buy_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();
        $supplierId = (int) $request->input('supplier_id');
        $supplierInvoiceNumber = trim((string) $request->input('supplier_invoice_number'));

        // Guard: prevent duplicate supplier invoice number for the same supplier & tenant
        $duplicateExists = PurchaseInvoice::where('tenant_id', $tenantId)
            ->where('supplier_id', $supplierId)
            ->where('supplier_invoice_number', $supplierInvoiceNumber)
            ->exists();

        if ($duplicateExists) {
            return back()
                ->with('error', "No. Faktur '{$supplierInvoiceNumber}' untuk supplier ini sudah pernah diinput sebelumnya.")
                ->withInput();
        }

        $paymentType = $request->input('payment_type', 'kredit');
        $isPaidCash = $paymentType === 'tunai';
        $paymentTermDays = $isPaidCash ? 0 : (int) $request->input('payment_term_days', 7);
        $discountType = $request->input('discount_type', 'percent');
        $discountPercent = (float) $request->input('discount_percent', 0);
        $discount1 = (float) $request->input('discount_1', 0);
        $discount2 = (float) $request->input('discount_2', 0);
        $discount3 = (float) $request->input('discount_3', 0);
        $discountReducesHpp = $request->boolean('discount_reduces_hpp', true);
        $defaultPpnPercent = (float) $request->input('default_ppn_percent', 0);
        $cashbackAmount = (float) $request->input('cashback_amount', 0);
        $otherCostAmount = (float) $request->input('other_cost_amount', 0);

        try {
            DB::transaction(function () use (
                $request,
                $tenantId,
                $branchId,
                $userId,
                $paymentType,
                $isPaidCash,
                $paymentTermDays,
                $discountType,
                $discountPercent,
                $discount1,
                $discount2,
                $discount3,
                $discountReducesHpp,
                $defaultPpnPercent,
                $cashbackAmount,
                $otherCostAmount
            ) {
                $invNumber = DocumentNumberGenerator::generate('purchase_invoice', $tenantId, $branchId, 'INV/PB');
                $itemsNetBeforeInvoiceDiscount = 0.0;
                $totalTaxAmount = 0.0;
                $preparedItems = [];

                foreach ($request->input('items') as $item) {
                    $product = Product::findOrFail($item['product_id']);
                    $unitId = (int) ($item['unit_id'] ?? $product->base_unit_id);
                    $conversionFactor = 1.0;

                    if ($unitId !== (int) $product->base_unit_id) {
                        $submittedFactor = (float) ($item['conversion_factor'] ?? 0);
                        $conversion = ProductUnitConversion::where('product_id', $product->id)
                            ->where('from_unit_id', $unitId)
                            ->where('to_unit_id', $product->base_unit_id)
                            ->first();

                        if ($submittedFactor > 0) {
                            $conversionFactor = $submittedFactor;
                            // Auto-save conversion factor to master product for future invoices
                            ProductUnitConversion::withoutGlobalScopes()->updateOrCreate(
                                [
                                    'tenant_id' => $tenantId,
                                    'product_id' => $product->id,
                                    'from_unit_id' => $unitId,
                                    'to_unit_id' => $product->base_unit_id,
                                ],
                                [
                                    'conversion_factor' => $conversionFactor,
                                    'sell_price' => $product->sell_price * $conversionFactor,
                                ]
                            );
                        } elseif ($conversion && (float) $conversion->conversion_factor > 0) {
                            $conversionFactor = (float) $conversion->conversion_factor;
                        } else {
                            $unitId = (int) $product->base_unit_id;
                        }
                    }

                    $qty = (float) $item['quantity'];
                    $baseQty = $qty * $conversionFactor;
                    $price = (float) $item['buy_price'];
                    $itemDiscountPct = (float) ($item['discount_percentage'] ?? 0);
                    $itemTaxPct = (float) ($item['tax_percentage'] ?? $defaultPpnPercent);

                    $grossLine = $qty * $price;
                    $afterItemDiscount = $grossLine * (1 - ($itemDiscountPct / 100));
                    $lineTax = $afterItemDiscount * ($itemTaxPct / 100);
                    $lineSubtotal = $afterItemDiscount + $lineTax;

                    $hppPerBaseUnit = $baseQty > 0 ? ($afterItemDiscount / $baseQty) : 0;

                    $itemsNetBeforeInvoiceDiscount += $afterItemDiscount;
                    $totalTaxAmount += $lineTax;

                    $preparedItems[] = [
                        'product' => $product,
                        'unit_id' => $unitId,
                        'conversion_factor' => $conversionFactor,
                        'batch_number' => strtoupper(trim($item['batch_number'])),
                        'expired_date' => $item['expired_date'],
                        'quantity' => $qty,
                        'base_quantity' => $baseQty,
                        'buy_price' => $price,
                        'hpp_per_base_unit' => round($hppPerBaseUnit, 2),
                        'discount_percentage' => $itemDiscountPct,
                        'tax_percentage' => $itemTaxPct,
                        'after_item_discount' => $afterItemDiscount,
                        'line_tax' => $lineTax,
                        'subtotal' => round($lineSubtotal, 2),
                        'notes' => $item['notes'] ?? null,
                    ];
                }

                // Calculate invoice-level discount (single % or tiered Disc 1 -> Disc 2 -> Disc 3)
                if ($discountType === 'tiered') {
                    $remaining = $itemsNetBeforeInvoiceDiscount;
                    $remaining *= (1 - ($discount1 / 100));
                    $remaining *= (1 - ($discount2 / 100));
                    $remaining *= (1 - ($discount3 / 100));
                    $invoiceDiscountAmount = max(0, $itemsNetBeforeInvoiceDiscount - $remaining);
                } else {
                    $invoiceDiscountAmount = $itemsNetBeforeInvoiceDiscount * ($discountPercent / 100);
                }

                $invoiceDiscountRatio = ($discountReducesHpp && $itemsNetBeforeInvoiceDiscount > 0)
                    ? max(0, ($itemsNetBeforeInvoiceDiscount - $invoiceDiscountAmount) / $itemsNetBeforeInvoiceDiscount)
                    : 1.0;

                $grandTotal = max(0, $itemsNetBeforeInvoiceDiscount - $invoiceDiscountAmount + $totalTaxAmount - $cashbackAmount + $otherCostAmount);
                $amountPaid = $isPaidCash ? $grandTotal : 0;
                $balanceDue = $grandTotal - $amountPaid;
                $paymentStatus = $isPaidCash ? 'paid' : 'unpaid';

                $invoice = PurchaseInvoice::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'receiving_location' => $request->input('receiving_location', 'Pelayanan'),
                    'supplier_id' => $request->input('supplier_id'),
                    'sales_name' => $request->input('sales_name'),
                    'purchase_order_id' => $request->input('purchase_order_id') ?: null,
                    'invoice_number' => $invNumber,
                    'supplier_invoice_number' => $request->input('supplier_invoice_number'),
                    'invoice_date' => $request->input('invoice_date'),
                    'received_at' => now(),
                    'due_date' => $request->input('due_date'),
                    'payment_type' => $paymentType,
                    'payment_term_days' => $paymentTermDays,
                    'subtotal' => round($itemsNetBeforeInvoiceDiscount, 2),
                    'discount_type' => $discountType,
                    'discount_percent' => $discountPercent,
                    'discount_1' => $discount1,
                    'discount_2' => $discount2,
                    'discount_3' => $discount3,
                    'discount_amount' => round($invoiceDiscountAmount, 2),
                    'discount_reduces_hpp' => $discountReducesHpp,
                    'default_ppn_percent' => $defaultPpnPercent,
                    'tax_amount' => round($totalTaxAmount, 2),
                    'cashback_amount' => round($cashbackAmount, 2),
                    'other_cost_amount' => round($otherCostAmount, 2),
                    'grand_total' => round($grandTotal, 2),
                    'amount_paid' => round($amountPaid, 2),
                    'balance_due' => round($balanceDue, 2),
                    'payment_status' => $paymentStatus,
                    'user_id' => $userId,
                    'notes' => $request->input('notes'),
                ]);

                // Update stock and batch for each received medicine
                foreach ($preparedItems as $pItem) {
                    $netForHpp = ($pItem['after_item_discount'] * $invoiceDiscountRatio) + $pItem['line_tax'];
                    $hppAcquisition = $pItem['base_quantity'] > 0
                        ? round($netForHpp / $pItem['base_quantity'], 2)
                        : 0.0;

                    $invoice->items()->create([
                        'product_id' => $pItem['product']->id,
                        'unit_id' => $pItem['unit_id'],
                        'conversion_factor' => $pItem['conversion_factor'],
                        'batch_number' => $pItem['batch_number'],
                        'expired_date' => $pItem['expired_date'],
                        'quantity' => $pItem['quantity'],
                        'base_quantity' => $pItem['base_quantity'],
                        'buy_price' => $pItem['buy_price'],
                        'hpp_per_base_unit' => $pItem['hpp_per_base_unit'],
                        'discount_percentage' => $pItem['discount_percentage'],
                        'tax_percentage' => $pItem['tax_percentage'],
                        'hpp_acquisition' => $hppAcquisition,
                        'subtotal' => $pItem['subtotal'],
                        'notes' => $pItem['notes'],
                    ]);

                    $this->inventoryService->addStock(
                        product: $pItem['product'],
                        batchNumber: $pItem['batch_number'],
                        expiredDate: $pItem['expired_date'],
                        quantity: $pItem['base_quantity'],
                        buyPrice: $hppAcquisition,
                        referenceType: 'purchase_invoice',
                        referenceId: $invoice->id,
                        branchId: $branchId,
                        notes: "Penerimaan Faktur Pembelian {$invNumber}"
                    );
                }

                if ($invoice->purchase_order_id) {
                    $po = PurchaseOrder::with('items')
                        ->where('id', $invoice->purchase_order_id)
                        ->where('branch_id', $branchId)
                        ->lockForUpdate()
                        ->first();

                    if ($po) {
                        foreach ($preparedItems as $pItem) {
                            $remainingToAssign = (float) $pItem['base_quantity'];
                            foreach ($po->items as $poItem) {
                                if ((int) $poItem->product_id !== (int) $pItem['product']->id || $remainingToAssign <= 0) {
                                    continue;
                                }
                                $poItem->quantity_received = (float) $poItem->quantity_received + $remainingToAssign;
                                $poItem->save();
                                $remainingToAssign = 0;
                            }
                        }

                        $allFulfilled = $po->items->every(
                            fn (PurchaseOrderItem $poItem): bool => (float) $poItem->quantity_received >= (float) $poItem->quantity_ordered
                        );
                        $anyReceived = $po->items->contains(
                            fn (PurchaseOrderItem $poItem): bool => (float) $poItem->quantity_received > 0
                        );

                        if ($allFulfilled) {
                            $po->status = 'received_full';
                        } elseif ($anyReceived) {
                            $po->status = 'received_partial';
                        }
                        $po->save();
                    }
                }

                // Automatic Double-Entry Accounting Journal
                $supplier = Supplier::find($request->input('supplier_id'));
                if ($isPaidCash) {
                    // Cash purchase: Debit Persediaan (1-1004), Credit Kas (1-1001)
                    $this->accountingService->postJournal(
                        description: "Faktur Pembelian Tunai {$invNumber} - {$supplier?->name}",
                        lines: [
                            ['account_code' => '1-1004', 'debit' => round($grandTotal, 2), 'credit' => 0, 'memo' => 'Persediaan Obat Masuk'],
                            ['account_code' => '1-1001', 'debit' => 0, 'credit' => round($grandTotal, 2), 'memo' => 'Kas Keluar Pembelian Tunai'],
                        ],
                        referenceType: 'purchase_invoice',
                        referenceId: $invoice->id,
                        entryDate: $request->input('invoice_date'),
                        tenantId: $tenantId,
                        branchId: $branchId
                    );
                } else {
                    // Credit purchase: Debit Persediaan (1-1004), Credit Hutang Usaha (2-1001)
                    $this->accountingService->postJournal(
                        description: "Faktur Pembelian Kredit {$invNumber} - {$supplier?->name}",
                        lines: [
                            ['account_code' => '1-1004', 'debit' => round($grandTotal, 2), 'credit' => 0, 'memo' => 'Persediaan Obat Masuk'],
                            ['account_code' => '2-1001', 'debit' => 0, 'credit' => round($grandTotal, 2), 'memo' => 'Hutang Usaha Supplier PBF'],
                        ],
                        referenceType: 'purchase_invoice',
                        referenceId: $invoice->id,
                        entryDate: $request->input('invoice_date'),
                        tenantId: $tenantId,
                        branchId: $branchId
                    );
                }
            });

            return redirect()->route('purchasing.invoices')->with('success', 'Faktur pembelian berhasil diterima, batch obat bertambah, dan jurnal akuntansi telah diposting.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.')->withInput();
        }
    }

    // --- 4. BUKU HUTANG DAGANG (AP) & PEMBAYARAN SUPPLIER ---
    public function payables(): View
    {
        $branchId = TenantContext::getBranchId();
        $invoices = PurchaseInvoice::with(['supplier'])
            ->where('branch_id', $branchId)
            ->where('payment_status', '!=', 'paid')
            ->orderBy('due_date', 'asc')
            ->paginate(15);

        $totalHutang = PurchaseInvoice::where('branch_id', $branchId)->sum('balance_due');

        return view('modules.purchasing.payables', compact('invoices', 'totalHutang'));
    }

    public function showPayableForm(PurchaseInvoice $invoice): View
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $invoice->branch_id !== (int) $branchId, 403);
        $invoice->load('supplier');

        return view('modules.purchasing.payables_pay', compact('invoice'));
    }

    public function payPayable(Request $request, PurchaseInvoice $invoice): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        abort_if((int) $invoice->branch_id !== (int) $branchId, 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'in:cash,bank'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $userId = auth()->id();
        $amount = (float) $validated['amount'];

        try {
            DB::transaction(function () use ($invoice, $validated, $amount, $tenantId, $branchId, $userId) {
                $lockedInvoice = PurchaseInvoice::where('tenant_id', $tenantId)
                    ->where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->findOrFail($invoice->id);

                if ((float) $lockedInvoice->balance_due <= 0) {
                    throw new BusinessRuleException('Hutang faktur ini sudah lunas.');
                }

                if ($amount > (float) $lockedInvoice->balance_due + 0.01) {
                    throw new BusinessRuleException('Nominal pembayaran melebihi sisa hutang.');
                }

                $payNumber = DocumentNumberGenerator::generate('supplier_payment', $tenantId, $branchId, 'PAY/SUP');

                SupplierPayment::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'supplier_id' => $lockedInvoice->supplier_id,
                    'purchase_invoice_id' => $lockedInvoice->id,
                    'payment_number' => $payNumber,
                    'payment_date' => $validated['payment_date'],
                    'amount' => $amount,
                    'payment_method' => $validated['payment_method'],
                    'user_id' => $userId,
                    'notes' => $validated['notes'] ?? null,
                ]);

                $newPaid = (float) $lockedInvoice->amount_paid + $amount;
                $newBalance = max(0, (float) $lockedInvoice->grand_total - $newPaid);
                $status = $newBalance <= 0.01 ? 'paid' : 'partial';

                $lockedInvoice->update([
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                    'payment_status' => $status,
                ]);

                // Post Accounting Journal: Debit Hutang Usaha (2-1001), Credit Kas/Bank (1-1001 / 1-1002)
                $creditAccount = $validated['payment_method'] === 'cash' ? '1-1001' : '1-1002';
                $this->accountingService->postJournal(
                    description: "Pelunasan Hutang Supplier {$lockedInvoice->supplier->name} [Faktur {$lockedInvoice->invoice_number}]",
                    lines: [
                        ['account_code' => '2-1001', 'debit' => $amount, 'credit' => 0, 'memo' => 'Debit Hutang Usaha'],
                        ['account_code' => $creditAccount, 'debit' => 0, 'credit' => $amount, 'memo' => 'Kredit Kas/Bank Keluar'],
                    ],
                    referenceType: 'supplier_payment',
                    referenceId: $lockedInvoice->id,
                    entryDate: $validated['payment_date'],
                    tenantId: $tenantId,
                    branchId: $branchId
                );
            });

            return redirect()->route('purchasing.payables')->with('success', 'Pembayaran hutang sebesar Rp '.number_format($amount, 0, ',', '.').' berhasil dicatat dan diposting ke Jurnal Akuntansi.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.');
        }
    }

    // --- 5. RETUR PEMBELIAN KE SUPPLIER ---
    public function returns(Request $request): View
    {
        $branchId = TenantContext::getBranchId();

        $returns = PurchaseReturn::with(['invoice', 'supplier', 'user', 'items.product', 'items.batch'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.purchasing.returns', compact('returns'));
    }

    public function createReturn(): View
    {
        $branchId = TenantContext::getBranchId();

        $invoices = PurchaseInvoice::with(['supplier', 'items.product'])
            ->where('branch_id', $branchId)
            ->latest()
            ->get();

        // Map (product_id + batch_number) to ProductBatch id in active branch
        $batchLookup = ProductBatch::where('branch_id', $branchId)
            ->get()
            ->keyBy(fn ($b) => $b->product_id.'|'.$b->batch_number);

        foreach ($invoices as $inv) {
            foreach ($inv->items as $it) {
                $matched = $batchLookup->get($it->product_id.'|'.$it->batch_number);
                $it->resolved_batch_id = $matched?->id;
                $it->available_stock = (float) ($matched?->current_stock ?? 0);
            }
        }

        return view('modules.purchasing.returns_create', compact('invoices'));
    }

    public function storeReturn(Request $request): RedirectResponse
    {
        $request->validate([
            'purchase_invoice_id' => ['required', 'exists:purchase_invoices,id'],
            'return_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.product_batch_id' => ['nullable', 'exists:product_batches,id'],
            'items.*.batch_number' => ['nullable', 'string'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.buy_price' => ['required', 'numeric', 'min:0'],
        ]);

        $itemsToReturn = collect($request->input('items'))
            ->filter(fn ($item) => (float) ($item['quantity'] ?? 0) > 0)
            ->values();

        if ($itemsToReturn->isEmpty()) {
            return back()->with('error', 'Masukkan jumlah retur minimal 1 item (lebih dari 0).')->withInput();
        }

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();

        try {
            DB::transaction(function () use ($request, $itemsToReturn, $tenantId, $branchId, $userId) {
                $invoice = PurchaseInvoice::where('tenant_id', $tenantId)->findOrFail($request->input('purchase_invoice_id'));
                $returnNumber = DocumentNumberGenerator::generate('purchase_return', $tenantId, $branchId, 'PRT');

                $totalAmount = 0;
                $preparedItems = [];

                foreach ($itemsToReturn as $item) {
                    $qty = (float) $item['quantity'];
                    $price = (float) $item['buy_price'];
                    $subtotal = $qty * $price;

                    $batchQuery = ProductBatch::where('tenant_id', $tenantId)
                        ->where('branch_id', $branchId)
                        ->lockForUpdate();

                    if (! empty($item['product_batch_id'])) {
                        $batch = (clone $batchQuery)->where('id', $item['product_batch_id'])->first();
                    } else {
                        $batch = (clone $batchQuery)
                            ->where('product_id', $item['product_id'])
                            ->when(! empty($item['batch_number']), fn ($q) => $q->where('batch_number', $item['batch_number']))
                            ->first();
                    }

                    if (! $batch || $batch->current_stock < $qty) {
                        $sisa = $batch ? (float) $batch->current_stock : 0;
                        $batchLabel = $batch?->batch_number ?? ($item['batch_number'] ?? '-');
                        throw new BusinessRuleException("Stok batch {$batchLabel} tidak mencukupi untuk diretur (sisa stok saat ini: {$sisa}, diminta retur: {$qty}).");
                    }

                    $beforeStock = $batch->current_stock;
                    $batch->decrement('current_stock', $qty);
                    $afterStock = $batch->fresh()->current_stock;

                    StockMovement::create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'product_id' => $item['product_id'],
                        'product_batch_id' => $batch->id,
                        'movement_type' => 'out',
                        'quantity_in' => 0,
                        'quantity_out' => $qty,
                        'before_stock' => $beforeStock,
                        'after_stock' => $afterStock,
                        'reference_type' => 'PurchaseReturn',
                        'reference_id' => $invoice->id,
                        'user_id' => $userId,
                        'notes' => "Retur Pembelian Faktur {$invoice->invoice_number} ke {$invoice->supplier->name} [{$returnNumber}]",
                    ]);

                    $totalAmount += $subtotal;
                    $preparedItems[] = [
                        'product_id' => $item['product_id'],
                        'product_batch_id' => $batch->id,
                        'quantity' => $qty,
                        'buy_price' => $price,
                        'subtotal' => $subtotal,
                    ];
                }

                $purchaseReturn = PurchaseReturn::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'return_number' => $returnNumber,
                    'purchase_invoice_id' => $invoice->id,
                    'supplier_id' => $invoice->supplier_id,
                    'user_id' => $userId,
                    'return_date' => $request->input('return_date'),
                    'total_return_amount' => $totalAmount,
                    'deduct_ap' => true,
                    'reason' => $request->input('reason'),
                    'status' => 'completed',
                ]);

                foreach ($preparedItems as $pItem) {
                    $purchaseReturn->items()->create($pItem);
                }

                // Deduct Accounts Payable on invoice
                $newBalance = max(0, $invoice->balance_due - $totalAmount);
                $newGrandTotal = max(0, $invoice->grand_total - $totalAmount);
                $invoice->update([
                    'grand_total' => $newGrandTotal,
                    'balance_due' => $newBalance,
                    'payment_status' => $newBalance <= 0 ? 'paid' : 'partial',
                ]);

                // Accounting Double-Entry: Debit Hutang Usaha (2-1001), Kredit Persediaan (1-1004)
                $this->accountingService->postJournal(
                    description: "Retur Pembelian Supplier {$invoice->supplier->name} [{$returnNumber}]",
                    lines: [
                        ['account_code' => '2-1001', 'debit' => $totalAmount, 'credit' => 0, 'memo' => 'Pengurangan Hutang Usaha Supplier'],
                        ['account_code' => '1-1004', 'debit' => 0, 'credit' => $totalAmount, 'memo' => 'Pengurangan Persediaan Obat Retur'],
                    ],
                    referenceType: 'PurchaseReturn',
                    referenceId: $purchaseReturn->id,
                    entryDate: $request->input('return_date'),
                    tenantId: $tenantId,
                    branchId: $branchId
                );
            });

            return redirect()->route('purchasing.returns')->with('success', 'Retur pembelian berhasil diproses dan hutang dagang supplier telah disesuaikan.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.')->withInput();
        }
    }

    // --- CEK SUPPLIER TERMURAH PER OBAT ---
    public function priceCompare(Request $request): View|RedirectResponse
    {
        if (AccessControlService::isCostLocked(auth()->user())) {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak: Kunci Angka Modal aktif untuk peran Anda.');
        }
        $search = trim((string) $request->input('search', ''));

        $productsQuery = Product::with('baseUnit')->where('is_active', true)->orderBy('name');
        if ($search !== '') {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%");
            });
        }
        $products = $productsQuery->get();

        $invoiceItems = PurchaseInvoiceItem::with(['invoice.supplier'])
            ->whereHas('invoice')
            ->get()
            ->groupBy('product_id');

        $orderItems = PurchaseOrderItem::with(['order.supplier'])
            ->whereHas('order')
            ->get()
            ->groupBy('product_id');

        $comparisons = [];
        foreach ($products as $prod) {
            $supplierPrices = [];

            foreach ($invoiceItems->get($prod->id, collect()) as $row) {
                $sup = $row->invoice?->supplier;
                if (! $sup) {
                    continue;
                }
                $key = $sup->id;
                $price = (float) $row->buy_price;
                $date = $row->invoice->invoice_date?->format('Y-m-d') ?? '';
                if (! isset($supplierPrices[$key])) {
                    $supplierPrices[$key] = [
                        'supplier_id' => $sup->id,
                        'supplier_name' => $sup->name,
                        'min_price' => $price,
                        'last_price' => $price,
                        'last_date' => $date,
                        'tx_count' => 0,
                        'source' => 'Faktur PBF',
                    ];
                }
                $supplierPrices[$key]['min_price'] = min($supplierPrices[$key]['min_price'], $price);
                if ($date >= $supplierPrices[$key]['last_date']) {
                    $supplierPrices[$key]['last_price'] = $price;
                    $supplierPrices[$key]['last_date'] = $date;
                }
                $supplierPrices[$key]['tx_count']++;
            }

            foreach ($orderItems->get($prod->id, collect()) as $row) {
                $sup = $row->order?->supplier;
                if (! $sup || isset($supplierPrices[$sup->id])) {
                    continue;
                }
                $supplierPrices[$sup->id] = [
                    'supplier_id' => $sup->id,
                    'supplier_name' => $sup->name,
                    'min_price' => (float) $row->buy_price,
                    'last_price' => (float) $row->buy_price,
                    'last_date' => $row->order->order_date?->format('Y-m-d') ?? '',
                    'tx_count' => 1,
                    'source' => 'PO',
                ];
            }

            if (empty($supplierPrices)) {
                $comparisons[] = [
                    'product' => $prod,
                    'cheapest' => null,
                    'most_expensive' => null,
                    'price_spread' => 0.0,
                    'offers' => [],
                ];

                continue;
            }

            usort($supplierPrices, fn ($a, $b) => $a['last_price'] <=> $b['last_price']);
            $cheapest = $supplierPrices[0];
            $mostExpensive = $supplierPrices[count($supplierPrices) - 1];
            $priceSpread = max(0.0, $mostExpensive['last_price'] - $cheapest['last_price']);

            $comparisons[] = [
                'product' => $prod,
                'cheapest' => $cheapest,
                'most_expensive' => $mostExpensive,
                'price_spread' => $priceSpread,
                'offers' => $supplierPrices,
            ];
        }

        return view('modules.purchasing.price_compare', compact('comparisons', 'search'));
    }

    // --- SCAN & PARSE FAKTUR PBF OTOMATIS (GROQ AI + TEXT FALLBACK) ---
    public function parseInvoiceText(Request $request, InvoiceTextParserService $parser): JsonResponse
    {
        $request->validate([
            'faktur_text' => ['nullable', 'string'],
            'faktur_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'use_ai' => ['nullable', 'boolean'],
            'default_ppn_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $rawText = (string) $request->input('faktur_text', '');
        $imageFile = $request->file('faktur_image');
        $useAi = $request->boolean('use_ai', (bool) $imageFile);
        $defaultPpn = (float) $request->input('default_ppn_percent', 0);

        if (! $imageFile && trim($rawText) === '') {
            return response()->json([
                'error' => 'Unggah foto faktur atau tempelkan teks faktur terlebih dahulu.',
                'items' => [],
                'unmatched_lines' => [],
            ], 422);
        }

        $products = Product::orderBy('name')->get(['id', 'base_unit_id', 'code', 'barcode', 'name', 'generic_name', 'buy_price']);

        if ($imageFile || $useAi) {
            $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']);
            $result = $parser->parseWithGroq($rawText, $imageFile, $products, $suppliers, $defaultPpn);

            if (! empty($result['error'])) {
                return response()->json($result, 422);
            }

            return response()->json($result);
        }

        $result = $parser->parseText($rawText, $products, $defaultPpn);

        return response()->json($result);
    }

    public function productPurchaseHistory(Product $product): JsonResponse
    {
        $branchId = TenantContext::getBranchId();

        $history = PurchaseInvoiceItem::with(['invoice.supplier', 'unit'])
            ->where('product_id', $product->id)
            ->whereHas('invoice', fn ($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function (PurchaseInvoiceItem $item): array {
                return [
                    'invoice_number' => $item->invoice?->supplier_invoice_number ?: $item->invoice?->invoice_number,
                    'invoice_date' => $item->invoice?->invoice_date?->format('d/m/Y') ?? '-',
                    'supplier_name' => $item->invoice?->supplier?->name ?? '-',
                    'batch_number' => $item->batch_number,
                    'quantity' => (float) $item->quantity,
                    'unit_name' => $item->unit?->name ?? '-',
                    'buy_price' => (float) $item->buy_price,
                    'discount_percentage' => (float) $item->discount_percentage,
                    'hpp_acquisition' => (float) ($item->hpp_acquisition ?: $item->buy_price),
                ];
            });

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'code' => $product->code,
            ],
            'history' => $history,
        ]);
    }

    public function scanInvoiceForm(): View
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products = Product::orderBy('name')->get(['id', 'code', 'barcode', 'name', 'buy_price']);

        return view('modules.purchasing.invoices_scan', compact('suppliers', 'products'));
    }

    public function scanInvoiceProcess(Request $request, InvoiceTextParserService $parser): RedirectResponse
    {
        $request->validate([
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'supplier_invoice_number' => ['nullable', 'string', 'max:100'],
            'faktur_file' => ['nullable', 'file', 'mimes:csv,txt'],
            'faktur_text' => ['nullable', 'string'],
        ]);

        $rawText = '';
        if ($request->hasFile('faktur_file')) {
            $rawText = file_get_contents($request->file('faktur_file')->getRealPath());
        } elseif ($request->filled('faktur_text')) {
            $rawText = $request->input('faktur_text');
        }

        if (trim($rawText) === '') {
            return back()->with('error', 'Unggah file faktur CSV/TXT atau tempelkan teks hasil scan OCR faktur PBF.');
        }

        $products = Product::orderBy('name')->get(['id', 'base_unit_id', 'code', 'barcode', 'name', 'generic_name', 'buy_price']);
        $parsed = $parser->parseText($rawText, $products);
        $scannedItems = $parsed['items'];

        if (empty($scannedItems)) {
            return back()->with('error', 'Tidak ada baris obat yang cocok dari hasil scan. Gunakan format: Nama/Kode Obat | Batch | YYYY-MM-DD | Qty | Harga Beli')->withInput();
        }

        return redirect()->route('purchasing.invoices.create')
            ->with('scanned_faktur_items', $scannedItems)
            ->with('scanned_invoice_number', $request->input('supplier_invoice_number', ''))
            ->with('scanned_supplier_id', $request->input('supplier_id', ''))
            ->with('success', count($scannedItems).' item obat berhasil diekstrak dari scan faktur PBF. Silakan periksa & simpan.');
    }
}
