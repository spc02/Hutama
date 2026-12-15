<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Sales\Models\SaleReturnItem;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RealisticToday230SalesSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            $this->command?->warn('Tenant belum ada. Jalankan DatabaseSeeder terlebih dahulu.');

            return;
        }

        $todayStr = now()->toDateString();
        $todayYmd = now()->format('ymd');

        foreach ($tenants as $tenant) {
            $branches = Branch::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            if ($branches->isEmpty()) {
                continue;
            }

            $products = Product::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->where('sell_price', '>', 0)
                ->get();

            if ($products->isEmpty()) {
                continue;
            }

            $customers = Customer::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->get();

            $defaultUser = User::where('tenant_id', $tenant->id)->orderBy('id')->first();
            if (! $defaultUser) {
                continue;
            }

            $coaIds = ChartOfAccount::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->pluck('id', 'code');

            $existingToday = Sale::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereBetween('sale_date', ["{$todayStr} 00:00:00", "{$todayStr} 23:59:59"])
                ->where('invoice_number', 'like', "INV-TDY-{$todayYmd}-%")
                ->count();

            $targetTotal = 230;
            $remaining = max(0, $targetTotal - $existingToday);
            if ($remaining === 0) {
                $this->command?->info("Sudah ada {$existingToday} transaksi INV-TDY hari ini untuk tenant #{$tenant->id}.");
                continue;
            }

            $staffByBranch = [
                0 => [
                    ['name' => 'Alya', 'shift' => 'Shift Pagi (07:00 - 14:00)'],
                    ['name' => 'Titi', 'shift' => 'Shift Siang (14:00 - 21:00)'],
                    ['name' => 'Dinda', 'shift' => 'Shift Siang (14:00 - 21:00)'],
                    ['name' => 'Rizky', 'shift' => 'Shift Pagi (07:00 - 14:00)'],
                ],
                1 => [
                    ['name' => 'Firda', 'shift' => 'Shift Siang (14:00 - 21:00)'],
                    ['name' => 'Nila', 'shift' => 'Shift Pagi (07:00 - 14:00)'],
                    ['name' => 'Afis', 'shift' => 'Shift Pagi (07:00 - 14:00)'],
                ],
            ];

            $paymentMethods = ['cash', 'cash', 'qris', 'qris', 'transfer', 'debit'];
            $startOfOpen = now()->copy()->setTime(7, 5, 0);
            $endMoment = now()->copy();
            if ($endMoment->lte($startOfOpen)) {
                $startOfOpen = $endMoment->copy()->startOfDay()->addMinutes(5);
            }
            $spanSeconds = max(60, (int) $startOfOpen->diffInSeconds($endMoment));

            $createdSales = [];
            $seq = $existingToday + 1;

            DB::transaction(function () use (
                $tenant,
                $branches,
                $products,
                $customers,
                $defaultUser,
                $coaIds,
                $staffByBranch,
                $paymentMethods,
                $startOfOpen,
                $spanSeconds,
                $todayStr,
                $todayYmd,
                $remaining,
                &$seq,
                &$createdSales
            ): void {
                $branchCount = $branches->count();
                $productCount = $products->count();

                for ($i = 0; $i < $remaining; $i++) {
                    $brIdx = $i % $branchCount;
                    $branch = $branches->get($brIdx);
                    $staffList = $staffByBranch[$brIdx % count($staffByBranch)];
                    $staff = $staffList[$i % count($staffList)];

                    $offsetSec = (int) floor(($i / max(1, $remaining)) * $spanSeconds) + (($i * 13) % 45);
                    $saleTime = $startOfOpen->copy()->addSeconds(min($spanSeconds, $offsetSec));
                    $invNo = sprintf('INV-TDY-%s-%s-%04d', $todayYmd, $branch->code, $seq);
                    $seq++;

                    $itemCount = 1 + ($i % 3);
                    $itemsPayload = [];
                    $subtotal = 0.0;
                    $totalHpp = 0.0;

                    for ($j = 0; $j < $itemCount; $j++) {
                        $prod = $products->get(($i * 3 + $j * 7) % $productCount);
                        $qty = 1 + (($i + $j) % 3);
                        $unitPrice = max(5000.0, (float) $prod->sell_price);
                        $costPrice = (float) $prod->buy_price > 0 && (float) $prod->buy_price < $unitPrice
                            ? (float) $prod->buy_price
                            : round($unitPrice * 0.70, 2);
                        $lineSub = round($qty * $unitPrice, 2);

                        $batch = ProductBatch::withoutGlobalScopes()
                            ->where('branch_id', $branch->id)
                            ->where('product_id', $prod->id)
                            ->first();

                        $itemsPayload[] = [
                            'product_id' => $prod->id,
                            'product_batch_id' => $batch?->id,
                            'unit_id' => $prod->base_unit_id,
                            'quantity' => $qty,
                            'unit_price' => $unitPrice,
                            'cost_price' => $costPrice,
                            'discount_amount' => 0,
                            'subtotal' => $lineSub,
                        ];

                        $subtotal += $lineSub;
                        $totalHpp += round($qty * $costPrice, 2);
                    }

                    $discount = ($i % 15 === 0 && $subtotal >= 30000) ? 2000.0 : 0.0;
                    $grandTotal = max(0.0, round($subtotal - $discount, 2));
                    $payMethod = $paymentMethods[$i % count($paymentMethods)];
                    $customer = ($customers->isNotEmpty() && $i % 3 === 0)
                        ? $customers->get($i % $customers->count())
                        : null;

                    $sale = Sale::create([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $branch->id,
                        'user_id' => $defaultUser->id,
                        'customer_id' => $customer?->id,
                        'invoice_number' => $invNo,
                        'staff_name' => $staff['name'],
                        'work_shift_name' => $staff['shift'],
                        'sale_date' => $saleTime,
                        'sale_type' => 'regular',
                        'subtotal' => $subtotal,
                        'discount_amount' => $discount,
                        'tax_amount' => 0,
                        'grand_total' => $grandTotal,
                        'amount_paid' => $grandTotal,
                        'change_due' => 0,
                        'balance_due' => 0,
                        'payment_method' => $payMethod,
                        'payment_status' => 'paid',
                        'status' => 'completed',
                    ]);

                    $firstItem = null;
                    foreach ($itemsPayload as $payload) {
                        $createdItem = SaleItem::create(array_merge(['sale_id' => $sale->id], $payload));
                        if (! $firstItem) {
                            $firstItem = $createdItem;
                        }
                    }

                    $cashCode = $payMethod === 'cash' ? '1-1001' : '1-1002';
                    if (isset($coaIds[$cashCode], $coaIds['4-1001'], $coaIds['5-1001'], $coaIds['1-1004'])) {
                        $entry = JournalEntry::create([
                            'tenant_id' => $tenant->id,
                            'branch_id' => $branch->id,
                            'entry_number' => 'JRN-'.$invNo,
                            'entry_date' => $todayStr,
                            'description' => "Penjualan Hari Ini {$invNo} ({$staff['name']})",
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

                    $createdSales[] = ['sale' => $sale, 'first_item' => $firstItem, 'branch' => $branch];
                }

                // Tambahkan 3 sampel retur hari ini agar kolom retur hari ini juga terlihat riil
                foreach (array_slice($createdSales, 0, min(3, count($createdSales))) as $rIdx => $pack) {
                    /** @var Sale $s */
                    $s = $pack['sale'];
                    /** @var SaleItem|null $it */
                    $it = $pack['first_item'];
                    if (! $it || (float) $it->unit_price <= 0) {
                        continue;
                    }

                    $retAmt = round((float) $it->unit_price, 2);
                    if ($retAmt > (float) $s->grand_total) {
                        continue;
                    }

                    $retNo = sprintf('RET-TDY-%s-%03d', $todayYmd, $rIdx + 1);
                    if (SaleReturn::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('return_number', $retNo)->exists()) {
                        continue;
                    }

                    $sr = SaleReturn::create([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $s->branch_id,
                        'sale_id' => $s->id,
                        'return_number' => $retNo,
                        'return_date' => now()->subMinutes(5 + $rIdx),
                        'total_amount' => $retAmt,
                        'compensation_type' => 'money',
                        'refund_method' => 'cash',
                        'user_id' => $defaultUser->id,
                        'reason' => 'Tukar / kurangi jumlah obat hari ini',
                        'status' => 'completed',
                    ]);

                    SaleReturnItem::create([
                        'sale_return_id' => $sr->id,
                        'sale_item_id' => $it->id,
                        'product_id' => $it->product_id,
                        'product_batch_id' => $it->product_batch_id,
                        'quantity' => 1,
                        'refund_price' => $it->unit_price,
                        'subtotal' => $retAmt,
                    ]);
                }
            });

            $this->command?->info("Berhasil membuat {$remaining} transaksi hari ini ({$todayStr}) untuk tenant #{$tenant->id}.");
        }
    }
}
