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
        $groupedItems = [];

        foreach ($itemsInput as $item) {
            $productId = (int) $item['product_id'];
            $qty = (float) $item['quantity'];
            $price = (float) $item['buy_price'];

            if (isset($groupedItems[$productId])) {
                $groupedItems[$productId]['quantity_ordered'] += $qty;
                $groupedItems[$productId]['buy_price'] = $price;
                $groupedItems[$productId]['subtotal'] = $groupedItems[$productId]['quantity_ordered'] * $price;
            } else {
                $product = Product::findOrFail($productId);
                $groupedItems[$productId] = [
                    'product_id' => $product->id,
                    'unit_id' => $product->base_unit_id,
                    'quantity_ordered' => $qty,
                    'quantity_received' => 0,
                    'buy_price' => $price,
                    'discount_percentage' => 0,
                    'subtotal' => $qty * $price,
                ];
            }
        }

        $orderItems = array_values($groupedItems);
        $subtotal = array_sum(array_column($orderItems, 'subtotal'));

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
