<?php

namespace App\Modules\Purchasing\Services;

use App\Core\Support\DocumentNumberGenerator;
use App\Modules\Product\Models\Product;
use App\Modules\Purchasing\Models\PurchaseOrder;

class PurchaseOrderService
{
    /**
     * Create a Purchase Order along with all line items.
     *
     * @param  array<int, array<string, mixed>>  $itemsInput
     */
    public function createOrder(
        int $tenantId,
        int $branchId,
        int $userId,
        int $supplierId,
        string $orderDate,
        ?string $expectedDeliveryDate,
        ?string $notes,
        array $itemsInput
    ): PurchaseOrder {
        $poNumber = DocumentNumberGenerator::generate('po', $tenantId, $branchId, 'PO');

        $subtotal = 0;
        $orderItems = [];

        foreach ($itemsInput as $item) {
            $product = Product::findOrFail($item['product_id']);
            $qty = (float) $item['quantity'];
            $price = (float) $item['buy_price'];
            $lineTotal = $qty * $price;
            $subtotal += $lineTotal;

            $orderItems[] = [
                'product_id' => $product->id,
                'unit_id' => $product->base_unit_id,
                'quantity_ordered' => $qty,
                'quantity_received' => 0,
                'buy_price' => $price,
                'discount_percentage' => 0,
                'subtotal' => $lineTotal,
            ];
        }

        $po = PurchaseOrder::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'supplier_id' => $supplierId,
            'po_number' => $poNumber,
            'order_date' => $orderDate,
            'expected_delivery_date' => $expectedDeliveryDate,
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => $subtotal,
            'status' => 'sent',
            'user_id' => $userId,
            'notes' => $notes,
        ]);

        foreach ($orderItems as $oItem) {
            $po->items()->create($oItem);
        }

        return $po;
    }
}
