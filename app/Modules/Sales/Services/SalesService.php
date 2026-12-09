<?php

namespace App\Modules\Sales\Services;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\AuditLog\Models\ActivityLog;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\WorkShift;
use App\Modules\HR\Models\HrAttendance;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\PrescriptionItem;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Sales\Models\SaleReceivablePayment;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Sales\Models\SaleReturnItem;
use App\Modules\Sales\Models\Voucher;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Support\Facades\DB;

class SalesService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected AccountingService $accountingService
    ) {}

    /**
     * Process checkout in POS Kasir atomically with FEFO and double-entry accounting.
     */
    public function checkout(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $user = auth()->user();
            $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
            $branchId = TenantContext::getBranchId();

            if (! $branchId || ! $tenantId) {
                $branch = TenantContext::getBranch() ?? Branch::where('is_active', true)->first();
                $branchId = $branchId ?? $branch?->id;
                $tenantId = $tenantId ?? $branch->tenant_id ?? Tenant::value('id');
            }

            if (! $branchId) {
                throw new BusinessRuleException('Cabang aktif belum dipilih.');
            }

            // Optional active cashier shift by default; enforced only when branch setting pos_require_open_shift = '1'
            $requireOpenShift = PharmacySetting::getValue($tenantId, 'pos_require_open_shift', $branchId, '0') === '1';
            $shift = CashierShift::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('user_id', $user->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->latest()
                ->first();

            if ($requireOpenShift && ! $shift) {
                throw new BusinessRuleException('Anda wajib membuka Shift Kasir terlebih dahulu sebelum melakukan transaksi POS.');
            }

            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new BusinessRuleException('Keranjang transaksi kasir tidak boleh kosong.');
            }

            $subtotal = 0;
            $totalCost = 0;
            $preparedSaleItems = [];
            $canOverridePrice = AccessControlService::can($user, 'sales.price_override');
            $canApplyDiscount = AccessControlService::can($user, 'sales.discount') || (($data['sale_type'] ?? 'regular') === 'prescription');
            $priceOverrides = [];

            // Generate invoice number
            $invoiceNumber = DocumentNumberGenerator::generate('sale', $tenantId, $branchId, 'INV');

            foreach ($items as $item) {
                $product = Product::where('tenant_id', $tenantId)->findOrFail($item['product_id']);
                $qty = (float) $item['quantity'];
                $defaultUnitPrice = (float) $product->sell_price;
                $unitPrice = $defaultUnitPrice;
                $allowItemPrice = $canOverridePrice || (($data['sale_type'] ?? 'regular') === 'prescription');

                if ($allowItemPrice && array_key_exists('unit_price', $item) && $item['unit_price'] !== null && $item['unit_price'] !== '') {
                    $requestedPrice = (float) $item['unit_price'];
                    if ($requestedPrice < 0) {
                        throw new BusinessRuleException("Harga satuan untuk {$product->name} tidak boleh negatif.");
                    }
                    if (abs($requestedPrice - $defaultUnitPrice) > 0.001) {
                        $priceOverrides[] = [
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'normal_price' => $defaultUnitPrice,
                            'override_price' => $requestedPrice,
                        ];
                    }
                    $unitPrice = $requestedPrice;
                }

                $rawItemDiscount = (float) ($item['discount_amount'] ?? 0);
                if ($rawItemDiscount < 0) {
                    throw new BusinessRuleException("Diskon item untuk {$product->name} tidak boleh negatif.");
                }
                $discountAmount = $canApplyDiscount ? $rawItemDiscount : 0.0;
                $grossLine = $qty * $unitPrice;
                if ($discountAmount > $grossLine + 0.01) {
                    throw new BusinessRuleException("Diskon item untuk {$product->name} tidak boleh melebihi subtotal item.");
                }
                $lineSubtotal = $grossLine - $discountAmount;

                // 1. Deduct stock using FEFO (First Expired First Out)
                $consumedBatches = $this->inventoryService->deductStockFefo(
                    product: $product,
                    quantity: $qty,
                    referenceType: 'Sale',
                    referenceId: 0, // will link after sale created
                    branchId: $branchId,
                    notes: "Penjualan POS Faktur: {$invoiceNumber}"
                );

                $batchCost = 0;
                foreach ($consumedBatches as $cb) {
                    $batchCost += ($cb['quantity'] * $cb['buy_price']);
                }

                $subtotal += $lineSubtotal;
                $totalCost += $batchCost;

                $preparedSaleItems[] = [
                    'product_id' => $product->id,
                    'product_batch_id' => $consumedBatches[0]['batch_id'] ?? null,
                    'unit_id' => $product->base_unit_id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'cost_price' => $qty > 0 ? ($batchCost / $qty) : 0,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $extraFee = max(0.0, (float) ($data['extra_fee'] ?? 0));
            $subtotal += $extraFee;

            $rawManualDiscount = (float) ($data['discount_amount'] ?? 0);
            if ($rawManualDiscount < 0) {
                throw new BusinessRuleException('Diskon faktur tidak boleh negatif.');
            }
            $manualDiscount = $canApplyDiscount ? $rawManualDiscount : 0.0;
            if ($manualDiscount > $subtotal + 0.01) {
                throw new BusinessRuleException('Diskon faktur tidak boleh melebihi subtotal.');
            }
            $voucherCode = trim((string) ($data['voucher_code'] ?? ''));
            $appliedVoucher = null;
            $voucherDiscount = 0.0;

            if ($voucherCode !== '') {
                $voucherResult = $this->resolveVoucher($voucherCode, $subtotal, $tenantId, true);
                $appliedVoucher = $voucherResult['voucher'];
                $voucherDiscount = $voucherResult['discount'];
            }

            $discountAmount = min($subtotal, max(0, $manualDiscount + $voucherDiscount));
            $ppnRate = max(0.0, (float) (PharmacySetting::getValue($tenantId, 'sales_ppn_rate', $branchId, '0') ?? 0));
            $taxableBase = max(0.0, $subtotal - $discountAmount);
            $taxAmount = round($taxableBase * ($ppnRate / 100), 2);
            $grandTotal = max(0, $taxableBase + $taxAmount);
            $paymentMethod = $data['payment_method'] ?? 'cash';
            $paymentDetails = [];
            $dueDate = null;
            $balanceDue = 0.0;
            $paymentStatus = 'paid';

            if ($paymentMethod === 'credit') {
                if (empty($data['customer_id'])) {
                    throw new BusinessRuleException('Transaksi Piutang / Tempo wajib memilih Pelanggan atau Pasien.');
                }
                $amountPaid = min($grandTotal, max(0, (float) ($data['amount_paid'] ?? 0)));
                $changeDue = 0.0;
                $balanceDue = max(0, round($grandTotal - $amountPaid, 2));
                $paymentStatus = $balanceDue <= 0 ? 'paid' : ($amountPaid > 0 ? 'partial' : 'unpaid');
                $dueDate = ! empty($data['due_date']) ? $data['due_date'] : now()->addDays(30)->toDateString();
            } elseif ($paymentMethod === 'split') {
                $rawDetails = $data['payment_details'] ?? [];
                foreach ($rawDetails as $row) {
                    $amt = (float) ($row['amount'] ?? 0);
                    $mtd = $row['method'] ?? 'cash';
                    if ($amt > 0) {
                        $paymentDetails[] = ['method' => $mtd, 'amount' => $amt];
                    }
                }
                if (count($paymentDetails) < 1) {
                    throw new BusinessRuleException('Rincian metode pembayaran split wajib diisi minimal 1 metode.');
                }
                $amountPaid = array_sum(array_column($paymentDetails, 'amount'));
                if ($amountPaid + 0.01 < $grandTotal) {
                    throw new BusinessRuleException('Total nominal split payment (Rp '.number_format($amountPaid, 0, ',', '.').') kurang dari total tagihan.');
                }
                $changeDue = max(0, $amountPaid - $grandTotal);
            } else {
                $amountPaid = (float) ($data['amount_paid'] ?? $grandTotal);
                if ($amountPaid + 0.01 < $grandTotal) {
                    throw new BusinessRuleException('Uang diterima kurang dari total tagihan.');
                }
                $changeDue = max(0, $amountPaid - $grandTotal);
            }

            // 2. Create Sale Record (3-layer staff & actual shift resolution)
            $activeAttendance = HrAttendance::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->whereDate('attendance_date', now()->toDateString())
                ->whereNotNull('clock_in')
                ->whereNull('clock_out')
                ->with('employee:id,name')
                ->latest('clock_in')
                ->first();

            $explicitStaff = ! empty($data['staff_name']) ? trim((string) $data['staff_name']) : null;
            $staffName = $explicitStaff ?: ($activeAttendance?->employee?->name ?? ($shift?->staff_name ?: null));
            $workShiftName = $activeAttendance?->shift_name ?? ($shift?->shift_name ?: null);

            if (! $workShiftName) {
                $nowTime = now()->format('H:i');
                $matchedWs = WorkShift::ensureDefaults($tenantId)->where('is_active', true)->first(function ($ws) use ($nowTime) {
                    return $ws->start_time <= $ws->end_time
                        ? ($nowTime >= $ws->start_time && $nowTime < $ws->end_time)
                        : ($nowTime >= $ws->start_time || $nowTime < $ws->end_time);
                });
                $workShiftName = $matchedWs?->label;
            }

            $sale = Sale::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'cashier_shift_id' => $shift?->id,
                'user_id' => $user->id,
                'staff_name' => $staffName,
                'work_shift_name' => $workShiftName,
                'customer_id' => ! empty($data['customer_id']) ? $data['customer_id'] : null,
                'prescription_id' => ! empty($data['prescription_id']) ? $data['prescription_id'] : null,
                'invoice_number' => $invoiceNumber,
                'sale_date' => now(),
                'sale_type' => $data['sale_type'] ?? 'regular',
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'change_due' => $changeDue,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'due_date' => $dueDate,
                'balance_due' => $balanceDue,
                'payment_details' => ! empty($paymentDetails) ? $paymentDetails : null,
                'voucher_code' => $appliedVoucher?->code,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
            ]);

            if ($appliedVoucher) {
                $appliedVoucher->increment('usage_count');
            }

            if ($paymentMethod === 'credit' && $amountPaid > 0) {
                SaleReceivablePayment::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'sale_id' => $sale->id,
                    'user_id' => $user->id,
                    'payment_date' => now()->toDateString(),
                    'amount' => $amountPaid,
                    'payment_method' => 'cash',
                    'notes' => 'Uang muka (DP) transaksi POS',
                ]);
            }

            // Save items
            foreach ($preparedSaleItems as $psi) {
                $psi['sale_id'] = $sale->id;
                SaleItem::create($psi);
            }

            if (! empty($data['prescription_id'])) {
                $rx = Prescription::where('tenant_id', $tenantId)->find($data['prescription_id']);
                if ($rx) {
                    $rx->update([
                        'status' => 'completed',
                        'validated_at' => $rx->validated_at ?? now(),
                    ]);
                    foreach ($preparedSaleItems as $psi) {
                        PrescriptionItem::where('prescription_id', $rx->id)
                            ->where('product_id', $psi['product_id'])
                            ->where('quantity_dispensed', '<=', 0)
                            ->update(['quantity_dispensed' => $psi['quantity']]);
                    }
                }
            }

            if (! empty($priceOverrides)) {
                ActivityLog::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'user_id' => $user->id,
                    'module' => 'Sales',
                    'action' => 'price_override',
                    'description' => sprintf('Override harga jual pada faktur %s oleh %s', $sale->invoice_number, $user->name),
                    'subject_type' => Sale::class,
                    'subject_id' => $sale->id,
                    'properties' => [
                        'invoice_number' => $sale->invoice_number,
                        'overrides' => $priceOverrides,
                    ],
                ]);
            }

            // Update cashier shift cash in & post double-entry journal
            $revenueAccount = $sale->sale_type === 'prescription' ? '4-1002' : '4-1001';
            $journalLines = [];

            if ($paymentMethod === 'credit') {
                if ($shift && $amountPaid > 0) {
                    $shift->increment('cash_in', $amountPaid);
                    $shift->increment('expected_cash', $amountPaid);
                }
                if ($amountPaid > 0) {
                    $journalLines[] = ['account_code' => '1-1001', 'debit' => $amountPaid, 'credit' => 0, 'memo' => "DP Penjualan Piutang {$sale->invoice_number}"];
                }
                if ($balanceDue > 0) {
                    $journalLines[] = ['account_code' => '1-1003', 'debit' => $balanceDue, 'credit' => 0, 'memo' => "Piutang Pelanggan {$sale->invoice_number}"];
                }
                $journalLines[] = ['account_code' => $revenueAccount, 'debit' => 0, 'credit' => $grandTotal, 'memo' => "Pendapatan Penjualan Piutang {$sale->invoice_number}"];
            } elseif ($paymentMethod === 'split') {
                $cashSum = 0.0;
                foreach ($paymentDetails as $pd) {
                    if ($pd['method'] === 'cash') {
                        $cashSum += $pd['amount'];
                    }
                }
                $netCash = min($grandTotal, max(0, $cashSum - $changeDue));
                $netBank = max(0, round($grandTotal - $netCash, 2));
                if ($shift && $netCash > 0) {
                    $shift->increment('cash_in', $netCash);
                    $shift->increment('expected_cash', $netCash);
                }
                if ($netCash > 0) {
                    $journalLines[] = ['account_code' => '1-1001', 'debit' => $netCash, 'credit' => 0, 'memo' => "Split Kas Tunai {$sale->invoice_number}"];
                }
                if ($netBank > 0) {
                    $journalLines[] = ['account_code' => '1-1002', 'debit' => $netBank, 'credit' => 0, 'memo' => "Split Non-Tunai {$sale->invoice_number}"];
                }
                $journalLines[] = ['account_code' => $revenueAccount, 'debit' => 0, 'credit' => $grandTotal, 'memo' => "Pendapatan Penjualan Split {$sale->invoice_number}"];
            } else {
                if ($shift && $sale->payment_method === 'cash') {
                    $shift->increment('cash_in', $grandTotal);
                    $shift->increment('expected_cash', $grandTotal);
                }
                $cashAccount = match ($sale->payment_method) {
                    'cash' => '1-1001',
                    'qris', 'debit', 'transfer' => '1-1002',
                    default => '1-1001',
                };
                $journalLines[] = ['account_code' => $cashAccount, 'debit' => $grandTotal, 'credit' => 0, 'memo' => "Penerimaan Kas {$sale->invoice_number}"];
                $journalLines[] = ['account_code' => $revenueAccount, 'debit' => 0, 'credit' => $grandTotal, 'memo' => "Pendapatan Penjualan {$sale->invoice_number}"];
            }

            // HPP vs Pengurangan Persediaan
            if ($totalCost > 0) {
                $journalLines[] = ['account_code' => '5-1001', 'debit' => $totalCost, 'credit' => 0, 'memo' => "HPP Penjualan {$sale->invoice_number}"];
                $journalLines[] = ['account_code' => '1-1004', 'debit' => 0, 'credit' => $totalCost, 'memo' => "Pengurangan Persediaan Obat {$sale->invoice_number}"];
            }

            $this->accountingService->postJournal(
                description: "Penjualan Kasir POS [{$sale->invoice_number}]",
                lines: $journalLines,
                referenceType: 'Sale',
                referenceId: $sale->id,
                entryDate: now()->toDateString(),
                tenantId: $tenantId,
                branchId: $branchId
            );

            return $sale;
        });
    }

    /**
     * Process sale return with inventory restocking and accounting entry.
     */
    public function processReturn(array $data, int $userId): SaleReturn
    {
        return DB::transaction(function () use ($data, $userId) {
            $tenantId = TenantContext::getTenantId();
            $branchId = TenantContext::getBranchId();

            $sale = Sale::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->findOrFail($data['sale_id']);
            $returnNumber = DocumentNumberGenerator::generate('sale_return', $tenantId, $branchId, 'SRT');

            $items = collect($data['items'] ?? [])
                ->filter(fn (array $item): bool => (float) ($item['quantity'] ?? 0) > 0)
                ->values()
                ->all();
            if (empty($items)) {
                throw new BusinessRuleException('Pilih minimal satu item obat yang diretur dengan jumlah lebih dari 0.');
            }

            $totalRefund = 0;
            $totalCostRestored = 0;
            $preparedReturnItems = [];
            $queuedBySaleItem = [];

            foreach ($items as $item) {
                $saleItem = SaleItem::where('sale_id', $sale->id)
                    ->lockForUpdate()
                    ->findOrFail($item['sale_item_id']);
                $qty = (float) $item['quantity'];

                $alreadyReturned = (float) SaleReturnItem::where('sale_item_id', $saleItem->id)->sum('quantity');
                $queuedQty = (float) ($queuedBySaleItem[$saleItem->id] ?? 0);
                $remainingQty = max(0.0, (float) $saleItem->quantity - $alreadyReturned - $queuedQty);

                if ($qty <= 0 || $qty > $remainingQty + 0.0001) {
                    throw new BusinessRuleException("Jumlah retur melebihi sisa qty yang dapat diretur untuk item ID #{$saleItem->id}.");
                }

                $queuedBySaleItem[$saleItem->id] = $queuedQty + $qty;

                $perUnitDiscount = (float) $saleItem->quantity > 0
                    ? ((float) $saleItem->discount_amount / (float) $saleItem->quantity)
                    : 0.0;
                $refundPrice = max(0.0, round((float) $saleItem->unit_price - $perUnitDiscount, 2));
                $lineSubtotal = round($qty * $refundPrice, 2);
                $totalRefund += $lineSubtotal;

                // Restock back to the batch
                if ($saleItem->product_batch_id) {
                    $batch = ProductBatch::lockForUpdate()->find($saleItem->product_batch_id);
                    if ($batch) {
                        $beforeStock = $batch->current_stock;
                        $batch->increment('current_stock', $qty);
                        $afterStock = $batch->fresh()->current_stock;

                        StockMovement::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $branchId,
                            'product_id' => $saleItem->product_id,
                            'product_batch_id' => $batch->id,
                            'movement_type' => 'in',
                            'quantity_in' => $qty,
                            'quantity_out' => 0,
                            'before_stock' => $beforeStock,
                            'after_stock' => $afterStock,
                            'reference_type' => 'SaleReturn',
                            'reference_id' => $sale->id,
                            'user_id' => $userId,
                            'notes' => "Retur Penjualan Faktur: {$sale->invoice_number} (No: {$returnNumber})",
                        ]);

                        $totalCostRestored += ($qty * $saleItem->cost_price);
                    }
                }

                $preparedReturnItems[] = [
                    'sale_item_id' => $saleItem->id,
                    'product_id' => $saleItem->product_id,
                    'product_batch_id' => $saleItem->product_batch_id,
                    'quantity' => $qty,
                    'refund_price' => $refundPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $compensationType = $data['compensation_type'] ?? 'money';
            $exchangeNotes = $data['exchange_notes'] ?? null;
            $diffPayMethod = $data['difference_payment_method'] ?? ($data['refund_method'] ?? 'cash');
            $refundMethod = $compensationType === 'goods' ? 'exchange' : ($data['refund_method'] ?? 'cash');

            $replacementItemsInput = collect($data['replacement_items'] ?? [])
                ->filter(fn (array $item): bool => (float) ($item['quantity'] ?? 0) > 0)
                ->values();

            $preparedReplacementItems = [];
            $replacementTotal = 0.0;
            $totalCostIssued = 0.0;
            $canOverridePrice = AccessControlService::can(auth()->user(), 'sales.price_override');

            if ($compensationType === 'goods' && $replacementItemsInput->isNotEmpty()) {
                foreach ($replacementItemsInput as $repItem) {
                    $repProduct = Product::with('baseUnit')->where('tenant_id', $tenantId)->findOrFail($repItem['product_id']);
                    $repQty = (float) $repItem['quantity'];
                    $repPrice = (float) $repProduct->sell_price;

                    if ($canOverridePrice && array_key_exists('unit_price', $repItem) && $repItem['unit_price'] !== null && $repItem['unit_price'] !== '') {
                        $requestedPrice = (float) $repItem['unit_price'];
                        if ($requestedPrice < 0) {
                            throw new BusinessRuleException("Harga satuan pengganti untuk {$repProduct->name} tidak boleh negatif.");
                        }
                        $repPrice = $requestedPrice;
                    }
                    $repSubtotal = round($repQty * $repPrice, 2);

                    $consumedBatches = $this->inventoryService->deductStockFefo(
                        product: $repProduct,
                        quantity: $repQty,
                        referenceType: 'SaleReturnExchange',
                        referenceId: $sale->id,
                        branchId: $branchId,
                        notes: "Barang Pengganti Retur [{$returnNumber}]"
                    );

                    $repCost = 0.0;
                    foreach ($consumedBatches as $cb) {
                        $repCost += ($cb['quantity'] * $cb['buy_price']);
                    }

                    $replacementTotal += $repSubtotal;
                    $totalCostIssued += $repCost;

                    $preparedReplacementItems[] = [
                        'product_id' => $repProduct->id,
                        'product_name' => $repProduct->name,
                        'unit' => $repProduct->baseUnit->code ?? 'PCS',
                        'quantity' => $repQty,
                        'unit_price' => $repPrice,
                        'subtotal' => $repSubtotal,
                    ];
                }
            }

            $priceDifference = $compensationType === 'goods' && ! empty($preparedReplacementItems)
                ? round($replacementTotal - $totalRefund, 2)
                : 0.0;

            $previousRefundTotal = (float) SaleReturn::where('sale_id', $sale->id)->sum('total_amount');
            $maxRefundable = $sale->payment_method === 'credit'
                ? (float) $sale->amount_paid
                : min((float) $sale->grand_total, (float) $sale->amount_paid);
            $cashOutAmount = $compensationType === 'money'
                ? $totalRefund
                : ($priceDifference < 0 ? abs($priceDifference) : 0.0);

            if ($cashOutAmount > 0 && ($previousRefundTotal + $cashOutAmount > $maxRefundable + 0.01)) {
                throw new BusinessRuleException('Total refund melebihi nominal pembayaran faktur.');
            }

            $saleReturn = SaleReturn::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'sale_id' => $sale->id,
                'return_number' => $returnNumber,
                'return_date' => now(),
                'total_amount' => $totalRefund,
                'compensation_type' => $compensationType,
                'exchange_notes' => $exchangeNotes,
                'replacement_total' => $replacementTotal,
                'price_difference' => $priceDifference,
                'replacement_items' => ! empty($preparedReplacementItems) ? $preparedReplacementItems : null,
                'refund_method' => $refundMethod,
                'user_id' => $userId,
                'reason' => $data['reason'] ?? 'Retur obat dari pasien',
                'status' => 'approved',
            ]);

            foreach ($preparedReturnItems as $pItem) {
                $saleReturn->items()->create($pItem);
            }

            // Update Cashier Shift if active
            $shift = CashierShift::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('user_id', $userId)
                ->where('status', 'open')
                ->latest()
                ->first();

            if ($shift) {
                if ($compensationType === 'money' && $refundMethod === 'cash') {
                    $shift->increment('cash_out', $totalRefund);
                    $shift->decrement('expected_cash', $totalRefund);
                } elseif ($compensationType === 'goods' && $diffPayMethod === 'cash' && abs($priceDifference) > 0.01) {
                    if ($priceDifference > 0) {
                        $shift->increment('cash_in', $priceDifference);
                        $shift->increment('expected_cash', $priceDifference);
                    } else {
                        $shift->increment('cash_out', abs($priceDifference));
                        $shift->decrement('expected_cash', abs($priceDifference));
                    }
                }
            }

            // Accounting Double-Entry for Sale Return
            $journalLines = [];
            if ($compensationType === 'goods') {
                if ($totalCostRestored > 0) {
                    $journalLines[] = ['account_code' => '1-1004', 'debit' => $totalCostRestored, 'credit' => 0, 'memo' => "Stok Obat Masuk Retur {$saleReturn->return_number}"];
                    $journalLines[] = ['account_code' => '5-1001', 'debit' => 0, 'credit' => $totalCostRestored, 'memo' => "Penyesuaian HPP Retur {$saleReturn->return_number}"];
                }
                if ($totalCostIssued > 0) {
                    $journalLines[] = ['account_code' => '5-1001', 'debit' => $totalCostIssued, 'credit' => 0, 'memo' => "HPP Barang Pengganti {$saleReturn->return_number}"];
                    $journalLines[] = ['account_code' => '1-1004', 'debit' => 0, 'credit' => $totalCostIssued, 'memo' => "Stok Barang Pengganti Keluar {$saleReturn->return_number}"];
                }
                if (! empty($preparedReplacementItems)) {
                    $diffAccount = $diffPayMethod === 'cash' ? '1-1001' : '1-1002';
                    if ($totalRefund > 0) {
                        $journalLines[] = ['account_code' => '4-1001', 'debit' => $totalRefund, 'credit' => 0, 'memo' => "Retur Penjualan Tukar Barang {$saleReturn->return_number}"];
                    }
                    if ($replacementTotal > 0) {
                        $journalLines[] = ['account_code' => '4-1001', 'debit' => 0, 'credit' => $replacementTotal, 'memo' => "Penjualan Barang Pengganti {$saleReturn->return_number}"];
                    }
                    if ($priceDifference > 0.01) {
                        $journalLines[] = ['account_code' => $diffAccount, 'debit' => $priceDifference, 'credit' => 0, 'memo' => "Tambahan Bayar Tukar Barang {$saleReturn->return_number}"];
                    } elseif ($priceDifference < -0.01) {
                        $journalLines[] = ['account_code' => $diffAccount, 'debit' => 0, 'credit' => abs($priceDifference), 'memo' => "Kembalian Selisih Tukar Barang {$saleReturn->return_number}"];
                    }
                }
            } else {
                $cashAccount = $refundMethod === 'cash' ? '1-1001' : '1-1002';
                $journalLines = [
                    ['account_code' => '4-1001', 'debit' => $totalRefund, 'credit' => 0, 'memo' => "Retur Penjualan {$saleReturn->return_number}"],
                    ['account_code' => $cashAccount, 'debit' => 0, 'credit' => $totalRefund, 'memo' => "Pengembalian Kas {$saleReturn->return_number}"],
                ];

                if ($totalCostRestored > 0) {
                    $journalLines[] = ['account_code' => '1-1004', 'debit' => $totalCostRestored, 'credit' => 0, 'memo' => "Pengembalian Persediaan {$saleReturn->return_number}"];
                    $journalLines[] = ['account_code' => '5-1001', 'debit' => 0, 'credit' => $totalCostRestored, 'memo' => "Penyesuaian HPP {$saleReturn->return_number}"];
                }
            }

            if (! empty($journalLines)) {
                $this->accountingService->postJournal(
                    description: "Retur Penjualan Pasien [{$saleReturn->return_number}]".($compensationType === 'goods' ? ' (Tukar Barang)' : ''),
                    lines: $journalLines,
                    referenceType: 'SaleReturn',
                    referenceId: $saleReturn->id,
                    entryDate: now()->toDateString(),
                    tenantId: $tenantId,
                    branchId: $branchId
                );
            }

            return $saleReturn;
        });
    }

    /**
     * Validate and compute voucher discount cleanly for POS checkout & preview.
     */
    public function resolveVoucher(string $code, float $subtotal, int $tenantId, bool $lock = false): array
    {
        $cleanCode = strtoupper(trim($code));
        $query = Voucher::where('tenant_id', $tenantId)
            ->where('code', $cleanCode)
            ->where('is_active', true);

        if ($lock) {
            $query->lockForUpdate();
        }

        $voucher = $query->first();

        if (! $voucher) {
            throw new BusinessRuleException("Kode voucher '{$cleanCode}' tidak ditemukan atau sudah nonaktif.");
        }

        $today = now()->toDateString();
        if ($voucher->valid_until && $today > $voucher->valid_until->toDateString()) {
            throw new BusinessRuleException("Voucher '{$cleanCode}' sudah kadaluarsa.");
        }
        if ($voucher->max_usage !== null && (int) $voucher->usage_count >= (int) $voucher->max_usage) {
            throw new BusinessRuleException("Kuota penggunaan voucher '{$cleanCode}' sudah habis.");
        }
        if ($subtotal < (float) $voucher->min_purchase) {
            throw new BusinessRuleException("Minimal belanja untuk voucher '{$cleanCode}' adalah Rp ".number_format((float) $voucher->min_purchase, 0, ',', '.').'.');
        }

        $discount = $voucher->discount_type === 'percent'
            ? round($subtotal * ((float) $voucher->discount_value / 100), 2)
            : (float) $voucher->discount_value;

        return [
            'voucher' => $voucher,
            'discount' => min($subtotal, max(0, $discount)),
        ];
    }

    /**
     * Record customer receivable (piutang) installment/settlement with journal entry.
     */
    public function payReceivable(Sale $sale, array $data, int $userId): SaleReceivablePayment
    {
        return DB::transaction(function () use ($sale, $data, $userId) {
            $sale = Sale::where('tenant_id', $sale->tenant_id)->lockForUpdate()->findOrFail($sale->id);
            $amount = (float) ($data['amount'] ?? 0);
            if ($amount <= 0) {
                throw new BusinessRuleException('Nominal pembayaran piutang harus lebih dari 0.');
            }
            if ((float) $sale->balance_due <= 0) {
                throw new BusinessRuleException('Piutang faktur ini sudah lunas.');
            }
            if ($amount > (float) $sale->balance_due + 0.01) {
                throw new BusinessRuleException('Nominal bayar melebihi sisa piutang.');
            }

            $method = $data['payment_method'] ?? 'cash';
            $paymentDate = $data['payment_date'] ?? now()->toDateString();

            $payment = SaleReceivablePayment::create([
                'tenant_id' => $sale->tenant_id,
                'branch_id' => $sale->branch_id,
                'sale_id' => $sale->id,
                'user_id' => $userId,
                'payment_date' => $paymentDate,
                'amount' => $amount,
                'payment_method' => $method,
                'notes' => $data['notes'] ?? null,
            ]);

            $newBalance = max(0, round((float) $sale->balance_due - $amount, 2));
            $sale->update([
                'amount_paid' => (float) $sale->amount_paid + $amount,
                'balance_due' => $newBalance,
                'payment_status' => $newBalance <= 0.01 ? 'paid' : 'partial',
            ]);

            $cashAccount = $method === 'cash' ? '1-1001' : '1-1002';
            $this->accountingService->postJournal(
                description: "Pelunasan Piutang [{$sale->invoice_number}] (#{$payment->id})",
                lines: [
                    ['account_code' => $cashAccount, 'debit' => $amount, 'credit' => 0, 'memo' => "Penerimaan Piutang {$sale->invoice_number}"],
                    ['account_code' => '1-1003', 'debit' => 0, 'credit' => $amount, 'memo' => "Pengurangan Piutang {$sale->invoice_number}"],
                ],
                referenceType: 'SaleReceivablePayment',
                referenceId: $payment->id,
                entryDate: $paymentDate,
                tenantId: $sale->tenant_id,
                branchId: $sale->branch_id
            );

            return $payment;
        });
    }
}
