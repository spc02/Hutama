<?php

namespace App\Modules\Purchasing\Services;

use App\Core\Support\TenantContext;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\Supplier;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Product\Models\ProductUnitConversion;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class InvoiceTextParserService
{
    /**
     * Parse pasted text or OCR output into structured invoice items (rule-based fallback).
     *
     * @param  Collection<int, Product>  $products
     * @return array{
     *     parser_mode: string,
     *     header: array<string, mixed>,
     *     items: array<int, array<string, mixed>>,
     *     unmatched_lines: array<int, string>
     * }
     */
    public function parseText(string $rawText, Collection $products, float $defaultPpn = 0.0): array
    {
        $lines = preg_split("/\r\n|\n|\r/", trim($rawText)) ?: [];
        $items = [];
        $unmatchedLines = [];

        foreach ($lines as $index => $line) {
            $clean = trim($line);
            if ($clean === '') {
                continue;
            }

            if ($index === 0 && (
                (str_contains(strtolower($clean), 'produk') || str_contains(strtolower($clean), 'nama'))
                && (str_contains(strtolower($clean), 'qty') || str_contains(strtolower($clean), 'kuantitas') || str_contains(strtolower($clean), 'batch'))
            )) {
                continue;
            }

            $delimiter = $this->detectDelimiter($clean);
            $parts = array_map('trim', str_getcsv($clean, $delimiter));

            if (count($parts) < 2) {
                $unmatchedLines[] = $clean;

                continue;
            }

            $matched = $this->matchProduct($parts[0], $products);
            if (! $matched) {
                $unmatchedLines[] = $clean;

                continue;
            }

            $batch = 'BATCH-'.now()->format('ymd');
            $expiredDate = now()->addYears(2)->format('Y-m-d');
            $quantity = 1.0;
            $buyPrice = (float) $matched->buy_price;
            $discountPercent = 0.0;
            $taxPercent = $defaultPpn;
            $notes = '';

            if (count($parts) >= 4) {
                $batch = $parts[1] !== '' ? strtoupper($parts[1]) : $batch;
                $expiredDate = $this->parseFlexibleDate($parts[2] ?? '') ?? $expiredDate;
                $quantity = max(0.01, $this->parseNumber($parts[3] ?? '1'));
                if (isset($parts[4]) && $parts[4] !== '') {
                    $buyPrice = max(0, $this->parseNumber($parts[4]));
                }
                if (isset($parts[5]) && $parts[5] !== '') {
                    $discountPercent = min(100, max(0, $this->parseNumber($parts[5])));
                }
                if (isset($parts[6]) && $parts[6] !== '') {
                    $taxPercent = min(100, max(0, $this->parseNumber($parts[6])));
                }
                if (isset($parts[7])) {
                    $notes = $parts[7];
                }
            } elseif (count($parts) === 3) {
                $quantity = max(0.01, $this->parseNumber($parts[1]));
                $buyPrice = max(0, $this->parseNumber($parts[2]));
            } elseif (count($parts) === 2) {
                $quantity = max(0.01, $this->parseNumber($parts[1]));
            }

            $items[] = [
                'product_id' => (string) $matched->id,
                'unit_id' => (string) $matched->base_unit_id,
                'conversion_factor' => 1,
                'batch_number' => $batch,
                'expired_date' => $expiredDate,
                'quantity' => $quantity,
                'buy_price' => $buyPrice,
                'discount_percentage' => $discountPercent,
                'tax_percentage' => $taxPercent,
                'notes' => $notes,
            ];
        }

        return [
            'parser_mode' => 'rule_based',
            'header' => [],
            'items' => $items,
            'unmatched_lines' => $unmatchedLines,
        ];
    }

    /**
     * Extract invoice header and items using Groq AI (Text or Vision).
     *
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Supplier>  $suppliers
     * @return array{
     *     parser_mode: string,
     *     header: array<string, mixed>,
     *     items: array<int, array<string, mixed>>,
     *     unmatched_lines: array<int, string>,
     *     error?: string
     * }
     */
    public function parseWithGroq(
        ?string $rawText,
        ?UploadedFile $imageFile,
        Collection $products,
        Collection $suppliers,
        float $defaultPpn = 0.0
    ): array {
        return $this->parseWithAi($rawText, $imageFile, $products, $suppliers, $defaultPpn);
    }

    /**
     * Extract invoice header and items using the configured Multi-AI Pool (Groq, Gemini, OpenAI)
     * with automatic multi-key rotation and cross-provider failover.
     *
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Supplier>  $suppliers
     * @return array{
     *     parser_mode: string,
     *     header: array<string, mixed>,
     *     items: array<int, array<string, mixed>>,
     *     unmatched_lines: array<int, string>,
     *     error?: string
     * }
     */
    public function parseWithAi(
        ?string $rawText,
        ?UploadedFile $imageFile,
        Collection $products,
        Collection $suppliers,
        float $defaultPpn = 0.0
    ): array {
        $pool = $this->resolveAiPool((bool) $imageFile);
        if (empty($pool)) {
            return [
                'parser_mode' => 'ai_unconfigured',
                'header' => [],
                'items' => [],
                'unmatched_lines' => [],
                'error' => 'Belum ada API Key AI yang diisi. Silakan atur API Key Groq, Gemini, atau OpenAI di Kustomisasi Lanjutan (/settings/customization).',
            ];
        }

        $supplierHints = $suppliers->map(fn (Supplier $s) => $s->name)->implode(', ');

        $instruction = <<<PROMPT
Anda adalah asisten ekstraksi faktur pembelian apotek (PBF Indonesia).
Ekstrak informasi faktur menjadi JSON valid dengan struktur PERSIS seperti ini:
{
  "supplier_name": "string atau null",
  "sales_name": "string atau null",
  "supplier_invoice_number": "string atau null",
  "invoice_date": "YYYY-MM-DD atau null",
  "payment_type": "kredit atau tunai",
  "payment_term_days": 0,
  "discount_percent": 0,
  "default_ppn_percent": {$defaultPpn},
  "cashback_amount": 0,
  "other_cost_amount": 0,
  "items": [
    {
      "product_query": "tulis PERSIS nama barang yang tercetak di faktur (huruf per huruf)",
      "batch_number": "nomor batch atau kosong",
      "expired_date": "YYYY-MM-DD atau null",
      "quantity": 1,
      "unit_name": "satuan dari faktur (misal BOX, DOS, FLS, STRIP, BOTOL, PCS)",
      "buy_price": 0,
      "discount_percentage": 0,
      "tax_percentage": {$defaultPpn},
      "notes": ""
    }
  ]
}
Aturan penting:
1. Baca setiap baris barang satu per satu secara berurutan. Jangan menduplikasi baris item dan jangan menyalin nama barang dari baris sebelumnya.
2. Pada "product_query", salin teks Nama Barang PERSIS seperti yang tertulis di faktur (jangan mengganti atau menebak nama obat lain).
3. Jika kolom harga di faktur bertuliskan "Harga+Ppn" atau sudah termasuk PPN (misal Qty x Harga = Jml.Harga), isi "tax_percentage": 0 dan "default_ppn_percent": 0 agar tidak terhitung PPN ganda.
4. Jika Expired Date tertulis format MM-YY (misal 10-28 atau 04-28), konversi menjadi YYYY-MM-28 (contoh: 2028-10-28 atau 2028-04-28).
5. Isi "buy_price" sebagai angka murni tanpa titik/koma ribuan (contoh: 10700).
Gunakan referensi supplier berikut jika mirip: {$supplierHints}
PROMPT;

        $imageMime = null;
        $imageBase64 = null;
        if ($imageFile) {
            $imageMime = $imageFile->getMimeType() ?: 'image/jpeg';
            $imageBase64 = base64_encode(file_get_contents($imageFile->getRealPath()));
        }

        $httpOptions = [];
        $configuredCa = (string) ini_get('curl.cainfo');
        if ($configuredCa !== '' && ! file_exists($configuredCa)) {
            $laragonCa = 'D:/laragon/etc/ssl/cacert.pem';
            if (file_exists($laragonCa)) {
                $httpOptions['verify'] = $laragonCa;
            }
        }

        $decoded = null;
        $usedProvider = null;
        $errors = [];

        foreach ($pool as $idx => $entry) {
            $provider = $entry['provider'];
            $apiKey = $entry['key'];
            $model = $entry['model'];
            $baseUrl = $entry['base_url'] ?? '';

            try {
                if ($provider === 'gemini') {
                    $rawContent = $this->callGeminiApi($apiKey, $model, $instruction, $rawText, $imageMime, $imageBase64, $httpOptions);
                } else {
                    $rawContent = $this->callOpenAiCompatibleApi($baseUrl, $apiKey, $model, $instruction, $rawText, $imageMime, $imageBase64, $httpOptions);
                }

                $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawContent)) ?? $rawContent;
                $parsedJson = json_decode($cleanJson, true);
                if (! is_array($parsedJson)) {
                    throw new \RuntimeException('Respons bukan JSON valid.');
                }

                $decoded = $parsedJson;
                $usedProvider = $provider;
                break;
            } catch (\Throwable $e) {
                $errors[] = strtoupper($provider).' #'.($idx + 1).': '.$e->getMessage();
            }
        }

        if (! is_array($decoded) || ! $usedProvider) {
            return [
                'parser_mode' => 'ai_error',
                'header' => [],
                'items' => [],
                'unmatched_lines' => [],
                'error' => 'Semua API Key AI gagal / limit: '.implode(' | ', array_slice($errors, 0, 3)),
            ];
        }

        $matchedSupplier = $this->matchSupplier((string) ($decoded['supplier_name'] ?? ''), $suppliers);
        $header = [
            'supplier_id' => $matchedSupplier ? (string) $matchedSupplier->id : '',
            'sales_name' => (string) ($decoded['sales_name'] ?? ''),
            'supplier_invoice_number' => (string) ($decoded['supplier_invoice_number'] ?? ''),
            'invoice_date' => $this->parseFlexibleDate((string) ($decoded['invoice_date'] ?? '')) ?? '',
            'payment_type' => in_array(($decoded['payment_type'] ?? ''), ['kredit', 'tunai'], true) ? $decoded['payment_type'] : 'kredit',
            'payment_term_days' => max(0, (int) ($decoded['payment_term_days'] ?? 7)),
            'discount_percent' => max(0, min(100, (float) ($decoded['discount_percent'] ?? 0))),
            'default_ppn_percent' => max(0, min(100, (float) ($decoded['default_ppn_percent'] ?? $defaultPpn))),
            'cashback_amount' => max(0, (float) ($decoded['cashback_amount'] ?? 0)),
            'other_cost_amount' => max(0, (float) ($decoded['other_cost_amount'] ?? 0)),
        ];

        $items = [];
        $unmatchedLines = [];
        $allUnits = ProductUnit::orderBy('name')->get(['id', 'code', 'name']);

        foreach (($decoded['items'] ?? []) as $aiItem) {
            $query = trim((string) ($aiItem['product_query'] ?? ''));
            $matched = $this->matchProduct($query, $products);
            $batch = trim((string) ($aiItem['batch_number'] ?? ''));
            $expired = $this->parseFlexibleDate((string) ($aiItem['expired_date'] ?? '')) ?? now()->addYears(2)->format('Y-m-d');
            $unitNameRaw = trim((string) ($aiItem['unit_name'] ?? ''));
            $matchedUnit = $this->matchUnit($unitNameRaw, $allUnits);

            if (! $matched) {
                if ($query !== '') {
                    $unmatchedLines[] = $query;
                    $items[] = [
                        'product_id' => '',
                        'search' => $query,
                        'is_unmatched' => true,
                        'unit_id' => $matchedUnit ? (string) $matchedUnit->id : '',
                        'conversion_factor' => ($matchedUnit && in_array(strtolower($matchedUnit->name), ['box', 'dos'], true)) ? 10 : 1,
                        'batch_number' => $batch !== '' ? strtoupper($batch) : ('BATCH-'.now()->format('ymd')),
                        'expired_date' => $expired,
                        'quantity' => max(0.01, (float) ($aiItem['quantity'] ?? 1)),
                        'buy_price' => max(0, (float) ($aiItem['buy_price'] ?? 0)),
                        'discount_percentage' => max(0, min(100, (float) ($aiItem['discount_percentage'] ?? 0))),
                        'tax_percentage' => max(0, min(100, (float) ($aiItem['tax_percentage'] ?? $defaultPpn))),
                        'notes' => trim(((string) ($aiItem['notes'] ?? ''))." [AI: {$query}]"),
                    ];
                }

                continue;
            }

            $unitId = (int) ($matchedUnit?->id ?? $matched->base_unit_id);
            $convFactor = 1.0;
            if ($unitId !== (int) $matched->base_unit_id) {
                $conv = ProductUnitConversion::where('product_id', $matched->id)
                    ->where('from_unit_id', $unitId)
                    ->where('to_unit_id', $matched->base_unit_id)
                    ->first();
                if ($conv && (float) $conv->conversion_factor > 0) {
                    $convFactor = (float) $conv->conversion_factor;
                } elseif (in_array(strtolower((string) $matchedUnit?->name), ['box', 'dos'], true)) {
                    $convFactor = 10.0;
                }
            }

            $items[] = [
                'product_id' => (string) $matched->id,
                'is_unmatched' => false,
                'unit_id' => (string) $unitId,
                'conversion_factor' => $convFactor,
                'batch_number' => $batch !== '' ? strtoupper($batch) : ('BATCH-'.now()->format('ymd')),
                'expired_date' => $expired,
                'quantity' => max(0.01, (float) ($aiItem['quantity'] ?? 1)),
                'buy_price' => max(0, (float) ($aiItem['buy_price'] ?? $matched->buy_price)),
                'discount_percentage' => max(0, min(100, (float) ($aiItem['discount_percentage'] ?? 0))),
                'tax_percentage' => max(0, min(100, (float) ($aiItem['tax_percentage'] ?? $defaultPpn))),
                'notes' => (string) ($aiItem['notes'] ?? ''),
            ];
        }

        return [
            'parser_mode' => $usedProvider.'_'.($imageFile ? 'vision' : 'text'),
            'header' => $header,
            'items' => $items,
            'unmatched_lines' => $unmatchedLines,
        ];
    }

    /**
     * Report Multi-AI configuration readiness.
     *
     * @return array{
     *     configured: bool,
     *     message: string
     * }
     */
    public function aiStatus(): array
    {
        $pool = $this->resolveAiPool(false);
        $count = count($pool);
        $hasKey = $count > 0;

        if (! $hasKey) {
            return [
                'configured' => false,
                'message' => 'Belum ada API Key AI yang diisi. Klik "Atur API Key AI" untuk menumpuk key Groq / Gemini / OpenAI.',
            ];
        }

        $countsByProvider = [];
        foreach ($pool as $entry) {
            $label = ucfirst($entry['provider']);
            $countsByProvider[$label] = ($countsByProvider[$label] ?? 0) + 1;
        }
        $summary = collect($countsByProvider)->map(fn (int $c, string $p) => "{$p}: {$c}")->implode(', ');

        return [
            'configured' => true,
            'message' => "Multi-AI aktif ({$count} key: {$summary}). Otomatis failover jika limit.",
        ];
    }

    /**
     * Build ordered list of configured AI keys across Groq, Gemini, and OpenAI.
     *
     * @return array<int, array{provider: string, key: string, model: string, base_url?: string}>
     */
    public function resolveAiPool(bool $isVision): array
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        $get = fn (string $key, string $default): string => $tenantId
            ? (trim((string) PharmacySetting::getValue((int) $tenantId, $key, null, '')) ?: $default)
            : $default;
        $getSecret = fn (string $key, string $default): string => $tenantId
            ? (trim((string) PharmacySetting::getDecryptedValue((int) $tenantId, $key, null, '')) ?: $default)
            : $default;

        $orderRaw = $get('ai_provider_order', 'groq,gemini,openai');
        $providers = array_values(array_unique(array_filter(array_map('trim', explode(',', strtolower($orderRaw))))));
        foreach (['groq', 'gemini', 'openai'] as $p) {
            if (! in_array($p, $providers, true)) {
                $providers[] = $p;
            }
        }

        $pool = [];
        foreach ($providers as $provider) {
            if ($provider === 'groq') {
                $keys = $this->splitKeys($getSecret('groq_api_key', (string) config('services.groq.api_key', '')));
                $model = $isVision
                    ? $get('groq_vision_model', (string) config('services.groq.vision_model', 'qwen/qwen3.8-27b'))
                    : $get('groq_text_model', (string) config('services.groq.text_model', 'openai/gpt-oss-120b'));
                $baseUrl = rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/');
                foreach ($keys as $key) {
                    $pool[] = ['provider' => 'groq', 'key' => $key, 'model' => $model, 'base_url' => $baseUrl];
                }
            } elseif ($provider === 'gemini') {
                $keys = $this->splitKeys($getSecret('gemini_api_key', (string) config('services.gemini.api_key', '')));
                $model = $get('gemini_model', (string) config('services.gemini.model', 'gemini-2.5-flash'));
                foreach ($keys as $key) {
                    $pool[] = ['provider' => 'gemini', 'key' => $key, 'model' => $model];
                }
            } elseif ($provider === 'openai') {
                $keys = $this->splitKeys($getSecret('openai_api_key', (string) config('services.openai.api_key', '')));
                $model = $get('openai_model', (string) config('services.openai.model', 'gpt-4o-mini'));
                $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
                foreach ($keys as $key) {
                    $pool[] = ['provider' => 'openai', 'key' => $key, 'model' => $model, 'base_url' => $baseUrl];
                }
            }
        }

        return $pool;
    }

    /**
     * @return array<int, string>
     */
    protected function splitKeys(string $raw): array
    {
        return array_values(array_unique(array_filter(array_map(
            'trim',
            preg_split('/[\r\n,;]+/', $raw) ?: []
        ))));
    }

    protected function callOpenAiCompatibleApi(
        string $baseUrl,
        string $apiKey,
        string $model,
        string $instruction,
        ?string $rawText,
        ?string $imageMime,
        ?string $imageBase64,
        array $httpOptions
    ): string {
        $contentParts = [['type' => 'text', 'text' => $instruction]];
        if ($rawText !== null && trim($rawText) !== '') {
            $contentParts[] = ['type' => 'text', 'text' => "Teks Faktur:\n".trim($rawText)];
        }
        if ($imageBase64 && $imageMime) {
            $contentParts[] = ['type' => 'image_url', 'image_url' => ['url' => "data:{$imageMime};base64,{$imageBase64}"]];
        }

        $response = Http::withToken($apiKey)
            ->withOptions($httpOptions)
            ->timeout(45)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'user', 'content' => $imageBase64 ? $contentParts : ($instruction."\n\nTeks Faktur:\n".trim((string) $rawText))],
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException((string) ($response->json('error.message') ?? ('HTTP '.$response->status())));
        }

        return (string) $response->json('choices.0.message.content', '{}');
    }

    protected function callGeminiApi(
        string $apiKey,
        string $model,
        string $instruction,
        ?string $rawText,
        ?string $imageMime,
        ?string $imageBase64,
        array $httpOptions
    ): string {
        $parts = [['text' => $instruction]];
        if ($rawText !== null && trim($rawText) !== '') {
            $parts[] = ['text' => "Teks Faktur:\n".trim($rawText)];
        }
        if ($imageBase64 && $imageMime) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $imageMime,
                    'data' => $imageBase64,
                ],
            ];
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $response = Http::withHeaders([
            'x-goog-api-key' => $apiKey,
        ])
            ->withOptions($httpOptions)
            ->timeout(45)
            ->post($url, [
                'contents' => [['parts' => $parts]],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException((string) ($response->json('error.message') ?? ('HTTP '.$response->status())));
        }

        return (string) $response->json('candidates.0.content.parts.0.text', '{}');
    }

    protected function detectDelimiter(string $line): string
    {
        foreach (['|', ';', "\t"] as $delimiter) {
            if (str_contains($line, $delimiter)) {
                return $delimiter;
            }
        }

        return ',';
    }

    /**
     * @param  Collection<int, ProductUnit>  $units
     */
    protected function matchUnit(string $rawUnit, Collection $units): ?ProductUnit
    {
        $needle = strtolower(trim($rawUnit));
        if ($needle === '') {
            return null;
        }

        $aliases = [
            'dos' => 'box',
            'dus' => 'box',
            'fls' => 'botol',
            'fls.' => 'botol',
            'btl' => 'botol',
            'str' => 'strip',
            'tab' => 'tablet',
            'kaps' => 'kapsul',
            'cap' => 'kapsul',
            'tubes' => 'tube',
        ];
        $mapped = $aliases[$needle] ?? $needle;

        return $units->first(fn (ProductUnit $u): bool => strtolower($u->name) === $needle || strtolower($u->code) === $needle)
            ?? $units->first(fn (ProductUnit $u): bool => strtolower($u->name) === $mapped || strtolower($u->code) === $mapped);
    }

    /**
     * @param  Collection<int, Supplier>  $suppliers
     */
    protected function matchSupplier(string $query, Collection $suppliers): ?Supplier
    {
        $needle = strtolower(trim($query));
        if ($needle === '') {
            return null;
        }

        return $suppliers->first(function (Supplier $supplier) use ($needle): bool {
            $name = strtolower($supplier->name);

            return str_contains($name, $needle) || str_contains($needle, $name);
        });
    }

    /**
     * @param  Collection<int, Product>  $products
     */
    protected function matchProduct(string $query, Collection $products): ?Product
    {
        $needle = $this->normalizeDrugText($query);
        if ($needle === '') {
            return null;
        }

        $exact = $products->first(function (Product $product) use ($needle): bool {
            $name = $this->normalizeDrugText($product->name);
            $generic = $this->normalizeDrugText((string) ($product->generic_name ?? ''));

            return strtolower((string) $product->code) === $needle
                || strtolower((string) $product->barcode) === $needle
                || str_contains($name, $needle)
                || str_contains($needle, $name)
                || ($generic !== '' && (str_contains($generic, $needle) || str_contains($needle, $generic)));
        });

        if ($exact) {
            return $exact;
        }

        // Token-based fuzzy match (ignore standalone dosage/packaging noise words)
        $stopWords = [
            'strip', 'tablet', 'kapsul', 'kaplet', 'botol', 'tube', 'sachet', 'box', 'dos', 'fls',
            'ampul', 'vial', 'sirup', 'syrup', 'krim', 'salep', 'tetes', 'obat', 'nebula', 'supp',
            'super', 'tipis', 'acid', 'asam', 'forte', 'plus', 'extra', 'generik',
        ];

        $rawTokens = array_values(array_filter(preg_split('/[\s\-\/,]+/', $needle) ?: []));
        $coreTokens = array_values(array_filter(
            $rawTokens,
            fn (string $t): bool => strlen($t) >= 4
                && ! in_array($t, $stopWords, true)
                && ! preg_match('/^\d+(mg|ml|gr|mcg|tab|cap|str|strip|box|pcs)?$/i', $t)
        ));

        if (empty($coreTokens)) {
            return null;
        }

        // Bonus tokens (dosages like 20, 500, 003, or short brand/PBF codes like ifi, yeka, nova)
        $bonusTokens = array_values(array_filter(
            $rawTokens,
            fn (string $t): bool => strlen($t) >= 2 && ! in_array($t, $coreTokens, true) && ! in_array($t, $stopWords, true)
        ));

        $bestProduct = null;
        $bestScore = 0;

        foreach ($products as $product) {
            $haystack = $this->normalizeDrugText($product->name.' '.($product->generic_name ?? ''));
            $haystackWords = array_values(array_filter(preg_split('/[\s\-\/,]+/', $haystack) ?: []));
            $coreHits = 0;

            foreach ($coreTokens as $token) {
                if (str_contains($haystack, $token)) {
                    $coreHits += 2;

                    continue;
                }

                // Tolerate 1-2 character OCR typos (e.g. PIROXACAM -> PIROXICAM)
                if (strlen($token) >= 5) {
                    $maxDist = strlen($token) >= 7 ? 2 : 1;
                    foreach ($haystackWords as $hw) {
                        if (strlen($hw) >= 5 && levenshtein($token, $hw) <= $maxDist) {
                            $coreHits += 1;
                            break;
                        }
                    }
                }
            }

            if ($coreHits === 0) {
                continue;
            }

            $score = $coreHits * 10;
            foreach ($bonusTokens as $bonus) {
                $cleanBonus = preg_replace('/(mg|ml|gr|mcg)$/i', '', $bonus) ?? $bonus;
                if ($cleanBonus !== '' && str_contains($haystack, $cleanBonus)) {
                    $score += 2;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestProduct = $product;
            }
        }

        return $bestScore > 0 ? $bestProduct : null;
    }

    protected function normalizeDrugText(string $text): string
    {
        $normalized = strtolower(trim($text));
        $synonyms = [
            'parasetamol' => 'paracetamol',
            'mefenamic' => 'mefenamat',
            'guaiafenesin' => 'guaifenesin',
            'amoksisilin' => 'amoxicillin',
            'sefadroksil' => 'cefadroxil',
            'siprofloksasin' => 'ciprofloxacin',
            'setirizin' => 'cetirizine',
            'deksametason' => 'dexamethasone',
            'omeprazol' => 'omeprazole',
            'lansoprazol' => 'lansoprazole',
            'kaptopril' => 'captopril',
            'piroksikam' => 'piroxicam',
            'diklofenak' => 'diclofenac',
            'syr' => 'sirup',
        ];

        return strtr($normalized, $synonyms);
    }

    protected function parseFlexibleDate(string $raw): ?string
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d');
            } catch (\Throwable) {
                // Try next format
            }
        }

        return null;
    }

    protected function parseNumber(string $raw): float
    {
        $cleaned = preg_replace('/[^0-9.,]/', '', trim($raw)) ?? '0';
        if (str_contains($cleaned, '.') && str_contains($cleaned, ',')) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        } elseif (substr_count($cleaned, '.') > 1 || preg_match('/\.\d{3}$/', $cleaned)) {
            $cleaned = str_replace('.', '', $cleaned);
        } elseif (str_contains($cleaned, ',')) {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        return (float) $cleaned;
    }
}
