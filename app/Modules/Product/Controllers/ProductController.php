<?php

namespace App\Modules\Product\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\AuditLog\Models\ActivityLog;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Product\Models\HppCorrection;
use App\Modules\Product\Models\MarginCategory;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductClass;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Product\Requests\ImportProductRequest;
use App\Modules\Product\Requests\StoreProductRequest;
use App\Modules\Product\Requests\UpdateProductRequest;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected AccountingService $accountingService
    ) {}

    public function index(Request $request): View
    {
        $branchId = TenantContext::getBranchId();
        $query = Product::with([
            'category:id,name',
            'baseUnit:id,code,name',
            'activeBatches' => fn ($q) => $q->when($branchId, fn ($bq) => $bq->where('branch_id', $branchId))
                ->select('id', 'product_id', 'branch_id', 'current_stock', 'status', 'expired_date'),
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%")
                    ->orWhere('rack_location', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('product_category_id', $categoryId);
        }

        $rackLocation = trim((string) $request->input('rack_location', ''));
        if ($rackLocation === '__empty__') {
            $query->where(function ($q): void {
                $q->whereNull('rack_location')->orWhere('rack_location', '');
            });
        } elseif ($rackLocation !== '') {
            $query->where('rack_location', $rackLocation);
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = ProductCategory::select('id', 'name')->orderBy('name')->get();
        $units = ProductUnit::select('id', 'code', 'name')->orderBy('name')->get();
        $rackOptions = Product::whereNotNull('rack_location')
            ->where('rack_location', '!=', '')
            ->distinct()
            ->pluck('rack_location')
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('modules.product.index', compact('products', 'categories', 'units', 'rackOptions'));
    }

    public function create(): View
    {
        $categories = ProductCategory::orderBy('name')->get();
        $units = ProductUnit::orderBy('name')->get();
        $marginCategories = MarginCategory::where('is_active', true)->orderBy('name')->get();
        $productClasses = ProductClass::where('is_active', true)->orderBy('name')->get();

        return view('modules.product.create', compact('categories', 'units', 'marginCategories', 'productClasses'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $buyPrice = (float) $validated['buy_price'];
        $sellPrice = (float) $validated['sell_price'];
        $margin = $buyPrice > 0 ? (($sellPrice - $buyPrice) / $buyPrice) * 100 : 0;

        $validated['margin_percentage'] = $margin;
        $validated['drug_class'] = $validated['drug_class'] ?? 'bebas';
        $validated['requires_prescription'] = $request->boolean('requires_prescription')
            || in_array($validated['drug_class'], ['keras', 'psikotropika', 'narkotika'], true);

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Produk obat berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $categories = ProductCategory::orderBy('name')->get();
        $units = ProductUnit::orderBy('name')->get();
        $marginCategories = MarginCategory::where('is_active', true)->orderBy('name')->get();
        $productClasses = ProductClass::where('is_active', true)->orderBy('name')->get();

        return view('modules.product.edit', compact('product', 'categories', 'units', 'marginCategories', 'productClasses'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        $buyPrice = (float) $validated['buy_price'];
        $sellPrice = (float) $validated['sell_price'];
        $margin = $buyPrice > 0 ? (($sellPrice - $buyPrice) / $buyPrice) * 100 : 0;

        $validated['margin_percentage'] = $margin;
        $validated['drug_class'] = $validated['drug_class'] ?? 'bebas';
        $validated['requires_prescription'] = $request->boolean('requires_prescription')
            || in_array($validated['drug_class'], ['keras', 'psikotropika', 'narkotika'], true);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', "Data obat {$product->name} berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', "Obat {$product->name} berhasil dihapus.");
    }

    // --- BULK IMPORT & EXPORT RIBUAN OBAT (CSV / EXCEL) ---
    public function importForm(): View
    {
        $units = ProductUnit::orderBy('name')->get();
        $categories = ProductCategory::orderBy('name')->get();

        return view('modules.product.import', compact('units', 'categories'));
    }

    public function downloadImportTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="template-import-obat-apotek-hutama.csv"',
        ];

        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['code', 'barcode', 'name', 'generic_name', 'category_name', 'unit_code', 'drug_class', 'buy_price', 'sell_price', 'min_stock', 'rack_location', 'initial_batch', 'expired_date', 'initial_stock']);
            fputcsv($out, ['OBT-001', '8990011223344', 'Paracetamol 500mg Box', 'Paracetamol', 'Analgesik', 'BOX', 'bebas', '18000', '25000', '5', 'Rak A-1', 'BATCH-PCM1', '2028-12-31', '20']);
            fputcsv($out, ['OBT-002', '8990011223399', 'Diazepam 5mg Tab', 'Diazepam', 'Psikotropika', 'TAB', 'psikotropika', '1200', '2000', '10', 'Lemari Khusus', 'BATCH-DZP1', '2027-06-30', '50']);
            fclose($out);
        }, 200, $headers);
    }

    public function importProcess(ImportProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $lineGenerator = null;
        if ($request->hasFile('file')) {
            $path = $request->file('file')->getRealPath();
            $lineGenerator = (function () use ($path): \Generator {
                $file = new SplFileObject($path, 'rb');
                while (! $file->eof()) {
                    $line = $file->fgets();
                    if (trim($line) !== '') {
                        yield preg_replace('/^\xEF\xBB\xBF/', '', trim($line)) ?? trim($line);
                    }
                }
            })();
        } elseif (! empty($validated['csv_text'])) {
            $cleanText = preg_replace('/^\xEF\xBB\xBF/', '', trim((string) $validated['csv_text'])) ?? '';
            if ($cleanText !== '') {
                $rawLines = preg_split("/\r\n|\n|\r/", $cleanText) ?: [];
                $lineGenerator = (function () use ($rawLines): \Generator {
                    foreach ($rawLines as $rawLine) {
                        if (trim($rawLine) !== '') {
                            yield trim($rawLine);
                        }
                    }
                })();
            }
        }

        if ($lineGenerator === null) {
            return back()->with('error', 'Unggah file CSV atau tempelkan data CSV obat terlebih dahulu.');
        }

        $headerLine = null;
        $dataLines = [];
        foreach ($lineGenerator as $line) {
            if ($headerLine === null) {
                $headerLine = $line;

                continue;
            }
            $dataLines[] = $line;
            if (count($dataLines) >= 10000) {
                break;
            }
        }

        if ($headerLine === null || empty($dataLines)) {
            return back()->with('error', 'Data CSV minimal memiliki header dan 1 baris obat.');
        }

        $delimiter = str_contains($headerLine, ';') ? ';' : ',';
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($headerLine, $delimiter));

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $branchId = TenantContext::getBranchId();
        $defaultUnit = ProductUnit::first();
        $created = 0;
        $updated = 0;
        $batchesAdded = 0;

        DB::transaction(function () use ($dataLines, $delimiter, $headers, $tenantId, $branchId, $defaultUnit, &$created, &$updated, &$batchesAdded) {
            foreach ($dataLines as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $cols = str_getcsv($line, $delimiter);
                $row = [];
                foreach ($headers as $idx => $key) {
                    $row[$key] = trim((string) ($cols[$idx] ?? ''));
                }

                $name = $row['name'] ?? ($row['nama'] ?? '');
                $code = $row['code'] ?? ($row['kode'] ?? '');
                if ($name === '' || $code === '') {
                    continue;
                }

                $categoryId = null;
                if (! empty($row['category_name'])) {
                    $cat = ProductCategory::firstOrCreate(
                        ['tenant_id' => $tenantId, 'name' => $row['category_name']],
                        ['code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $row['category_name']), 0, 8)) ?: 'KAT']
                    );
                    $categoryId = $cat->id;
                }

                $unitCode = strtoupper($row['unit_code'] ?? ($defaultUnit->code ?? 'PCS'));
                $unit = ProductUnit::where('tenant_id', $tenantId)->where('code', $unitCode)->first()
                    ?? ProductUnit::firstOrCreate(['tenant_id' => $tenantId, 'code' => $unitCode], ['name' => $unitCode]);

                $buyPrice = (float) str_replace([',', 'Rp', ' '], ['', '', ''], $row['buy_price'] ?? '0');
                $sellPrice = (float) str_replace([',', 'Rp', ' '], ['', '', ''], $row['sell_price'] ?? '0');
                $drugClass = strtolower($row['drug_class'] ?? 'bebas');
                if (! in_array($drugClass, ['bebas', 'bebas_terbatas', 'keras', 'psikotropika', 'narkotika', 'prekursor', 'oot'], true)) {
                    $drugClass = 'bebas';
                }

                $existing = Product::where('tenant_id', $tenantId)->where('code', $code)->first();
                $payload = [
                    'tenant_id' => $tenantId,
                    'code' => $code,
                    'barcode' => $row['barcode'] ?: null,
                    'name' => $name,
                    'generic_name' => $row['generic_name'] ?: null,
                    'product_category_id' => $categoryId,
                    'base_unit_id' => $unit->id,
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                    'margin_percentage' => $buyPrice > 0 ? (($sellPrice - $buyPrice) / $buyPrice) * 100 : 0,
                    'min_stock' => (float) ($row['min_stock'] ?? 10),
                    'drug_class' => $drugClass,
                    'requires_prescription' => in_array($drugClass, ['keras', 'psikotropika', 'narkotika'], true),
                    'rack_location' => $row['rack_location'] ?: null,
                    'is_active' => true,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $product = $existing;
                    $updated++;
                } else {
                    $product = Product::create($payload);
                    $created++;
                }

                $initStock = (float) ($row['initial_stock'] ?? 0);
                if ($initStock > 0 && $branchId) {
                    $batchNo = $row['initial_batch'] ?: ('IMP-'.now()->format('ymd'));
                    $ed = $row['expired_date'] ?: now()->addYears(2)->toDateString();
                    $this->inventoryService->addStock(
                        product: $product,
                        batchNumber: $batchNo,
                        expiredDate: $ed,
                        quantity: $initStock,
                        buyPrice: $buyPrice,
                        referenceType: 'BulkImport',
                        referenceId: $product->id,
                        branchId: $branchId,
                        notes: 'Stok awal dari Import Massal CSV'
                    );
                    $batchesAdded++;
                }
            }
        });

        return redirect()->route('products.index')
            ->with('success', "Import selesai: {$created} obat baru ditambahkan, {$updated} diperbarui, {$batchesAdded} batch stok awal masuk.");
    }

    public function exportCsv(): StreamedResponse
    {
        $products = Product::with(['category', 'baseUnit', 'activeBatches'])->orderBy('name')->get();
        $hideCost = AccessControlService::isCostLocked(auth()->user())
            || ! AccessControlService::canViewColumn(auth()->user(), 'products_index', 'buy_price');
        $filename = 'katalog-obat-apotek-hutama-'.now()->format('Ymd').'.csv';

        return response()->stream(function () use ($products, $hideCost) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['code', 'barcode', 'name', 'generic_name', 'category_name', 'unit_code', 'drug_class', 'buy_price', 'sell_price', 'min_stock', 'rack_location', 'current_branch_stock']);
            foreach ($products as $p) {
                fputcsv($out, [
                    $p->code,
                    $p->barcode,
                    $p->name,
                    $p->generic_name,
                    $p->category->name ?? '',
                    $p->baseUnit->code ?? 'PCS',
                    $p->drug_class ?? 'bebas',
                    $hideCost ? '***' : $p->buy_price,
                    $p->sell_price,
                    $p->min_stock,
                    $p->rack_location ?? '',
                    $p->total_stock,
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // --- REKOMENDASI MIN / MAX STOK ---
    public function minMax(Request $request): View
    {
        $branchId = TenantContext::getBranchId();
        $products = Product::with([
            'category:id,name',
            'baseUnit:id,code,name',
            'activeBatches' => fn ($q) => $q->when($branchId, fn ($bq) => $bq->where('branch_id', $branchId))
                ->select('id', 'product_id', 'branch_id', 'current_stock'),
        ])
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('modules.product.min_max', compact('products'));
    }

    public function updateMinMax(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'min_stock' => ['required', 'numeric', 'min:0'],
            'max_stock' => ['required', 'numeric', 'min:0'],
        ]);

        $product->update($validated);

        return back()->with('success', "Min/Max stok {$product->name} berhasil diperbarui.");
    }

    // --- MANAJEMEN HARGA ---
    public function pricing(Request $request): View
    {
        $products = Product::with(['category:id,name', 'baseUnit:id,code'])
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('modules.product.pricing', compact('products'));
    }

    public function updatePricing(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
        ]);

        $buy = (float) $validated['buy_price'];
        $sell = (float) $validated['sell_price'];
        $margin = $buy > 0 ? round((($sell - $buy) / $buy) * 100, 2) : 0;

        $product->update([
            'buy_price' => $buy,
            'sell_price' => $sell,
            'margin_percentage' => $margin,
        ]);

        return back()->with('success', "Harga {$product->name} diperbarui (Margin {$margin}%).");
    }

    // --- KOREKSI HPP & RIWAYAT KOREKSI HPP ---
    public function hppCorrection(): View
    {
        $branchId = TenantContext::getBranchId();
        $products = Product::orderBy('name')->get(['id', 'name', 'code', 'buy_price', 'sell_price']);
        $batches = ProductBatch::with('product:id,name,code')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('current_stock', '>', 0)
            ->orderBy('expired_date')
            ->limit(100)
            ->get();

        return view('modules.product.hpp_correction', compact('products', 'batches'));
    }

    public function storeHppCorrection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_batch_id' => ['nullable', 'integer', 'exists:product_batches,id'],
            'new_hpp' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId() ?? $user->current_branch_id;
        $newHpp = (float) $validated['new_hpp'];

        $productName = '';

        DB::transaction(function () use ($validated, $tenantId, $branchId, $user, $newHpp, &$productName) {
            $product = Product::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['product_id']);
            $productName = $product->name;
            $oldHpp = (float) $product->buy_price;
            $totalDiff = 0.0;
            $effectiveBranchId = $branchId;

            if (! empty($validated['product_batch_id'])) {
                $batch = ProductBatch::where('tenant_id', $tenantId)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->findOrFail($validated['product_batch_id']);

                $oldHpp = (float) $batch->buy_price;
                $stockQty = (float) $batch->current_stock;
                $totalDiff = round(($newHpp - $oldHpp) * $stockQty, 2);
                $effectiveBranchId = $batch->branch_id ?? $effectiveBranchId;
                $batch->update(['buy_price' => $newHpp]);
            } else {
                $batches = ProductBatch::where('tenant_id', $tenantId)
                    ->where('product_id', $product->id)
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->where('current_stock', '>', 0)
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    $totalDiff += round(($newHpp - (float) $batch->buy_price) * (float) $batch->current_stock, 2);
                    $batch->update(['buy_price' => $newHpp]);
                }
                $totalDiff = round($totalDiff, 2);
            }

            $margin = $newHpp > 0 ? round((((float) $product->sell_price - $newHpp) / $newHpp) * 100, 2) : 0;
            $product->update([
                'buy_price' => $newHpp,
                'margin_percentage' => $margin,
            ]);

            $correction = HppCorrection::create([
                'tenant_id' => $tenantId,
                'branch_id' => $effectiveBranchId,
                'product_id' => $product->id,
                'product_batch_id' => $validated['product_batch_id'] ?? null,
                'old_hpp' => $oldHpp,
                'new_hpp' => $newHpp,
                'reason' => $validated['reason'],
                'user_id' => $user->id,
            ]);

            ActivityLog::create([
                'tenant_id' => $tenantId,
                'branch_id' => $effectiveBranchId,
                'user_id' => $user->id,
                'module' => 'Product',
                'action' => 'hpp_correction',
                'description' => sprintf('Koreksi HPP %s dari Rp %s menjadi Rp %s (%s)', $product->name, number_format($oldHpp, 0, ',', '.'), number_format($newHpp, 0, ',', '.'), $validated['reason']),
                'subject_type' => HppCorrection::class,
                'subject_id' => $correction->id,
                'properties' => [
                    'product_id' => $product->id,
                    'product_batch_id' => $validated['product_batch_id'] ?? null,
                    'old_hpp' => $oldHpp,
                    'new_hpp' => $newHpp,
                    'value_diff' => $totalDiff,
                    'reason' => $validated['reason'],
                    'user_id' => $user->id,
                ],
            ]);

            if (abs($totalDiff) > 0.01) {
                $absDiff = abs($totalDiff);
                $lines = $totalDiff > 0
                    ? [
                        ['account_code' => '1-1004', 'debit' => $absDiff, 'credit' => 0, 'memo' => "Kenaikan Nilai Persediaan Koreksi HPP {$product->name}"],
                        ['account_code' => '5-1002', 'debit' => 0, 'credit' => $absDiff, 'memo' => "Selisih Penyesuaian HPP {$product->name}"],
                    ]
                    : [
                        ['account_code' => '5-1002', 'debit' => $absDiff, 'credit' => 0, 'memo' => "Penurunan Nilai Persediaan Koreksi HPP {$product->name}"],
                        ['account_code' => '1-1004', 'debit' => 0, 'credit' => $absDiff, 'memo' => "Pengurangan Persediaan Koreksi HPP {$product->name}"],
                    ];

                $this->accountingService->postJournal(
                    description: "Koreksi HPP {$product->name}: {$validated['reason']}",
                    lines: $lines,
                    referenceType: 'HppCorrection',
                    referenceId: $correction->id,
                    entryDate: now()->toDateString(),
                    tenantId: $tenantId,
                    branchId: $effectiveBranchId
                );
            }
        });

        return redirect()->route('products.hpp_history')->with('success', "Koreksi HPP {$productName} berhasil dicatat.");
    }

    public function hppHistory(): View
    {
        $corrections = HppCorrection::with(['product:id,name,code', 'batch:id,batch_number', 'user:id,name'])
            ->latest()
            ->paginate(20);

        return view('modules.product.hpp_history', compact('corrections'));
    }

    // --- KONSINYASI ---
    public function consignment(Request $request): View
    {
        $branchId = TenantContext::getBranchId();
        $consignmentProducts = Product::where('is_consignment', true)
            ->with([
                'category:id,name',
                'baseUnit:id,code',
                'activeBatches' => fn ($q) => $q->when($branchId, fn ($bq) => $bq->where('branch_id', $branchId)),
            ])
            ->orderBy('name')
            ->get();

        $allProducts = Product::where('is_consignment', false)->orderBy('name')->get(['id', 'name', 'code']);

        return view('modules.product.consignment', compact('consignmentProducts', 'allProducts'));
    }

    public function toggleConsignment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'is_consignment' => ['required', 'boolean'],
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $product->update(['is_consignment' => (bool) $validated['is_consignment']]);

        $msg = $validated['is_consignment'] ? 'ditandai sebagai produk Konsinyasi' : 'dikeluarkan dari daftar Konsinyasi';

        return back()->with('success', "{$product->name} berhasil {$msg}.");
    }

    // --- SATUAN ---
    public function units(): View
    {
        $units = ProductUnit::withCount('products')->orderBy('name')->get();

        return view('modules.product.units', compact('units'));
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:80'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        ProductUnit::firstOrCreate(
            ['tenant_id' => $tenantId, 'code' => strtoupper(trim($validated['code']))],
            ['name' => trim($validated['name'])]
        );

        return back()->with('success', "Satuan '{$validated['name']}' berhasil ditambahkan.");
    }

    // --- KATEGORI MARGIN ---
    public function marginCategories(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status', 'active');

        $marginCategories = MarginCategory::withCount('products')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('modules.product.margin_categories', compact('marginCategories', 'search', 'status'));
    }

    public function storeMarginCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'markup_main' => ['required', 'numeric', 'min:0', 'max:1000'],
            'markup_prescription' => ['required', 'numeric', 'min:0', 'max:1000'],
            'markup_wholesale' => ['required', 'numeric', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;

        MarginCategory::create([
            'tenant_id' => $tenantId,
            'name' => trim($validated['name']),
            'markup_main' => (float) $validated['markup_main'],
            'markup_prescription' => (float) $validated['markup_prescription'],
            'markup_wholesale' => (float) $validated['markup_wholesale'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', "Kategori margin '{$validated['name']}' berhasil ditambahkan.");
    }

    public function updateMarginCategory(Request $request, MarginCategory $marginCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'markup_main' => ['required', 'numeric', 'min:0', 'max:1000'],
            'markup_prescription' => ['required', 'numeric', 'min:0', 'max:1000'],
            'markup_wholesale' => ['required', 'numeric', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $marginCategory->update([
            'name' => trim($validated['name']),
            'markup_main' => (float) $validated['markup_main'],
            'markup_prescription' => (float) $validated['markup_prescription'],
            'markup_wholesale' => (float) $validated['markup_wholesale'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Kategori margin '{$marginCategory->name}' berhasil diperbarui.");
    }

    public function destroyMarginCategory(MarginCategory $marginCategory): RedirectResponse
    {
        $marginCategory->delete();

        return back()->with('success', "Kategori margin '{$marginCategory->name}' berhasil dihapus.");
    }

    // --- KATEGORI PRODUK ---
    public function categories(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));

        $categories = ProductCategory::withCount('products')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('modules.product.categories', compact('categories', 'search'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $code = ! empty($validated['code'])
            ? strtoupper(trim($validated['code']))
            : 'KAT-'.str_pad((string) ((int) ProductCategory::max('id') + 1), 2, '0', STR_PAD_LEFT);

        ProductCategory::create([
            'tenant_id' => $tenantId,
            'code' => $code,
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Kategori '{$validated['name']}' berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, ProductCategory $productCategory): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $productCategory->update([
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : $productCategory->code,
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Kategori '{$productCategory->name}' berhasil diperbarui.");
    }

    public function destroyCategory(ProductCategory $productCategory): RedirectResponse
    {
        $name = $productCategory->name;
        $productCategory->delete();

        return back()->with('success', "Kategori '{$name}' berhasil dihapus.");
    }

    // --- KELAS PRODUK ---
    public function classes(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status', 'all');

        $productClasses = ProductClass::withCount('products')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('modules.product.classes', compact('productClasses', 'search', 'status'));
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;

        ProductClass::create([
            'tenant_id' => $tenantId,
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', "Kelas produk '{$validated['name']}' berhasil ditambahkan.");
    }

    public function updateClass(Request $request, ProductClass $productClass): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $productClass->update([
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Kelas produk '{$productClass->name}' berhasil diperbarui.");
    }

    public function destroyClass(ProductClass $productClass): RedirectResponse
    {
        $productClass->delete();

        return back()->with('success', "Kelas produk '{$productClass->name}' berhasil dihapus.");
    }
}
