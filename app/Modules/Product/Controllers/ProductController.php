<?php

namespace App\Modules\Product\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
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
                    ->orWhere('generic_name', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('product_category_id', $categoryId);
        }

        $products = $query->latest()->paginate(15);
        $categories = ProductCategory::select('id', 'name')->orderBy('name')->get();
        $units = ProductUnit::select('id', 'code', 'name')->orderBy('name')->get();

        return view('modules.product.index', compact('products', 'categories', 'units'));
    }

    public function create(): View
    {
        $categories = ProductCategory::orderBy('name')->get();
        $units = ProductUnit::orderBy('name')->get();

        return view('modules.product.create', compact('categories', 'units'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'product_category_id' => ['nullable', 'exists:product_categories,id'],
            'base_unit_id' => ['required', 'exists:product_units,id'],
            'buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            'drug_class' => ['nullable', 'in:bebas,bebas_terbatas,keras,psikotropika,narkotika,prekursor,oot'],
            'requires_prescription' => ['nullable', 'boolean'],
            'rack_location' => ['nullable', 'string', 'max:50'],
        ]);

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

        return view('modules.product.edit', compact('product', 'categories', 'units'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'barcode' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'product_category_id' => ['nullable', 'exists:product_categories,id'],
            'base_unit_id' => ['required', 'exists:product_units,id'],
            'buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            'drug_class' => ['nullable', 'in:bebas,bebas_terbatas,keras,psikotropika,narkotika,prekursor,oot'],
            'requires_prescription' => ['nullable', 'boolean'],
            'rack_location' => ['nullable', 'string', 'max:50'],
        ]);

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

    public function importProcess(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['nullable', 'file', 'mimes:csv,txt'],
            'csv_text' => ['nullable', 'string'],
        ]);

        $rawContent = '';
        if ($request->hasFile('file')) {
            $rawContent = file_get_contents($request->file('file')->getRealPath());
        } elseif ($request->filled('csv_text')) {
            $rawContent = $request->input('csv_text');
        }

        if (trim($rawContent) === '') {
            return back()->with('error', 'Unggah file CSV atau tempelkan data CSV obat terlebih dahulu.');
        }

        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        $lines = preg_split("/\r\n|\n|\r/", trim($rawContent));
        if (count($lines) < 2) {
            return back()->with('error', 'Data CSV minimal memiliki header dan 1 baris obat.');
        }

        $delimiter = str_contains($lines[0], ';') ? ';' : ',';
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv(array_shift($lines), $delimiter));

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $branchId = TenantContext::getBranchId();
        $defaultUnit = ProductUnit::first();
        $created = 0;
        $updated = 0;
        $batchesAdded = 0;

        DB::transaction(function () use ($lines, $delimiter, $headers, $tenantId, $branchId, $defaultUnit, &$created, &$updated, &$batchesAdded) {
            foreach ($lines as $line) {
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

                $unitCode = strtoupper($row['unit_code'] ?? ($defaultUnit?->code ?? 'PCS'));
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
                    $p->category?->name ?? '',
                    $p->baseUnit?->code ?? 'PCS',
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
}
