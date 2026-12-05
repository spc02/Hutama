<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Services\PurchaseOrderService;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseInvoiceDetailEditTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    private Branch $branch;

    private Branch $otherBranch;

    private PurchaseInvoice $invoice;

    private PurchaseInvoiceItem $item;

    private ProductBatch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Invoice Test',
            'slug' => 'apotek-invoice-test',
            'email' => 'inv@test.id',
            'status' => 'active',
        ]);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-1',
            'name' => 'Cabang 1',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->otherBranch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-2',
            'name' => 'Cabang 2',
            'is_main' => false,
            'is_active' => true,
        ]);

        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Owner Inv',
            'email' => 'inv@test.id',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SUP-1',
            'name' => 'PT PBF Test',
            'is_active' => true,
        ]);

        $unit = ProductUnit::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BOX',
            'name' => 'Box',
        ]);

        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'base_unit_id' => $unit->id,
            'code' => 'OBT-INV-1',
            'name' => 'Amoxicillin Box',
            'buy_price' => 45000,
            'sell_price' => 60000,
            'min_stock' => 2,
            'is_active' => true,
        ]);

        $this->invoice = PurchaseInvoice::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'receiving_location' => 'Gudang Utama',
            'supplier_id' => $supplier->id,
            'invoice_number' => 'PB-TST-0001',
            'supplier_invoice_number' => 'FKT-OLD-01',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'payment_type' => 'kredit',
            'payment_term_days' => 30,
            'subtotal' => 450000,
            'grand_total' => 450000,
            'amount_paid' => 0,
            'balance_due' => 450000,
            'payment_status' => 'unpaid',
            'user_id' => $this->owner->id,
        ]);

        $this->item = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $this->invoice->id,
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'conversion_factor' => 1,
            'batch_number' => 'BATCH-OLD',
            'expired_date' => '2028-01-01',
            'quantity' => 10,
            'base_quantity' => 10,
            'buy_price' => 45000,
            'hpp_per_base_unit' => 45000,
            'hpp_acquisition' => 45000,
            'subtotal' => 450000,
        ]);

        $this->batch = ProductBatch::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'product_id' => $product->id,
            'batch_number' => 'BATCH-OLD',
            'expired_date' => '2028-01-01',
            'buy_price' => 45000,
            'initial_stock' => 10,
            'current_stock' => 10,
            'status' => 'active',
        ]);
    }

    public function test_can_view_and_edit_purchase_invoice_details_and_sync_batch(): void
    {
        $this->actingAs($this->owner)
            ->get(route('purchasing.invoices.show', $this->invoice))
            ->assertOk()
            ->assertSee('PB-TST-0001')
            ->assertSee('Amoxicillin Box')
            ->assertSee('BATCH-OLD');

        $this->actingAs($this->owner)
            ->put(route('purchasing.invoices.update', $this->invoice), [
                'supplier_invoice_number' => 'FKT-NEW-99',
                'invoice_date' => '2026-12-02',
                'due_date' => '2027-01-05',
                'receiving_location' => 'Pelayanan',
                'notes' => 'Revisi nomor faktur PBF',
                'items' => [
                    [
                        'id' => $this->item->id,
                        'batch_number' => 'BATCH-NEW',
                        'expired_date' => '2028-06-30',
                        'buy_price' => 50000,
                        'product_buy_price' => 50000,
                        'product_sell_price' => 70000,
                    ],
                ],
            ])
            ->assertRedirect(route('purchasing.invoices.show', $this->invoice));

        $this->invoice->refresh();
        $this->item->refresh();
        $this->batch->refresh();
        $product = Product::withoutGlobalScopes()->find($this->item->product_id);

        $this->assertSame('FKT-NEW-99', $this->invoice->supplier_invoice_number);
        $this->assertSame('Pelayanan', $this->invoice->receiving_location);
        $this->assertSame('BATCH-NEW', $this->item->batch_number);
        $this->assertSame('BATCH-NEW', $this->batch->batch_number);
        $this->assertSame('2028-06-30', $this->batch->expired_date->toDateString());
        $this->assertSame(500000.0, (float) $this->invoice->grand_total);
        $this->assertSame(50000.0, (float) $product->buy_price);
        $this->assertSame(70000.0, (float) $product->sell_price);
        $this->assertSame(40.0, (float) $product->margin_percentage);

        $this->actingAs($this->owner)
            ->getJson(route('purchasing.products.history', $product))
            ->assertOk()
            ->assertJsonPath('history.0.buy_price', 50000);
    }

    public function test_po_merges_duplicate_products_and_supports_status_toggle(): void
    {
        $service = app(PurchaseOrderService::class);
        $po = $service->createOrder(
            $this->tenant->id,
            $this->branch->id,
            $this->owner->id,
            $this->invoice->supplier_id,
            now()->toDateString(),
            null,
            null,
            [
                ['product_id' => $this->item->product_id, 'quantity' => 30, 'buy_price' => 45000],
                ['product_id' => $this->item->product_id, 'quantity' => 30, 'buy_price' => 45000],
            ]
        );

        $this->assertSame(1, $po->items()->count());
        $this->assertSame(60.0, (float) $po->items()->first()->quantity_ordered);

        $this->actingAs($this->owner)
            ->get(route('purchasing.orders', ['status' => 'baru_dibuat']))
            ->assertOk()
            ->assertSee($po->po_number);

        $this->actingAs($this->owner)
            ->patch(route('purchasing.orders.status', $po), ['status' => 'received_partial'])
            ->assertRedirect();

        $this->assertSame('received_partial', $po->fresh()->status);

        $this->actingAs($this->owner)
            ->get(route('purchasing.orders', ['status' => 'diproses']))
            ->assertOk()
            ->assertSee($po->po_number);
    }
}
