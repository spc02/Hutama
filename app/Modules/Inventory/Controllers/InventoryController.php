<?php

namespace App\Modules\Inventory\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\AuditLog\Models\ActivityLog;
use App\Modules\Business\Models\Branch;
use App\Modules\Inventory\Models\BranchTransfer;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Inventory\Models\StockAdjustmentItem;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\StockOpname;
use App\Modules\Inventory\Models\StockOpnameItem;
use App\Modules\Inventory\Requests\ReconcileOpnameRequest;
use App\Modules\Inventory\Requests\StoreAdjustmentRequest;
use App\Modules\Inventory\Requests\StoreOpnameRequest;
use App\Modules\Inventory\Requests\StoreTransferRequest;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Inventory\Services\TransferService;
use App\Modules\Product\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InventoryController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService,
        protected InventoryService $inventoryService,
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
        $opnames = StockOpname::with(['user', 'approver'])
            ->withCount('items')
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.inventory.opname', compact('opnames'));
    }

    public function createOpname(): View
    {
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();

        $activeBatches = ProductBatch::where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('current_stock', '>', 0)
            ->with('product:id,rack_location')
            ->get(['id', 'product_id']);

        $rackCounts = [];
        $noRackCount = 0;
        foreach ($activeBatches as $batch) {
            $rack = trim((string) ($batch->product?->rack_location ?? ''));
            if ($rack === '') {
                $noRackCount++;
            } else {
                $rackCounts[$rack] = ($rackCounts[$rack] ?? 0) + 1;
            }
        }
        uksort($rackCounts, 'strnatcasecmp');

        return view('modules.inventory.opname_create', compact('rackCounts', 'noRackCount'));
    }

    public function storeOpname(StoreOpnameRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();

        $rackFilter = trim((string) ($validated['rack_location'] ?? 'all'));
        if ($rackFilter === '') {
            $rackFilter = 'all';
        }

        $batchesQuery = ProductBatch::where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('current_stock', '>', 0);

        if ($rackFilter === '__empty__') {
            $batchesQuery->whereHas('product', function ($pq): void {
                $pq->whereNull('rack_location')->orWhere('rack_location', '');
            });
        } elseif ($rackFilter !== 'all') {
            $batchesQuery->whereHas('product', function ($pq) use ($rackFilter): void {
                $pq->where('rack_location', $rackFilter);
            });
        }

        $batches = $batchesQuery->get(['id', 'product_id', 'current_stock']);

        if ($rackFilter !== 'all' && $batches->isEmpty()) {
            return redirect()->route('inventory.opname.create')
                ->withInput()
                ->with('error', 'Tidak ada stok batch aktif pada rak yang dipilih untuk di-opname.');
        }

        $createdOpname = DB::transaction(function () use ($validated, $tenantId, $branchId, $userId, $batches, $rackFilter) {
            $opnameNumber = DocumentNumberGenerator::generate('stock_opname', $tenantId, $branchId, 'OPN');

            $notes = trim((string) ($validated['notes'] ?? ''));
            if ($rackFilter !== 'all') {
                $rackLabel = $rackFilter === '__empty__' ? 'Belum Diatur Rak' : $rackFilter;
                $notes = $notes !== '' ? "[Rak: {$rackLabel}] {$notes}" : "Opname Rak: {$rackLabel}";
            }

            $opname = StockOpname::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'opname_number' => $opnameNumber,
                'opname_date' => $validated['opname_date'],
                'user_id' => $userId,
                'status' => 'draft',
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $now = now();
            $rows = [];
            foreach ($batches as $batch) {
                $rows[] = [
                    'stock_opname_id' => $opname->id,
                    'product_id' => $batch->product_id,
                    'product_batch_id' => $batch->id,
                    'system_stock' => $batch->current_stock,
                    'physical_stock' => $batch->current_stock,
                    'difference' => 0,
                    'reason' => 'Initial snapshot',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                StockOpnameItem::insert($chunk);
            }

            return $opname;
        });

        return redirect()->route('inventory.opname.show', $createdOpname)
            ->with('success', 'Sesi Stock Opname berhasil dibuka. Daftar barang sudah diurutkan per rak untuk mempermudah cek fisik.');
    }

    public function showOpname(Request $request, StockOpname $opname): View
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $opname->branch_id !== (int) $branchId, 403, 'Sesi Stock Opname bukan milik cabang aktif.');

        $opname->load(['user', 'approver', 'branch']);

        $search = trim((string) $request->query('q', ''));
        $selectedRack = trim((string) $request->query('rack', 'all'));
        if ($selectedRack === '') {
            $selectedRack = 'all';
        }
        $edStatus = trim((string) $request->query('ed_status', 'all'));
        if (! in_array($edStatus, ['all', 'expired', 'near_expired'], true)) {
            $edStatus = 'all';
        }
        $onlyDiff = $request->boolean('only_diff');

        // Hitung daftar rak & status Exp Date dalam sesi opname ini
        $todayStr = now()->toDateString();
        $nearLimitStr = now()->addDays(90)->toDateString();

        $metaRows = StockOpnameItem::query()
            ->where('stock_opname_items.stock_opname_id', $opname->id)
            ->leftJoin('products', 'stock_opname_items.product_id', '=', 'products.id')
            ->leftJoin('product_batches', 'stock_opname_items.product_batch_id', '=', 'product_batches.id')
            ->get(['products.rack_location', 'product_batches.expired_date']);

        $rackCounts = [];
        $noRackCount = 0;
        $expiredItemsCount = 0;
        $nearExpiredItemsCount = 0;
        foreach ($metaRows as $metaRow) {
            $rackName = trim((string) ($metaRow->rack_location ?? ''));
            if ($rackName === '') {
                $noRackCount++;
            } else {
                $rackCounts[$rackName] = ($rackCounts[$rackName] ?? 0) + 1;
            }
            $edVal = $metaRow->expired_date ? substr((string) $metaRow->expired_date, 0, 10) : null;
            if ($edVal !== null) {
                if ($edVal < $todayStr) {
                    $expiredItemsCount++;
                } elseif ($edVal <= $nearLimitStr) {
                    $nearExpiredItemsCount++;
                }
            }
        }
        uksort($rackCounts, 'strnatcasecmp');

        $itemsQuery = $opname->items()
            ->leftJoin('products', 'stock_opname_items.product_id', '=', 'products.id')
            ->leftJoin('product_batches', 'stock_opname_items.product_batch_id', '=', 'product_batches.id')
            ->select('stock_opname_items.*')
            ->with(['product.baseUnit', 'batch']);

        if ($selectedRack === '__empty__') {
            $itemsQuery->where(function ($query): void {
                $query->whereNull('products.rack_location')
                    ->orWhere('products.rack_location', '');
            });
        } elseif ($selectedRack !== 'all') {
            $itemsQuery->where('products.rack_location', $selectedRack);
        }

        if ($edStatus === 'expired') {
            $itemsQuery->whereDate('product_batches.expired_date', '<', $todayStr);
        } elseif ($edStatus === 'near_expired') {
            $itemsQuery->whereDate('product_batches.expired_date', '>=', $todayStr)
                ->whereDate('product_batches.expired_date', '<=', $nearLimitStr);
        }

        if ($search !== '') {
            $itemsQuery->where(function ($query) use ($search): void {
                $query->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.code', 'like', "%{$search}%")
                    ->orWhere('products.barcode', 'like', "%{$search}%")
                    ->orWhere('products.rack_location', 'like', "%{$search}%")
                    ->orWhere('product_batches.batch_number', 'like', "%{$search}%");
            });
        }

        if ($onlyDiff) {
            $itemsQuery->where('stock_opname_items.difference', '!=', 0);
        }

        $items = $itemsQuery
            ->orderByRaw("CASE WHEN products.rack_location IS NULL OR TRIM(products.rack_location) = '' THEN 1 ELSE 0 END ASC")
            ->orderBy('products.rack_location', 'asc')
            ->orderBy('products.name', 'asc')
            ->orderByRaw('CASE WHEN product_batches.expired_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('product_batches.expired_date', 'asc')
            ->orderBy('stock_opname_items.id', 'asc')
            ->paginate(50)
            ->withQueryString();

        $totalItemsCount = $opname->items()->count();
        $changedItemsCount = $opname->items()->where('difference', '!=', 0)->count();
        $productOptions = $opname->status === 'draft'
            ? Product::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'rack_location', 'buy_price'])
            : collect();

        return view('modules.inventory.opname_show', compact(
            'opname',
            'items',
            'search',
            'selectedRack',
            'edStatus',
            'rackCounts',
            'noRackCount',
            'expiredItemsCount',
            'nearExpiredItemsCount',
            'onlyDiff',
            'totalItemsCount',
            'changedItemsCount',
            'productOptions'
        ));
    }

    public function reconcileOpname(ReconcileOpnameRequest $request, StockOpname $opname): RedirectResponse
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $opname->branch_id !== (int) $branchId, 403, 'Sesi Stock Opname bukan milik cabang aktif.');

        if ($opname->status === 'approved') {
            return redirect()->route('inventory.opname.show', $opname)
                ->with('error', "Sesi Stock Opname {$opname->opname_number} sudah disetujui sebelumnya.");
        }

        $validated = $request->validated();
        $action = (string) ($validated['action'] ?? 'approve');
        $userId = auth()->id();

        DB::transaction(function () use ($validated, $opname, $userId, $action) {
            foreach ($validated['items'] ?? [] as $inputItem) {
                $item = $opname->items()->lockForUpdate()->findOrFail($inputItem['id']);
                $physical = (float) $inputItem['physical_stock'];
                $diff = $physical - $item->system_stock;
                $customReason = trim((string) ($inputItem['reason'] ?? ''));

                $edNote = '';
                if ($item->product_batch_id) {
                    $batch = ProductBatch::where('branch_id', $opname->branch_id)
                        ->lockForUpdate()
                        ->find($item->product_batch_id);
                    if ($batch) {
                        $batchUpdates = [];
                        $newBatchNumber = trim((string) ($inputItem['batch_number'] ?? ''));
                        if ($newBatchNumber !== '' && $newBatchNumber !== $batch->batch_number) {
                            $batchUpdates['batch_number'] = $newBatchNumber;
                        }
                        $newExpiredDate = trim((string) ($inputItem['expired_date'] ?? ''));
                        $oldExpiredDate = $batch->expired_date?->toDateString();
                        if ($newExpiredDate !== '' && $newExpiredDate !== $oldExpiredDate) {
                            $batchUpdates['expired_date'] = $newExpiredDate;
                            $oldEdLabel = $oldExpiredDate ? Carbon::parse($oldExpiredDate)->format('d/m/Y') : '-';
                            $newEdLabel = Carbon::parse($newExpiredDate)->format('d/m/Y');
                            $edNote = "Koreksi ED ({$oldEdLabel} -> {$newEdLabel})";
                        }
                        if ($batchUpdates !== []) {
                            $batch->update($batchUpdates);
                        }
                    }
                }

                if ($customReason !== '') {
                    $reason = $customReason;
                } elseif ($edNote !== '' && $diff != 0) {
                    $reason = "Penyesuaian stok & {$edNote}";
                } elseif ($edNote !== '') {
                    $reason = $edNote;
                } else {
                    $reason = $diff != 0 ? 'Penyesuaian hasil opname fisik' : 'Sesuai fisik';
                }

                $item->update([
                    'physical_stock' => $physical,
                    'difference' => $diff,
                    'reason' => $reason,
                ]);
            }

            if ($action === 'save_draft') {
                return;
            }

            $diffItems = $opname->items()->where('difference', '!=', 0)->lockForUpdate()->get();

            foreach ($diffItems as $item) {
                if ($item->product_batch_id) {
                    $batch = ProductBatch::where('branch_id', $opname->branch_id)
                        ->lockForUpdate()
                        ->find($item->product_batch_id);
                    if ($batch) {
                        $beforeStock = $batch->current_stock;
                        $afterStock = (float) $item->physical_stock;
                        $diff = (float) $item->difference;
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

        if ($action === 'save_draft') {
            return back()->with('success', 'Draft halaman ini (beserta koreksi Exp Date) berhasil disimpan.');
        }

        return redirect()->route('inventory.opname')->with('success', "Sesi Stock Opname {$opname->opname_number} berhasil direkonsiliasi dan disetujui.");
    }

    public function addOpnameBatch(Request $request, StockOpname $opname): RedirectResponse
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $opname->branch_id !== (int) $branchId, 403, 'Sesi Stock Opname bukan milik cabang aktif.');

        if ($opname->status === 'approved') {
            return redirect()->route('inventory.opname.show', $opname)
                ->with('error', "Sesi Stock Opname {$opname->opname_number} sudah disetujui dan tidak dapat ditambah batch.");
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'batch_number' => ['nullable', 'string', 'max:100'],
            'expired_date' => ['required', 'date'],
            'physical_stock' => ['required', 'numeric', 'min:0'],
            'buy_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $batchNumber = trim((string) ($validated['batch_number'] ?? ''));
        if ($batchNumber === '') {
            $batchNumber = 'OPN-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -4));
        }

        $duplicateInSession = $opname->items()
            ->where('product_id', $product->id)
            ->whereHas('batch', function ($bq) use ($batchNumber, $validated): void {
                $bq->where('batch_number', $batchNumber)
                    ->whereDate('expired_date', $validated['expired_date']);
            })
            ->exists();

        if ($duplicateInSession) {
            return back()->withInput()->with('error', "Batch {$batchNumber} dengan Exp Date tersebut sudah ada di sesi opname ini.");
        }

        DB::transaction(function () use ($opname, $product, $batchNumber, $validated): void {
            $batch = $this->findOrCreateOpnameBatch(
                $opname,
                $product,
                $batchNumber,
                (string) $validated['expired_date'],
                isset($validated['buy_price']) ? (float) $validated['buy_price'] : null
            );

            $physical = (float) $validated['physical_stock'];
            $systemStock = (float) $batch->current_stock;

            StockOpnameItem::create([
                'stock_opname_id' => $opname->id,
                'product_id' => $product->id,
                'product_batch_id' => $batch->id,
                'system_stock' => $systemStock,
                'physical_stock' => $physical,
                'difference' => $physical - $systemStock,
                'reason' => 'Temuan batch / Exp Date berbeda saat opname',
            ]);
        });

        return back()->with('success', "Batch ED baru untuk {$product->name} ({$batchNumber}) berhasil ditambahkan ke sesi opname.");
    }

    public function splitOpnameBatch(Request $request, StockOpname $opname, StockOpnameItem $item): RedirectResponse
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $opname->branch_id !== (int) $branchId, 403, 'Sesi Stock Opname bukan milik cabang aktif.');
        abort_if((int) $item->stock_opname_id !== (int) $opname->id, 404, 'Item opname tidak ditemukan pada sesi ini.');

        if ($opname->status === 'approved') {
            return redirect()->route('inventory.opname.show', $opname)
                ->with('error', "Sesi Stock Opname {$opname->opname_number} sudah disetujui dan tidak dapat dipecah.");
        }

        $validated = $request->validate([
            'keep_batch_number' => ['nullable', 'string', 'max:100'],
            'keep_expired_date' => ['required', 'date'],
            'keep_physical_stock' => ['required', 'numeric', 'min:0'],
            'splits' => ['required', 'array', 'min:1'],
            'splits.*.batch_number' => ['nullable', 'string', 'max:100'],
            'splits.*.expired_date' => ['required', 'date'],
            'splits.*.physical_stock' => ['required', 'numeric', 'min:0'],
        ]);

        $product = Product::findOrFail($item->product_id);

        try {
            DB::transaction(function () use ($opname, $item, $product, $validated): void {
                $lockedItem = $opname->items()->lockForUpdate()->findOrFail($item->id);
                $sourceBatch = $lockedItem->product_batch_id
                    ? ProductBatch::where('branch_id', $opname->branch_id)->lockForUpdate()->find($lockedItem->product_batch_id)
                    : null;

                $sourceBatchNum = $sourceBatch?->batch_number ?? 'BAT-ASAL';
                $keepBatchNumber = trim((string) ($validated['keep_batch_number'] ?? ''));
                if ($sourceBatch) {
                    $updates = [
                        'expired_date' => $validated['keep_expired_date'],
                    ];
                    if ($keepBatchNumber !== '') {
                        $updates['batch_number'] = $keepBatchNumber;
                        $sourceBatchNum = $keepBatchNumber;
                    }
                    $sourceBatch->update($updates);
                }

                $keepQty = (float) $validated['keep_physical_stock'];
                $lockedItem->update([
                    'physical_stock' => $keepQty,
                    'difference' => $keepQty - (float) $lockedItem->system_stock,
                    'reason' => 'Pecah batch/ED saat opname',
                ]);

                foreach ($validated['splits'] as $idx => $splitRow) {
                    $splitBatchNumber = trim((string) ($splitRow['batch_number'] ?? ''));
                    if ($splitBatchNumber === '') {
                        $splitBatchNumber = 'OPN-'.date('Ymd').'-'.($idx + 1).strtoupper(substr(uniqid(), -3));
                    }

                    $splitBatch = $this->findOrCreateOpnameBatch(
                        $opname,
                        $product,
                        $splitBatchNumber,
                        (string) $splitRow['expired_date'],
                        $sourceBatch ? (float) $sourceBatch->buy_price : null
                    );

                    $alreadyExists = $opname->items()
                        ->where('product_batch_id', $splitBatch->id)
                        ->exists();

                    if ($alreadyExists) {
                        throw new BusinessRuleException("Batch {$splitBatchNumber} (ED ".Carbon::parse($splitRow['expired_date'])->format('d/m/Y').') sudah ada di sesi opname ini. Gunakan No. Batch atau Exp Date yang berbeda.');
                    }

                    $splitQty = (float) $splitRow['physical_stock'];
                    $splitSys = (float) $splitBatch->current_stock;

                    StockOpnameItem::create([
                        'stock_opname_id' => $opname->id,
                        'product_id' => $product->id,
                        'product_batch_id' => $splitBatch->id,
                        'system_stock' => $splitSys,
                        'physical_stock' => $splitQty,
                        'difference' => $splitQty - $splitSys,
                        'reason' => "Pecahan ED berbeda dari {$sourceBatchNum}",
                    ]);
                }
            });
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $totalParts = 1 + count($validated['splits']);

        return back()->with('success', "{$product->name} berhasil dipecah menjadi {$totalParts} batch/Exp Date berbeda di sesi opname.");
    }

    public function removeOpnameItem(StockOpname $opname, StockOpnameItem $item): RedirectResponse
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $opname->branch_id !== (int) $branchId, 403, 'Sesi Stock Opname bukan milik cabang aktif.');
        abort_if((int) $item->stock_opname_id !== (int) $opname->id, 404, 'Item opname tidak ditemukan pada sesi ini.');

        if ($opname->status === 'approved') {
            return back()->with('error', "Sesi Stock Opname {$opname->opname_number} sudah disetujui dan tidak dapat diubah.");
        }

        if ((float) $item->system_stock > 0) {
            return back()->with('error', 'Baris stok asli sistem tidak dapat dihapus (ubah Qty Fisik menjadi 0 jika stok habis).');
        }

        DB::transaction(function () use ($item): void {
            $batchId = $item->product_batch_id;
            $item->delete();

            if ($batchId) {
                $batch = ProductBatch::find($batchId);
                if (
                    $batch
                    && (float) $batch->current_stock == 0.0
                    && (float) $batch->initial_stock == 0.0
                    && ! StockOpnameItem::where('product_batch_id', $batch->id)->exists()
                    && ! StockMovement::where('product_batch_id', $batch->id)->exists()
                ) {
                    $batch->delete();
                }
            }
        });

        return back()->with('success', 'Baris batch tambahan berhasil dihapus dari sesi opname.');
    }

    private function findOrCreateOpnameBatch(
        StockOpname $opname,
        Product $product,
        string $batchNumber,
        string $expiredDate,
        ?float $buyPrice = null
    ): ProductBatch {
        $batch = ProductBatch::where('tenant_id', $opname->tenant_id)
            ->where('branch_id', $opname->branch_id)
            ->where('product_id', $product->id)
            ->where('batch_number', $batchNumber)
            ->whereDate('expired_date', $expiredDate)
            ->first();

        if (! $batch) {
            $batch = ProductBatch::create([
                'tenant_id' => $opname->tenant_id,
                'branch_id' => $opname->branch_id,
                'product_id' => $product->id,
                'batch_number' => $batchNumber,
                'expired_date' => $expiredDate,
                'buy_price' => $buyPrice ?? (float) ($product->buy_price ?? 0),
                'initial_stock' => 0,
                'current_stock' => 0,
                'status' => 'active',
            ]);
        }

        return $batch;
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

    public function storeAdjustment(StoreAdjustmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        $userId = auth()->id();
        $batch = ProductBatch::with('product')->findOrFail($validated['product_batch_id']);
        $type = $validated['type'];
        $qty = (float) $validated['quantity'];

        if ($type === 'out' && $batch->current_stock < $qty) {
            return back()->with('error', "Stok batch {$batch->batch_number} tidak mencukupi (Tersedia: {$batch->current_stock}).");
        }

        try {
            DB::transaction(function () use ($validated, $tenantId, $branchId, $userId, $batch, $type, $qty) {
                $adjNumber = DocumentNumberGenerator::generate('stock_adjustment', $tenantId, $branchId, 'ADJ');

                $adjustment = StockAdjustment::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'adjustment_number' => $adjNumber,
                    'adjustment_date' => now()->toDateString(),
                    'user_id' => $userId,
                    'reason' => $validated['reason'],
                    'status' => 'approved',
                    'notes' => $validated['notes'] ?? null,
                ]);

                StockAdjustmentItem::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'product_id' => $batch->product_id,
                    'product_batch_id' => $batch->id,
                    'type' => $type,
                    'quantity' => $qty,
                    'unit_cost' => $batch->buy_price,
                    'notes' => $validated['notes'] ?? null,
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
                    'notes' => "Penyesuaian Stok [{$adjNumber}]: {$validated['reason']}",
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

            Cache::forget("defecta_auto_sync_{$branchId}");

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

    public function storeTransfer(StoreTransferRequest $request): RedirectResponse
    {
        $validated = $request->validated();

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

    // --- STOK AWAL TOKO (TANPA FAKTUR) ---
    public function openingStock(): View
    {
        $branchId = TenantContext::getBranchId();
        $products = Product::with('baseUnit:id,code')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'buy_price', 'base_unit_id']);

        $recentMovements = StockMovement::with(['product:id,code,name', 'batch:id,batch_number,expired_date,buy_price', 'user:id,name'])
            ->where('branch_id', $branchId)
            ->where('reference_type', 'OpeningStock')
            ->latest()
            ->limit(30)
            ->get();

        return view('modules.inventory.opening_stock', compact('products', 'recentMovements'));
    }

    public function downloadOpeningStockTemplate(): StreamedResponse
    {
        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['code', 'name', 'buy_price']);

        $defaultExp = now()->addYears(2)->toDateString();
        $defaultBatch = 'AWAL-'.now()->format('Ymd');

        return response()->streamDownload(function () use ($products, $defaultExp, $defaultBatch): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['kode_produk', 'nama_produk', 'qty_stok_awal', 'no_batch', 'expired_date', 'hpp_modal']);
            foreach ($products as $p) {
                fputcsv($out, [
                    $p->code,
                    $p->name,
                    0,
                    $defaultBatch,
                    $defaultExp,
                    (float) $p->buy_price,
                ]);
            }
            fclose($out);
        }, 'template_stok_awal_apotek.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeOpeningStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'opening_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.batch_number' => ['nullable', 'string', 'max:100'],
            'items.*.expired_date' => ['nullable', 'date'],
            'items.*.buy_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $productIds = collect($validated['items'])->pluck('product_id')->map(fn ($id) => (int) $id);
        if ($productIds->count() !== $productIds->unique()->count()) {
            return back()->with('error', 'Produk yang sama tidak boleh dipilih lebih dari satu baris. Gabungkan jumlah stok pada 1 baris saja.')->withInput();
        }

        try {
            $summary = $this->processOpeningStockItems(
                $validated['items'],
                $validated['opening_date'],
                $validated['notes'] ?? 'Stok Awal Toko (Tanpa Faktur)'
            );

            return redirect()->route('inventory.opening_stock')->with(
                'success',
                sprintf('Stok awal %d item berhasil dimasukkan (Total Nilai Persediaan: Rp %s) dan dijurnal ke Persediaan vs Modal Pemilik.', $summary['count'], number_format($summary['total_value'], 0, ',', '.'))
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal menyimpan stok awal. Silakan periksa kembali data Anda.')->withInput();
        }
    }

    public function importOpeningStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'opening_date' => ['required', 'date'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $productMap = Product::where('tenant_id', $tenantId)
            ->get(['id', 'code', 'buy_price'])
            ->keyBy(fn ($p) => strtoupper(trim((string) $p->code)));

        $file = new SplFileObject($request->file('csv_file')->getRealPath());
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);

        $items = [];
        $isHeader = true;
        foreach ($file as $row) {
            if (! is_array($row) || count($row) < 3) {
                continue;
            }
            if ($isHeader) {
                $isHeader = false;
                if (strtolower(trim((string) ($row[0] ?? ''))) === 'kode_produk') {
                    continue;
                }
            }

            $code = strtoupper(trim((string) ($row[0] ?? '')));
            $qty = (float) str_replace(',', '.', trim((string) ($row[2] ?? '0')));
            if ($code === '' || $qty <= 0) {
                continue;
            }

            $product = $productMap->get($code);
            if (! $product) {
                continue;
            }

            $batchNo = trim((string) ($row[3] ?? ''));
            $expDate = trim((string) ($row[4] ?? ''));
            $hppRaw = trim((string) ($row[5] ?? ''));

            $items[] = [
                'product_id' => $product->id,
                'quantity' => $qty,
                'batch_number' => $batchNo !== '' ? $batchNo : null,
                'expired_date' => $expDate !== '' ? $expDate : null,
                'buy_price' => $hppRaw !== '' ? (float) $hppRaw : (float) $product->buy_price,
            ];
        }

        if (empty($items)) {
            return back()->with('error', 'Tidak ada baris valid dengan qty > 0 dan kode_produk yang cocok di CSV.');
        }

        try {
            $summary = $this->processOpeningStockItems(
                $items,
                $validated['opening_date'],
                $validated['notes'] ?? 'Import CSV Stok Awal Toko (Tanpa Faktur)'
            );

            return redirect()->route('inventory.opening_stock')->with(
                'success',
                sprintf('Import stok awal berhasil: %d item masuk (Total Nilai Persediaan: Rp %s) dan dijurnal otomatis.', $summary['count'], number_format($summary['total_value'], 0, ',', '.'))
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat mengimpor CSV stok awal.');
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{count: int, total_value: float}
     */
    private function processOpeningStockItems(array $items, string $openingDate, string $notes): array
    {
        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId() ?? $user->current_branch_id;

        if (! $branchId) {
            throw new BusinessRuleException('Cabang aktif belum dipilih.');
        }

        return DB::transaction(function () use ($items, $openingDate, $notes, $tenantId, $branchId, $user): array {
            $totalValue = 0.0;
            $count = 0;

            foreach ($items as $item) {
                $qty = (float) ($item['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $product = Product::where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->findOrFail($item['product_id']);

                $buyPrice = isset($item['buy_price']) && $item['buy_price'] !== null && $item['buy_price'] !== ''
                    ? (float) $item['buy_price']
                    : (float) $product->buy_price;

                $batchNo = trim((string) ($item['batch_number'] ?? ''));
                if ($batchNo === '') {
                    $batchNo = 'AWAL-'.now()->format('Ymd').'-'.$product->id;
                }

                $expDate = trim((string) ($item['expired_date'] ?? ''));
                if ($expDate === '') {
                    $expDate = now()->addYears(2)->toDateString();
                }

                $this->inventoryService->addStock(
                    product: $product,
                    batchNumber: $batchNo,
                    expiredDate: $expDate,
                    quantity: $qty,
                    buyPrice: $buyPrice,
                    referenceType: 'OpeningStock',
                    referenceId: 0,
                    branchId: $branchId,
                    notes: $notes
                );

                $totalValue += round($qty * $buyPrice, 2);
                $count++;
            }

            if ($count === 0) {
                throw new BusinessRuleException('Minimal 1 item dengan jumlah lebih dari 0 wajib diisi.');
            }

            $totalValue = round($totalValue, 2);
            if ($totalValue > 0) {
                $this->accountingService->postJournal(
                    description: "Stok Awal Persediaan Obat ({$count} item) - {$notes}",
                    lines: [
                        ['account_code' => '1-1004', 'debit' => $totalValue, 'credit' => 0, 'memo' => 'Persediaan Obat Awal (Modal Barang)'],
                        ['account_code' => '3-1001', 'debit' => 0, 'credit' => $totalValue, 'memo' => 'Modal Pemilik - Stok Awal Toko'],
                    ],
                    referenceType: 'OpeningStock',
                    referenceId: null,
                    entryDate: $openingDate,
                    tenantId: $tenantId,
                    branchId: $branchId
                );
            }

            ActivityLog::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'user_id' => $user->id,
                'module' => 'Inventory',
                'action' => 'opening_stock',
                'description' => sprintf('Input stok awal %d item senilai Rp %s', $count, number_format($totalValue, 0, ',', '.')),
                'properties' => [
                    'count' => $count,
                    'total_value' => $totalValue,
                    'opening_date' => $openingDate,
                ],
            ]);

            Cache::forget("defecta_auto_sync_{$branchId}");

            return ['count' => $count, 'total_value' => $totalValue];
        });
    }
}
