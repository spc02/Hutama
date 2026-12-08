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
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Product\Models\ProductUnitConversion;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\PurchaseOrderItem;
use App\Modules\Purchasing\Requests\StoreInvoiceRequest;
use App\Modules\Purchasing\Services\InvoiceTextParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class InvoiceController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected AccountingService $accountingService
    ) {}

    public function index(): View
    {
        $branchId = TenantContext::getBranchId();
        $invoices = PurchaseInvoice::with(['supplier', 'items.product'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.purchasing.invoices', compact('invoices'));
    }

    public function show(PurchaseInvoice $invoice): View
    {
        $branchId = TenantContext::getBranchId();
        abort_unless((int) $invoice->branch_id === (int) $branchId, 403);

        $invoice->load([
            'supplier',
            'purchaseOrder',
            'user',
            'items.product.baseUnit',
            'items.product.marginCategory',
            'items.product.unitConversions.fromUnit',
            'items.product.unitConversions.toUnit',
            'items.unit',
            'payments',
        ]);

        $hppComparisonByItem = [];
        $invDateStr = $invoice->invoice_date?->toDateString() ?? now()->toDateString();
        foreach ($invoice->items as $item) {
            $currentHpp = (float) ($item->hpp_per_base_unit ?: $item->hpp_acquisition ?: $item->buy_price);
            $prevQuery = PurchaseInvoiceItem::query()
                ->join('purchase_invoices', 'purchase_invoices.id', '=', 'purchase_invoice_items.purchase_invoice_id')
                ->where('purchase_invoice_items.product_id', $item->product_id)
                ->where('purchase_invoice_items.purchase_invoice_id', '!=', $invoice->id)
                ->where(function ($q) use ($invDateStr, $invoice): void {
                    $q->where('purchase_invoices.invoice_date', '<', $invDateStr)
                        ->orWhere(function ($q2) use ($invDateStr, $invoice): void {
                            $q2->where('purchase_invoices.invoice_date', '=', $invDateStr)
                                ->where('purchase_invoice_items.purchase_invoice_id', '<', $invoice->id);
                        });
                })
                ->orderByDesc('purchase_invoices.invoice_date')
                ->orderByDesc('purchase_invoice_items.id')
                ->select('purchase_invoice_items.hpp_per_base_unit', 'purchase_invoice_items.hpp_acquisition', 'purchase_invoice_items.buy_price');

            $prevItem = (clone $prevQuery)->where('purchase_invoices.branch_id', $branchId)->first()
                ?? (clone $prevQuery)->where('purchase_invoices.tenant_id', $invoice->tenant_id)->first();

            $prevHpp = $prevItem
                ? (float) ($prevItem->hpp_per_base_unit ?: $prevItem->hpp_acquisition ?: $prevItem->buy_price)
                : null;
            $diff = $prevHpp !== null ? round($currentHpp - $prevHpp, 2) : null;
            $trend = $prevHpp === null ? 'new' : ($diff < -0.5 ? 'down' : ($diff > 0.5 ? 'up' : 'same'));

            $prod = $item->product;
            $currentBuy = (float) ($prod?->buy_price ?? 0);
            $currentSell = (float) ($prod?->sell_price ?? 0);
            $currentMarkup = $currentBuy > 0
                ? round((($currentSell - $currentBuy) / $currentBuy) * 100, 1)
                : (float) ($prod?->marginCategory?->markup_main ?? $prod?->margin_percentage ?? 0);
            $recommendedSell = $currentHpp > 0 && $currentMarkup > 0
                ? round($currentHpp * (1 + ($currentMarkup / 100)))
                : $currentSell;

            $rxMarkupCat = (float) ($prod?->marginCategory?->markup_prescription ?? 0);
            $storedRx = (float) ($prod?->prescription_price ?? 0);
            $rxPrice = $storedRx > 0
                ? $storedRx
                : ($rxMarkupCat > 0 && $currentBuy > 0 ? round($currentBuy * (1 + ($rxMarkupCat / 100))) : $currentSell);
            $rxMarkup = $currentHpp > 0 && $rxPrice > 0
                ? round((($rxPrice - $currentHpp) / $currentHpp) * 100, 1)
                : $rxMarkupCat;
            $recommendedRx = $currentHpp > 0 && ($rxMarkupCat > 0 || $rxMarkup > 0)
                ? round($currentHpp * (1 + (($rxMarkupCat > 0 ? $rxMarkupCat : $rxMarkup) / 100)))
                : $rxPrice;

            $wholesaleMarkupCat = (float) ($prod?->marginCategory?->markup_wholesale ?? 0);
            $storedWholesale = (float) ($prod?->wholesale_price ?? 0);
            $wholesalePrice = $storedWholesale > 0
                ? $storedWholesale
                : ($wholesaleMarkupCat > 0 && $currentBuy > 0 ? round($currentBuy * (1 + ($wholesaleMarkupCat / 100))) : $currentSell);
            $wholesaleMarkup = $currentHpp > 0 && $wholesalePrice > 0
                ? round((($wholesalePrice - $currentHpp) / $currentHpp) * 100, 1)
                : $wholesaleMarkupCat;
            $recommendedWholesale = $currentHpp > 0 && ($wholesaleMarkupCat > 0 || $wholesaleMarkup > 0)
                ? round($currentHpp * (1 + (($wholesaleMarkupCat > 0 ? $wholesaleMarkupCat : $wholesaleMarkup) / 100)))
                : $wholesalePrice;

            $hppComparisonByItem[$item->id] = [
                'current_hpp' => $currentHpp,
                'prev_hpp' => $prevHpp,
                'diff' => $diff,
                'trend' => $trend,
                'current_markup' => $currentMarkup,
                'recommended_sell' => $recommendedSell,
                'rx_price' => $rxPrice,
                'rx_markup' => $rxMarkup,
                'recommended_rx' => $recommendedRx,
                'wholesale_price' => $wholesalePrice,
                'wholesale_markup' => $wholesaleMarkup,
                'recommended_wholesale' => $recommendedWholesale,
            ];
        }

        return view('modules.purchasing.invoices_show', compact('invoice', 'hppComparisonByItem'));
    }

    public function update(Request $request, PurchaseInvoice $invoice): RedirectResponse
    {
        $branchId = TenantContext::getBranchId();
        abort_unless((int) $invoice->branch_id === (int) $branchId, 403);

        $validated = $request->validate([
            'supplier_invoice_number' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'receiving_location' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required', 'integer'],
            'items.*.batch_number' => ['required', 'string', 'max:100'],
            'items.*.expired_date' => ['required', 'date'],
            'items.*.buy_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.product_buy_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.product_sell_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.product_prescription_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.product_wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_conversions' => ['nullable', 'array'],
            'items.*.unit_conversions.*.id' => ['required', 'integer'],
            'items.*.unit_conversions.*.sell_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $invoice, $branchId): void {
            $invoice->update([
                'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'],
                'receiving_location' => $validated['receiving_location'] ?? $invoice->receiving_location,
                'notes' => $validated['notes'] ?? null,
            ]);

            $canEditInvoiceBuyPrice = $invoice->payment_status === 'unpaid' && (float) $invoice->amount_paid <= 0;

            foreach ($validated['items'] ?? [] as $row) {
                $item = PurchaseInvoiceItem::where('purchase_invoice_id', $invoice->id)
                    ->where('id', $row['id'])
                    ->first();

                if (! $item) {
                    continue;
                }

                $oldBatch = (string) $item->batch_number;
                $newBatch = trim((string) $row['batch_number']);
                $newExp = $row['expired_date'];

                $itemUpdates = [
                    'batch_number' => $newBatch,
                    'expired_date' => $newExp,
                ];

                $batchUpdates = [
                    'batch_number' => $newBatch,
                    'expired_date' => $newExp,
                ];

                if ($canEditInvoiceBuyPrice && array_key_exists('buy_price', $row) && $row['buy_price'] !== null && $row['buy_price'] !== '') {
                    $newBuy = (float) $row['buy_price'];
                    $qty = (float) $item->quantity;
                    $baseQty = max(1.0, (float) $item->base_quantity);
                    $discFactor = max(0.0, 1 - ((float) $item->discount_percentage / 100));
                    $taxFactor = 1 + ((float) $item->tax_percentage / 100);
                    $lineSub = round($qty * $newBuy * $discFactor * $taxFactor, 2);
                    $hppPerBase = round($lineSub / $baseQty, 2);

                    $itemUpdates['buy_price'] = $newBuy;
                    $itemUpdates['subtotal'] = $lineSub;
                    $itemUpdates['hpp_per_base_unit'] = $hppPerBase;
                    $itemUpdates['hpp_acquisition'] = $hppPerBase;
                    $batchUpdates['buy_price'] = $hppPerBase;
                }

                $item->update($itemUpdates);

                ProductBatch::where('branch_id', $branchId)
                    ->where('product_id', $item->product_id)
                    ->where('batch_number', $oldBatch)
                    ->update($batchUpdates);

                $product = Product::find($item->product_id);
                if ($product) {
                    $prodBuy = array_key_exists('product_buy_price', $row) && $row['product_buy_price'] !== null && $row['product_buy_price'] !== ''
                        ? (float) $row['product_buy_price']
                        : (float) $product->buy_price;
                    $prodSell = array_key_exists('product_sell_price', $row) && $row['product_sell_price'] !== null && $row['product_sell_price'] !== ''
                        ? (float) $row['product_sell_price']
                        : (float) $product->sell_price;

                    $prodUpdates = [];
                    if (abs($prodBuy - (float) $product->buy_price) > 0.001 || abs($prodSell - (float) $product->sell_price) > 0.001) {
                        $margin = $prodBuy > 0 ? round((($prodSell - $prodBuy) / $prodBuy) * 100, 2) : 0.0;
                        $prodUpdates['buy_price'] = $prodBuy;
                        $prodUpdates['sell_price'] = $prodSell;
                        $prodUpdates['margin_percentage'] = $margin;
                    }

                    if (Schema::hasColumn('products', 'prescription_price')) {
                        if (array_key_exists('product_prescription_price', $row) && $row['product_prescription_price'] !== null && $row['product_prescription_price'] !== '') {
                            $prodRx = (float) $row['product_prescription_price'];
                            if ($prodRx > 0 && abs($prodRx - (float) ($product->prescription_price ?? 0)) > 0.001) {
                                $prodUpdates['prescription_price'] = $prodRx;
                            }
                        }
                        if (array_key_exists('product_wholesale_price', $row) && $row['product_wholesale_price'] !== null && $row['product_wholesale_price'] !== '') {
                            $prodWs = (float) $row['product_wholesale_price'];
                            if ($prodWs > 0 && abs($prodWs - (float) ($product->wholesale_price ?? 0)) > 0.001) {
                                $prodUpdates['wholesale_price'] = $prodWs;
                            }
                        }
                    }

                    if ($prodUpdates !== []) {
                        $product->update($prodUpdates);
                    }

                    foreach ($row['unit_conversions'] ?? [] as $ucRow) {
                        if (! isset($ucRow['sell_price']) || $ucRow['sell_price'] === '' || $ucRow['sell_price'] === null) {
                            continue;
                        }
                        \App\Modules\Product\Models\ProductUnitConversion::where('product_id', $product->id)
                            ->where('id', (int) $ucRow['id'])
                            ->update(['sell_price' => (float) $ucRow['sell_price']]);
                    }
                }
            }

            if ($canEditInvoiceBuyPrice) {
                $newSubtotal = (float) PurchaseInvoiceItem::where('purchase_invoice_id', $invoice->id)->sum('subtotal');
                $newGrandTotal = max(0.0, $newSubtotal - (float) $invoice->cashback_amount + (float) $invoice->other_cost_amount);
                $invoice->update([
                    'subtotal' => $newSubtotal,
                    'grand_total' => $newGrandTotal,
                    'balance_due' => max(0.0, $newGrandTotal - (float) $invoice->amount_paid),
                ]);
            }
        });

        return redirect()
            ->route('purchasing.invoices.show', $invoice)
            ->with('success', "Faktur {$invoice->invoice_number} berhasil diperbarui.");
    }

    public function create(Request $request, InvoiceTextParserService $parser): View
    {
        $branchId = TenantContext::getBranchId();
        $activeBranch = Branch::find($branchId);
        $allUnits = ProductUnit::orderBy('name')->get(['id', 'name', 'code']);
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']);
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

        $initialProductIds = collect($pendingPOs)
            ->flatMap(fn ($po) => $po->items->pluck('product_id'))
            ->merge(collect($scannedItems)->pluck('product_id'))
            ->merge(collect(old('items', []))->pluck('product_id'))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $productQuery = Product::select(['id', 'base_unit_id', 'code', 'barcode', 'name', 'buy_price', 'sell_price'])
            ->with([
                'baseUnit:id,name',
                'unitConversions:id,product_id,from_unit_id,to_unit_id,conversion_factor',
                'unitConversions.fromUnit:id,name',
            ]);

        $initialProducts = $initialProductIds->isNotEmpty()
            ? (clone $productQuery)->whereIn('id', $initialProductIds->all())->get()
            : collect();

        $defaultProducts = (clone $productQuery)->orderBy('name')->limit(20)->get();
        $products = $initialProducts->merge($defaultProducts)->unique('id')->values();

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

    public function searchProducts(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $rawIds = $request->query('ids', '');
        $ids = collect(is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->take(100)
            ->values();

        $productsQuery = Product::select(['id', 'base_unit_id', 'code', 'barcode', 'name', 'buy_price', 'sell_price'])
            ->with([
                'baseUnit:id,name',
                'unitConversions:id,product_id,from_unit_id,to_unit_id,conversion_factor',
                'unitConversions.fromUnit:id,name',
            ]);

        if ($ids->isNotEmpty()) {
            $productsQuery->whereIn('id', $ids->all());
        } else {
            if ($query !== '') {
                $productsQuery->where(function ($q) use ($query): void {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('code', 'like', "%{$query}%")
                        ->orWhere('barcode', 'like', "%{$query}%")
                        ->orWhere('generic_name', 'like', "%{$query}%");
                });
            }
            $productsQuery->orderBy('name')->limit(25);
        }

        $items = $productsQuery->get()->map(fn (Product $p): array => $this->formatProductPayload($p))->values();

        return response()->json(['items' => $items]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProductPayload(Product $p): array
    {
        $units = [
            [
                'id' => (string) $p->base_unit_id,
                'name' => $p->baseUnit->name ?? 'Pcs',
                'factor' => 1,
            ],
        ];

        foreach ($p->unitConversions as $conv) {
            $fromUnit = $conv->fromUnit;
            if ((int) $conv->to_unit_id === (int) $p->base_unit_id && $fromUnit instanceof ProductUnit) {
                $units[] = [
                    'id' => (string) $conv->from_unit_id,
                    'name' => $fromUnit->name,
                    'factor' => (float) $conv->conversion_factor,
                ];
            }
        }

        return [
            'id' => (string) $p->id,
            'code' => (string) $p->code,
            'barcode' => (string) ($p->barcode ?? ''),
            'name' => $p->name,
            'buy_price' => (float) $p->buy_price,
            'sell_price' => (float) $p->sell_price,
            'base_unit_id' => (string) $p->base_unit_id,
            'base_unit_name' => $p->baseUnit->name ?? 'Pcs',
            'units' => $units,
        ];
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();
        $supplierId = (int) $validated['supplier_id'];
        $supplierInvoiceNumber = trim((string) $validated['supplier_invoice_number']);

        $duplicateExists = PurchaseInvoice::where('tenant_id', $tenantId)
            ->where('supplier_id', $supplierId)
            ->where('supplier_invoice_number', $supplierInvoiceNumber)
            ->exists();

        if ($duplicateExists) {
            return back()
                ->with('error', "No. Faktur '{$supplierInvoiceNumber}' untuk supplier ini sudah pernah diinput sebelumnya.")
                ->withInput();
        }

        $paymentType = $validated['payment_type'] ?? 'kredit';
        $isPaidCash = $paymentType === 'tunai';
        $paymentTermDays = $isPaidCash ? 0 : (int) ($validated['payment_term_days'] ?? 7);
        $discountType = $validated['discount_type'] ?? 'percent';
        $discountPercent = (float) ($validated['discount_percent'] ?? 0);
        $discount1 = (float) ($validated['discount_1'] ?? 0);
        $discount2 = (float) ($validated['discount_2'] ?? 0);
        $discount3 = (float) ($validated['discount_3'] ?? 0);
        $discountReducesHpp = $request->boolean('discount_reduces_hpp', true);
        $defaultPpnPercent = (float) ($validated['default_ppn_percent'] ?? 0);
        $cashbackAmount = (float) ($validated['cashback_amount'] ?? 0);
        $otherCostAmount = (float) ($validated['other_cost_amount'] ?? 0);

        try {
            DB::transaction(function () use (
                $validated,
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
            ): void {
                $invNumber = DocumentNumberGenerator::generate('purchase_invoice', $tenantId, $branchId, 'INV/PB');
                $itemsNetBeforeInvoiceDiscount = 0.0;
                $totalTaxAmount = 0.0;
                $preparedItems = [];

                foreach ($validated['items'] as $item) {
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
                    'receiving_location' => $validated['receiving_location'] ?? 'Pelayanan',
                    'supplier_id' => $validated['supplier_id'],
                    'sales_name' => $validated['sales_name'] ?? null,
                    'purchase_order_id' => ! empty($validated['purchase_order_id']) ? $validated['purchase_order_id'] : null,
                    'invoice_number' => $invNumber,
                    'supplier_invoice_number' => $validated['supplier_invoice_number'],
                    'invoice_date' => $validated['invoice_date'],
                    'received_at' => now(),
                    'due_date' => $validated['due_date'],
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
                    'notes' => $validated['notes'] ?? null,
                ]);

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

                $supplier = Supplier::find($validated['supplier_id']);
                if ($isPaidCash) {
                    $this->accountingService->postJournal(
                        description: "Faktur Pembelian Tunai {$invNumber} - {$supplier?->name}",
                        lines: [
                            ['account_code' => '1-1004', 'debit' => round($grandTotal, 2), 'credit' => 0, 'memo' => 'Persediaan Obat Masuk'],
                            ['account_code' => '1-1001', 'debit' => 0, 'credit' => round($grandTotal, 2), 'memo' => 'Kas Keluar Pembelian Tunai'],
                        ],
                        referenceType: 'purchase_invoice',
                        referenceId: $invoice->id,
                        entryDate: $validated['invoice_date'],
                        tenantId: $tenantId,
                        branchId: $branchId
                    );
                } else {
                    $this->accountingService->postJournal(
                        description: "Faktur Pembelian Kredit {$invNumber} - {$supplier?->name}",
                        lines: [
                            ['account_code' => '1-1004', 'debit' => round($grandTotal, 2), 'credit' => 0, 'memo' => 'Persediaan Obat Masuk'],
                            ['account_code' => '2-1001', 'debit' => 0, 'credit' => round($grandTotal, 2), 'memo' => 'Hutang Usaha Supplier PBF'],
                        ],
                        referenceType: 'purchase_invoice',
                        referenceId: $invoice->id,
                        entryDate: $validated['invoice_date'],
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
}
