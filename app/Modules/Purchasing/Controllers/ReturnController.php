<?php

namespace App\Modules\Purchasing\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Product\Models\Product;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Models\PurchaseReturn;
use App\Modules\Purchasing\Models\PurchaseReturnItem;
use App\Modules\Purchasing\Requests\StoreReturnRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class ReturnController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService,
        protected InventoryService $inventoryService
    ) {}

    public function index(): View
    {
        $branchId = TenantContext::getBranchId();

        $returns = PurchaseReturn::with(['invoice', 'supplier', 'user', 'items.product', 'items.batch'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.purchasing.returns', compact('returns'));
    }

    public function create(): View
    {
        $branchId = TenantContext::getBranchId();

        $invoices = PurchaseInvoice::with(['supplier', 'items.product'])
            ->where('branch_id', $branchId)
            ->latest()
            ->get();

        $batchLookup = ProductBatch::where('branch_id', $branchId)
            ->get()
            ->keyBy(fn ($b) => $b->product_id.'|'.$b->batch_number);

        foreach ($invoices as $inv) {
            foreach ($inv->items as $it) {
                $matched = $batchLookup->get($it->product_id.'|'.$it->batch_number);
                $it->resolved_batch_id = $matched?->id;
                $it->available_stock = (float) ($matched->current_stock ?? 0);
            }
        }

        $products = Product::with('baseUnit:id,code,name')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'buy_price', 'base_unit_id']);

        return view('modules.purchasing.returns_create', compact('invoices', 'products'));
    }

    public function store(StoreReturnRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $itemsToReturn = collect($validated['items'])
            ->filter(fn (array $item): bool => (float) ($item['quantity'] ?? 0) > 0)
            ->values();

        if ($itemsToReturn->isEmpty()) {
            return back()->with('error', 'Masukkan jumlah retur minimal 1 item (lebih dari 0).')->withInput();
        }

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();

        try {
            DB::transaction(function () use ($validated, $itemsToReturn, $tenantId, $branchId, $userId): void {
                $invoice = PurchaseInvoice::where('tenant_id', $tenantId)
                    ->where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->findOrFail($validated['purchase_invoice_id']);
                $returnNumber = DocumentNumberGenerator::generate('purchase_return', $tenantId, $branchId, 'PRT');

                $totalAmount = 0;
                $preparedItems = [];

                foreach ($itemsToReturn as $item) {
                    $qty = (float) $item['quantity'];

                    $invoiceItem = PurchaseInvoiceItem::where('purchase_invoice_id', $invoice->id)
                        ->lockForUpdate()
                        ->find($item['purchase_invoice_item_id']);

                    if (! $invoiceItem) {
                        throw new BusinessRuleException('Item faktur tidak ditemukan pada faktur pembelian yang dipilih.');
                    }

                    if (! empty($item['product_id']) && (int) $item['product_id'] !== (int) $invoiceItem->product_id) {
                        throw new BusinessRuleException('Produk yang dipilih tidak sesuai dengan faktur pembelian.');
                    }

                    $alreadyReturnedQty = (float) PurchaseReturnItem::where('purchase_invoice_item_id', $invoiceItem->id)
                        ->lockForUpdate()
                        ->sum('quantity');

                    $receivedQty = (float) ($invoiceItem->base_quantity > 0 ? $invoiceItem->base_quantity : $invoiceItem->quantity);
                    $remainingReturnable = max(0.0, $receivedQty - $alreadyReturnedQty);

                    if ($qty > $remainingReturnable + 0.0001) {
                        $productName = $invoiceItem->product?->name ?? 'Obat';
                        throw new BusinessRuleException("Jumlah retur untuk {$productName} melebihi sisa yang dapat diretur (maksimal: {$remainingReturnable}).");
                    }

                    $price = (float) ($invoiceItem->hpp_per_base_unit > 0 ? $invoiceItem->hpp_per_base_unit : $invoiceItem->buy_price);
                    $subtotal = round($qty * $price, 2);

                    $batchQuery = ProductBatch::where('tenant_id', $tenantId)
                        ->where('branch_id', $branchId)
                        ->lockForUpdate();

                    $batch = (clone $batchQuery)
                        ->where('product_id', $invoiceItem->product_id)
                        ->when(! empty($invoiceItem->batch_number), fn ($q) => $q->where('batch_number', $invoiceItem->batch_number))
                        ->first();

                    if (! $batch || $batch->current_stock < $qty) {
                        $sisa = $batch ? (float) $batch->current_stock : 0;
                        $batchLabel = $batch->batch_number ?? ($invoiceItem->batch_number ?? '-');
                        throw new BusinessRuleException("Stok batch {$batchLabel} tidak mencukupi untuk diretur (sisa stok saat ini: {$sisa}, diminta retur: {$qty}).");
                    }

                    $beforeStock = $batch->current_stock;
                    $batch->decrement('current_stock', $qty);
                    $afterStock = $batch->fresh()->current_stock;

                    StockMovement::create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'product_id' => $invoiceItem->product_id,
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
                        'purchase_invoice_item_id' => $invoiceItem->id,
                        'product_id' => $invoiceItem->product_id,
                        'product_batch_id' => $batch->id,
                        'quantity' => $qty,
                        'buy_price' => $price,
                        'subtotal' => $subtotal,
                    ];
                }

                $compensationType = $validated['compensation_type'] ?? 'money';
                $exchangeNotes = $validated['exchange_notes'] ?? null;
                $deductAp = $compensationType === 'money';

                $replacementItemsInput = collect($validated['replacement_items'] ?? [])
                    ->filter(fn (array $item): bool => (float) ($item['quantity'] ?? 0) > 0)
                    ->values();

                $preparedReplacementItems = [];
                $replacementTotal = 0.0;

                if ($compensationType === 'goods' && $replacementItemsInput->isNotEmpty()) {
                    foreach ($replacementItemsInput as $repItem) {
                        $repProduct = Product::with('baseUnit')->where('tenant_id', $tenantId)->findOrFail($repItem['product_id']);
                        $repQty = (float) $repItem['quantity'];
                        $repPrice = (float) ($repItem['buy_price'] ?? $repProduct->buy_price);
                        $repSubtotal = round($repQty * $repPrice, 2);
                        $batchNo = trim((string) ($repItem['batch_number'] ?? ''));
                        if ($batchNo === '') {
                            $batchNo = 'RPL-'.now()->format('Ymd').'-'.$repProduct->id;
                        }
                        $expDate = trim((string) ($repItem['expired_date'] ?? ''));
                        if ($expDate === '') {
                            $expDate = now()->addYear()->toDateString();
                        }

                        $this->inventoryService->addStock(
                            product: $repProduct,
                            batchNumber: $batchNo,
                            expiredDate: $expDate,
                            quantity: $repQty,
                            buyPrice: $repPrice,
                            referenceType: 'PurchaseReturnExchange',
                            referenceId: $invoice->id,
                            branchId: $branchId,
                            notes: "Barang Pengganti Retur PBF {$invoice->supplier->name} [{$returnNumber}]"
                        );

                        $replacementTotal += $repSubtotal;
                        $preparedReplacementItems[] = [
                            'product_id' => $repProduct->id,
                            'product_name' => $repProduct->name,
                            'unit' => $repProduct->baseUnit->code ?? 'PCS',
                            'batch_number' => $batchNo,
                            'expired_date' => $expDate,
                            'quantity' => $repQty,
                            'buy_price' => $repPrice,
                            'subtotal' => $repSubtotal,
                        ];
                    }
                }

                $priceDifference = $compensationType === 'goods' && ! empty($preparedReplacementItems)
                    ? round($replacementTotal - $totalAmount, 2)
                    : 0.0;

                $purchaseReturn = PurchaseReturn::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'return_number' => $returnNumber,
                    'purchase_invoice_id' => $invoice->id,
                    'supplier_id' => $invoice->supplier_id,
                    'user_id' => $userId,
                    'return_date' => $validated['return_date'],
                    'total_return_amount' => $totalAmount,
                    'compensation_type' => $compensationType,
                    'replacement_received' => $compensationType === 'goods',
                    'exchange_notes' => $exchangeNotes,
                    'replacement_total' => $replacementTotal,
                    'price_difference' => $priceDifference,
                    'replacement_items' => ! empty($preparedReplacementItems) ? $preparedReplacementItems : null,
                    'deduct_ap' => $deductAp,
                    'reason' => $validated['reason'],
                    'status' => 'completed',
                ]);

                foreach ($preparedItems as $pItem) {
                    $purchaseReturn->items()->create($pItem);
                }

                if ($compensationType === 'money') {
                    // Retur uang / potong hutang faktur
                    $newBalance = max(0, $invoice->balance_due - $totalAmount);
                    $newGrandTotal = max(0, $invoice->grand_total - $totalAmount);
                    $invoice->update([
                        'grand_total' => $newGrandTotal,
                        'balance_due' => $newBalance,
                        'payment_status' => $newBalance <= 0 ? 'paid' : 'partial',
                    ]);

                    $this->accountingService->postJournal(
                        description: "Retur Pembelian Supplier {$invoice->supplier->name} [{$returnNumber}] (Potong Hutang)",
                        lines: [
                            ['account_code' => '2-1001', 'debit' => $totalAmount, 'credit' => 0, 'memo' => 'Pengurangan Hutang Usaha Supplier'],
                            ['account_code' => '1-1004', 'debit' => 0, 'credit' => $totalAmount, 'memo' => 'Pengurangan Persediaan Obat Retur'],
                        ],
                        referenceType: 'PurchaseReturn',
                        referenceId: $purchaseReturn->id,
                        entryDate: $validated['return_date'],
                        tenantId: $tenantId,
                        branchId: $branchId
                    );
                } else {
                    // Retur ganti barang / tukar fisik baru dari PBF
                    if (abs($priceDifference) > 0.01) {
                        $newBalance = max(0, round((float) $invoice->balance_due + $priceDifference, 2));
                        $newGrandTotal = max(0, round((float) $invoice->grand_total + $priceDifference, 2));
                        $invoice->update([
                            'grand_total' => $newGrandTotal,
                            'balance_due' => $newBalance,
                            'payment_status' => $newBalance <= 0 ? 'paid' : ((float) $invoice->amount_paid > 0 ? 'partial' : 'unpaid'),
                        ]);
                    }

                    $journalLines = [];
                    $inValue = ! empty($preparedReplacementItems) ? $replacementTotal : $totalAmount;
                    if ($inValue > 0) {
                        $journalLines[] = ['account_code' => '1-1004', 'debit' => $inValue, 'credit' => 0, 'memo' => 'Penerimaan Obat Pengganti PBF'];
                    }
                    if ($totalAmount > 0) {
                        $journalLines[] = ['account_code' => '1-1004', 'debit' => 0, 'credit' => $totalAmount, 'memo' => 'Pengeluaran Obat Rusak/Retur ke PBF'];
                    }
                    if ($priceDifference > 0.01) {
                        $journalLines[] = ['account_code' => '2-1001', 'debit' => 0, 'credit' => $priceDifference, 'memo' => 'Selisih Tambah Hutang Tukar Barang PBF'];
                    } elseif ($priceDifference < -0.01) {
                        $journalLines[] = ['account_code' => '2-1001', 'debit' => abs($priceDifference), 'credit' => 0, 'memo' => 'Selisih Potong Hutang Tukar Barang PBF'];
                    }

                    $this->accountingService->postJournal(
                        description: "Retur Pembelian Supplier {$invoice->supplier->name} [{$returnNumber}] (Ganti Barang)",
                        lines: $journalLines,
                        referenceType: 'PurchaseReturn',
                        referenceId: $purchaseReturn->id,
                        entryDate: $validated['return_date'],
                        tenantId: $tenantId,
                        branchId: $branchId
                    );
                }
            });

            return redirect()->route('purchasing.returns')->with('success', 'Retur pembelian berhasil diproses dan hutang dagang supplier telah disesuaikan.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.')->withInput();
        }
    }
}
