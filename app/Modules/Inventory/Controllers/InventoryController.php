<?php

namespace App\Modules\Inventory\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Inventory\Models\BranchTransfer;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Inventory\Models\StockAdjustmentItem;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\StockOpname;
use App\Modules\Inventory\Models\StockOpnameItem;
use App\Modules\Inventory\Services\TransferService;
use App\Modules\Product\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class InventoryController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService,
        protected TransferService $transferService
    ) {}

    public function batches(Request $request): View
    {
        $branchId = TenantContext::getBranchId();

        $query = ProductBatch::with(['product.baseUnit'])
            ->where('branch_id', $branchId);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->input('filter') === 'near_expired') {
            $query->where('expired_date', '<=', now()->addMonths(3))
                ->where('expired_date', '>=', now())
                ->where('current_stock', '>', 0);
        } elseif ($request->input('filter') === 'expired') {
            $query->where('expired_date', '<', now())
                ->where('current_stock', '>', 0);
        }

        $batches = $query->orderBy('expired_date', 'asc')->paginate(15);

        return view('modules.inventory.batches', compact('batches'));
    }

    public function stockCard(Request $request): View
    {
        $branchId = TenantContext::getBranchId();

        $query = StockMovement::with(['product.baseUnit', 'batch', 'user'])
            ->where('branch_id', $branchId);

        if ($productId = $request->input('product_id')) {
            $query->where('product_id', $productId);
        }

        $movements = $query->latest()->paginate(20);
        $products = Product::orderBy('name')->get();

        return view('modules.inventory.stock_card', compact('movements', 'products'));
    }

    public function opname(): View
    {
        $branchId = TenantContext::getBranchId();
        $opnames = StockOpname::with(['user', 'approver', 'items.product.baseUnit', 'items.batch'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.inventory.opname', compact('opnames'));
    }

    public function createOpname(): View
    {
        return view('modules.inventory.opname_create');
    }

    public function storeOpname(Request $request): RedirectResponse
    {
        $request->validate([
            'opname_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();

        $createdOpname = DB::transaction(function () use ($request, $tenantId, $branchId, $userId) {
            $opnameNumber = DocumentNumberGenerator::generate('stock_opname', $tenantId, $branchId, 'OPN');

            $opname = StockOpname::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'opname_number' => $opnameNumber,
                'opname_date' => $request->input('opname_date'),
                'user_id' => $userId,
                'status' => 'draft',
                'notes' => $request->input('notes'),
            ]);

            // Snapshot current active batches in this branch
            $batches = ProductBatch::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('current_stock', '>', 0)
                ->get();

            foreach ($batches as $batch) {
                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'product_id' => $batch->product_id,
                    'product_batch_id' => $batch->id,
                    'system_stock' => $batch->current_stock,
                    'physical_stock' => $batch->current_stock,
                    'difference' => 0,
                    'reason' => 'Initial snapshot',
                ]);
            }

            return $opname;
        });

        return redirect()->route('inventory.opname.show', $createdOpname)
            ->with('success', 'Sesi Stock Opname berhasil dibuka. Silakan input hasil perhitungan fisik rak.');
    }

    public function showOpname(StockOpname $opname): View
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $opname->branch_id !== (int) $branchId, 403, 'Sesi Stock Opname bukan milik cabang aktif.');

        $opname->load(['user', 'approver', 'branch', 'items.product.baseUnit', 'items.batch']);

        return view('modules.inventory.opname_show', compact('opname'));
    }

    public function reconcileOpname(Request $request, StockOpname $opname): RedirectResponse
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $opname->branch_id !== (int) $branchId, 403, 'Sesi Stock Opname bukan milik cabang aktif.');

        if ($opname->status === 'approved') {
            return redirect()->route('inventory.opname.show', $opname)
                ->with('error', "Sesi Stock Opname {$opname->opname_number} sudah disetujui sebelumnya.");
        }

        $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => [
                'required',
                Rule::exists('stock_opname_items', 'id')->where('stock_opname_id', $opname->id),
            ],
            'items.*.physical_stock' => ['required', 'numeric', 'min:0'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        $userId = auth()->id();

        DB::transaction(function () use ($request, $opname, $userId) {
            foreach ($request->input('items') as $inputItem) {
                $item = $opname->items()->lockForUpdate()->findOrFail($inputItem['id']);
                $physical = (float) $inputItem['physical_stock'];
                $diff = $physical - $item->system_stock;
                $customReason = trim((string) ($inputItem['reason'] ?? ''));
                $reason = $customReason !== ''
                    ? $customReason
                    : ($diff != 0 ? 'Penyesuaian hasil opname fisik' : 'Sesuai fisik');

                $item->update([
                    'physical_stock' => $physical,
                    'difference' => $diff,
                    'reason' => $reason,
                ]);

                if ($diff != 0 && $item->product_batch_id) {
                    $batch = ProductBatch::where('branch_id', $opname->branch_id)
                        ->lockForUpdate()
                        ->find($item->product_batch_id);
                    if ($batch) {
                        $beforeStock = $batch->current_stock;
                        $afterStock = $physical;
                        $batch->update(['current_stock' => $afterStock]);

                        StockMovement::create([
                            'tenant_id' => $opname->tenant_id,
                            'branch_id' => $opname->branch_id,
                            'product_id' => $item->product_id,
                            'product_batch_id' => $batch->id,
                            'movement_type' => 'opname',
                            'quantity_in' => $diff > 0 ? $diff : 0,
                            'quantity_out' => $diff < 0 ? abs($diff) : 0,
                            'before_stock' => $beforeStock,
                            'after_stock' => $afterStock,
                            'reference_type' => 'stock_opname',
                            'reference_id' => $opname->id,
                            'user_id' => $userId,
                            'notes' => sprintf('Penyesuaian Opname Fisik [%s]', $opname->opname_number),
                        ]);
                    }
                }
            }

            $opname->update([
                'status' => 'approved',
                'approved_by' => $userId,
            ]);
        });

        return redirect()->route('inventory.opname')->with('success', "Sesi Stock Opname {$opname->opname_number} berhasil direkonsiliasi dan disetujui.");
    }

    public function adjustments(): View
    {
        $branchId = TenantContext::getBranchId();
        $adjustments = StockAdjustment::with(['user', 'items.product', 'items.batch'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.inventory.adjustments', compact('adjustments'));
    }

    public function createAdjustment(): View
    {
        $branchId = TenantContext::getBranchId();
        $batches = ProductBatch::with(['product.baseUnit'])
            ->where('branch_id', $branchId)
            ->where('current_stock', '>', 0)
            ->orderBy('batch_number')
            ->get();

        return view('modules.inventory.adjustments_create', compact('batches'));
    }

    public function storeAdjustment(Request $request): RedirectResponse
    {
        $request->validate([
            'product_batch_id' => ['required', 'exists:product_batches,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();
        $batch = ProductBatch::with('product')->findOrFail($request->input('product_batch_id'));
        $type = $request->input('type');
        $qty = (float) $request->input('quantity');

        if ($type === 'out' && $batch->current_stock < $qty) {
            return back()->with('error', "Stok batch {$batch->batch_number} tidak mencukupi (Tersedia: {$batch->current_stock}).");
        }

        try {
            DB::transaction(function () use ($request, $tenantId, $branchId, $userId, $batch, $type, $qty) {
                $adjNumber = DocumentNumberGenerator::generate('stock_adjustment', $tenantId, $branchId, 'ADJ');

                $adjustment = StockAdjustment::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'adjustment_number' => $adjNumber,
                    'adjustment_date' => now()->toDateString(),
                    'user_id' => $userId,
                    'reason' => $request->input('reason'),
                    'status' => 'approved',
                    'notes' => $request->input('notes'),
                ]);

                StockAdjustmentItem::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'product_id' => $batch->product_id,
                    'product_batch_id' => $batch->id,
                    'type' => $type,
                    'quantity' => $qty,
                    'unit_cost' => $batch->buy_price,
                    'notes' => $request->input('notes'),
                ]);

                $beforeStock = $batch->current_stock;
                $afterStock = $type === 'in' ? ($beforeStock + $qty) : ($beforeStock - $qty);
                $batch->update(['current_stock' => $afterStock]);

                StockMovement::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'product_id' => $batch->product_id,
                    'product_batch_id' => $batch->id,
                    'movement_type' => 'adjustment',
                    'quantity_in' => $type === 'in' ? $qty : 0,
                    'quantity_out' => $type === 'out' ? $qty : 0,
                    'before_stock' => $beforeStock,
                    'after_stock' => $afterStock,
                    'reference_type' => 'stock_adjustment',
                    'reference_id' => $adjustment->id,
                    'user_id' => $userId,
                    'notes' => "Penyesuaian Stok [{$adjNumber}]: {$request->input('reason')}",
                ]);

                // Accounting posting: If damaged / expired / lost
                $totalLoss = $qty * (float) $batch->buy_price;
                if ($type === 'out' && $totalLoss > 0) {
                    $this->accountingService->postJournal(
                        description: "Koreksi Penyesuaian Persediaan Rusak/Hilang [{$adjNumber}]",
                        lines: [
                            ['account_code' => '5-1002', 'debit' => $totalLoss, 'credit' => 0, 'memo' => 'Beban Kerusakan/Penyesuaian Stok'],
                            ['account_code' => '1-1004', 'debit' => 0, 'credit' => $totalLoss, 'memo' => 'Kredit Persediaan Obat'],
                        ],
                        referenceType: 'stock_adjustment',
                        referenceId: $adjustment->id,
                        entryDate: now()->toDateString(),
                        tenantId: $tenantId,
                        branchId: $branchId
                    );
                }
            });

            return redirect()->route('inventory.adjustments')->with('success', 'Penyesuaian stok berhasil disimpan dan diintegrasikan ke kartu stok.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.');
        }
    }

    // --- 5. MUTASI STOK ANTAR-CABANG ---
    public function transfers(Request $request): View
    {
        $branchId = TenantContext::getBranchId();
        $tenantId = TenantContext::getTenantId();

        $query = BranchTransfer::with(['fromBranch', 'toBranch', 'sender', 'receiver', 'items.product.baseUnit', 'items.batch'])
            ->where(function ($q) use ($branchId) {
                $q->where('from_branch_id', $branchId)
                    ->orWhere('to_branch_id', $branchId);
            });

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $transfers = $query->latest()->paginate(15);

        return view('modules.inventory.transfers', compact('transfers', 'branchId'));
    }

    public function createTransfer(): View
    {
        $branchId = TenantContext::getBranchId();
        $tenantId = TenantContext::getTenantId();

        $otherBranches = Branch::where('tenant_id', $tenantId)
            ->where('id', '!=', $branchId)
            ->where('is_active', true)
            ->get();

        $availableBatches = ProductBatch::with('product.baseUnit')
            ->where('branch_id', $branchId)
            ->where('current_stock', '>', 0)
            ->where('status', 'active')
            ->get();

        return view('modules.inventory.transfers_create', compact('otherBranches', 'availableBatches'));
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'to_branch_id' => ['required', 'exists:branches,id'],
            'transfer_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_batch_id' => ['required', 'exists:product_batches,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $validated['from_branch_id'] = TenantContext::getBranchId();
            $transfer = $this->transferService->createTransfer($validated, auth()->id());

            return redirect()->route('inventory.transfers')->with('success', "Mutasi transfer stok berhasil dibuat [No: {$transfer->transfer_number}]. Stok cabang pengirim telah dipotong.");
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.')->withInput();
        }
    }

    public function receiveTransfer(BranchTransfer $transfer, Request $request): RedirectResponse
    {
        $currentBranchId = TenantContext::getBranchId();
        if ($transfer->to_branch_id !== $currentBranchId) {
            return back()->with('error', "Anda hanya dapat menerima barang transfer pada cabang tujuan ({$transfer->toBranch->name}).");
        }

        try {
            $this->transferService->receiveTransfer($transfer, auth()->id());

            return redirect()->route('inventory.transfers')->with('success', "Transfer barang [{$transfer->transfer_number}] berhasil diterima dan stok telah masuk ke cabang {$transfer->toBranch->name}.");
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.');
        }
    }

    public function transferSuratJalan(BranchTransfer $transfer): View
    {
        $transfer->load(['fromBranch', 'toBranch', 'sender', 'receiver', 'items.product.baseUnit', 'items.batch']);
        $tenant = TenantContext::getTenant();

        return view('modules.inventory.surat_jalan', compact('transfer', 'tenant'));
    }

    // --- HALAMAN KHUSUS CEK HARGA & STOK LINTAS CABANG ---
    public function priceCheck(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $branches = Branch::where('is_active', true)->orderBy('id')->get();

        $query = Product::with(['baseUnit', 'category'])->where('is_active', true)->orderBy('name');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(25);
        $productIds = $products->pluck('id')->all();

        $batches = ProductBatch::whereIn('product_id', $productIds)
            ->where('current_stock', '>', 0)
            ->get();

        $stockMatrix = [];
        foreach ($batches as $batch) {
            $stockMatrix[$batch->product_id][$batch->branch_id] = ($stockMatrix[$batch->product_id][$batch->branch_id] ?? 0) + (float) $batch->current_stock;
        }

        return view('modules.inventory.price_check', compact('products', 'branches', 'stockMatrix', 'search'));
    }
}
