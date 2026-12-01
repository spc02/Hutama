<?php

namespace App\Modules\Purchasing\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Purchasing\Models\PurchaseDefecta;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Models\PurchaseOrderItem;
use App\Modules\Purchasing\Requests\ConvertDefectaToOrderRequest;
use App\Modules\Purchasing\Requests\StoreDefectaRequest;
use App\Modules\Purchasing\Services\PurchaseOrderService;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class DefectaController extends Controller
{
    public function __construct(
        protected PurchaseOrderService $purchaseOrderService
    ) {}

    public function index(Request $request): View
    {
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        if (Cache::add("defecta_auto_sync_{$branchId}", true, now()->addSeconds(30))) {
            $this->syncLowStockDefectas((int) $tenantId, (int) $branchId, auth()->id());
        }

        $status = $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'ordered'], true)) {
            $status = 'pending';
        }

        $defestas = PurchaseDefecta::with(['product.baseUnit', 'preferredSupplier'])
            ->where('branch_id', $branchId)
            ->where('status', $status)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $productIds = $defestas->getCollection()->pluck('product_id')->unique()->all();
        $branchStocks = empty($productIds)
            ? collect()
            : ProductBatch::where('branch_id', $branchId)
                ->whereIn('product_id', $productIds)
                ->where('status', 'active')
                ->where('current_stock', '>', 0)
                ->where('expired_date', '>', now()->toDateString())
                ->selectRaw('product_id, SUM(current_stock) as total_usable')
                ->groupBy('product_id')
                ->pluck('total_usable', 'product_id');

        return view('modules.purchasing.defecta', compact('defestas', 'status', 'branchStocks'));
    }

    public function create(): View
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
        $supplierPriceMap = $this->buildSupplierPriceMap($defectas->pluck('product_id')->unique()->all());

        return view('modules.purchasing.defecta_to_order', compact('defectas', 'suppliers', 'supplierPriceMap'));
    }

    /**
     * Build per-product supplier price tiers (cheapest, expensive, normal) from invoice and PO history.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, array<int, array{price: float, tier: string}>>
     */
    private function buildSupplierPriceMap(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        $invoiceItems = PurchaseInvoiceItem::with('invoice:id,supplier_id,invoice_date')
            ->whereIn('product_id', $productIds)
            ->whereHas('invoice')
            ->get()
            ->groupBy('product_id');

        $orderItems = PurchaseOrderItem::with('order:id,supplier_id,order_date')
            ->whereIn('product_id', $productIds)
            ->whereHas('order')
            ->get()
            ->groupBy('product_id');

        $result = [];

        foreach ($productIds as $productId) {
            $latestBySupplier = [];

            foreach ($invoiceItems->get($productId, collect()) as $row) {
                $supId = $row->invoice?->supplier_id;
                if (! $supId) {
                    continue;
                }
                $date = $row->invoice->invoice_date?->format('Y-m-d') ?? '';
                if (! isset($latestBySupplier[$supId]) || $date >= $latestBySupplier[$supId]['date']) {
                    $latestBySupplier[$supId] = [
                        'price' => (float) $row->buy_price,
                        'date' => $date,
                    ];
                }
            }

            foreach ($orderItems->get($productId, collect()) as $row) {
                $supId = $row->order?->supplier_id;
                if (! $supId || isset($latestBySupplier[$supId])) {
                    continue;
                }
                $latestBySupplier[$supId] = [
                    'price' => (float) $row->buy_price,
                    'date' => $row->order->order_date?->format('Y-m-d') ?? '',
                ];
            }

            if (empty($latestBySupplier)) {
                $result[$productId] = [];

                continue;
            }

            $prices = array_column($latestBySupplier, 'price');
            $minPrice = min($prices);
            $maxPrice = max($prices);
            $hasSpread = count($prices) >= 2 && $maxPrice > $minPrice;

            $mapped = [];
            foreach ($latestBySupplier as $supId => $info) {
                $tier = 'normal';
                if ($hasSpread) {
                    if ($info['price'] <= $minPrice) {
                        $tier = 'cheapest';
                    } elseif ($info['price'] >= $maxPrice) {
                        $tier = 'expensive';
                    }
                }
                $mapped[(int) $supId] = [
                    'price' => $info['price'],
                    'tier' => $tier,
                ];
            }

            $result[(int) $productId] = $mapped;
        }

        return $result;
    }

    public function store(StoreDefectaRequest $request): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();
        $validated = $request->validated();

        if ($request->has('items')) {
            $defaultNotes = $validated['default_notes'] ?? null;
            $createdCount = 0;
            $mergedCount = 0;

            DB::transaction(function () use ($validated, $tenantId, $branchId, $userId, $defaultNotes, &$createdCount, &$mergedCount): void {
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

        $wasMerged = DB::transaction(fn (): bool => $this->upsertPendingDefecta(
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

    public function autoGenerate(): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $createdCount = $this->syncLowStockDefectas((int) $tenantId, (int) $branchId, auth()->id());

        if ($createdCount === 0) {
            return redirect()->route('purchasing.defecta')
                ->with('success', 'Semua stok obat aman di atas batas minimum atau sudah masuk ke Defecta / PO aktif.');
        }

        return redirect()->route('purchasing.defecta')
            ->with('success', "{$createdCount} item dengan stok menipis berhasil ditambahkan ke Buku Defecta beserta rekomendasi PBF termurah.");
    }

    private function syncLowStockDefectas(int $tenantId, int $branchId, ?int $userId): int
    {
        $today = now()->toDateString();
        $nearExpiryCutoff = now()->addDays(30)->toDateString();

        $existingPendingProductIds = PurchaseDefecta::where('branch_id', $branchId)
            ->where('status', 'pending')
            ->pluck('product_id')
            ->all();

        $activePoProductIds = PurchaseOrderItem::whereHas('order', function ($q) use ($branchId): void {
            $q->where('branch_id', $branchId)
                ->whereIn('status', ['draft', 'sent', 'received_partial']);
        })->pluck('product_id')->all();

        $excludedIds = array_flip(array_merge($existingPendingProductIds, $activePoProductIds));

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

        $salesVelocity30d = SaleItem::whereHas('sale', function ($q) use ($branchId): void {
            $q->where('branch_id', $branchId)
                ->where('sale_date', '>=', now()->subDays(30));
        })
            ->selectRaw('product_id, SUM(quantity) as total_sold')
            ->groupBy('product_id')
            ->pluck('total_sold', 'product_id');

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

        // Remove stale auto-generated pending defectas whose stock is now safely above min_stock
        $autoPendingDefectas = PurchaseDefecta::where('branch_id', $branchId)
            ->where('status', 'pending')
            ->where('notes', 'like', 'Otomatis:%')
            ->get(['id', 'product_id']);

        $productsById = $products->keyBy('id');
        $staleIds = [];
        foreach ($autoPendingDefectas as $autoDef) {
            $prod = $productsById->get($autoDef->product_id);
            if (! $prod) {
                $staleIds[] = $autoDef->id;

                continue;
            }
            $usableNow = (float) ($usableStocks[$prod->id] ?? 0);
            $minNow = (float) $prod->min_stock;
            if ($minNow <= 0 || $usableNow > $minNow) {
                $staleIds[] = $autoDef->id;
            }
        }
        if (! empty($staleIds)) {
            PurchaseDefecta::whereIn('id', $staleIds)->delete();
            $excludedIds = array_diff_key($excludedIds, array_flip(
                $autoPendingDefectas->whereIn('id', $staleIds)->pluck('product_id')->all()
            ));
        }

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
        ): void {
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

        return $createdCount;
    }

    public function toOrder(ConvertDefectaToOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();
        $fallbackSupplierId = ! empty($validated['supplier_id']) ? (int) $validated['supplier_id'] : null;
        $defectaIds = array_values(array_unique(array_map('intval', $validated['defecta_ids'])));

        $groupedBySupplier = [];
        foreach ($validated['items'] as $item) {
            $itemSupplierId = ! empty($item['supplier_id']) ? (int) $item['supplier_id'] : $fallbackSupplierId;
            if (! $itemSupplierId) {
                return back()->with('error', 'Setiap item wajib memiliki Supplier / PBF sebelum Surat Pesanan diterbitkan.')->withInput();
            }
            $groupedBySupplier[$itemSupplierId][] = $item;
        }

        try {
            $createdPoNumbers = DB::transaction(function () use ($validated, $tenantId, $branchId, $userId, $defectaIds, $groupedBySupplier): array {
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
                    $po = $this->purchaseOrderService->createOrder(
                        $tenantId,
                        $branchId,
                        $userId,
                        (int) $supplierId,
                        $validated['order_date'],
                        $validated['expected_delivery_date'] ?? null,
                        $validated['notes'] ?? null,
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

    public function priceCompare(Request $request): View|RedirectResponse
    {
        if (AccessControlService::isCostLocked(auth()->user())) {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak: Kunci Angka Modal aktif untuk peran Anda.');
        }
        $search = trim((string) $request->input('search', ''));

        $productsQuery = Product::with('baseUnit')->where('is_active', true)->orderBy('name');
        if ($search !== '') {
            $productsQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%");
            });
        }
        $products = $productsQuery->paginate(25)->withQueryString();
        $productIds = $products->getCollection()->pluck('id')->all();

        $invoiceItems = empty($productIds)
            ? collect()
            : PurchaseInvoiceItem::select(['id', 'purchase_invoice_id', 'product_id', 'buy_price'])
                ->with(['invoice:id,supplier_id,invoice_date', 'invoice.supplier:id,name'])
                ->whereIn('product_id', $productIds)
                ->whereHas('invoice')
                ->get()
                ->groupBy('product_id');

        $orderItems = empty($productIds)
            ? collect()
            : PurchaseOrderItem::select(['id', 'purchase_order_id', 'product_id', 'buy_price'])
                ->with(['order:id,supplier_id,order_date', 'order.supplier:id,name'])
                ->whereIn('product_id', $productIds)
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

        return view('modules.purchasing.price_compare', compact('comparisons', 'products', 'search'));
    }
}
