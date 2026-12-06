<?php

namespace Database\Seeders;

use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Business\Models\Branch;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseReturn;
use App\Modules\Purchasing\Models\PurchaseReturnItem;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Sales\Models\SaleReturnItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RealisticMonthlyReturnsSeeder extends Seeder
{
    public function run(): void
    {
        $saleReasons = [
            'Pasien salah beli dosis obat',
            'Resep dokter diganti setelah konsultasi',
            'Kelebihan beli jumlah strip (segel utuh)',
            'Pasien mengalami efek samping / tidak cocok',
            'Keluarga sudah terlanjur beli obat yang sama',
        ];

        $purchaseReasons = [
            'Kemasan rusak / penyok saat penerimaan dari PBF',
            'Mendekati tanggal kedaluwarsa (near ED)',
            'Salah kirim varian / dosis oleh supplier',
            'Nomor batch tidak sesuai faktur PBF',
            'Segel dus terbuka / kualitas tidak layak jual',
        ];

        $branches = Branch::withoutGlobalScopes()->where('is_active', true)->get();

        if ($branches->isEmpty()) {
            $this->command?->warn('Tidak ada cabang aktif ditemukan.');

            return;
        }

        $totalSaleReturns = 0;
        $totalPurchaseReturns = 0;

        foreach ($branches as $branch) {
            $tenantId = $branch->tenant_id;
            $coaIds = ChartOfAccount::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->pluck('id', 'code');

            $isSqlite = DB::connection()->getDriverName() === 'sqlite';
            $saleMonthExpr = $isSqlite ? "strftime('%Y-%m', sale_date)" : "DATE_FORMAT(sale_date, '%Y-%m')";
            $invoiceMonthExpr = $isSqlite ? "strftime('%Y-%m', invoice_date)" : "DATE_FORMAT(invoice_date, '%Y-%m')";

            // =================================================================
            // 1. RETUR PENJUALAN PER BULAN (semua bulan yang memiliki transaksi)
            // =================================================================
            $saleMonths = Sale::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->where('status', 'completed')
                ->selectRaw("{$saleMonthExpr} as ym")
                ->distinct()
                ->orderBy('ym')
                ->pluck('ym');

            $saleSeq = SaleReturn::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->count() + 1;

            foreach ($saleMonths as $ym) {
                $monthStart = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
                $monthEnd = $monthStart->copy()->endOfMonth();

                $existingInMonth = SaleReturn::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->whereBetween('return_date', [$monthStart, $monthEnd])
                    ->count();

                $targetForMonth = ($ym === now()->format('Y-m')) ? 3 : 2;
                $needed = max(0, $targetForMonth - $existingInMonth);
                if ($needed === 0) {
                    continue;
                }

                $alreadyReturnedSaleIds = SaleReturn::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->pluck('sale_id')
                    ->all();

                $candidateSales = Sale::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->where('status', 'completed')
                    ->whereBetween('sale_date', [$monthStart, $monthEnd])
                    ->whereNotIn('id', $alreadyReturnedSaleIds)
                    ->with('items')
                    ->orderByDesc('sale_date')
                    ->take($needed * 3)
                    ->get();

                $createdThisMonth = 0;
                foreach ($candidateSales as $idx => $sale) {
                    if ($createdThisMonth >= $needed) {
                        break;
                    }

                    $item = $sale->items->first(fn ($it) => (float) $it->quantity >= 1);
                    if (! $item) {
                        continue;
                    }

                    $retQty = (float) $item->quantity >= 2 ? 1.0 : (float) $item->quantity;
                    $retAmt = round((float) $item->unit_price * $retQty, 2);
                    if ($retAmt <= 0 || $retAmt > (float) $sale->grand_total) {
                        continue;
                    }

                    $retDate = Carbon::parse($sale->sale_date)->addMinutes(20 + (($idx * 19) % 120));
                    if ($retDate->gt($monthEnd)) {
                        $retDate = $monthEnd->copy()->subMinutes(10);
                    }
                    if ($retDate->gt(now())) {
                        $retDate = now()->subMinutes(5);
                    }

                    do {
                        $retNo = sprintf('RET-%s-%s-%04d', $branch->code, $retDate->format('ym'), $saleSeq);
                        $saleSeq++;
                    } while (
                        SaleReturn::withoutGlobalScopes()
                            ->where('tenant_id', $tenantId)
                            ->where('return_number', $retNo)
                            ->exists()
                    );

                    $refundMethod = $sale->payment_method === 'cash' ? 'cash' : 'transfer';
                    $reason = $saleReasons[($totalSaleReturns + $idx) % count($saleReasons)];

                    DB::transaction(function () use (
                        $tenantId,
                        $branch,
                        $sale,
                        $item,
                        $retNo,
                        $retDate,
                        $retQty,
                        $retAmt,
                        $refundMethod,
                        $reason,
                        $coaIds,
                        &$totalSaleReturns,
                        &$createdThisMonth
                    ): void {
                        $saleReturn = SaleReturn::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $branch->id,
                            'sale_id' => $sale->id,
                            'return_number' => $retNo,
                            'return_date' => $retDate,
                            'total_amount' => $retAmt,
                            'compensation_type' => 'money',
                            'refund_method' => $refundMethod,
                            'user_id' => $sale->user_id,
                            'reason' => $reason,
                            'status' => 'completed',
                        ]);

                        SaleReturnItem::create([
                            'sale_return_id' => $saleReturn->id,
                            'sale_item_id' => $item->id,
                            'product_id' => $item->product_id,
                            'product_batch_id' => $item->product_batch_id,
                            'quantity' => $retQty,
                            'refund_price' => $item->unit_price,
                            'subtotal' => $retAmt,
                        ]);

                        if ($item->product_batch_id) {
                            ProductBatch::withoutGlobalScopes()
                                ->where('id', $item->product_batch_id)
                                ->increment('current_stock', $retQty);
                        }

                        $hppRet = round((float) ($item->cost_price ?? 0) * $retQty, 2);
                        $cashCode = $refundMethod === 'cash' ? '1-1001' : '1-1002';

                        if (isset($coaIds['4-1001'], $coaIds[$cashCode])) {
                            $entry = JournalEntry::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $branch->id,
                                'entry_number' => 'JRN-'.$retNo,
                                'entry_date' => $retDate->toDateString(),
                                'description' => "Retur Penjualan {$retNo} ({$sale->invoice_number})",
                                'reference_type' => 'SaleReturn',
                                'reference_id' => $saleReturn->id,
                                'total_debit' => $retAmt + $hppRet,
                                'total_credit' => $retAmt + $hppRet,
                                'status' => 'posted',
                                'user_id' => $sale->user_id,
                            ]);

                            JournalEntryLine::create([
                                'journal_entry_id' => $entry->id,
                                'chart_of_account_id' => $coaIds['4-1001'],
                                'debit' => $retAmt,
                                'credit' => 0,
                                'memo' => "Pengurang Pendapatan Retur {$retNo}",
                            ]);
                            JournalEntryLine::create([
                                'journal_entry_id' => $entry->id,
                                'chart_of_account_id' => $coaIds[$cashCode],
                                'debit' => 0,
                                'credit' => $retAmt,
                                'memo' => "Pengembalian Dana Retur {$retNo}",
                            ]);

                            if ($hppRet > 0 && isset($coaIds['1-1004'], $coaIds['5-1001'])) {
                                JournalEntryLine::create([
                                    'journal_entry_id' => $entry->id,
                                    'chart_of_account_id' => $coaIds['1-1004'],
                                    'debit' => $hppRet,
                                    'credit' => 0,
                                    'memo' => "Pengembalian Persediaan {$retNo}",
                                ]);
                                JournalEntryLine::create([
                                    'journal_entry_id' => $entry->id,
                                    'chart_of_account_id' => $coaIds['5-1001'],
                                    'debit' => 0,
                                    'credit' => $hppRet,
                                    'memo' => "Penyesuaian HPP Retur {$retNo}",
                                ]);
                            }
                        }

                        $totalSaleReturns++;
                        $createdThisMonth++;
                    });
                }
            }

            // =================================================================
            // 2. RETUR PEMBELIAN PER BULAN (semua bulan yang memiliki faktur)
            // =================================================================
            $purchaseMonths = PurchaseInvoice::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->selectRaw("{$invoiceMonthExpr} as ym")
                ->distinct()
                ->orderBy('ym')
                ->pluck('ym');

            $purchaseSeq = PurchaseReturn::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->count() + 1;

            foreach ($purchaseMonths as $ym) {
                $monthStart = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
                $monthEnd = $monthStart->copy()->endOfMonth();

                $existingPrInMonth = PurchaseReturn::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->whereBetween('return_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->count();

                $targetPrForMonth = ($ym === now()->format('Y-m')) ? 2 : 1;
                $neededPr = max(0, $targetPrForMonth - $existingPrInMonth);
                if ($neededPr === 0) {
                    continue;
                }

                $alreadyReturnedInvoiceIds = PurchaseReturn::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->pluck('purchase_invoice_id')
                    ->all();

                $candidateInvoices = PurchaseInvoice::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->whereBetween('invoice_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->whereNotIn('id', $alreadyReturnedInvoiceIds)
                    ->with('items')
                    ->orderByDesc('invoice_date')
                    ->take($neededPr * 3)
                    ->get();

                $createdPrThisMonth = 0;
                foreach ($candidateInvoices as $idx => $invoice) {
                    if ($createdPrThisMonth >= $neededPr) {
                        break;
                    }

                    $selectedItem = null;
                    $selectedBatch = null;

                    foreach ($invoice->items as $invItem) {
                        if ((float) $invItem->quantity < 1) {
                            continue;
                        }

                        $batch = ProductBatch::withoutGlobalScopes()
                            ->where('tenant_id', $tenantId)
                            ->where('branch_id', $branch->id)
                            ->where('product_id', $invItem->product_id)
                            ->when(! empty($invItem->batch_number), fn ($q) => $q->where('batch_number', $invItem->batch_number))
                            ->first();

                        if (! $batch) {
                            $batch = ProductBatch::withoutGlobalScopes()
                                ->where('tenant_id', $tenantId)
                                ->where('branch_id', $branch->id)
                                ->where('product_id', $invItem->product_id)
                                ->first();
                        }

                        if ($batch) {
                            $selectedItem = $invItem;
                            $selectedBatch = $batch;
                            break;
                        }
                    }

                    if (! $selectedItem || ! $selectedBatch) {
                        continue;
                    }

                    $retQty = (float) $selectedItem->quantity >= 4 ? 2.0 : 1.0;
                    $buyPrice = (float) ($selectedItem->hpp_per_base_unit > 0 ? $selectedItem->hpp_per_base_unit : $selectedItem->buy_price);
                    if ($buyPrice <= 0) {
                        continue;
                    }
                    $retAmt = round($retQty * $buyPrice, 2);

                    $retDate = Carbon::parse($invoice->invoice_date)->addDays(1 + ($idx % 3));
                    if ($retDate->gt($monthEnd)) {
                        $retDate = $monthEnd->copy();
                    }
                    if ($retDate->gt(now())) {
                        $retDate = now();
                    }

                    do {
                        $retNo = sprintf('RPB-%s-%s-%04d', $branch->code, $retDate->format('ym'), $purchaseSeq);
                        $purchaseSeq++;
                    } while (
                        PurchaseReturn::withoutGlobalScopes()
                            ->where('tenant_id', $tenantId)
                            ->where('return_number', $retNo)
                            ->exists()
                    );

                    $compensationType = (($totalPurchaseReturns + $idx) % 3 === 0) ? 'goods' : 'money';
                    $reason = $purchaseReasons[($totalPurchaseReturns + $idx) % count($purchaseReasons)];

                    DB::transaction(function () use (
                        $tenantId,
                        $branch,
                        $invoice,
                        $selectedItem,
                        $selectedBatch,
                        $retNo,
                        $retDate,
                        $retQty,
                        $buyPrice,
                        $retAmt,
                        $compensationType,
                        $reason,
                        $coaIds,
                        &$totalPurchaseReturns,
                        &$createdPrThisMonth
                    ): void {
                        $purchaseReturn = PurchaseReturn::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $branch->id,
                            'return_number' => $retNo,
                            'purchase_invoice_id' => $invoice->id,
                            'supplier_id' => $invoice->supplier_id,
                            'user_id' => $invoice->user_id,
                            'return_date' => $retDate->toDateString(),
                            'total_return_amount' => $retAmt,
                            'compensation_type' => $compensationType,
                            'exchange_notes' => $compensationType === 'goods' ? 'Tukar batch baru dari PBF' : null,
                            'deduct_ap' => $compensationType === 'money',
                            'reason' => $reason,
                            'status' => 'completed',
                        ]);

                        PurchaseReturnItem::create([
                            'purchase_return_id' => $purchaseReturn->id,
                            'purchase_invoice_item_id' => $selectedItem->id,
                            'product_id' => $selectedItem->product_id,
                            'product_batch_id' => $selectedBatch->id,
                            'quantity' => $retQty,
                            'buy_price' => $buyPrice,
                            'subtotal' => $retAmt,
                        ]);

                        $beforeStock = (float) $selectedBatch->current_stock;
                        if ($beforeStock >= $retQty) {
                            $selectedBatch->decrement('current_stock', $retQty);
                            $afterStock = $beforeStock - $retQty;

                            StockMovement::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $branch->id,
                                'product_id' => $selectedItem->product_id,
                                'product_batch_id' => $selectedBatch->id,
                                'movement_type' => 'out',
                                'quantity_in' => 0,
                                'quantity_out' => $retQty,
                                'before_stock' => $beforeStock,
                                'after_stock' => $afterStock,
                                'reference_type' => 'PurchaseReturn',
                                'reference_id' => $purchaseReturn->id,
                                'user_id' => $invoice->user_id,
                                'notes' => "Retur Pembelian {$retNo} Faktur {$invoice->invoice_number}",
                            ]);
                        }

                        if (isset($coaIds['2-1001'], $coaIds['1-1004'])) {
                            $entry = JournalEntry::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $branch->id,
                                'entry_number' => 'JRN-'.$retNo,
                                'entry_date' => $retDate->toDateString(),
                                'description' => "Retur Pembelian {$retNo} ({$invoice->invoice_number})",
                                'reference_type' => 'PurchaseReturn',
                                'reference_id' => $purchaseReturn->id,
                                'total_debit' => $retAmt,
                                'total_credit' => $retAmt,
                                'status' => 'posted',
                                'user_id' => $invoice->user_id,
                            ]);

                            if ($compensationType === 'money') {
                                JournalEntryLine::create([
                                    'journal_entry_id' => $entry->id,
                                    'chart_of_account_id' => $coaIds['2-1001'],
                                    'debit' => $retAmt,
                                    'credit' => 0,
                                    'memo' => "Pengurangan Hutang Usaha {$retNo}",
                                ]);
                                JournalEntryLine::create([
                                    'journal_entry_id' => $entry->id,
                                    'chart_of_account_id' => $coaIds['1-1004'],
                                    'debit' => 0,
                                    'credit' => $retAmt,
                                    'memo' => "Pengurangan Persediaan Retur {$retNo}",
                                ]);
                            } else {
                                JournalEntryLine::create([
                                    'journal_entry_id' => $entry->id,
                                    'chart_of_account_id' => $coaIds['1-1004'],
                                    'debit' => $retAmt,
                                    'credit' => 0,
                                    'memo' => "Penerimaan Obat Pengganti PBF {$retNo}",
                                ]);
                                JournalEntryLine::create([
                                    'journal_entry_id' => $entry->id,
                                    'chart_of_account_id' => $coaIds['1-1004'],
                                    'debit' => 0,
                                    'credit' => $retAmt,
                                    'memo' => "Pengeluaran Obat Retur ke PBF {$retNo}",
                                ]);
                            }
                        }

                        $totalPurchaseReturns++;
                        $createdPrThisMonth++;
                    });
                }
            }
        }

        $this->command?->info("Berhasil membuat {$totalSaleReturns} retur penjualan & {$totalPurchaseReturns} retur pembelian per bulan.");
    }
}
