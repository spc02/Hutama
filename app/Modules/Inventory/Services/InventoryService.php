<?php

namespace App\Modules\Inventory\Services;

use App\Core\Exceptions\CrossTenantAccessException;
use App\Core\Support\TenantContext;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Product\Models\Product;
use Exception;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Deduct stock using FEFO (First Expired First Out).
     * Automatically consumes batches closest to expiration first.
     */
    public function deductStockFefo(
        Product $product,
        float $quantity,
        string $referenceType,
        int $referenceId,
        ?int $branchId = null,
        ?string $notes = null
    ): array {
        return DB::transaction(function () use ($product, $quantity, $referenceType, $referenceId, $branchId, $notes) {
            $branchId = $branchId ?? TenantContext::getBranchId();
            $tenantId = $product->tenant_id;
            $userId = auth()->id();

            // Lock and fetch available active batches ordered by earliest expiration date
            $batches = ProductBatch::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->where('status', 'active')
                ->where('current_stock', '>', 0)
                ->where('expired_date', '>=', now()->toDateString()) // Do not dispense expired medicine
                ->orderBy('expired_date', 'asc')
                ->lockForUpdate()
                ->get();

            $totalAvailable = $batches->sum('current_stock');
            if ($totalAvailable < $quantity) {
                throw new Exception(sprintf(
                    'Stok obat "%s" tidak mencukupi untuk dikeluarkan. Diminta: %s, Tersedia: %s.',
                    $product->name,
                    $quantity,
                    $totalAvailable
                ));
            }

            $remainingToDeduct = $quantity;
            $consumedBatches = [];

            foreach ($batches as $batch) {
                if ($remainingToDeduct <= 0) {
                    break;
                }

                $qtyFromBatch = min($batch->current_stock, $remainingToDeduct);
                $beforeStock = $batch->current_stock;
                $afterStock = $beforeStock - $qtyFromBatch;

                // Update batch stock
                $batch->current_stock = $afterStock;
                if ($afterStock <= 0) {
                    $batch->status = 'empty';
                }
                $batch->save();

                // Record atomic stock movement ledger
                StockMovement::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'product_batch_id' => $batch->id,
                    'movement_type' => 'out',
                    'quantity_in' => 0,
                    'quantity_out' => $qtyFromBatch,
                    'before_stock' => $beforeStock,
                    'after_stock' => $afterStock,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'user_id' => $userId,
                    'notes' => $notes ?? sprintf('Pengeluaran stok FEFO [Batch: %s, Exp: %s]', $batch->batch_number, $batch->expired_date->format('d/m/Y')),
                ]);

                $consumedBatches[] = [
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'expired_date' => $batch->expired_date->format('Y-m-d'),
                    'quantity' => $qtyFromBatch,
                    'buy_price' => $batch->buy_price,
                ];

                $remainingToDeduct -= $qtyFromBatch;
            }

            return $consumedBatches;
        });
    }

    /**
     * Add incoming stock (e.g. from purchase invoice / goods receipt).
     */
    public function addStock(
        Product $product,
        string $batchNumber,
        string $expiredDate,
        float $quantity,
        float $buyPrice,
        string $referenceType,
        int $referenceId,
        ?int $branchId = null,
        ?string $notes = null
    ): ProductBatch {
        return DB::transaction(function () use ($product, $batchNumber, $expiredDate, $quantity, $buyPrice, $referenceType, $referenceId, $branchId, $notes) {
            $branchId = $branchId ?? TenantContext::getBranchId();
            $tenantId = $product->tenant_id;
            $userId = auth()->id();

            // Check if batch already exists in this branch
            $batch = ProductBatch::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->where('batch_number', $batchNumber)
                ->lockForUpdate()
                ->first();

            if ($batch) {
                $beforeStock = $batch->current_stock;
                $afterStock = $beforeStock + $quantity;
                $batch->current_stock = $afterStock;
                $batch->buy_price = $buyPrice;
                $batch->status = 'active';
                $batch->save();
            } else {
                $beforeStock = 0;
                $afterStock = $quantity;
                $batch = ProductBatch::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'batch_number' => $batchNumber,
                    'expired_date' => $expiredDate,
                    'buy_price' => $buyPrice,
                    'initial_stock' => $quantity,
                    'current_stock' => $afterStock,
                    'status' => 'active',
                ]);
            }

            // Update master product buy price if needed
            $product->update(['buy_price' => $buyPrice]);

            // Record movement
            StockMovement::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'product_batch_id' => $batch->id,
                'movement_type' => 'in',
                'quantity_in' => $quantity,
                'quantity_out' => 0,
                'before_stock' => $beforeStock,
                'after_stock' => $afterStock,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'user_id' => $userId,
                'notes' => $notes ?? sprintf('Penerimaan stok [Batch: %s]', $batchNumber),
            ]);

            return $batch;
        });
    }
}
