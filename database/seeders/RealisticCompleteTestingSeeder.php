<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\MarginCategory;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductClass;
use App\Modules\Sales\Models\PharmacyCareRecord;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RealisticCompleteTestingSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            $this->command?->warn('Tenant belum ada. Jalankan DatabaseSeeder terlebih dahulu.');

            return;
        }

        foreach ($tenants as $tenant) {
            $this->seedProductClassesAndMargins($tenant->id);
            $this->seedOpKpiSalesAcrossTiers($tenant->id);
            $this->seedPharmacyCareRecords($tenant->id);
        }

        // Pastikan setiap bulan memiliki data retur penjualan & retur pembelian
        $this->call(RealisticMonthlyReturnsSeeder::class);
    }

    private function seedProductClassesAndMargins(int $tenantId): void
    {
        $marginHigh = MarginCategory::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId, 'name' => 'Obat Prioritas Margin Tinggi'],
            ['markup_main' => 45, 'markup_prescription' => 50, 'markup_wholesale' => 25, 'is_active' => true]
        );
        $marginStandard = MarginCategory::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId, 'name' => 'Obat Reguler Standar'],
            ['markup_main' => 25, 'markup_prescription' => 30, 'markup_wholesale' => 15, 'is_active' => true]
        );
        MarginCategory::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId, 'name' => 'Alkes & Konsinyasi'],
            ['markup_main' => 20, 'markup_prescription' => 22, 'markup_wholesale' => 12, 'is_active' => true]
        );

        $opClass = ProductClass::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId, 'code' => 'OP'],
            ['name' => 'Obat Prioritas', 'is_active' => true]
        );
        $nonClass = ProductClass::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId, 'code' => 'NON'],
            ['name' => 'Non Prioritas', 'is_active' => true]
        );

        $products = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        if ($products->isEmpty()) {
            return;
        }

        // Urutkan berdasarkan persentase margin tertinggi agar produk margin tinggi menjadi OP
        $sorted = $products->sortByDesc(function (Product $p): float {
            $sell = (float) $p->sell_price;
            $buy = (float) $p->buy_price;

            return $sell > 0 ? (($sell - $buy) / $sell) * 100 : 0.0;
        })->values();

        $total = $sorted->count();
        $opCutoff = max(1, (int) floor($total * 0.40));
        $nonCutoff = max($opCutoff + 1, (int) floor($total * 0.90));

        foreach ($sorted as $idx => $product) {
            if ($product->product_class_id !== null && $product->margin_category_id !== null) {
                continue;
            }

            if ($idx < $opCutoff) {
                $classId = $opClass->id;
                $marginCatId = $marginHigh->id;
            } elseif ($idx < $nonCutoff) {
                $classId = $nonClass->id;
                $marginCatId = $marginStandard->id;
            } else {
                // Sisakan ~10% tanpa kelas untuk opsi "Tidak Berkategori"
                $classId = null;
                $marginCatId = $marginStandard->id;
            }

            $product->update([
                'product_class_id' => $product->product_class_id ?? $classId,
                'margin_category_id' => $product->margin_category_id ?? $marginCatId,
            ]);
        }

        $this->command?->info("Kategori Margin & Kelas Produk (OP/NON/Tidak Berkategori) untuk tenant #{$tenantId} siap.");
    }

    private function seedOpKpiSalesAcrossTiers(int $tenantId): void
    {
        $opClass = ProductClass::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('code', 'OP')
            ->first();
        $nonClass = ProductClass::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('code', 'NON')
            ->first();

        if (! $opClass || ! $nonClass) {
            return;
        }

        $opProducts = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('product_class_id', $opClass->id)
            ->where('sell_price', '>', 0)
            ->get();
        $nonProducts = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('product_class_id', $nonClass->id)
            ->where('sell_price', '>', 0)
            ->get();

        if ($opProducts->isEmpty() || $nonProducts->isEmpty()) {
            return;
        }

        $branches = Branch::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($branches->isEmpty()) {
            return;
        }

        $defaultUser = User::where('tenant_id', $tenantId)->orderBy('id')->first();
        if (! $defaultUser) {
            return;
        }

        $coaIds = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->pluck('id', 'code');

        // Target persentase OP agar di SETIAP cabang ada karyawan yang dapat bonus (Tier 1-4) & yang belum capai (<27%)
        $branchProfiles = [
            0 => [
                ['staff' => 'Alya', 'shift' => 'Shift Pagi (07:00 - 14:00)', 'op_qty' => 11, 'non_qty' => 14, 'target_pct' => 0.44],  // Tier 4: Rp 175.000
                ['staff' => 'Titi', 'shift' => 'Shift Siang (14:00 - 21:00)', 'op_qty' => 9, 'non_qty' => 15, 'target_pct' => 0.375],  // Tier 3: Rp 150.000
                ['staff' => 'Dinda', 'shift' => 'Shift Siang (14:00 - 21:00)', 'op_qty' => 8, 'non_qty' => 20, 'target_pct' => 0.285], // Tier 1: Rp 50.000
                ['staff' => 'Rizky', 'shift' => 'Shift Pagi (07:00 - 14:00)', 'op_qty' => 4, 'non_qty' => 18, 'target_pct' => 0.18],   // Belum Capai: Rp 0
            ],
            1 => [
                ['staff' => 'Firda', 'shift' => 'Shift Siang (14:00 - 21:00)', 'op_qty' => 10, 'non_qty' => 13, 'target_pct' => 0.43], // Tier 4: Rp 175.000
                ['staff' => 'Nila', 'shift' => 'Shift Pagi (07:00 - 14:00)', 'op_qty' => 8, 'non_qty' => 17, 'target_pct' => 0.325],   // Tier 2: Rp 100.000
                ['staff' => 'Afis', 'shift' => 'Shift Pagi (07:00 - 14:00)', 'op_qty' => 4, 'non_qty' => 17, 'target_pct' => 0.19],    // Belum Capai: Rp 0
            ],
        ];

        $createdCount = 0;

        foreach ($branches as $brIdx => $branch) {
            $profiles = $branchProfiles[$brIdx % count($branchProfiles)];
            $customer = Customer::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->first();

            // Buat di bulan berjalan & bulan lalu supaya filter "Bulan Ini" maupun "Bulan Lalu" penuh data realistis
            $targetDates = [
                now()->startOfDay()->setTime(10, 15),
                now()->subDays(min(3, now()->day - 1))->setTime(16, 20),
                now()->subMonthNoOverflow()->startOfMonth()->addDays(14)->setTime(11, 30),
            ];

            foreach ($targetDates as $dIdx => $baseDate) {
                if ($baseDate->gt(now())) {
                    $baseDate = now()->subHours(2);
                }

                foreach ($profiles as $pIdx => $prof) {
                    $invNo = sprintf('INV-OPK-%s-%s-%02d%02d', $branch->code, $baseDate->format('ym'), $dIdx + 1, $pIdx + 1);
                    if (Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('invoice_number', $invNo)->exists()) {
                        continue;
                    }

                    $opProd = $opProducts->get(($dIdx + $pIdx) % $opProducts->count());
                    $nonProd = $nonProducts->get(($dIdx + $pIdx) % $nonProducts->count());

                    // Pakai harga konsisten agar proporsi OP% terjaga sesuai target tier
                    $opUnitPrice = max(25000.0, round((float) $opProd->sell_price, -2));
                    $opCostPrice = (float) $opProd->buy_price > 0 && (float) $opProd->buy_price < $opUnitPrice
                        ? (float) $opProd->buy_price
                        : round($opUnitPrice * 0.58, 2);

                    $nonUnitPrice = $opUnitPrice;
                    $nonCostPrice = (float) $nonProd->buy_price > 0 && (float) $nonProd->buy_price < $nonUnitPrice
                        ? (float) $nonProd->buy_price
                        : round($nonUnitPrice * 0.78, 2);

                    $opSub = round($prof['op_qty'] * $opUnitPrice, 2);
                    $nonSub = round($prof['non_qty'] * $nonUnitPrice, 2);
                    $grandTotal = $opSub + $nonSub;
                    $totalHpp = round(($prof['op_qty'] * $opCostPrice) + ($prof['non_qty'] * $nonCostPrice), 2);
                    $payMethod = (($dIdx + $pIdx) % 2 === 0) ? 'cash' : 'qris';

                    $saleDate = $baseDate->copy()->addMinutes($pIdx * 23);
                    if ($saleDate->gt(now())) {
                        $saleDate = now()->subMinutes(10 + $pIdx);
                    }

                    DB::transaction(function () use (
                        $tenantId,
                        $branch,
                        $defaultUser,
                        $customer,
                        $prof,
                        $invNo,
                        $saleDate,
                        $grandTotal,
                        $payMethod,
                        $opProd,
                        $nonProd,
                        $opUnitPrice,
                        $opCostPrice,
                        $opSub,
                        $nonUnitPrice,
                        $nonCostPrice,
                        $nonSub,
                        $totalHpp,
                        $coaIds,
                        &$createdCount
                    ): void {
                        $sale = Sale::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $branch->id,
                            'user_id' => $defaultUser->id,
                            'customer_id' => $customer?->id,
                            'invoice_number' => $invNo,
                            'staff_name' => $prof['staff'],
                            'work_shift_name' => $prof['shift'],
                            'sale_date' => $saleDate,
                            'sale_type' => 'regular',
                            'subtotal' => $grandTotal,
                            'discount_amount' => 0,
                            'tax_amount' => 0,
                            'grand_total' => $grandTotal,
                            'amount_paid' => $grandTotal,
                            'change_due' => 0,
                            'balance_due' => 0,
                            'payment_method' => $payMethod,
                            'payment_status' => 'paid',
                            'status' => 'completed',
                            'notes' => 'Transaksi testing KPI Obat Prioritas (OP)',
                        ]);

                        $opBatch = ProductBatch::withoutGlobalScopes()
                            ->where('branch_id', $branch->id)
                            ->where('product_id', $opProd->id)
                            ->first();
                        $nonBatch = ProductBatch::withoutGlobalScopes()
                            ->where('branch_id', $branch->id)
                            ->where('product_id', $nonProd->id)
                            ->first();

                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'product_id' => $opProd->id,
                            'product_batch_id' => $opBatch?->id,
                            'unit_id' => $opProd->base_unit_id,
                            'quantity' => $prof['op_qty'],
                            'unit_price' => $opUnitPrice,
                            'cost_price' => $opCostPrice,
                            'discount_amount' => 0,
                            'subtotal' => $opSub,
                        ]);

                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'product_id' => $nonProd->id,
                            'product_batch_id' => $nonBatch?->id,
                            'unit_id' => $nonProd->base_unit_id,
                            'quantity' => $prof['non_qty'],
                            'unit_price' => $nonUnitPrice,
                            'cost_price' => $nonCostPrice,
                            'discount_amount' => 0,
                            'subtotal' => $nonSub,
                        ]);

                        $cashCode = $payMethod === 'cash' ? '1-1001' : '1-1002';
                        if (isset($coaIds[$cashCode], $coaIds['4-1001'], $coaIds['5-1001'], $coaIds['1-1004'])) {
                            $entry = JournalEntry::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $branch->id,
                                'entry_number' => 'JRN-'.$invNo,
                                'entry_date' => $saleDate->toDateString(),
                                'description' => "Penjualan KPI OP {$invNo} ({$prof['staff']})",
                                'reference_type' => 'Sale',
                                'reference_id' => $sale->id,
                                'total_debit' => $grandTotal + $totalHpp,
                                'total_credit' => $grandTotal + $totalHpp,
                                'status' => 'posted',
                                'user_id' => $defaultUser->id,
                            ]);

                            JournalEntryLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $coaIds[$cashCode], 'debit' => $grandTotal, 'credit' => 0, 'memo' => "Penerimaan {$invNo}"]);
                            JournalEntryLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $coaIds['4-1001'], 'debit' => 0, 'credit' => $grandTotal, 'memo' => "Pendapatan {$invNo}"]);
                            JournalEntryLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $coaIds['5-1001'], 'debit' => $totalHpp, 'credit' => 0, 'memo' => "HPP {$invNo}"]);
                            JournalEntryLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $coaIds['1-1004'], 'debit' => 0, 'credit' => $totalHpp, 'memo' => "Persediaan {$invNo}"]);
                        }

                        $createdCount++;
                    });
                }
            }

            // Penyeimbang otomatis agar persentase OP bulanan tiap karyawan tetap akurat meski sudah ada ribuan transaksi dari RealisticOneYearSeeder
            $monthWindows = [
                [now()->startOfMonth(), now()->endOfMonth(), now()->subHours(1)],
                [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth(), now()->subMonthNoOverflow()->endOfMonth()->setTime(15, 0)],
            ];

            foreach ($monthWindows as $mIdx => [$mStart, $mEnd, $balDate]) {
                if ($balDate->gt(now())) {
                    $balDate = now()->subMinutes(15);
                }

                foreach ($profiles as $pIdx => $prof) {
                    $balInvNo = sprintf('INV-OPB-%s-%s-%02d', $branch->code, $mStart->format('ym'), $pIdx + 1);
                    if (Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('invoice_number', $balInvNo)->exists()) {
                        continue;
                    }

                    $staffSales = Sale::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)
                        ->where('branch_id', $branch->id)
                        ->where('status', 'completed')
                        ->where('staff_name', $prof['staff'])
                        ->whereBetween('sale_date', [$mStart->format('Y-m-d 00:00:00'), $mEnd->format('Y-m-d 23:59:59')])
                        ->with('items.product')
                        ->get();

                    $curTotal = (float) $staffSales->sum('grand_total');
                    $curOp = 0.0;
                    foreach ($staffSales as $ss) {
                        foreach ($ss->items as $it) {
                            if ((int) ($it->product?->product_class_id ?? 0) === (int) $opClass->id) {
                                $curOp += (float) $it->subtotal;
                            }
                        }
                    }

                    if ($curTotal <= 0) {
                        continue;
                    }

                    $target = (float) $prof['target_pct'];
                    $curPct = $curOp / $curTotal;
                    if (abs($curPct - $target) <= 0.015) {
                        continue;
                    }

                    $isNeedOp = $curPct < $target;
                    $delta = $isNeedOp
                        ? max(0.0, ($target * $curTotal - $curOp) / (1.0 - $target))
                        : max(0.0, ($curOp / $target) - $curTotal);

                    $prod = $isNeedOp ? $opProducts->first() : $nonProducts->first();
                    $unitPrice = max(10000.0, round((float) $prod->sell_price, -2));
                    $qty = max(1, (int) round($delta / $unitPrice));
                    $lineTotal = round($qty * $unitPrice, 2);
                    $costPrice = (float) $prod->buy_price > 0 && (float) $prod->buy_price < $unitPrice
                        ? (float) $prod->buy_price
                        : round($unitPrice * ($isNeedOp ? 0.58 : 0.78), 2);
                    $hppTotal = round($qty * $costPrice, 2);

                    DB::transaction(function () use (
                        $tenantId,
                        $branch,
                        $defaultUser,
                        $customer,
                        $prof,
                        $balInvNo,
                        $balDate,
                        $lineTotal,
                        $prod,
                        $qty,
                        $unitPrice,
                        $costPrice,
                        $hppTotal,
                        $coaIds,
                        &$createdCount
                    ): void {
                        $sale = Sale::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $branch->id,
                            'user_id' => $defaultUser->id,
                            'customer_id' => $customer?->id,
                            'invoice_number' => $balInvNo,
                            'staff_name' => $prof['staff'],
                            'work_shift_name' => $prof['shift'],
                            'sale_date' => $balDate,
                            'sale_type' => 'regular',
                            'subtotal' => $lineTotal,
                            'discount_amount' => 0,
                            'tax_amount' => 0,
                            'grand_total' => $lineTotal,
                            'amount_paid' => $lineTotal,
                            'change_due' => 0,
                            'balance_due' => 0,
                            'payment_method' => 'qris',
                            'payment_status' => 'paid',
                            'status' => 'completed',
                            'notes' => 'Transaksi penyeimbang KPI Obat Prioritas (OP)',
                        ]);

                        $batch = ProductBatch::withoutGlobalScopes()
                            ->where('branch_id', $branch->id)
                            ->where('product_id', $prod->id)
                            ->first();

                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'product_id' => $prod->id,
                            'product_batch_id' => $batch?->id,
                            'unit_id' => $prod->base_unit_id,
                            'quantity' => $qty,
                            'unit_price' => $unitPrice,
                            'cost_price' => $costPrice,
                            'discount_amount' => 0,
                            'subtotal' => $lineTotal,
                        ]);

                        if (isset($coaIds['1-1002'], $coaIds['4-1001'], $coaIds['5-1001'], $coaIds['1-1004'])) {
                            $entry = JournalEntry::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $branch->id,
                                'entry_number' => 'JRN-'.$balInvNo,
                                'entry_date' => $balDate->toDateString(),
                                'description' => "Penjualan KPI OP {$balInvNo} ({$prof['staff']})",
                                'reference_type' => 'Sale',
                                'reference_id' => $sale->id,
                                'total_debit' => $lineTotal + $hppTotal,
                                'total_credit' => $lineTotal + $hppTotal,
                                'status' => 'posted',
                                'user_id' => $defaultUser->id,
                            ]);

                            JournalEntryLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $coaIds['1-1002'], 'debit' => $lineTotal, 'credit' => 0, 'memo' => "Penerimaan {$balInvNo}"]);
                            JournalEntryLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $coaIds['4-1001'], 'debit' => 0, 'credit' => $lineTotal, 'memo' => "Pendapatan {$balInvNo}"]);
                            JournalEntryLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $coaIds['5-1001'], 'debit' => $hppTotal, 'credit' => 0, 'memo' => "HPP {$balInvNo}"]);
                            JournalEntryLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $coaIds['1-1004'], 'debit' => 0, 'credit' => $hppTotal, 'memo' => "Persediaan {$balInvNo}"]);
                        }

                        $createdCount++;
                    });
                }
            }
        }

        $this->command?->info("Berhasil membuat {$createdCount} transaksi sampel campuran OP/NON lintas tier bonus.");
    }

    private function seedPharmacyCareRecords(int $tenantId): void
    {
        $branches = Branch::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();
        $defaultUser = User::where('tenant_id', $tenantId)->orderBy('id')->first();
        if (! $defaultUser) {
            return;
        }

        $samples = [
            [
                'type' => 'swamedikasi',
                'patient' => 'Ibu Siti Aminah',
                'age' => 38,
                'gender' => 'P',
                'phone' => '081234567801',
                'complaint' => 'Batuk kering dan tenggorokan gatal sejak 2 hari tanpa demam tinggi.',
                'assessment' => 'Gejala ISPA ringan tanpa sesak napas; cocok terapi simtomatik bebas.',
                'action' => 'Diberikan sirup antitusif + tablet hisap antiseptik, anjurkan minum air hangat.',
                'medicine' => 'OBH Combi, Degirol Tab',
                'staff' => 'Apt. Rina Wijaya, S.Farm',
                'days_ago' => 0,
            ],
            [
                'type' => 'pio',
                'patient' => 'Bpk. Hendra Kusuma',
                'age' => 45,
                'gender' => 'L',
                'phone' => '081234567802',
                'complaint' => 'Menanyakan aturan minum antibiotik Amoxicillin sesudah atau sebelum makan.',
                'assessment' => 'Pasien butuh edukasi kepatuhan antibiotik agar tidak resisten.',
                'action' => 'Dijelaskan diminum tiap 8 jam selama 5 hari penuh sampai habis meski keluhan membaik.',
                'medicine' => 'Amoxicillin 500mg',
                'staff' => 'Apt. Rina Wijaya, S.Farm',
                'days_ago' => 1,
            ],
            [
                'type' => 'konseling',
                'patient' => 'Ibu Kartini',
                'age' => 57,
                'gender' => 'P',
                'phone' => '081234567803',
                'complaint' => 'Pasien DM tipe 2 baru menerima Metformin 500mg dan Glimepiride 2mg.',
                'assessment' => 'Perlu pemantauan jadwal minum agar terhindar risiko hipoglikemia.',
                'action' => 'Glimepiride diminum pagi sebelum sarapan; Metformin sesudah makan. Edukasi tanda gula darah rendah.',
                'medicine' => 'Glimepiride 2mg, Metformin 500mg',
                'staff' => 'Apt. Rina Wijaya, S.Farm',
                'days_ago' => 2,
            ],
            [
                'type' => 'meso',
                'patient' => 'Sdr. Bagus Pratama',
                'age' => 29,
                'gender' => 'L',
                'phone' => '081234567804',
                'complaint' => 'Mengeluh nyeri ulu hati setelah mengonsumsi obat nyeri Asam Mefenamat.',
                'assessment' => 'Kemungkinan iritasi lambung akibat NSAID yang diminum saat perut kosong.',
                'action' => 'Anjurkan minum segera setelah makan atau konsultasi dokter untuk ganti ke Paracetamol + Antasida.',
                'medicine' => 'Asam Mefenamat 500mg, Antasida Doen',
                'staff' => 'Alya',
                'days_ago' => 3,
            ],
            [
                'type' => 'home_care',
                'patient' => 'Bpk. Sudirman',
                'age' => 68,
                'gender' => 'L',
                'phone' => '081234567805',
                'complaint' => 'Pemantauan kepatuhan obat hipertensi rutin lansia di rumah.',
                'assessment' => 'Tensi terkontrol (130/80 mmHg), butuh kotak obat harian agar tidak lupa dosis malam.',
                'action' => 'Disusun jadwal minum pagi/malam di pill organizer dan cek ulang stok Amlodipine 7 hari lagi.',
                'medicine' => 'Amlodipine 5mg, Candesartan 8mg',
                'staff' => 'Apt. Rina Wijaya, S.Farm',
                'days_ago' => 4,
            ],
        ];

        $totalCare = 0;

        foreach ($branches as $branch) {
            $existingCount = PharmacyCareRecord::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->where('service_date', '>=', now()->startOfMonth()->toDateString())
                ->count();

            if ($existingCount >= 5) {
                continue;
            }

            foreach ($samples as $idx => $s) {
                $svcDate = Carbon::now()->subDays($s['days_ago']);
                if ($svcDate->month !== now()->month) {
                    $svcDate = now()->startOfMonth();
                }

                PharmacyCareRecord::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branch->id,
                    'service_date' => $svcDate->toDateString(),
                    'service_time' => sprintf('%02d:%02d', 9 + $idx, 15 + ($idx * 7)),
                    'service_type' => $s['type'],
                    'patient_name' => $s['patient'],
                    'patient_age' => $s['age'],
                    'patient_gender' => $s['gender'],
                    'patient_phone' => $s['phone'],
                    'complaint' => $s['complaint'],
                    'pharmacist_assessment' => $s['assessment'],
                    'action_taken' => $s['action'],
                    'medicine_info' => $s['medicine'],
                    'follow_up_date' => $svcDate->copy()->addDays(7)->toDateString(),
                    'staff_name' => $s['staff'],
                    'user_id' => $defaultUser->id,
                ]);
                $totalCare++;
            }
        }

        $this->command?->info("Berhasil membuat {$totalCare} catatan Pelayanan Kefarmasian (Swamedikasi, PIO, Konseling, MESO, Home Care).");
    }
}
