<?php

namespace App\Modules\Inventory\Services;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Modules\Inventory\Models\BranchTransfer;
use App\Modules\Inventory\Models\BranchTransferItem;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class TransferService
{
    /**
     * Create inter-branch transfer request & deduct stock from source branch.
     */
    public function createTransfer(array $data, int $userId): BranchTransfer
    {
        return DB::transaction(function () use ($data, $userId) {
            $tenantId = TenantContext::getTenantId();
            $fromBranchId = (int) $data['from_branch_id'];
            $toBranchId = (int) $data['to_branch_id'];

            if ($fromBranchId === $toBranchId) {
                throw new BusinessRuleException('Cabang asal dan cabang tujuan tidak boleh sama.');
            }

            $transferNumber = DocumentNumberGenerator::generate('branch_transfer', $tenantId, $fromBranchId, 'TRF');

            $transfer = BranchTransfer::create([
                'tenant_id' => $tenantId,
                'transfer_number' => $transferNumber,
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $toBranchId,
                'transfer_date' => $data['transfer_date'] ?? now()->toDateString(),
                'user_id' => $userId,
                'status' => 'in_transit',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $itemData) {
                $batchId = (int) $itemData['product_batch_id'];
                $qty = (float) $itemData['quantity'];

                if ($qty <= 0) {
                    continue;
                }

                $sourceBatch = ProductBatch::where('tenant_id', $tenantId)
                    ->where('branch_id', $fromBranchId)
                    ->where('id', $batchId)
                    ->lockForUpdate()
                    ->first();

                if (! $sourceBatch) {
                    throw new BusinessRuleException("Batch obat ID #{$batchId} tidak ditemukan di cabang pengirim.");
                }

                if ($sourceBatch->current_stock < $qty) {
                    throw new BusinessRuleException("Stok batch '{$sourceBatch->batch_number}' tidak mencukupi (Tersedia: {$sourceBatch->current_stock}, Diminta: {$qty}).");
                }

                // Deduct from source branch batch
                $beforeStock = $sourceBatch->current_stock;
                $sourceBatch->decrement('current_stock', $qty);
                $afterStock = $sourceBatch->fresh()->current_stock;

                // Record stock movement out in source branch
                StockMovement::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $fromBranchId,
                    'product_id' => $sourceBatch->product_id,
                    'product_batch_id' => $sourceBatch->id,
                    'movement_type' => 'out',
                    'quantity_in' => 0,
                    'quantity_out' => $qty,
                    'before_stock' => $beforeStock,
                    'after_stock' => $afterStock,
                    'reference_type' => 'BranchTransferOut',
                    'reference_id' => $transfer->id,
                    'user_id' => $userId,
                    'notes' => "Transfer Keluar ke Cabang #{$toBranchId} (No: {$transfer->transfer_number})",
                ]);

                // Create transfer item
                BranchTransferItem::create([
                    'branch_transfer_id' => $transfer->id,
                    'product_id' => $sourceBatch->product_id,
                    'product_batch_id' => $sourceBatch->id,
                    'quantity' => $qty,
                    'received_quantity' => 0,
                ]);
            }

            return $transfer;
        });
    }

    /**
     * Accept & receive transferred items at destination branch.
     */
    public function receiveTransfer(BranchTransfer $transfer, int $receiverId, ?array $receivedItems = null): BranchTransfer
    {
        return DB::transaction(function () use ($transfer, $receiverId, $receivedItems) {
            $transfer = BranchTransfer::withoutGlobalScopes()
                ->where('tenant_id', $transfer->tenant_id)
                ->lockForUpdate()
                ->findOrFail($transfer->id);

            if ($transfer->status === 'received') {
                throw new BusinessRuleException('Surat transfer ini sudah pernah diterima sebelumnya.');
            }

            $tenantId = $transfer->tenant_id;
            $toBranchId = $transfer->to_branch_id;

            $transfer->load('items.batch');

            foreach ($transfer->items as $index => $item) {
                $sourceBatch = $item->batch;
                $receivedQty = isset($receivedItems[$item->id])
                    ? (float) $receivedItems[$item->id]
                    : (float) $item->quantity;

                if ($receivedQty <= 0) {
                    continue;
                }

                $item->update(['received_quantity' => $receivedQty]);

                // Find or create matching batch in destination branch
                $destBatch = ProductBatch::withoutGlobalScopes()->where('tenant_id', $tenantId)
                    ->where('branch_id', $toBranchId)
                    ->where('product_id', $item->product_id)
                    ->where('batch_number', $sourceBatch->batch_number)
                    ->lockForUpdate()
                    ->first();

                if ($destBatch) {
                    $beforeStock = $destBatch->current_stock;
                    $destBatch->increment('current_stock', $receivedQty);
                    $afterStock = $destBatch->fresh()->current_stock;
                    $targetBatchId = $destBatch->id;
                } else {
                    $newBatch = ProductBatch::withoutGlobalScopes()->create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $toBranchId,
                        'product_id' => $item->product_id,
                        'batch_number' => $sourceBatch->batch_number,
                        'expired_date' => $sourceBatch->expired_date,
                        'buy_price' => $sourceBatch->buy_price,
                        'initial_stock' => $receivedQty,
                        'current_stock' => $receivedQty,
                        'status' => 'active',
                    ]);
                    $beforeStock = 0;
                    $afterStock = $receivedQty;
                    $targetBatchId = $newBatch->id;
                }

                // Record stock movement in destination branch
                StockMovement::withoutGlobalScopes()->create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $toBranchId,
                    'product_id' => $item->product_id,
                    'product_batch_id' => $targetBatchId,
                    'movement_type' => 'in',
                    'quantity_in' => $receivedQty,
                    'quantity_out' => 0,
                    'before_stock' => $beforeStock,
                    'after_stock' => $afterStock,
                    'reference_type' => 'BranchTransferIn',
                    'reference_id' => $transfer->id,
                    'user_id' => $receiverId,
                    'notes' => "Terima Transfer dari Cabang #{$transfer->from_branch_id} (No: {$transfer->transfer_number})",
                ]);
            }

            $transfer->update([
                'status' => 'received',
                'received_by' => $receiverId,
                'received_at' => now(),
            ]);

            return $transfer;
        });
    }
}
