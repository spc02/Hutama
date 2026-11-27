<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Inventory\Models\StockOpname;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Models\PurchaseDefecta;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Sale;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyCompleteWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Tenant $tenant;
    protected Branch $branch;
    protected Product $product;
    protected Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Hutama Test',
            'slug' => 'apotek-hutama-test',
            'is_active' => true,
        ]);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-TEST',
            'name' => 'Cabang Test',
            'is_main' => true,
            'is_active' => true,
        ]);

        AccountingService::seedDefaultChartOfAccounts($this->tenant->id);

        $this->user = User::create([
            'name' => 'Tester User',
            'email' => 'tester@apotek.test',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'is_active' => true,
        ]);

        $this->user->branches()->attach($this->branch->id, ['is_default' => true]);

        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);

        $unit = ProductUnit::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'Strip',
            'name' => 'Strip',
        ]);

        $this->product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'base_unit_id' => $unit->id,
            'code' => 'TEST-001',
            'name' => 'Paracetamol 500mg',
            'buy_price' => 5000,
            'sell_price' => 7500,
            'min_stock' => 5,
            'max_stock' => 100,
            'is_active' => true,
        ]);

        $this->supplier = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SPL-KF',
            'name' => 'PT Kimia Farma Trading',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'product_id' => $this->product->id,
            'batch_number' => 'B-INIT-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 5000,
            'initial_stock' => 50,
            'current_stock' => 50,
            'status' => 'active',
        ]);
    }

    public function test_can_create_master_business_entities(): void
    {
        $response = $this->actingAs($this->user)->post(route('suppliers.store'), [
            'name' => 'PT Test Enseval',
            'contact_person' => 'Budi Sales',
            'phone' => '08123456789',
            'payment_term_days' => 30,
        ]);
        $response->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseHas('suppliers', ['name' => 'PT Test Enseval']);

        $response = $this->actingAs($this->user)->post(route('customers.store'), [
            'name' => 'Pasien Ahmad Yani',
            'phone' => '0857999888',
            'member_level' => 'gold',
        ]);
        $response->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', ['name' => 'Pasien Ahmad Yani']);

        $response = $this->actingAs($this->user)->post(route('doctors.store'), [
            'name' => 'dr. Budi Santoso, Sp.A',
            'sip_number' => 'SIP/2026/001',
            'specialization' => 'Anak',
        ]);
        $response->assertRedirect(route('doctors.index'));
        $this->assertDatabaseHas('doctors', ['name' => 'dr. Budi Santoso, Sp.A']);
    }

    public function test_defecta_can_be_converted_to_purchase_order(): void
    {
        $this->actingAs($this->user)->post(route('purchasing.defecta.store'), [
            'product_id' => $this->product->id,
            'requested_qty' => 25,
            'preferred_supplier_id' => $this->supplier->id,
            'notes' => 'Auto PO test',
        ])->assertRedirect(route('purchasing.defecta'));

        $defecta = \App\Modules\Purchasing\Models\PurchaseDefecta::withoutGlobalScopes()
            ->where('notes', 'Auto PO test')
            ->firstOrFail();
        $this->assertEquals('pending', $defecta->status);

        $response = $this->actingAs($this->user)->post(route('purchasing.defecta.to_order'), [
            'defecta_ids' => [$defecta->id],
            'supplier_id' => $this->supplier->id,
            'order_date' => now()->toDateString(),
            'notes' => 'PO dari Defecta',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 25,
                    'buy_price' => 10000,
                ],
            ],
        ]);

        $response->assertRedirect(route('purchasing.orders'));
        $defecta->refresh();
        $this->assertEquals('ordered', $defecta->status);
        $this->assertDatabaseHas('purchase_orders', [
            'supplier_id' => $this->supplier->id,
            'grand_total' => 250000,
            'notes' => 'PO dari Defecta',
        ]);
    }

    public function test_purchasing_invoice_workflow_and_journal_posting(): void
    {
        // 1. Submit defecta
        $response = $this->actingAs($this->user)->post(route('purchasing.defecta.store'), [
            'product_id' => $this->product->id,
            'requested_qty' => 20,
            'preferred_supplier_id' => $this->supplier->id,
            'notes' => 'Defecta darurat',
        ]);
        $response->assertRedirect(route('purchasing.defecta'));
        $this->assertDatabaseHas('purchase_defestas', ['product_id' => $this->product->id, 'requested_qty' => 20]);

        // 2. Submit PO
        $response = $this->actingAs($this->user)->post(route('purchasing.orders.store'), [
            'supplier_id' => $this->supplier->id,
            'order_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 20, 'buy_price' => 10000],
            ],
        ]);
        $response->assertRedirect(route('purchasing.orders'));

        // 3. Receive Goods & Purchase Invoice (Credit purchase)
        $batchNo = 'TEST-BATCH-999';
        $response = $this->actingAs($this->user)->post(route('purchasing.invoices.store'), [
            'supplier_id' => $this->supplier->id,
            'supplier_invoice_number' => 'FP-TEST-001',
            'invoice_date' => now()->toDateString(),
            'receiving_location' => 'Gudang Utama',
            'payment_type' => 'kredit',
            'due_date' => now()->addDays(30)->toDateString(),
            'is_paid_cash' => 0,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'batch_number' => $batchNo,
                    'expired_date' => now()->addYears(2)->toDateString(),
                    'quantity' => 20,
                    'buy_price' => 10000,
                ],
            ],
        ]);
        $response->assertRedirect(route('purchasing.invoices'));

        // Assert batch was created & stock added
        $this->assertDatabaseHas('product_batches', [
            'product_id' => $this->product->id,
            'batch_number' => $batchNo,
            'current_stock' => 20,
        ]);

        // Assert purchase invoice exists
        $invoice = PurchaseInvoice::withoutGlobalScopes()->where('supplier_invoice_number', 'FP-TEST-001')->first();
        $this->assertNotNull($invoice);
        $this->assertEquals(200000, $invoice->grand_total);
        $this->assertEquals(200000, $invoice->balance_due);

        // 4. Pay payable
        $response = $this->actingAs($this->user)->post(route('purchasing.payables.pay', $invoice->id), [
            'amount' => 200000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank',
            'notes' => 'Lunas transfer bank',
        ]);
        $response->assertRedirect(route('purchasing.payables'));

        $invoice->refresh();
        $this->assertEquals('paid', $invoice->payment_status);
        $this->assertEquals(0, $invoice->balance_due);

        // 5. Purchase return (resolving batch via batch_number when product_batch_id is null)
        $this->actingAs($this->user)->get(route('purchasing.returns'))->assertStatus(200);
        $this->actingAs($this->user)->get(route('purchasing.returns.create'))->assertStatus(200);
        $returnResponse = $this->actingAs($this->user)->post(route('purchasing.returns.store'), [
            'purchase_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Kemasan rusak',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_batch_id' => '',
                    'batch_number' => $batchNo,
                    'quantity' => 2,
                    'buy_price' => 10000,
                ],
            ],
        ]);
        $returnResponse->assertRedirect(route('purchasing.returns'));
        $this->assertDatabaseHas('purchase_returns', [
            'purchase_invoice_id' => $invoice->id,
            'total_return_amount' => 20000,
        ]);
    }

    public function test_stock_opname_and_adjustment_workflow(): void
    {
        // 1. Open opname
        $response = $this->actingAs($this->user)->post(route('inventory.opname.store'), [
            'opname_date' => now()->toDateString(),
            'notes' => 'Opname bulanan',
        ]);
        $opname = StockOpname::withoutGlobalScopes()->where('notes', 'Opname bulanan')->first();
        $this->assertNotNull($opname);
        $this->assertEquals('draft', $opname->status);
        $response->assertRedirect(route('inventory.opname.show', $opname));

        $this->actingAs($this->user)->get(route('inventory.opname.show', $opname))
            ->assertOk()
            ->assertSee($opname->opname_number);

        // 2. Stock adjustment
        $batch = ProductBatch::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->first();
        $this->assertNotNull($batch);
        $initialStock = $batch->current_stock;

        $response = $this->actingAs($this->user)->post(route('inventory.adjustments.store'), [
            'product_batch_id' => $batch->id,
            'type' => 'out',
            'quantity' => 2,
            'reason' => 'Obat Rusak / Kemasan Pecah',
            'notes' => 'Pecah saat penataan',
        ]);
        $response->assertRedirect(route('inventory.adjustments'));

        $batch->refresh();
        $this->assertEquals($initialStock - 2, $batch->current_stock);
    }

    public function test_prescription_and_receipt_view(): void
    {
        $doctor = Doctor::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'dr. Sarah Sp.KJ',
            'is_active' => true,
        ]);

        // 1. Input Prescription
        $response = $this->actingAs($this->user)->post(route('prescriptions.store'), [
            'patient_name' => 'Ny. Maria Kristina',
            'doctor_id' => $doctor->id,
            'prescription_date' => now()->toDateString(),
            'patient_age' => 38,
            'patient_gender' => 'P',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity_prescribed' => 10,
                    'dosage_instructions' => '3x1 tablet sesudah makan',
                ],
            ],
        ]);
        $response->assertRedirect(route('prescriptions.index'));

        $prescription = Prescription::withoutGlobalScopes()->where('patient_name', 'Ny. Maria Kristina')->first();
        $this->assertNotNull($prescription);
        $this->assertEquals('pending', $prescription->status);

        // 2. Apoteker Validates
        $response = $this->actingAs($this->user)->post(route('prescriptions.validate', $prescription->id), [
            'pharmacist_notes' => 'Skrining klinis lengkap, dosis sesuai.',
        ]);
        $response->assertRedirect();

        $prescription->refresh();
        $this->assertEquals('validated', $prescription->status);

        // 3. Receipt view on sale
        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-TEST-RECEIPT',
            'sale_date' => now(),
            'subtotal' => 75000,
            'grand_total' => 75000,
            'amount_paid' => 100000,
            'change_amount' => 25000,
            'payment_method' => 'cash',
            'sale_type' => 'regular',
        ]);

        $response = $this->actingAs($this->user)->get(route('sales.receipt', $sale->id));
        $response->assertOk();
        $response->assertSee('INV-TEST-RECEIPT');
    }

    public function test_manual_journal_voucher_balance_enforcement(): void
    {
        // 1. Balanced journal (Debit = Credit) -> Should pass
        $response = $this->actingAs($this->user)->post(route('accounting.journals.store'), [
            'description' => 'Voucher Biaya Listrik & Air',
            'entry_date' => now()->toDateString(),
            'lines' => [
                ['account_code' => '5-1002', 'debit' => 750000, 'credit' => 0, 'memo' => 'Beban'],
                ['account_code' => '1-1001', 'debit' => 0, 'credit' => 750000, 'memo' => 'Kas Toko'],
            ],
        ]);
        $response->assertRedirect(route('accounting.journals'));
        $this->assertDatabaseHas('journal_entries', ['description' => 'Voucher Biaya Listrik & Air']);

        // 2. Unbalanced journal (Debit != Credit) -> Should be rejected
        $response = $this->actingAs($this->user)->post(route('accounting.journals.store'), [
            'description' => 'Voucher Tidak Seimbang',
            'entry_date' => now()->toDateString(),
            'lines' => [
                ['account_code' => '5-1002', 'debit' => 500000, 'credit' => 0, 'memo' => 'Beban'],
                ['account_code' => '1-1001', 'debit' => 0, 'credit' => 300000, 'memo' => 'Kas Kurang'],
            ],
        ]);
        $response->assertSessionHas('error');
    }

    public function test_product_edit_update_and_delete(): void
    {
        $response = $this->actingAs($this->user)->get(route('products.edit', $this->product->id));
        $response->assertOk();
        $response->assertSee($this->product->name);

        $response = $this->actingAs($this->user)->put(route('products.update', $this->product->id), [
            'name' => 'Paracetamol 500mg Forte',
            'base_unit_id' => $this->product->base_unit_id,
            'buy_price' => 6000,
            'sell_price' => 9000,
            'min_stock' => 10,
        ]);
        $response->assertRedirect(route('products.index'));

        $this->product->refresh();
        $this->assertEquals('Paracetamol 500mg Forte', $this->product->name);
        $this->assertEquals(9000, $this->product->sell_price);

        $response = $this->actingAs($this->user)->delete(route('products.destroy', $this->product->id));
        $response->assertRedirect(route('products.index'));
        $this->assertSoftDeleted('products', ['id' => $this->product->id]);
    }

    public function test_user_management_and_status_toggle(): void
    {
        $role = \App\Modules\User\Models\Role::firstOrCreate(['name' => 'Kasir', 'slug' => 'cashier']);

        $response = $this->actingAs($this->user)->post(route('users.store'), [
            'name' => 'Kasir Baru',
            'email' => 'kasirbaru@apotek.test',
            'password' => 'secret123',
            'role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);
        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['email' => 'kasirbaru@apotek.test']);

        $newUser = User::where('email', 'kasirbaru@apotek.test')->first();
        $this->assertTrue($newUser->is_active);

        // Toggle to inactive
        $response = $this->actingAs($this->user)->post(route('users.toggle', $newUser->id));
        $response->assertRedirect();
        $newUser->refresh();
        $this->assertFalse($newUser->is_active);
    }

    public function test_shift_open_and_close(): void
    {
        $response = $this->actingAs($this->user)->post(route('shifts.open'), [
            'shift_name' => 'Shift Pagi',
            'starting_cash' => 250000,
        ]);
        $response->assertRedirect(route('sales.pos'));

        $shift = CashierShift::where('user_id', $this->user->id)->where('status', 'open')->first();
        $this->assertNotNull($shift);
        $this->assertEquals(250000, $shift->starting_cash);

        $response = $this->actingAs($this->user)->post(route('shifts.close', $shift->id), [
            'actual_cash' => 250000,
            'notes' => 'Kas seimbang',
        ]);
        $response->assertRedirect(route('shifts.index'));

        $shift->refresh();
        $this->assertEquals('closed', $shift->status);
        $this->assertEquals(0, $shift->difference);
    }

    public function test_super_admin_can_open_shift_and_access_pos(): void
    {
        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'current_branch_id' => null,
            'is_super_admin' => true,
        ]);

        $response = $this->actingAs($superAdmin)->post(route('shifts.open'), [
            'shift_name' => 'Shift Super Admin',
            'starting_cash' => 200000,
        ]);
        $response->assertRedirect(route('sales.pos'));

        $shift = CashierShift::where('user_id', $superAdmin->id)->where('status', 'open')->first();
        $this->assertNotNull($shift);
        $this->assertNotNull($shift->tenant_id);
        $this->assertNotNull($shift->branch_id);
        $this->assertEquals(200000, $shift->starting_cash);

        $responsePos = $this->actingAs($superAdmin)->get(route('sales.pos'));
        $responsePos->assertStatus(200);
    }

    public function test_reporting_pages_render_without_error(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertStatus(200);

        $this->actingAs($this->user)->get(route('dashboard.charts'))->assertStatus(200);
        $this->actingAs($this->user)->get(route('dashboard.ai'))->assertStatus(200);

        $response = $this->actingAs($this->user)->get(route('reports.sales'));
        $response->assertStatus(200);

        $exportResponse = $this->actingAs($this->user)->get(route('reports.sales.export'));
        $exportResponse->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', $exportResponse->headers->get('Content-Type'));
        $exportResponse->assertSee('ss:Name="Rekap Penjualan"', false);
        $exportResponse->assertSee('ss:Name="10 Produk Terlaris"', false);

        // Non-owner cannot access KPI report
        $this->actingAs($this->user)->get(route('reports.kpi'))->assertStatus(403);

        // Owner/SuperAdmin can access KPI report & Excel export
        $ownerUser = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'is_super_admin' => true,
        ]);
        $this->actingAs($ownerUser)->get(route('reports.kpi'))->assertStatus(200);
        $kpiExport = $this->actingAs($ownerUser)->get(route('reports.kpi.export', ['branch_id' => 'all']));
        $kpiExport->assertStatus(200);
        $kpiExport->assertSee('ss:Name="Rekap Per Kasir KPI"', false);
        $kpiExport->assertSee('ss:Name="Rekap Per Cabang"', false);

        $response = $this->actingAs($this->user)->get(route('reports.inventory'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->user)->get(route('reports.financial'));
        $response->assertStatus(200);
    }
}
