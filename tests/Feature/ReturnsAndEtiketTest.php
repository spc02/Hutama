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

        $response = $this->post(route('purchasing.returns.store'), [
            'purchase_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Kemasan obat basah',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_batch_id' => $this->batch->id,
                    'quantity' => 5,
                    'buy_price' => 3000,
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

        $response = $this->post(route('purchasing.returns.store'), [
            'purchase_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'compensation_type' => 'goods',
            'exchange_notes' => 'Tukar fisik dengan sales PBF',
            'reason' => 'Botol obat pecah 2 pcs',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_batch_id' => $this->batch->id,
                    'quantity' => 2,
                    'buy_price' => 3000,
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
}
