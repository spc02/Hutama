<?php

namespace App\Modules\Purchasing\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseReturn;
use App\Modules\Purchasing\Requests\StoreReturnRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class ReturnController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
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

        return view('modules.purchasing.returns_create', compact('invoices'));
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
                        $batchLabel = $batch->batch_number ?? ($item['batch_number'] ?? '-');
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

                $compensationType = $validated['compensation_type'] ?? 'money';
                $exchangeNotes = $validated['exchange_notes'] ?? null;
                $deductAp = $compensationType === 'money';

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
                    // Retur ganti barang / tukar fisik baru dari PBF: Hutang tidak berkurang
                    $this->accountingService->postJournal(
                        description: "Retur Pembelian Supplier {$invoice->supplier->name} [{$returnNumber}] (Ganti Barang)",
                        lines: [
                            ['account_code' => '1-1004', 'debit' => $totalAmount, 'credit' => 0, 'memo' => 'Penerimaan Obat Pengganti PBF'],
                            ['account_code' => '1-1004', 'debit' => 0, 'credit' => $totalAmount, 'memo' => 'Pengeluaran Obat Rusak/Retur ke PBF'],
                        ],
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
