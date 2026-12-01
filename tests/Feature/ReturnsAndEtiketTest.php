<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnsAndEtiketTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected Branch $branch;

    protected User $user;

    protected Product $product;

    protected ProductBatch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Test',
            'slug' => 'apotek-test',
            'status' => 'active',
        ]);

        AccountingService::seedDefaultChartOfAccounts($this->tenant->id);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-01',
            'name' => 'Cabang Utama',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Kasir Test',
            'email' => 'kasir@test.com',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $cat = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $this->tenant->id, 'name' => 'Analgesik']);
        $unit = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $this->tenant->id, 'code' => 'STRIP', 'name' => 'Strip']);

        $this->product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'OBT-001',
            'name' => 'Paracetamol 500mg',
            'product_category_id' => $cat->id,
            'base_unit_id' => $unit->id,
            'buy_price' => 3000,
            'sell_price' => 5000,
            'min_stock' => 10,
        ]);

        $this->batch = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'product_id' => $this->product->id,
            'batch_number' => 'PCT-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 50,
            'current_stock' => 45,
            'status' => 'active',
        ]);
    }

    public function test_can_process_sale_return_and_restock_batch(): void
    {
        $this->actingAs($this->user);
        session(['active_branch_id' => $this->branch->id]);
        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);

        $shift = CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'shift_name' => 'Shift Pagi',
            'started_at' => now(),
            'starting_cash' => 100000,
            'cash_in' => 50000,
            'cash_out' => 0,
            'expected_cash' => 150000,
            'status' => 'open',
        ]);

        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'cashier_shift_id' => $shift->id,
            'user_id' => $this->user->id,
            'invoice_number' => 'INV/TEST/001',
            'sale_date' => now(),
            'sale_type' => 'otc',
            'subtotal' => 10000,
            'grand_total' => 10000,
            'amount_paid' => 10000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'product_batch_id' => $this->batch->id,
            'unit_id' => $this->product->base_unit_id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 10000,
        ]);

        $response = $this->post(route('sales.returns.store'), [
            'sale_id' => $sale->id,
            'refund_method' => 'cash',
            'reason' => 'Pasien salah beli',
            'items' => [
                [
                    'sale_item_id' => $saleItem->id,
                    'quantity' => 1,
                    'refund_price' => 5000,
                ],
            ],
        ]);

        $response->assertRedirect(route('sales.returns'));

        // Current stock was 45, returned 1 -> becomes 46
        $this->assertEquals(46, $this->batch->fresh()->current_stock);

        // Cash out on shift updated
        $this->assertEquals(5000, $shift->fresh()->cash_out);

        $this->assertDatabaseHas('sale_returns', [
            'tenant_id' => $this->tenant->id,
            'sale_id' => $sale->id,
            'compensation_type' => 'money',
            'total_amount' => 5000,
        ]);
    }

    public function test_can_process_sale_return_with_goods_exchange(): void
    {
        $this->actingAs($this->user);
        session(['active_branch_id' => $this->branch->id]);
        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);

        $shift = CashierShift::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'shift_name' => 'Pagi',
            'started_at' => now(),
            'starting_cash' => 100000,
            'current_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-EXCHANGE-001',
            'sale_date' => now(),
            'subtotal' => 10000,
            'grand_total' => 10000,
            'amount_paid' => 10000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'product_batch_id' => $this->batch->id,
            'unit_id' => $this->product->base_unit_id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 10000,
        ]);

        $response = $this->post(route('sales.returns.store'), [
            'sale_id' => $sale->id,
            'compensation_type' => 'goods',
            'exchange_notes' => 'Ditukar dengan batch baru langsung',
            'reason' => 'Pasien minta ganti barang sejenis',
            'items' => [
                [
                    'sale_item_id' => $saleItem->id,
                    'quantity' => 1,
                    'refund_price' => 5000,
                ],
            ],
        ]);

        $response->assertRedirect(route('sales.returns'));

        // Cash out must NOT be deducted because it is a goods exchange
        $this->assertEquals(0, $shift->fresh()->cash_out);

        $this->assertDatabaseHas('sale_returns', [
            'tenant_id' => $this->tenant->id,
            'sale_id' => $sale->id,
            'compensation_type' => 'goods',
            'exchange_notes' => 'Ditukar dengan batch baru langsung',
            'total_amount' => 5000,
        ]);
    }

    public function test_can_process_purchase_return_and_deduct_ap(): void
    {
        $this->actingAs($this->user);
        session(['active_branch_id' => $this->branch->id]);
        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);

        $supplier = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SUP-01',
            'name' => 'PT Kimia Farma',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        $invoice = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $this->user->id,
            'invoice_number' => 'FAK-PBF-001',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 60000,
            'grand_total' => 60000,
            'amount_paid' => 0,
            'balance_due' => 60000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        $invoiceItem = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $invoice->id,
            'product_id' => $this->product->id,
            'unit_id' => $this->product->base_unit_id,
            'conversion_factor' => 1,
            'batch_number' => $this->batch->batch_number,
            'expired_date' => $this->batch->expired_date,
            'quantity' => 20,
            'base_quantity' => 20,
            'buy_price' => 3000,
            'hpp_per_base_unit' => 3000,
            'subtotal' => 60000,
        ]);

        $response = $this->post(route('purchasing.returns.store'), [
            'purchase_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Kemasan obat basah',
            'items' => [
                [
                    'purchase_invoice_item_id' => $invoiceItem->id,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertRedirect(route('purchasing.returns'));

        // 45 - 5 = 40
        $this->assertEquals(40, $this->batch->fresh()->current_stock);

        // AP balance due reduced from 60,000 to 45,000 (15,000 return)
        $this->assertEquals(45000, $invoice->fresh()->balance_due);

        $this->assertDatabaseHas('purchase_returns', [
            'tenant_id' => $this->tenant->id,
            'purchase_invoice_id' => $invoice->id,
            'compensation_type' => 'money',
            'total_return_amount' => 15000,
        ]);
    }

    public function test_can_process_purchase_return_with_goods_exchange_without_deducting_ap(): void
    {
        $this->actingAs($this->user);
        session(['active_branch_id' => $this->branch->id]);
        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);

        $supplier = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SUP-EXCH',
            'name' => 'PT Mensa Binasukses',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        $invoice = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $this->user->id,
            'invoice_number' => 'FAK-PBF-EXCH',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 50000,
            'grand_total' => 50000,
            'amount_paid' => 0,
            'balance_due' => 50000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        $invoiceItem = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $invoice->id,
            'product_id' => $this->product->id,
            'unit_id' => $this->product->base_unit_id,
            'conversion_factor' => 1,
            'batch_number' => $this->batch->batch_number,
            'expired_date' => $this->batch->expired_date,
            'quantity' => 16,
            'base_quantity' => 16,
            'buy_price' => 3000,
            'hpp_per_base_unit' => 3000,
            'subtotal' => 48000,
        ]);

        $response = $this->post(route('purchasing.returns.store'), [
            'purchase_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'compensation_type' => 'goods',
            'exchange_notes' => 'Tukar fisik dengan sales PBF',
            'reason' => 'Botol obat pecah 2 pcs',
            'items' => [
                [
                    'purchase_invoice_item_id' => $invoiceItem->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertRedirect(route('purchasing.returns'));

        // AP balance due must NOT be reduced (stays 50,000) because it is replaced by goods
        $this->assertEquals(50000, $invoice->fresh()->balance_due);

        $this->assertDatabaseHas('purchase_returns', [
            'tenant_id' => $this->tenant->id,
            'purchase_invoice_id' => $invoice->id,
            'compensation_type' => 'goods',
            'replacement_received' => true,
            'total_return_amount' => 6000,
        ]);
    }

    public function test_sale_return_with_replacement_items_mutates_stock_and_calculates_price_difference(): void
    {
        $this->actingAs($this->user);
        session(['active_branch_id' => $this->branch->id]);
        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);

        $shift = CashierShift::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'shift_name' => 'Siang',
            'started_at' => now(),
            'starting_cash' => 100000,
            'current_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        $repProduct = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $this->product->category_id,
            'base_unit_id' => $this->product->base_unit_id,
            'code' => 'OBT-REP-01',
            'name' => 'Amoxicillin 500mg',
            'sell_price' => 8000,
            'buy_price' => 5000,
            'is_active' => true,
        ]);

        $repBatch = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'product_id' => $repProduct->id,
            'batch_number' => 'BATCH-REP-1',
            'expired_date' => now()->addYear()->toDateString(),
            'initial_stock' => 20,
            'current_stock' => 20,
            'buy_price' => 5000,
            'status' => 'active',
        ]);

        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-MULTI-001',
            'sale_date' => now(),
            'subtotal' => 18000,
            'grand_total' => 18000,
            'amount_paid' => 18000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $saleItem1 = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'product_batch_id' => $this->batch->id,
            'unit_id' => $this->product->base_unit_id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 10000,
        ]);

        $saleItem2 = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $repProduct->id,
            'product_batch_id' => $repBatch->id,
            'unit_id' => $repProduct->base_unit_id,
            'quantity' => 1,
            'unit_price' => 8000,
            'cost_price' => 5000,
            'subtotal' => 8000,
        ]);

        // Flexible selection: only return 1 qty of item 1 (value 5,000), item 2 has qty 0
        // Replace with 1 qty of repProduct (value 8,000) -> price_difference = +3,000
        $response = $this->post(route('sales.returns.store'), [
            'sale_id' => $sale->id,
            'compensation_type' => 'goods',
            'difference_payment_method' => 'cash',
            'reason' => 'Tukar ke Amoxicillin',
            'items' => [
                ['sale_item_id' => $saleItem1->id, 'quantity' => 1, 'refund_price' => 5000],
                ['sale_item_id' => $saleItem2->id, 'quantity' => 0, 'refund_price' => 8000],
            ],
            'replacement_items' => [
                ['product_id' => $repProduct->id, 'quantity' => 1, 'unit_price' => 8000],
            ],
        ]);

        $response->assertRedirect(route('sales.returns'));

        // Returned item batch 45 -> 46, replacement batch 20 -> 19
        $this->assertEquals(46, $this->batch->fresh()->current_stock);
        $this->assertEquals(19, $repBatch->fresh()->current_stock);

        // Shift cash_in increased by +3000 price difference
        $this->assertEquals(3000, $shift->fresh()->cash_in);

        $this->assertDatabaseHas('sale_returns', [
            'sale_id' => $sale->id,
            'total_amount' => 5000,
            'replacement_total' => 8000,
            'price_difference' => 3000,
            'compensation_type' => 'goods',
        ]);
    }

    public function test_purchase_return_with_replacement_items_adds_stock_and_adjusts_ap_difference(): void
    {
        $this->actingAs($this->user);
        session(['active_branch_id' => $this->branch->id]);
        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);

        $supplier = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SUP-RPL',
            'name' => 'PT Anugerah Argon',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        $repProduct = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $this->product->category_id,
            'base_unit_id' => $this->product->base_unit_id,
            'code' => 'OBT-RPL-PBF',
            'name' => 'Cefixime 100mg',
            'sell_price' => 15000,
            'buy_price' => 10000,
            'is_active' => true,
        ]);

        $invoice = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $this->user->id,
            'invoice_number' => 'FAK-PBF-RPL',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 50000,
            'grand_total' => 50000,
            'amount_paid' => 0,
            'balance_due' => 50000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        $invoiceItem = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $invoice->id,
            'product_id' => $this->product->id,
            'unit_id' => $this->product->base_unit_id,
            'conversion_factor' => 1,
            'batch_number' => $this->batch->batch_number,
            'expired_date' => $this->batch->expired_date,
            'quantity' => 16,
            'base_quantity' => 16,
            'buy_price' => 3000,
            'hpp_per_base_unit' => 3000,
            'subtotal' => 48000,
        ]);

        // Return 2 pcs @ 3000 = 6000, receive 1 pc @ 10000 = 10000 -> diff +4000
        $response = $this->post(route('purchasing.returns.store'), [
            'purchase_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'compensation_type' => 'goods',
            'reason' => 'Tukar barang ke Cefixime',
            'items' => [
                [
                    'purchase_invoice_item_id' => $invoiceItem->id,
                    'quantity' => 2,
                ],
            ],
            'replacement_items' => [
                [
                    'product_id' => $repProduct->id,
                    'batch_number' => 'BATCH-NEW-01',
                    'expired_date' => now()->addMonths(18)->toDateString(),
                    'quantity' => 1,
                    'buy_price' => 10000,
                ],
            ],
        ]);

        $response->assertRedirect(route('purchasing.returns'));

        // Returned batch 45 -> 43; Replacement batch created with stock 1
        $this->assertEquals(43, $this->batch->fresh()->current_stock);
        $this->assertDatabaseHas('product_batches', [
            'product_id' => $repProduct->id,
            'batch_number' => 'BATCH-NEW-01',
            'current_stock' => 1,
        ]);

        // AP balance_due adjusted by +4,000 (50,000 -> 54,000)
        $this->assertEquals(54000, $invoice->fresh()->balance_due);

        $this->assertDatabaseHas('purchase_returns', [
            'purchase_invoice_id' => $invoice->id,
            'total_return_amount' => 6000,
            'replacement_total' => 10000,
            'price_difference' => 4000,
            'compensation_type' => 'goods',
        ]);
    }
}
