<?php

namespace App\Modules\Purchasing\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Supplier;
use App\Modules\Product\Models\Product;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Requests\ParseInvoiceTextRequest;
use App\Modules\Purchasing\Requests\ScanInvoiceRequest;
use App\Modules\Purchasing\Services\InvoiceTextParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InvoiceScanController extends Controller
{
    public function parseText(ParseInvoiceTextRequest $request, InvoiceTextParserService $parser): JsonResponse
    {
        $validated = $request->validated();
        $rawText = (string) ($validated['faktur_text'] ?? '');

        $imageFiles = [];
        if ($request->hasFile('faktur_images')) {
            foreach ((array) $request->file('faktur_images') as $img) {
                if ($img) {
                    $imageFiles[] = $img;
                }
            }
        }
        if ($request->hasFile('faktur_image') && $request->file('faktur_image')) {
            $imageFiles[] = $request->file('faktur_image');
        }

        $useAi = $request->boolean('use_ai', $imageFiles !== []);
        $defaultPpn = (float) ($validated['default_ppn_percent'] ?? 0);

        if ($imageFiles === [] && trim($rawText) === '') {
            return response()->json([
                'error' => 'Unggah foto faktur atau tempelkan teks faktur terlebih dahulu.',
                'items' => [],
                'unmatched_lines' => [],
            ], 422);
        }

        // PERF-02: load only required columns
        $products = Product::orderBy('name')->get(['id', 'base_unit_id', 'code', 'barcode', 'name', 'generic_name', 'buy_price']);

        if ($imageFiles !== [] || $useAi) {
            $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']);

            if (count($imageFiles) <= 1) {
                $result = $parser->parseWithGroq($rawText, $imageFiles[0] ?? null, $products, $suppliers, $defaultPpn);

                if (! empty($result['error'])) {
                    return response()->json($result, 422);
                }

                return response()->json($result);
            }

            $mergedHeader = [];
            $mergedItems = [];
            $mergedUnmatched = [];
            $parserModes = [];
            $errors = [];

            foreach ($imageFiles as $idx => $imgFile) {
                $pageResult = $parser->parseWithGroq($idx === 0 ? $rawText : '', $imgFile, $products, $suppliers, $defaultPpn);
                if (! empty($pageResult['error'])) {
                    $errors[] = 'Lembar ' . ($idx + 1) . ': ' . $pageResult['error'];
                    continue;
                }
                foreach ((array) ($pageResult['header'] ?? []) as $hKey => $hVal) {
                    if ($hVal !== null && $hVal !== '' && $hVal !== 0 && ! array_key_exists($hKey, $mergedHeader)) {
                        $mergedHeader[$hKey] = $hVal;
                    }
                }
                foreach ((array) ($pageResult['items'] ?? []) as $it) {
                    $mergedItems[] = $it;
                }
                foreach ((array) ($pageResult['unmatched_lines'] ?? []) as $um) {
                    $mergedUnmatched[] = $um;
                }
                if (! empty($pageResult['parser_mode'])) {
                    $parserModes[] = $pageResult['parser_mode'];
                }
            }

            if ($mergedItems === [] && $errors !== []) {
                return response()->json([
                    'error' => implode(' | ', $errors),
                    'items' => [],
                    'unmatched_lines' => $mergedUnmatched,
                ], 422);
            }

            return response()->json([
                'header' => $mergedHeader,
                'items' => $mergedItems,
                'unmatched_lines' => $mergedUnmatched,
                'parser_mode' => implode(', ', array_unique($parserModes)) ?: 'AI Multi-Lembar',
                'pages_processed' => count($imageFiles),
                'page_errors' => $errors,
            ]);
        }

        $result = $parser->parseText($rawText, $products, $defaultPpn);

        return response()->json($result);
    }

    public function productHistory(Product $product): JsonResponse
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
                    'supplier_name' => $item->invoice->supplier->name ?? '-',
                    'batch_number' => $item->batch_number,
                    'quantity' => (float) $item->quantity,
                    'unit_name' => $item->unit->name ?? '-',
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

    public function showForm(): View
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $products = Product::orderBy('name')->get(['id', 'code', 'barcode', 'name', 'buy_price']);

        return view('modules.purchasing.invoices_scan', compact('suppliers', 'products'));
    }

    public function process(ScanInvoiceRequest $request, InvoiceTextParserService $parser): RedirectResponse
    {
        $validated = $request->validated();
        $rawText = '';

        // SEC-12: Stream uploaded file in bounded chunks/lines instead of unrestricted file_get_contents
        if ($request->hasFile('faktur_file')) {
            $lines = [];
            $handle = fopen($request->file('faktur_file')->getRealPath(), 'rb');
            if ($handle !== false) {
                try {
                    while (! feof($handle) && count($lines) < 5000) {
                        $line = fgets($handle, 8192);
                        if ($line !== false) {
                            $lines[] = $line;
                        }
                    }
                } finally {
                    fclose($handle);
                }
            }
            $rawText = implode('', $lines);
        } elseif (! empty($validated['faktur_text'])) {
            $rawText = (string) $validated['faktur_text'];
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
            ->with('scanned_invoice_number', $validated['supplier_invoice_number'] ?? '')
            ->with('scanned_supplier_id', $validated['supplier_id'] ?? '')
            ->with('success', count($scannedItems).' item obat berhasil diekstrak dari scan faktur PBF. Silakan periksa & simpan.');
    }
}
