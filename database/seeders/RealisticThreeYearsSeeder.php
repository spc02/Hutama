<?php

namespace Database\Seeders;

use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\PrescriptionItem;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\PurchaseOrderItem;
use App\Modules\Purchasing\Models\SupplierPayment;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Tenant\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RealisticThreeYearsSeeder extends Seeder
{
    private int $jrnCounter = 1000;

    private function postJournalFast(
        int $tenantId,
        int $branchId,
        int $userId,
        string $description,
        array $lines,
        string $referenceType,
        ?int $referenceId,
        string $entryDate,
        array $coaIds
    ): void {
        $this->jrnCounter++;
        $totalDebit = round(array_sum(array_column($lines, 'debit')), 2);
        $totalCredit = round(array_sum(array_column($lines, 'credit')), 2);
        $entryNumber = sprintf('JRN/%s/%06d', substr($entryDate, 0, 7), $this->jrnCounter);

        $entry = JournalEntry::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'entry_number' => $entryNumber,
            'entry_date' => $entryDate,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'status' => 'posted',
            'user_id' => $userId,
        ]);

        foreach ($lines as $line) {
            if (! isset($coaIds[$line['account_code']])) {
                continue;
            }
            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'chart_of_account_id' => $coaIds[$line['account_code']],
                'debit' => round($line['debit'], 2),
                'credit' => round($line['credit'], 2),
                'memo' => $line['memo'] ?? null,
            ]);
        }
    }

    public function run(): void
    {
        // First ensure base 3-month realistic data & master entities exist
        $this->call(RealisticThreeMonthsSeeder::class);

        if (PurchaseInvoice::where('invoice_date', '<', now()->subMonths(6)->toDateString())->exists()) {
            $this->command?->info('Data operasional 3 tahun sudah tersedia.');
            return;
        }

        DB::transaction(function () {
            $tenant = Tenant::firstOrFail();
            $tenantId = $tenant->id;

            $grabag = Branch::where('code', 'CBG-GBG')->first() ?? Branch::where('is_active', true)->orderBy('id')->firstOrFail();
            $bwi = Branch::where('code', 'CBG-BWI')->first() ?? Branch::where('id', '!=', $grabag->id)->where('is_active', true)->firstOrFail();
            $branches = [$grabag, $bwi];

            $ownerUser = DB::table('users')->where('email', 'owner@apotekhutama.test')->first() ?? DB::table('users')->first();
            $kasirGrabag = DB::table('users')->where('email', 'kasir.grabag@apotekhutama.test')->first() ?? $ownerUser;
            $kasirBwi = DB::table('users')->where('email', 'kasir.banyuwangi@apotekhutama.test')->first() ?? $ownerUser;

            Auth::loginUsingId($ownerUser->id);
            $this->jrnCounter = (int) (JournalEntry::max('id') ?? 0) + 1000;

            AccountingService::seedDefaultChartOfAccounts($tenantId);
            $coaIds = ChartOfAccount::where('tenant_id', $tenantId)->pluck('id', 'code')->toArray();

            $categories = ProductCategory::where('tenant_id', $tenantId)->pluck('id', 'code')->toArray();
            $units = ProductUnit::where('tenant_id', $tenantId)->pluck('id', 'code')->toArray();

            // Expand catalog with 30 additional realistic pharmacy products (total 54+ products)
            $extraCatalog = [
                ['OBT-PCT500', '8992696402010', 'Paracetamol 500mg Generik Strip', 'Paracetamol', 'KAT-01', 'Strip', 'bebas', false, 1600, 2500, 30, 300, 'Rak A-01'],
                ['OBT-IBU400', '8992696402027', 'Ibuprofen 400mg Strip', 'Ibuprofen', 'KAT-01', 'Strip', 'bebas_terbatas', false, 3200, 5000, 20, 150, 'Rak A-02'],
                ['OBT-MFM', '8992696402034', 'Asam Mefenamat 500mg Strip', 'Mefenamic Acid', 'KAT-01', 'Strip', 'keras', true, 3400, 5500, 20, 160, 'Rak B-01'],
                ['OBT-KTP', '8992696402041', 'Ketoprofen 100mg Strip', 'Ketoprofen', 'KAT-01', 'Strip', 'keras', true, 6500, 10000, 10, 80, 'Rak B-02'],
                ['OBT-AZT', '8992696402058', 'Azithromycin 500mg Strip (6s)', 'Azithromycin', 'KAT-02', 'Strip', 'keras', true, 24000, 35000, 10, 60, 'Rak B-03'],
                ['OBT-CFX', '8992696402065', 'Cefixime 100mg Kapsul Strip', 'Cefixime Trihydrate', 'KAT-02', 'Strip', 'keras', true, 16500, 24000, 15, 100, 'Rak B-03'],
                ['OBT-LVF', '8992696402072', 'Levofloxacin 500mg Strip', 'Levofloxacin', 'KAT-02', 'Strip', 'keras', true, 14000, 21000, 10, 80, 'Rak B-04'],
                ['OBT-IMBS', '8992696402089', 'Imboost Force Strip (10s)', 'Echinacea + Zn + Black Elderberry', 'KAT-03', 'Strip', 'bebas', false, 58000, 74000, 10, 60, 'Rak A-05'],
                ['OBT-VITD3', '8992696402096', 'Prove D3-1000 IU Strip', 'Cholecalciferol', 'KAT-03', 'Strip', 'bebas', false, 22000, 29000, 15, 100, 'Rak A-06'],
                ['OBT-CDR', '8992696402102', 'CDR Effervescent Tube (10s)', 'Calcium + Vit C + D + B6', 'KAT-03', 'Tube', 'bebas', false, 41000, 52000, 10, 60, 'Rak A-06'],
                ['OBT-SGB', '8992696402119', 'Sangobion Kapsul Strip', 'Ferrous Gluconate + Multivitamin', 'KAT-03', 'Strip', 'bebas', false, 16500, 22000, 15, 100, 'Rak A-06'],
                ['OBT-ANT', '8992696402126', 'Antasida DOEN Tablet Strip', 'Al(OH)3 + Mg(OH)2', 'KAT-04', 'Strip', 'bebas', false, 1800, 3000, 25, 200, 'Rak A-02'],
                ['OBT-LNS', '8992696402133', 'Lansoprazole 30mg Kapsul Strip', 'Lansoprazole', 'KAT-04', 'Strip', 'keras', true, 7500, 12000, 15, 100, 'Rak B-08'],
                ['OBT-DMP', '8992696402140', 'Domperidone 10mg Tablet Strip', 'Domperidone', 'KAT-04', 'Strip', 'keras', true, 3200, 5500, 20, 140, 'Rak B-08'],
                ['OBT-NWT', '8992696402157', 'New Diatabs Tablet Strip', 'Attapulgite 600mg', 'KAT-04', 'Strip', 'bebas', false, 2900, 4500, 25, 180, 'Rak A-02'],
                ['OBT-CPT', '8992696402164', 'Captopril 25mg Tablet Strip', 'Captopril', 'KAT-05', 'Strip', 'keras', true, 2100, 4000, 25, 180, 'Rak B-05'],
                ['OBT-CDT', '8992696402171', 'Candesartan 8mg Tablet Strip', 'Candesartan Cilexetil', 'KAT-05', 'Strip', 'keras', true, 18500, 27000, 10, 80, 'Rak B-05'],
                ['OBT-GLM', '8992696402188', 'Glimepiride 2mg Tablet Strip', 'Glimepiride', 'KAT-05', 'Strip', 'keras', true, 4800, 8000, 20, 120, 'Rak B-06'],
                ['OBT-ATR', '8992696402195', 'Atorvastatin 20mg Tablet Strip', 'Atorvastatin', 'KAT-05', 'Strip', 'keras', true, 16000, 24000, 12, 90, 'Rak B-07'],
                ['OBT-HNS', '8992696402201', 'Hansaplast Kain Elastis Box', 'Plester Luka', 'KAT-06', 'Box', 'bebas', false, 24000, 32000, 10, 80, 'Rak C-01'],
                ['OBT-ALK70', '8992696402218', 'Alkohol 70% OneMed 100ml', 'Ethanol 70%', 'KAT-06', 'Botol', 'bebas', false, 5500, 8500, 15, 100, 'Rak C-02'],
                ['OBT-MSK', '8992696402225', 'Masker Medis 3-Ply Box (50s)', 'Surgical Mask', 'KAT-06', 'Box', 'bebas', false, 18000, 26000, 15, 100, 'Rak C-03'],
                ['OBT-THM', '8992696402232', 'Termometer Digital Omron', 'Medical Device', 'KAT-06', 'Pcs', 'bebas', false, 48000, 65000, 5, 30, 'Rak C-04'],
                ['OBT-CTZ', '8992696402249', 'Cetirizine 10mg Tablet Strip', 'Cetirizine HCl', 'KAT-07', 'Strip', 'keras', true, 2500, 4500, 25, 180, 'Rak A-07'],
                ['OBT-AMB', '8992696402256', 'Ambroxol 30mg Tablet Strip', 'Ambroxol HCl', 'KAT-07', 'Strip', 'keras', true, 2400, 4500, 25, 180, 'Rak A-07'],
                ['OBT-SLB', '8992696402263', 'Salbutamol 2mg Tablet Strip', 'Salbutamol Sulfate', 'KAT-07', 'Strip', 'keras', true, 2200, 4000, 20, 140, 'Rak B-09'],
                ['OBT-RHD', '8992696402270', 'Rhinos SR Kapsul Strip', 'Loratadine + Pseudoephedrine', 'KAT-08', 'Strip', 'prekursor', true, 62000, 82000, 10, 60, 'Rak Prekursor'],
                ['OBT-ALR', '8992696402287', 'Aldisa SR Kapsul Strip', 'Loratadine + Pseudoephedrine', 'KAT-08', 'Strip', 'prekursor', true, 49000, 65000, 10, 60, 'Rak Prekursor'],
                ['OBT-CLB', '8992696402294', 'Clobazam 10mg Tablet', 'Clobazam', 'KAT-08', 'Tablet', 'psikotropika', true, 2200, 4000, 15, 100, 'Lemari Psikotropika'],
                ['OBT-MST', '8992696402300', 'MST Continus 10mg Tablet', 'Morphine Sulfate', 'KAT-08', 'Tablet', 'narkotika', true, 16000, 24000, 10, 60, 'Lemari Narkotika'],
            ];

            foreach ($extraCatalog as $row) {
                [$code, $barcode, $name, $generic, $catCode, $unitName, $drugClass, $rx, $buy, $sell, $min, $max, $rack] = $row;
                $margin = $buy > 0 ? (($sell - $buy) / $buy) * 100 : 0;
                Product::withoutGlobalScopes()->updateOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $code],
                    [
                        'barcode' => $barcode,
                        'name' => $name,
                        'generic_name' => $generic,
                        'product_category_id' => $categories[$catCode] ?? array_values($categories)[0],
                        'base_unit_id' => $units[$unitName] ?? array_values($units)[0],
                        'buy_price' => $buy,
                        'sell_price' => $sell,
                        'margin_percentage' => round($margin, 2),
                        'min_stock' => $min,
                        'max_stock' => $max,
                        'drug_class' => $drugClass,
                        'requires_prescription' => $rx,
                        'rack_location' => $rack,
                        'is_active' => true,
                    ]
                );
            }

            $allProducts = Product::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
            $allSuppliers = Supplier::where('tenant_id', $tenantId)->where('is_active', true)->get();
            $customers = Customer::where('tenant_id', $tenantId)->where('is_active', true)->get();
            $doctors = Doctor::where('tenant_id', $tenantId)->get();
            $pharmacist = Pharmacist::where('tenant_id', $tenantId)->first();

            // Simulate 36 months of historical operations (36 months ago -> 3 months ago,
            // since RealisticThreeMonthsSeeder covers the latest 3 months)
            $today = Carbon::today();
            $batchesByBranch = [];
            foreach ($branches as $br) {
                $batchesByBranch[$br->id] = ProductBatch::withoutGlobalScopes()
                    ->where('branch_id', $br->id)
                    ->where('status', 'active')
                    ->get()
                    ->all();
            }

            $poSeq = 100;
            $invSeq = 100;
            $saleSeq = 1000;
            $rxSeq = 500;
            $paySeq = 500;

            for ($monthsAgo = 36; $monthsAgo >= 4; $monthsAgo--) {
                $monthBase = $today->copy()->subMonths($monthsAgo);

                foreach ($branches as $brIdx => $br) {
                    $branchUser = $brIdx === 0 ? $kasirGrabag : $kasirBwi;

                    // 1) Monthly Purchasing from 2 different PBFs per month (creates rich multi-supplier price history!)
                    $supA = $allSuppliers[$monthsAgo % $allSuppliers->count()];
                    $supB = $allSuppliers[($monthsAgo + 2) % $allSuppliers->count()];

                    foreach ([[$supA, 0.94 + (($monthsAgo % 3) * 0.02)], [$supB, 1.02 + (($monthsAgo % 4) * 0.015)]] as $waveIdx => [$sup, $priceFactor]) {
                        $invDate = $monthBase->copy()->startOfMonth()->addDays(3 + ($waveIdx * 12) + $brIdx);
                        $dueDate = $invDate->copy()->addDays(30);
                        $poSeq++;
                        $invSeq++;

                        $poNo = sprintf('PO-%s-%s-%04d', $br->code, $invDate->format('ym'), $poSeq);
                        $invNo = sprintf('PB-%s-%s-%04d', $br->code, $invDate->format('ym'), $invSeq);

                        $po = PurchaseOrder::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $br->id,
                            'supplier_id' => $sup->id,
                            'po_number' => $poNo,
                            'order_date' => $invDate->copy()->subDays(2)->toDateString(),
                            'expected_delivery_date' => $invDate->toDateString(),
                            'status' => 'received_full',
                            'user_id' => $branchUser->id,
                            'approved_by' => $ownerUser->id,
                            'notes' => "Pengadaan rutin {$invDate->translatedFormat('F Y')}",
                        ]);

                        $inv = PurchaseInvoice::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $br->id,
                            'receiving_location' => $waveIdx === 0 ? 'Gudang Utama' : 'Pelayanan',
                            'supplier_id' => $sup->id,
                            'purchase_order_id' => $po->id,
                            'invoice_number' => $invNo,
                            'supplier_invoice_number' => 'FKT-' . strtoupper(substr($sup->code, 4)) . '-' . $invDate->format('ymd') . $invSeq,
                            'invoice_date' => $invDate->toDateString(),
                            'received_at' => $invDate->copy()->setTime(10, 30),
                            'due_date' => $dueDate->toDateString(),
                            'payment_type' => 'kredit',
                            'payment_term_days' => 30,
                            'payment_status' => 'paid',
                            'user_id' => $branchUser->id,
                            'notes' => "Faktur historis {$invDate->translatedFormat('F Y')}",
                        ]);

                        // Pick 12 products per wave so all 54+ products accumulate multi-supplier history over 3 years
                        $offset = (($monthsAgo * 7) + ($waveIdx * 11)) % max(1, $allProducts->count() - 12);
                        $selectedProducts = $allProducts->slice($offset, 12);
                        $invSubtotal = 0.0;

                        foreach ($selectedProducts as $pIdx => $prod) {
                            $qty = 20 + (($monthsAgo + $pIdx) % 4) * 10;
                            $buyPrice = round(((float) $prod->buy_price) * $priceFactor, -1);
                            $lineTotal = $qty * $buyPrice;
                            $invSubtotal += $lineTotal;

                            PurchaseOrderItem::create([
                                'purchase_order_id' => $po->id,
                                'product_id' => $prod->id,
                                'unit_id' => $prod->base_unit_id,
                                'quantity_ordered' => $qty,
                                'quantity_received' => $qty,
                                'buy_price' => $buyPrice,
                                'discount_percentage' => 0,
                                'subtotal' => $lineTotal,
                            ]);

                            $batchNo = sprintf('B%s-%s-%02d', $invDate->format('ym'), substr($prod->code, 4), $pIdx + 1);
                            // Older batches (more than 12 months ago) have realistic expired dates or active stock
                            $expDate = $invDate->copy()->addMonths(24 + ($pIdx % 12))->toDateString();

                            PurchaseInvoiceItem::create([
                                'purchase_invoice_id' => $inv->id,
                                'product_id' => $prod->id,
                                'unit_id' => $prod->base_unit_id,
                                'conversion_factor' => 1,
                                'batch_number' => $batchNo,
                                'expired_date' => $expDate,
                                'quantity' => $qty,
                                'base_quantity' => $qty,
                                'buy_price' => $buyPrice,
                                'hpp_per_base_unit' => $buyPrice,
                                'discount_percentage' => 0,
                                'tax_percentage' => 0,
                                'hpp_acquisition' => $buyPrice,
                                'subtotal' => $lineTotal,
                            ]);

                            $remainingBatchStock = $monthsAgo > 10 ? 0 : (int) max(5, $qty * 0.4);
                            $batch = ProductBatch::withoutGlobalScopes()->create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $br->id,
                                'product_id' => $prod->id,
                                'batch_number' => $batchNo,
                                'expired_date' => $expDate,
                                'buy_price' => $buyPrice,
                                'initial_stock' => $qty,
                                'current_stock' => $remainingBatchStock,
                                'status' => $remainingBatchStock > 0 ? 'active' : 'empty',
                            ]);

                            if ($remainingBatchStock > 0) {
                                $batchesByBranch[$br->id][] = $batch;
                            }

                            StockMovement::withoutGlobalScopes()->create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $br->id,
                                'product_id' => $prod->id,
                                'product_batch_id' => $batch->id,
                                'movement_type' => 'in',
                                'quantity_in' => $qty,
                                'quantity_out' => 0,
                                'before_stock' => 0,
                                'after_stock' => $qty,
                                'reference_type' => 'purchase_invoice',
                                'reference_id' => $inv->id,
                                'user_id' => $branchUser->id,
                                'notes' => "Penerimaan {$invNo}",
                            ]);
                        }

                        $po->update(['subtotal' => $invSubtotal, 'grand_total' => $invSubtotal]);
                        $inv->update([
                            'subtotal' => $invSubtotal,
                            'grand_total' => $invSubtotal,
                            'amount_paid' => $invSubtotal,
                            'balance_due' => 0,
                        ]);

                        $paySeq++;
                        SupplierPayment::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $br->id,
                            'supplier_id' => $sup->id,
                            'purchase_invoice_id' => $inv->id,
                            'payment_number' => sprintf('PAY-%s-%04d', $invDate->format('ym'), $paySeq),
                            'payment_date' => $dueDate->copy()->subDays(3)->toDateString(),
                            'amount' => $invSubtotal,
                            'payment_method' => 'transfer',
                            'reference_number' => 'TRF-' . $invDate->format('ym') . $paySeq,
                            'user_id' => $ownerUser->id,
                            'notes' => "Pelunasan {$invNo}",
                        ]);

                        $this->postJournalFast(
                            $tenantId,
                            $br->id,
                            $branchUser->id,
                            "Pembelian {$invNo} - {$sup->name}",
                            [
                                ['account_code' => '1-1004', 'debit' => $invSubtotal, 'credit' => 0, 'memo' => 'Persediaan Obat'],
                                ['account_code' => '1-1002', 'debit' => 0, 'credit' => $invSubtotal, 'memo' => 'Pembayaran Bank PBF'],
                            ],
                            'purchase_invoice',
                            $inv->id,
                            $invDate->toDateString(),
                            $coaIds
                        );
                    }

                    // 2) Monthly Sales Transactions (10 sales per month per branch = ~720+ historical sales over 3 years)
                    $paymentMethods = ['cash', 'qris', 'transfer'];
                    $staffPool = collect([$branchUser, $ownerUser])->filter()->unique('id')->values();
                    $saleHours = [8, 9, 10, 11, 13, 15, 16, 18, 19, 20];
                    $saleMinutes = [15, 40, 22, 50, 10, 35, 48, 20, 5, 30];

                    for ($s = 0; $s < 10; $s++) {
                        $dayOffset = 1 + (($s * 2 + $brIdx) % 27);
                        $saleDate = $monthBase->copy()->startOfMonth()->addDays($dayOffset);
                        $saleSeq++;
                        $invNumber = sprintf('INV-%s-%s-%05d', $br->code, $saleDate->format('ym'), $saleSeq);
                        // Mix of Member (~65%) and Pelanggan Umum (~35%)
                        $isMemberSale = (($monthsAgo + $s) % 3) !== 0;
                        $customer = ($isMemberSale && $customers->isNotEmpty())
                            ? $customers[($monthsAgo + $s) % $customers->count()]
                            : null;
                        $servingStaff = $staffPool[($monthsAgo + $s + $brIdx) % $staffPool->count()];
                        $method = $paymentMethods[($monthsAgo + $s) % 3];

                        $saleSubtotal = 0.0;
                        $saleCogs = 0.0;
                        $saleLines = [];

                        $itemCount = 2 + (($monthsAgo + $s) % 3);
                        for ($k = 0; $k < $itemCount; $k++) {
                            $prod = $allProducts[($monthsAgo * 5 + $s * 3 + $k) % $allProducts->count()];
                            $qty = 1 + (($k + $s) % 4);
                            $sellPrice = (float) $prod->sell_price;
                            $buyCost = (float) $prod->buy_price;
                            $lineTotal = $qty * $sellPrice;
                            $saleSubtotal += $lineTotal;
                            $saleCogs += ($qty * $buyCost);

                            $saleLines[] = [
                                'product' => $prod,
                                'qty' => $qty,
                                'sell_price' => $sellPrice,
                                'buy_cost' => $buyCost,
                                'subtotal' => $lineTotal,
                            ];
                        }

                        $sale = Sale::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $br->id,
                            'customer_id' => $customer?->id,
                            'user_id' => $servingStaff->id,
                            'invoice_number' => $invNumber,
                            'sale_date' => $saleDate->copy()->setTime($saleHours[$s], $saleMinutes[$s]),
                            'sale_type' => ($s % 4 === 2 && $doctors->isNotEmpty()) ? 'prescription' : 'otc',
                            'subtotal' => $saleSubtotal,
                            'discount_amount' => 0,
                            'tax_amount' => 0,
                            'grand_total' => $saleSubtotal,
                            'amount_paid' => $saleSubtotal,
                            'change_due' => 0,
                            'balance_due' => 0,
                            'payment_method' => $method,
                            'payment_status' => 'paid',
                            'status' => 'completed',
                        ]);

                        foreach ($saleLines as $sl) {
                            SaleItem::create([
                                'sale_id' => $sale->id,
                                'product_id' => $sl['product']->id,
                                'unit_id' => $sl['product']->base_unit_id,
                                'quantity' => $sl['qty'],
                                'unit_price' => $sl['sell_price'],
                                'cost_price' => $sl['buy_cost'],
                                'discount_percentage' => 0,
                                'discount_amount' => 0,
                                'subtotal' => $sl['subtotal'],
                            ]);
                        }

                        // Create Prescription record for prescription sales
                        if ($sale->sale_type === 'prescription' && $doctors->isNotEmpty()) {
                            $rxSeq++;
                            $doc = $doctors[$monthsAgo % $doctors->count()];
                            $rx = Prescription::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $br->id,
                                'doctor_id' => $doc->id,
                                'pharmacist_id' => $pharmacist?->id,
                                'prescription_number' => sprintf('RX-%s-%s-%04d', $br->code, $saleDate->format('ym'), $rxSeq),
                                'prescription_date' => $saleDate->toDateString(),
                                'patient_name' => $customer?->name ?? 'Pasien Umum',
                                'status' => 'dispensed',
                                'validated_at' => $saleDate->copy()->setTime(14, 0),
                            ]);

                            $firstLine = $saleLines[0];
                            PrescriptionItem::create([
                                'prescription_id' => $rx->id,
                                'product_id' => $firstLine['product']->id,
                                'quantity_prescribed' => $firstLine['qty'],
                                'quantity_dispensed' => $firstLine['qty'],
                                'dosage_instructions' => '3x1 tablet sesudah makan',
                            ]);
                        }

                        $cashAccount = $method === 'cash' ? '1-1001' : '1-1002';
                        $this->postJournalFast(
                            $tenantId,
                            $br->id,
                            $servingStaff->id,
                            "Penjualan {$invNumber}",
                            [
                                ['account_code' => $cashAccount, 'debit' => $saleSubtotal, 'credit' => 0, 'memo' => 'Penerimaan Penjualan'],
                                ['account_code' => '4-1001', 'debit' => 0, 'credit' => $saleSubtotal, 'memo' => 'Pendapatan Penjualan Obat'],
                                ['account_code' => '5-1001', 'debit' => $saleCogs, 'credit' => 0, 'memo' => 'HPP Penjualan'],
                                ['account_code' => '1-1004', 'debit' => 0, 'credit' => $saleCogs, 'memo' => 'Persediaan Keluar'],
                            ],
                            'Sale',
                            $sale->id,
                            $saleDate->toDateString(),
                            $coaIds
                        );
                    }

                    // 3) Monthly Operational Expenses per Branch (Gaji, Listrik/Air/WiFi, Kemasan/ATK)
                    $expMonthName = $monthBase->translatedFormat('F Y');
                    $expDateGaji = $monthBase->copy()->startOfMonth()->addDays(24);
                    $expDateOps = $monthBase->copy()->startOfMonth()->addDays(14);
                    $gajiAmount = $brIdx === 0 ? 4800000 : 4200000;
                    $utilAmount = $brIdx === 0 ? 750000 : 650000;
                    $atkAmount = 175000 + (($monthsAgo % 3) * 25000);

                    $this->postJournalFast(
                        $tenantId,
                        $br->id,
                        $ownerUser->id,
                        "Beban Gaji Karyawan & Apoteker {$br->name} ({$expMonthName})",
                        [
                            ['account_code' => '6-1001', 'debit' => $gajiAmount, 'credit' => 0, 'memo' => "Gaji {$expMonthName}"],
                            ['account_code' => '1-1002', 'debit' => 0, 'credit' => $gajiAmount, 'memo' => 'Transfer Gaji'],
                        ],
                        'Expense',
                        null,
                        $expDateGaji->toDateString(),
                        $coaIds
                    );

                    $this->postJournalFast(
                        $tenantId,
                        $br->id,
                        $branchUser->id,
                        "Beban Listrik, Air & Internet {$br->name} ({$expMonthName})",
                        [
                            ['account_code' => '6-1002', 'debit' => $utilAmount, 'credit' => 0, 'memo' => "Utilitas {$expMonthName}"],
                            ['account_code' => '1-1001', 'debit' => 0, 'credit' => $utilAmount, 'memo' => 'Bayar Utilitas Kas'],
                        ],
                        'Expense',
                        null,
                        $expDateOps->toDateString(),
                        $coaIds
                    );

                    $this->postJournalFast(
                        $tenantId,
                        $br->id,
                        $branchUser->id,
                        "Biaya Kemasan, Etiket & ATK {$br->name} ({$expMonthName})",
                        [
                            ['account_code' => '6-1002', 'debit' => $atkAmount, 'credit' => 0, 'memo' => "ATK & Kemasan {$expMonthName}"],
                            ['account_code' => '1-1001', 'debit' => 0, 'credit' => $atkAmount, 'memo' => 'Kas Kecil Cabang'],
                        ],
                        'Expense',
                        null,
                        $expDateOps->copy()->subDays(5)->toDateString(),
                        $coaIds
                    );
                }
            }
        });
    }
}
