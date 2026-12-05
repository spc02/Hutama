<?php

namespace Database\Seeders;

use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Business\Models\Branch;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Sales\Models\SaleReturnItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RealisticSaleReturnsSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            'Pasien salah beli dosis obat',
            'Resep dokter diganti setelah konsultasi',
            'Kelebihan beli jumlah strip (segel utuh)',
            'Pasien mengalami efek samping / tidak cocok',
            'Keluarga sudah terlanjur beli obat yang sama',
        ];

        $branches = Branch::withoutGlobalScopes()->where('is_active', true)->get();

        if ($branches->isEmpty()) {
            $this->command?->warn('Tidak ada cabang aktif ditemukan.');

            return;
        }

        $totalCreated = 0;

        foreach ($branches as $branch) {
            $tenantId = $branch->tenant_id;
            $coaIds = ChartOfAccount::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->pluck('id', 'code');

            $existingReturnSaleIds = SaleReturn::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->pluck('sale_id')
                ->all();

            $todayStr = now()->toDateString();
            $thirtyDaysAgo = now()->subDays(30)->startOfDay();
            $ninetyDaysAgo = now()->subDays(90)->startOfDay();

            $todaySales = Sale::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->where('status', 'completed')
                ->whereBetween('sale_date', ["{$todayStr} 00:00:00", "{$todayStr} 23:59:59"])
                ->whereNotIn('id', $existingReturnSaleIds)
                ->with('items')
                ->latest('sale_date')
                ->take(2)
                ->get();

            $recentSales = Sale::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->where('status', 'completed')
                ->whereBetween('sale_date', [$thirtyDaysAgo, now()->subDay()->endOfDay()])
                ->whereNotIn('id', $existingReturnSaleIds)
                ->with('items')
                ->inRandomOrder()
                ->take(10)
                ->get();

            $olderSales = Sale::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->where('status', 'completed')
                ->whereBetween('sale_date', [$ninetyDaysAgo, $thirtyDaysAgo->copy()->subSecond()])
                ->whereNotIn('id', $existingReturnSaleIds)
                ->with('items')
                ->inRandomOrder()
                ->take(12)
                ->get();

            $candidateSales = $todaySales
                ->concat($recentSales)
                ->concat($olderSales)
                ->unique('id')
                ->values();

            $seq = SaleReturn::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->count() + 1;

            foreach ($candidateSales as $idx => $sale) {
                $item = $sale->items->first(fn ($it) => (float) $it->quantity >= 1);
                if (! $item) {
                    continue;
                }

                $retQty = (float) $item->quantity >= 2 ? 1.0 : (float) $item->quantity;
                $retAmt = round((float) $item->unit_price * $retQty, 2);
                if ($retAmt <= 0 || $retAmt > (float) $sale->grand_total) {
                    continue;
                }

                $retDate = Carbon::parse($sale->sale_date)->addMinutes(20 + ($idx * 17) % 120);
                if ($retDate->gt(now())) {
                    $retDate = now()->subMinutes(5);
                }

                do {
                    $retNo = sprintf('RET-%s-%s-%04d', $branch->code, $retDate->format('ymd'), $seq);
                    $seq++;
                } while (
                    SaleReturn::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)
                        ->where('return_number', $retNo)
                        ->exists()
                );

                $refundMethod = $sale->payment_method === 'cash' ? 'cash' : 'transfer';
                $reason = $reasons[$idx % count($reasons)];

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
                    &$totalCreated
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
                            'created_by' => $sale->user_id,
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

                    $totalCreated++;
                });
            }
        }

        $this->command?->info("Berhasil membuat {$totalCreated} data retur penjualan realistis.");
    }
}
