<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\Supplier;
use App\Modules\HR\Models\Employee;
use App\Modules\HR\Models\HrAttendance;
use App\Modules\HR\Models\HrPayroll;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockOpname;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductClass;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Models\PurchaseReturn;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Sales\Models\SaleReturnItem;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FinancialAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(): array
    {
        $tenant = Tenant::create([
            'name' => 'Apotek Hutama Audit',
            'slug' => 'apotek-hutama-audit',
            'status' => 'active',
        ]);

        AccountingService::seedDefaultChartOfAccounts($tenant->id);

        $branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CBG-01',
            'name' => 'Cabang Utama',
            'is_main' => true,
            'is_active' => true,
        ]);

        $ownerRole = Role::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Owner',
            'slug' => 'tenant-owner',
            'is_system' => true,
        ]);

        $kasirRole = Role::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Kasir',
            'slug' => 'kasir',
            'is_system' => true,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branch->id,
            'name' => 'Owner Test',
            'email' => 'owner@hutama.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $owner->roles()->attach($ownerRole->id);
        $owner->branches()->attach($branch->id, ['is_default' => true]);

        $kasir = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branch->id,
            'name' => 'Kasir Test',
            'email' => 'kasir@hutama.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $kasir->roles()->attach($kasirRole->id);
        $kasir->branches()->attach($branch->id, ['is_default' => true]);

        $cat = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Umum']);
        $unit = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'TAB', 'name' => 'Tablet']);

        $productA = Product::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'product_category_id' => $cat->id,
            'base_unit_id' => $unit->id,
            'code' => 'OBT-A',
            'name' => 'Paracetamol 500mg',
            'buy_price' => 3000,
            'sell_price' => 5000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $productB = Product::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'product_category_id' => $cat->id,
            'base_unit_id' => $unit->id,
            'code' => 'OBT-B',
            'name' => 'Amoxicillin 500mg',
            'buy_price' => 6000,
            'sell_price' => 10000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $supplier = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'SUP-01',
            'name' => 'PT Kimia Farma',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        return compact('tenant', 'branch', 'owner', 'kasir', 'unit', 'productA', 'productB', 'supplier');
    }

    public function test_f03_purchase_return_rejects_foreign_invoice_item_and_product_mismatch(): void
    {
        $env = $this->seedEnvironment();

        $batchA = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'BATCH-A1',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 20,
            'current_stock' => 20,
            'status' => 'active',
        ]);

        $invoice1 = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'supplier_id' => $env['supplier']->id,
            'user_id' => $env['owner']->id,
            'invoice_number' => 'FAK-001',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 60000,
            'grand_total' => 60000,
            'amount_paid' => 0,
            'balance_due' => 60000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        $item1 = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $invoice1->id,
            'product_id' => $env['productA']->id,
            'unit_id' => $env['unit']->id,
            'conversion_factor' => 1,
            'batch_number' => 'BATCH-A1',
            'expired_date' => $batchA->expired_date,
            'quantity' => 20,
            'base_quantity' => 20,
            'buy_price' => 3000,
            'hpp_per_base_unit' => 3000,
            'subtotal' => 60000,
        ]);

        $invoice2 = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'supplier_id' => $env['supplier']->id,
            'user_id' => $env['owner']->id,
            'invoice_number' => 'FAK-002',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 60000,
            'grand_total' => 60000,
            'amount_paid' => 0,
            'balance_due' => 60000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        $item2 = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $invoice2->id,
            'product_id' => $env['productB']->id,
            'unit_id' => $env['unit']->id,
            'conversion_factor' => 1,
            'batch_number' => 'BATCH-B1',
            'expired_date' => now()->addYear()->toDateString(),
            'quantity' => 10,
            'base_quantity' => 10,
            'buy_price' => 6000,
            'hpp_per_base_unit' => 6000,
            'subtotal' => 60000,
        ]);

        // 1. Item belonging to invoice2 cannot be returned against invoice1
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('purchasing.returns.store'), [
                'purchase_invoice_id' => $invoice1->id,
                'return_date' => now()->toDateString(),
                'reason' => 'Produk di luar faktur',
                'items' => [
                    ['purchase_invoice_item_id' => $item2->id, 'quantity' => 1],
                ],
            ])
            ->assertSessionHas('error');

        // 2. Mismatched product_id for item1 is rejected
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('purchasing.returns.store'), [
                'purchase_invoice_id' => $invoice1->id,
                'return_date' => now()->toDateString(),
                'reason' => 'Produk tidak sesuai',
                'items' => [
                    ['purchase_invoice_item_id' => $item1->id, 'product_id' => $env['productB']->id, 'quantity' => 1],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertEquals(0, PurchaseReturn::withoutGlobalScopes()->count());
        $this->assertEquals(20, $batchA->fresh()->current_stock);
    }

    public function test_f03_purchase_return_ignores_fake_buy_price_and_rejects_excess_quantity(): void
    {
        $env = $this->seedEnvironment();

        $batch = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'BATCH-A2',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 10,
            'current_stock' => 10,
            'status' => 'active',
        ]);

        $invoice = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'supplier_id' => $env['supplier']->id,
            'user_id' => $env['owner']->id,
            'invoice_number' => 'FAK-003',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 30000,
            'grand_total' => 30000,
            'amount_paid' => 0,
            'balance_due' => 30000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        $invoiceItem = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $invoice->id,
            'product_id' => $env['productA']->id,
            'unit_id' => $env['unit']->id,
            'conversion_factor' => 1,
            'batch_number' => 'BATCH-A2',
            'expired_date' => $batch->expired_date,
            'quantity' => 10,
            'base_quantity' => 10,
            'buy_price' => 3000,
            'hpp_per_base_unit' => 3000,
            'subtotal' => 30000,
        ]);

        // Tampered buy_price = 999999 must be ignored; server uses 3000 * 4 = 12000
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('purchasing.returns.store'), [
                'purchase_invoice_id' => $invoice->id,
                'return_date' => now()->toDateString(),
                'reason' => 'Kemasan rusak',
                'items' => [
                    ['purchase_invoice_item_id' => $invoiceItem->id, 'quantity' => 4, 'buy_price' => 999999],
                ],
            ])
            ->assertRedirect(route('purchasing.returns'));

        $this->assertEquals(18000, (float) $invoice->fresh()->balance_due);
        $this->assertEquals(6, (float) $batch->fresh()->current_stock);
        $this->assertDatabaseHas('purchase_returns', [
            'purchase_invoice_id' => $invoice->id,
            'total_return_amount' => 12000,
        ]);

        // Remaining returnable is 10 - 4 = 6; requesting 7 must be rejected
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('purchasing.returns.store'), [
                'purchase_invoice_id' => $invoice->id,
                'return_date' => now()->toDateString(),
                'reason' => 'Retur berlebih',
                'items' => [
                    ['purchase_invoice_item_id' => $invoiceItem->id, 'quantity' => 7],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertEquals(6, (float) $batch->fresh()->current_stock);
        $this->assertEquals(1, PurchaseReturn::withoutGlobalScopes()->where('purchase_invoice_id', $invoice->id)->count());
    }

    public function test_f02_sale_exchange_ignores_fake_unit_price_and_posts_balanced_journal(): void
    {
        $env = $this->seedEnvironment();

        $batchA = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'PCT-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 20,
            'current_stock' => 18,
            'status' => 'active',
        ]);

        $batchB = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productB']->id,
            'batch_number' => 'AMX-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 6000,
            'initial_stock' => 20,
            'current_stock' => 20,
            'status' => 'active',
        ]);

        $shift = CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'shift_name' => 'Pagi',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'cashier_shift_id' => $shift->id,
            'user_id' => $env['kasir']->id,
            'invoice_number' => 'INV-F02-001',
            'sale_date' => now(),
            'subtotal' => 10000,
            'grand_total' => 10000,
            'amount_paid' => 10000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $env['productA']->id,
            'product_batch_id' => $batchA->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 10000,
        ]);

        // Kasir tampers replacement unit_price = 0; server must use productB sell_price = 10000
        // Return 1 * 5000 = 5000; Replacement 2 * 10000 = 20000; price_difference = +15000
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('sales.returns.store'), [
                'sale_id' => $sale->id,
                'compensation_type' => 'goods',
                'difference_payment_method' => 'cash',
                'reason' => 'Tukar ke Amoxicillin',
                'items' => [
                    ['sale_item_id' => $saleItem->id, 'quantity' => 1],
                ],
                'replacement_items' => [
                    ['product_id' => $env['productB']->id, 'quantity' => 2, 'unit_price' => 0],
                ],
            ])
            ->assertRedirect(route('sales.returns'));

        $saleReturn = SaleReturn::withoutGlobalScopes()->where('sale_id', $sale->id)->firstOrFail();
        $this->assertEquals(5000, (float) $saleReturn->total_amount);
        $this->assertEquals(20000, (float) $saleReturn->replacement_total);
        $this->assertEquals(15000, (float) $saleReturn->price_difference);
        $this->assertEquals(15000, (float) $shift->fresh()->cash_in);

        $journal = JournalEntry::withoutGlobalScopes()
            ->where('reference_type', 'SaleReturn')
            ->where('reference_id', $saleReturn->id)
            ->firstOrFail();

        $this->assertEquals(
            round((float) $journal->lines()->sum('debit'), 2),
            round((float) $journal->lines()->sum('credit'), 2)
        );
    }

    public function test_f05_hpp_correction_posts_balanced_journal_and_audit_trail(): void
    {
        $env = $this->seedEnvironment();

        $batch = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'HPP-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 10,
            'current_stock' => 10,
            'status' => 'active',
        ]);

        // Increase HPP from 3000 to 3500 on 10 stock -> +5000 inventory adjustment
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('products.hpp_correction.store'), [
                'product_id' => $env['productA']->id,
                'product_batch_id' => $batch->id,
                'new_hpp' => 3500,
                'reason' => 'Koreksi faktur PBF',
            ])
            ->assertRedirect(route('products.hpp_history'));

        $this->assertEquals(3500, (float) $batch->fresh()->buy_price);
        $this->assertDatabaseHas('hpp_corrections', [
            'product_id' => $env['productA']->id,
            'product_batch_id' => $batch->id,
            'old_hpp' => 3000,
            'new_hpp' => 3500,
            'reason' => 'Koreksi faktur PBF',
            'user_id' => $env['owner']->id,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'tenant_id' => $env['tenant']->id,
            'module' => 'Product',
            'action' => 'hpp_correction',
            'user_id' => $env['owner']->id,
        ]);

        $journal = JournalEntry::withoutGlobalScopes()
            ->where('reference_type', 'HppCorrection')
            ->firstOrFail();

        $this->assertEquals(5000, (float) $journal->total_debit);
        $this->assertEquals(5000, (float) $journal->total_credit);

        $invAccount = ChartOfAccount::where('tenant_id', $env['tenant']->id)->where('code', '1-1004')->firstOrFail();
        $invDebit = (float) JournalEntryLine::where('journal_entry_id', $journal->id)
            ->where('chart_of_account_id', $invAccount->id)
            ->sum('debit');
        $this->assertEquals(5000, $invDebit);
    }

    public function test_f12_payroll_late_deduction_journal_and_prevent_double_payment(): void
    {
        $env = $this->seedEnvironment();

        PharmacySetting::setValue($env['tenant']->id, 'hr_late_deduction_per_day', '25000');

        $employee = Employee::create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'employee_code' => 'KRY-001',
            'name' => 'Alya',
            'position' => 'Kasir',
            'default_shift' => 'Pagi',
            'base_salary' => 2000000,
            'allowance' => 300000,
            'is_active' => true,
        ]);

        $period = now()->format('Y-m');
        HrAttendance::create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'employee_id' => $employee->id,
            'attendance_date' => now()->startOfMonth()->toDateString(),
            'status' => 'terlambat',
            'late_minutes' => 15,
        ]);
        HrAttendance::create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'employee_id' => $employee->id,
            'attendance_date' => now()->startOfMonth()->addDay()->toDateString(),
            'status' => 'terlambat',
            'late_minutes' => 10,
        ]);

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('hr.payroll.generate'), [
                'period_month' => $period,
                'branch_id' => (string) $env['branch']->id,
            ])
            ->assertRedirect();

        $payroll = HrPayroll::where('employee_id', $employee->id)->where('period_month', $period)->firstOrFail();
        // 2,000,000 + 300,000 - (2 * 25,000) = 2,250,000
        $this->assertEquals(2, $payroll->late_days);
        $this->assertEquals(50000, (float) $payroll->late_deduction);
        $this->assertEquals(2250000, (float) $payroll->net_salary);

        // First payment -> succeeds and posts journal
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('hr.payroll.paid', $payroll))
            ->assertSessionHas('success');

        $this->assertEquals('paid', $payroll->fresh()->status);
        $this->assertEquals(1, JournalEntry::withoutGlobalScopes()->where('reference_type', 'HrPayroll')->where('reference_id', $payroll->id)->count());

        $journal = JournalEntry::withoutGlobalScopes()->where('reference_type', 'HrPayroll')->where('reference_id', $payroll->id)->firstOrFail();
        $this->assertEquals(2250000, (float) $journal->total_debit);
        $this->assertEquals(2250000, (float) $journal->total_credit);

        // Second payment -> rejected and no duplicate journal
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('hr.payroll.paid', $payroll))
            ->assertSessionHas('error');

        $this->assertEquals(1, JournalEntry::withoutGlobalScopes()->where('reference_type', 'HrPayroll')->where('reference_id', $payroll->id)->count());
    }

    public function test_f17_checkout_ignores_client_tax_amount_and_computes_from_ppn_setting(): void
    {
        $env = $this->seedEnvironment();

        PharmacySetting::setValue($env['tenant']->id, 'sales_ppn_rate', '11', $env['branch']->id);

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productB']->id,
            'batch_number' => 'PPN-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 6000,
            'initial_stock' => 20,
            'current_stock' => 20,
            'status' => 'active',
        ]);

        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'shift_name' => 'Pagi',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        // 2 * 10,000 = 20,000; 11% PPN = 2,200; grand_total = 22,200
        // Client sends fake tax_amount = 0
        $res = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [
                    ['product_id' => $env['productB']->id, 'quantity' => 2],
                ],
                'tax_amount' => 0,
                'payment_method' => 'cash',
                'amount_paid' => 25000,
            ])
            ->assertOk();

        $sale = Sale::withoutGlobalScopes()->findOrFail($res->json('sale_id'));
        $this->assertEquals(20000, (float) $sale->subtotal);
        $this->assertEquals(2200, (float) $sale->tax_amount);
        $this->assertEquals(22200, (float) $sale->grand_total);
    }

    public function test_f18_ledger_and_journals_display_rupiah_format(): void
    {
        $env = $this->seedEnvironment();

        $accountingService = app(AccountingService::class);
        TenantContext::setTenant($env['tenant']);
        TenantContext::setBranch($env['branch']);

        $accountingService->postJournal(
            description: 'Setoran Modal Awal',
            lines: [
                ['account_code' => '1-1001', 'debit' => 500000, 'credit' => 0, 'memo' => 'Kas Masuk'],
                ['account_code' => '3-1001', 'debit' => 0, 'credit' => 500000, 'memo' => 'Modal'],
            ],
            tenantId: $env['tenant']->id,
            branchId: $env['branch']->id
        );

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('accounting.journals'))
            ->assertOk()
            ->assertSee('Rp 500.000');

        $cashAccount = ChartOfAccount::where('tenant_id', $env['tenant']->id)->where('code', '1-1001')->firstOrFail();

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('accounting.ledger', ['account_id' => $cashAccount->id]))
            ->assertOk()
            ->assertSee('Rp 500.000');
    }

    public function test_end_to_end_financial_integrity_inventory_equals_batch_valuation_and_debit_equals_credit(): void
    {
        $env = $this->seedEnvironment();

        // 1. Purchase Invoice from PBF (10 pcs productA @ 3,000 + 10 pcs productB @ 6,000 = 90,000)
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('purchasing.invoices.store'), [
                'supplier_id' => $env['supplier']->id,
                'supplier_invoice_number' => 'FP-E2E-001',
                'invoice_date' => now()->toDateString(),
                'receiving_location' => 'Gudang Utama',
                'payment_type' => 'kredit',
                'due_date' => now()->addDays(30)->toDateString(),
                'is_paid_cash' => 0,
                'items' => [
                    [
                        'product_id' => $env['productA']->id,
                        'unit_id' => $env['unit']->id,
                        'conversion_factor' => 1,
                        'batch_number' => 'E2E-A1',
                        'expired_date' => now()->addYear()->toDateString(),
                        'quantity' => 10,
                        'buy_price' => 3000,
                        'discount_percentage' => 0,
                        'tax_percentage' => 0,
                    ],
                    [
                        'product_id' => $env['productB']->id,
                        'unit_id' => $env['unit']->id,
                        'conversion_factor' => 1,
                        'batch_number' => 'E2E-B1',
                        'expired_date' => now()->addYear()->toDateString(),
                        'quantity' => 10,
                        'buy_price' => 6000,
                        'discount_percentage' => 0,
                        'tax_percentage' => 0,
                    ],
                ],
            ])
            ->assertRedirect(route('purchasing.invoices'));

        $invoice = PurchaseInvoice::withoutGlobalScopes()->where('supplier_invoice_number', 'FP-E2E-001')->firstOrFail();
        $invItemA = $invoice->items()->where('product_id', $env['productA']->id)->firstOrFail();

        // 2. Return 2 pcs productA to PBF (2 * 3,000 = 6,000)
        $this->actingAs($env['owner'])
            ->post(route('purchasing.returns.store'), [
                'purchase_invoice_id' => $invoice->id,
                'return_date' => now()->toDateString(),
                'reason' => 'Kemasan penyok',
                'items' => [
                    ['purchase_invoice_item_id' => $invItemA->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect(route('purchasing.returns'));

        // 3. Pay remaining AP (90,000 - 6,000 = 84,000)
        $this->actingAs($env['owner'])
            ->post(route('purchasing.payables.pay', $invoice->id), [
                'amount' => 84000,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'cash',
                'notes' => 'Pelunasan E2E',
            ])
            ->assertRedirect(route('purchasing.payables'));

        // 4. Open shift & POS Sale (sell 4 pcs productA @ 5,000 = 20,000)
        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'shift_name' => 'Pagi',
            'started_at' => now(),
            'starting_cash' => 500000,
            'expected_cash' => 500000,
            'status' => 'open',
        ]);

        $saleRes = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['productA']->id, 'quantity' => 4]],
                'payment_method' => 'cash',
                'amount_paid' => 20000,
            ])
            ->assertOk();

        $sale = Sale::withoutGlobalScopes()->findOrFail($saleRes->json('sale_id'));
        $saleItem = $sale->items()->firstOrFail();

        // 5. Sale Return (money: 1 pc productA)
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('sales.returns.store'), [
                'sale_id' => $sale->id,
                'compensation_type' => 'money',
                'refund_method' => 'cash',
                'reason' => 'Pasien batal 1',
                'items' => [
                    ['sale_item_id' => $saleItem->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect(route('sales.returns'));

        // 6. Sale Exchange (goods: return 1 pc productA @ 5,000, take 1 pc productB @ 10,000)
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('sales.returns.store'), [
                'sale_id' => $sale->id,
                'compensation_type' => 'goods',
                'difference_payment_method' => 'cash',
                'reason' => 'Tukar obat',
                'items' => [
                    ['sale_item_id' => $saleItem->id, 'quantity' => 1],
                ],
                'replacement_items' => [
                    ['product_id' => $env['productB']->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect(route('sales.returns'));

        // 7. HPP Correction on batch E2E-A1 (3,000 -> 3,200 on remaining stock)
        $batchA = ProductBatch::withoutGlobalScopes()
            ->where('tenant_id', $env['tenant']->id)
            ->where('batch_number', 'E2E-A1')
            ->firstOrFail();

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('products.hpp_correction.store'), [
                'product_id' => $env['productA']->id,
                'product_batch_id' => $batchA->id,
                'new_hpp' => 3200,
                'reason' => 'Penyesuaian harga beli E2E',
            ])
            ->assertRedirect(route('products.hpp_history'));

        // 8. Generate & Pay Payroll
        $emp = Employee::create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'employee_code' => 'KRY-E2E',
            'name' => 'Titi',
            'position' => 'Kasir',
            'default_shift' => 'Pagi',
            'base_salary' => 1500000,
            'allowance' => 100000,
            'is_active' => true,
        ]);

        $period = now()->format('Y-m');
        $this->actingAs($env['owner'])
            ->post(route('hr.payroll.generate'), ['period_month' => $period, 'branch_id' => (string) $env['branch']->id])
            ->assertRedirect();

        $payroll = HrPayroll::where('employee_id', $emp->id)->where('period_month', $period)->firstOrFail();
        $this->actingAs($env['owner'])
            ->post(route('hr.payroll.paid', $payroll))
            ->assertSessionHas('success');

        // FINAL INTEGRITY CHECKS:
        // A. Total Debit === Total Credit across all journal lines
        $totalDebit = round((float) JournalEntryLine::query()->sum('debit'), 2);
        $totalCredit = round((float) JournalEntryLine::query()->sum('credit'), 2);
        $this->assertGreaterThan(0, $totalDebit);
        $this->assertEquals($totalDebit, $totalCredit);

        // B. Every individual JournalEntry is balanced
        foreach (JournalEntry::withoutGlobalScopes()->get() as $entry) {
            $this->assertEquals(
                round((float) $entry->lines()->sum('debit'), 2),
                round((float) $entry->lines()->sum('credit'), 2),
                "Journal {$entry->entry_number} ({$entry->description}) is unbalanced"
            );
        }

        // C. Inventory account (1-1004) ledger balance === sum(current_stock * buy_price) across all batches
        $invCoa = ChartOfAccount::where('tenant_id', $env['tenant']->id)->where('code', '1-1004')->firstOrFail();
        $invLedgerBalance = round(
            (float) JournalEntryLine::where('chart_of_account_id', $invCoa->id)->sum('debit')
            - (float) JournalEntryLine::where('chart_of_account_id', $invCoa->id)->sum('credit'),
            2
        );

        $batchValuation = round(
            (float) ProductBatch::withoutGlobalScopes()
                ->where('tenant_id', $env['tenant']->id)
                ->get()
                ->sum(fn ($b) => (float) $b->current_stock * (float) $b->buy_price),
            2
        );

        $this->assertEquals($batchValuation, $invLedgerBalance);
    }

    public function test_reset_transactions_command_clears_stock_and_transactions_but_keeps_products(): void
    {
        $env = $this->seedEnvironment();

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'RST-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 10,
            'current_stock' => 10,
            'status' => 'active',
        ]);

        $this->artisan('erp:reset-transactions', ['--force' => true])->assertExitCode(0);

        $this->assertEquals(0, ProductBatch::withoutGlobalScopes()->count());
        $this->assertEquals(0, JournalEntry::withoutGlobalScopes()->count());
        $this->assertEquals(2, Product::withoutGlobalScopes()->count());
        $this->assertEquals(1, Supplier::withoutGlobalScopes()->count());
    }

    public function test_opening_stock_manual_and_csv_import_post_inventory_vs_capital_journal(): void
    {
        $env = $this->seedEnvironment();

        // 1. Page & CSV template accessible
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('inventory.opening_stock'))
            ->assertOk();

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('inventory.opening_stock.template'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // 2. Manual multi-row opening stock: 10 pcs productA @ 3,000 = 30,000
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opening_stock.store'), [
                'opening_date' => now()->toDateString(),
                'notes' => 'Stok awal manual',
                'items' => [
                    [
                        'product_id' => $env['productA']->id,
                        'quantity' => 10,
                        'batch_number' => 'AWAL-A1',
                        'expired_date' => now()->addYear()->toDateString(),
                    ],
                ],
            ])
            ->assertRedirect(route('inventory.opening_stock'))
            ->assertSessionHas('success');

        // 3. CSV import opening stock: 5 pcs productB @ 6,000 = 30,000
        $csvContent = implode("\n", [
            'kode_produk,nama_produk,qty_stok_awal,no_batch,expired_date,hpp_modal',
            'OBT-A,Paracetamol 500mg,0,AWAL-01,'.now()->addYear()->toDateString().',3000',
            'OBT-B,Amoxicillin 500mg,5,AWAL-B1,'.now()->addYear()->toDateString().',6000',
        ]);
        $file = UploadedFile::fake()->createWithContent('stok_awal.csv', $csvContent);

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opening_stock.import'), [
                'opening_date' => now()->toDateString(),
                'csv_file' => $file,
                'notes' => 'Import CSV stok awal',
            ])
            ->assertRedirect(route('inventory.opening_stock'))
            ->assertSessionHas('success');

        // Verify batches & accounting balance: Persediaan (1-1004) = 60,000, Modal (3-1001) = 60,000
        $invCoa = ChartOfAccount::where('tenant_id', $env['tenant']->id)->where('code', '1-1004')->firstOrFail();
        $capCoa = ChartOfAccount::where('tenant_id', $env['tenant']->id)->where('code', '3-1001')->firstOrFail();

        $invBalance = round((float) JournalEntryLine::where('chart_of_account_id', $invCoa->id)->sum('debit') - (float) JournalEntryLine::where('chart_of_account_id', $invCoa->id)->sum('credit'), 2);
        $capBalance = round((float) JournalEntryLine::where('chart_of_account_id', $capCoa->id)->sum('credit') - (float) JournalEntryLine::where('chart_of_account_id', $capCoa->id)->sum('debit'), 2);

        $this->assertEquals(60000, $invBalance);
        $this->assertEquals(60000, $capBalance);
        $this->assertDatabaseHas('product_batches', ['batch_number' => 'AWAL-A1', 'current_stock' => 10]);
        $this->assertDatabaseHas('product_batches', ['batch_number' => 'AWAL-B1', 'current_stock' => 5]);
    }

    public function test_wa_broadcast_page_and_send_history(): void
    {
        $env = $this->seedEnvironment();

        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'CST-M1',
            'name' => 'Siti Member',
            'phone' => '081234567890',
            'member_level' => 'gold',
            'is_active' => true,
        ]);

        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'CST-R1',
            'name' => 'Budi Reguler',
            'phone' => '081298765432',
            'member_level' => 'reguler',
            'is_active' => true,
        ]);

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('marketing.vouchers', ['section' => 'broadcast-wa']))
            ->assertOk()
            ->assertSee('Member saja (1 pelanggan ber-WA)')
            ->assertSee('Semua pelanggan ber-WA (2)');

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('marketing.broadcast_wa.store'), [
                'target_group' => 'all',
                'message' => 'Halo {nama}! Promo akhir pekan.',
            ])
            ->assertRedirect(route('marketing.vouchers', ['section' => 'broadcast-wa']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('wa_broadcasts', [
            'tenant_id' => $env['tenant']->id,
            'target_group' => 'all',
            'sent_count' => 2,
            'failed_count' => 0,
        ]);
    }

    public function test_guide_book_page_is_accessible_for_owner_and_kasir(): void
    {
        $env = $this->seedEnvironment();

        foreach ([$env['owner'], $env['kasir']] as $user) {
            $this->actingAs($user)
                ->withSession(['active_branch_id' => $env['branch']->id])
                ->get(route('guide.index'))
                ->assertOk()
                ->assertSee('Buku Panduan Lengkap')
                ->assertSee('14 Skenario Kejadian Nyata')
                ->assertSee('Arti Kode Akun Bagan Akun (COA)');
        }
    }

    public function test_separated_settings_tabs_preserve_other_tab_values(): void
    {
        $env = $this->seedEnvironment();

        $branchB = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'CBG-02',
            'name' => 'Cabang Banyuwangi',
            'is_main' => false,
            'is_active' => true,
        ]);

        foreach (['struk', 'pajak', 'qris', 'ai'] as $tab) {
            $this->actingAs($env['owner'])
                ->withSession(['active_branch_id' => $env['branch']->id])
                ->get(route('settings.customization', ['tab' => $tab]))
                ->assertOk();
        }

        // Save struk tab for branch A
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('settings.customization.save'), [
                'active_tab' => 'struk',
                'branch_id' => $env['branch']->id,
                'receipt_header' => 'Header Grabag',
                'receipt_footer' => 'Terima kasih Grabag',
                'wa_promo_template' => 'Halo {nama}',
                'wa_report_template' => 'Laporan {tanggal}',
            ])
            ->assertRedirect(route('settings.customization', ['tab' => 'struk', 'branch_id' => $env['branch']->id]));

        // Save pajak tab for branch A -> must NOT overwrite receipt_header
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('settings.customization.save'), [
                'active_tab' => 'pajak',
                'branch_id' => $env['branch']->id,
                'sales_ppn_rate' => 11,
                'hr_late_deduction_per_day' => 15000,
            ])
            ->assertRedirect(route('settings.customization', ['tab' => 'pajak', 'branch_id' => $env['branch']->id]));

        // Save different settings for branch B
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('settings.customization.save'), [
                'active_tab' => 'struk',
                'branch_id' => $branchB->id,
                'receipt_header' => 'Header Banyuwangi',
                'receipt_footer' => 'Terima kasih BWI',
                'wa_promo_template' => 'Promo BWI {nama}',
                'wa_report_template' => 'Laporan BWI {tanggal}',
            ])
            ->assertRedirect(route('settings.customization', ['tab' => 'struk', 'branch_id' => $branchB->id]));

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('settings.customization.save'), [
                'active_tab' => 'qris',
                'branch_id' => $branchB->id,
                'qris_static_payload' => '000201BANYUWANGI',
            ])
            ->assertRedirect(route('settings.customization', ['tab' => 'qris', 'branch_id' => $branchB->id]));

        $this->assertEquals('Header Grabag', PharmacySetting::getValue($env['tenant']->id, 'receipt_header', $env['branch']->id));
        $this->assertEquals('11', PharmacySetting::getValue($env['tenant']->id, 'sales_ppn_rate', $env['branch']->id));
        $this->assertEquals('15000', PharmacySetting::getValue($env['tenant']->id, 'hr_late_deduction_per_day', $env['branch']->id));
        $this->assertEquals('', (string) PharmacySetting::getValue($env['tenant']->id, 'qris_static_payload', $env['branch']->id, ''));

        $this->assertEquals('Header Banyuwangi', PharmacySetting::getValue($env['tenant']->id, 'receipt_header', $branchB->id));
        $this->assertEquals('0', PharmacySetting::getValue($env['tenant']->id, 'sales_ppn_rate', $branchB->id, '0'));
        $this->assertEquals('000201BANYUWANGI', PharmacySetting::getValue($env['tenant']->id, 'qris_static_payload', $branchB->id));
    }

    public function test_pos_checkout_succeeds_without_open_shift_by_default(): void
    {
        $env = $this->seedEnvironment();

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'NOSHIFT-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 10,
            'current_stock' => 10,
            'status' => 'active',
        ]);

        // Default pos_require_open_shift = '0' -> checkout succeeds directly without CashierShift
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['productA']->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'amount_paid' => 5000,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_reset_transactions_command_with_products_limit_keeps_exact_count(): void
    {
        $env = $this->seedEnvironment();

        for ($i = 1; $i <= 12; $i++) {
            Product::withoutGlobalScopes()->create([
                'tenant_id' => $env['tenant']->id,
                'product_category_id' => $env['productA']->product_category_id,
                'base_unit_id' => $env['unit']->id,
                'code' => 'OBT-EXTRA-'.$i,
                'name' => 'Obat Extra '.$i,
                'buy_price' => 1000,
                'sell_price' => 2000,
                'min_stock' => 5,
                'is_active' => true,
            ]);
        }

        $this->assertEquals(14, Product::withoutGlobalScopes()->count());

        $this->artisan('erp:reset-transactions', ['--force' => true, '--products' => 10])->assertExitCode(0);

        $this->assertEquals(10, Product::withoutGlobalScopes()->count());
    }

    public function test_opening_stock_manual_rejects_duplicate_product_rows(): void
    {
        $env = $this->seedEnvironment();

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opening_stock.store'), [
                'opening_date' => now()->toDateString(),
                'items' => [
                    ['product_id' => $env['productA']->id, 'quantity' => 5],
                    ['product_id' => $env['productA']->id, 'quantity' => 3],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertEquals(0, ProductBatch::withoutGlobalScopes()->count());
    }

    public function test_auto_defecta_is_cleared_when_stock_becomes_safe(): void
    {
        $env = $this->seedEnvironment();

        // 1. Initially stock is 0 <= min_stock 5 -> visiting defecta auto-generates pending defecta
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('purchasing.defecta'))
            ->assertOk()
            ->assertSee($env['productA']->name);

        $this->assertDatabaseHas('purchase_defestas', [
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'status' => 'pending',
        ]);

        // 2. Add 40 units via Opening Stock -> stock (40) > min_stock (5)
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opening_stock.store'), [
                'opening_date' => now()->toDateString(),
                'items' => [
                    [
                        'product_id' => $env['productA']->id,
                        'quantity' => 40,
                        'batch_number' => 'AWAL-DEF-1',
                        'expired_date' => now()->addYear()->toDateString(),
                    ],
                ],
            ])
            ->assertRedirect(route('inventory.opening_stock'));

        // 3. Re-opening Buku Defecta removes the stale auto-generated defecta for productA
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('purchasing.defecta'))
            ->assertOk()
            ->assertDontSee($env['productA']->name);

        $this->assertDatabaseMissing('purchase_defestas', [
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'status' => 'pending',
        ]);
    }

    public function test_sales_report_per_staff_aggregates_and_filters_accurately(): void
    {
        $env = $this->seedEnvironment();

        $batch = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'BATCH-STF',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 50,
            'current_stock' => 41,
            'status' => 'active',
        ]);

        $saleAlya1 = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'staff_name' => 'Alya',
            'work_shift_name' => 'Shift Pagi',
            'invoice_number' => 'INV-STAFF-1',
            'sale_date' => now(),
            'subtotal' => 10000,
            'grand_total' => 10000,
            'amount_paid' => 10000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        SaleItem::create([
            'sale_id' => $saleAlya1->id,
            'product_id' => $env['productA']->id,
            'product_batch_id' => $batch->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 10000,
        ]);

        $saleAlya2 = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'staff_name' => 'Alya',
            'work_shift_name' => 'Shift Pagi',
            'invoice_number' => 'INV-STAFF-2',
            'sale_date' => now(),
            'subtotal' => 15000,
            'grand_total' => 15000,
            'amount_paid' => 15000,
            'payment_method' => 'qris',
            'status' => 'completed',
        ]);
        SaleItem::create([
            'sale_id' => $saleAlya2->id,
            'product_id' => $env['productA']->id,
            'product_batch_id' => $batch->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 3,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 15000,
        ]);

        $saleTiti = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'staff_name' => 'Titi',
            'work_shift_name' => 'Shift Siang',
            'invoice_number' => 'INV-STAFF-3',
            'sale_date' => now(),
            'subtotal' => 20000,
            'grand_total' => 20000,
            'amount_paid' => 20000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        SaleItem::create([
            'sale_id' => $saleTiti->id,
            'product_id' => $env['productA']->id,
            'product_batch_id' => $batch->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 4,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 20000,
        ]);

        // 1. Per-staff tab aggregates all staff in the branch
        $resAll = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales', ['tab' => 'staff']));

        $resAll->assertOk()
            ->assertSee('(3 transaksi)')
            ->assertSee('Alya')
            ->assertSee('Titi')
            ->assertSee('INV-STAFF-1')
            ->assertSee('INV-STAFF-3');

        $staffBreakdown = $resAll->viewData('staffBreakdown');
        $this->assertCount(2, $staffBreakdown);
        $alyaRow = $staffBreakdown->firstWhere('staff_name', 'Alya');
        $titiRow = $staffBreakdown->firstWhere('staff_name', 'Titi');
        $this->assertEquals(2, $alyaRow->tx_count);
        $this->assertEquals(25000.0, $alyaRow->omzet);
        $this->assertEquals(10000.0, $alyaRow->cash_amount);
        $this->assertEquals(15000.0, $alyaRow->qris_amount);
        $this->assertEquals(0.0, $alyaRow->other_amount);
        $this->assertEquals(15000.0, $alyaRow->non_cash_amount);
        $this->assertEquals('Shift Pagi', $alyaRow->shifts_label);
        $this->assertEquals(55.6, $alyaRow->share_pct);
        $this->assertEquals(15000.0, $alyaRow->hpp);
        $this->assertEquals(10000.0, $alyaRow->margin);
        $this->assertEquals(1, $titiRow->tx_count);
        $this->assertEquals(20000.0, $titiRow->omzet);

        // 2. Filtering by ?staff=Alya filters summary and transaction list
        $resAlya = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales', ['staff' => 'Alya', 'tab' => 'transactions']));

        $resAlya->assertOk()
            ->assertSee('INV-STAFF-1')
            ->assertSee('INV-STAFF-2')
            ->assertDontSee('INV-STAFF-3');
        $this->assertEquals(25000.0, $resAlya->viewData('totalSales'));
        $this->assertEquals(2, $resAlya->viewData('totalTransactions'));
        $this->assertCount(1, $resAlya->viewData('staffDailyBreakdown'));

        // 2b. Filtering by ?shift=Shift Siang isolates Titi's shift sales
        $resShift = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales', ['shift' => 'Shift Siang', 'tab' => 'staff']));

        $resShift->assertOk()
            ->assertSee('Titi')
            ->assertDontSee('INV-STAFF-1');
        $this->assertEquals(20000.0, $resShift->viewData('totalSales'));

        // 3. Excel export includes Rekap Per Staff + Harian Per Staff worksheets and respects staff filter
        $resExcel = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales.export', ['staff' => 'Alya']));

        $resExcel->assertOk()
            ->assertSee('Rekap Per Staff', false)
            ->assertSee('Harian Per Staff', false)
            ->assertSee('INV-STAFF-1', false)
            ->assertDontSee('INV-STAFF-3', false);

        // 4. POS view renders selectStaffName picker populated with branch employees
        Employee::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'code' => 'EMP-ALYA',
            'name' => 'Alya Kasir',
            'position' => 'Kasir',
            'is_active' => true,
        ]);
        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'shift_name' => 'Pagi',
            'staff_name' => 'Alya Kasir',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('sales.pos'))
            ->assertOk()
            ->assertSee('selectStaffName', false)
            ->assertSee('Alya Kasir');
    }

    public function test_stock_opname_and_products_support_rack_filtering_and_sorting(): void
    {
        $env = $this->seedEnvironment();

        $env['productA']->update(['rack_location' => 'Rak B-02']);
        $env['productB']->update(['rack_location' => 'Rak A-01']);

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'B-RAKB',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 10,
            'current_stock' => 10,
            'status' => 'active',
        ]);

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productB']->id,
            'batch_number' => 'B-RAKA',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 6000,
            'initial_stock' => 15,
            'current_stock' => 15,
            'status' => 'active',
        ]);

        // 1. Open Stock Opname scoped specifically to Rak A-01
        $resScoped = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.store'), [
                'opname_date' => now()->toDateString(),
                'rack_location' => 'Rak A-01',
            ]);

        $scopedOpname = StockOpname::withoutGlobalScopes()->where('notes', 'Opname Rak: Rak A-01')->firstOrFail();
        $resScoped->assertRedirect(route('inventory.opname.show', $scopedOpname));
        $this->assertEquals(1, $scopedOpname->items()->count());
        $this->assertEquals($env['productB']->id, $scopedOpname->items()->first()->product_id);

        // 2. Open full Stock Opname: sorted by rack_location (Rak A-01 before Rak B-02) and filterable per rack
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.store'), [
                'opname_date' => now()->toDateString(),
                'rack_location' => 'all',
                'notes' => 'Semua Rak',
            ]);

        $fullOpname = StockOpname::withoutGlobalScopes()->where('notes', 'Semua Rak')->firstOrFail();

        $resFull = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('inventory.opname.show', $fullOpname));

        $resFull->assertOk()
            ->assertSeeInOrder([$env['productB']->name, $env['productA']->name]);

        $resFiltered = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('inventory.opname.show', ['opname' => $fullOpname, 'rack' => 'Rak B-02']));

        $resFiltered->assertOk()
            ->assertSee($env['productA']->name)
            ->assertDontSee('B-RAKA');

        // 3. Master Produk shows rack badge & filters by rack_location
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('products.index', ['rack_location' => 'Rak A-01']))
            ->assertOk()
            ->assertSee($env['productB']->name)
            ->assertDontSee($env['productA']->name);
    }

    public function test_stock_opname_supports_ed_correction_fefo_filter_and_add_different_ed_batch(): void
    {
        $env = $this->seedEnvironment();

        $expiredDate = now()->subDays(10)->toDateString();
        $nearDate = now()->addDays(30)->toDateString();
        $newFoundDate = now()->addYears(2)->toDateString();

        $batchNear = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'ED-NEAR',
            'expired_date' => $nearDate,
            'buy_price' => 3000,
            'initial_stock' => 8,
            'current_stock' => 8,
            'status' => 'active',
        ]);

        $batchExpired = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'ED-EXP',
            'expired_date' => $expiredDate,
            'buy_price' => 3000,
            'initial_stock' => 4,
            'current_stock' => 4,
            'status' => 'active',
        ]);

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.store'), [
                'opname_date' => now()->toDateString(),
                'notes' => 'Uji ED Opname',
            ]);

        $opname = StockOpname::withoutGlobalScopes()->where('notes', 'Uji ED Opname')->firstOrFail();

        // 1. FEFO order: expired batch appears before near-expired batch
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('inventory.opname.show', $opname))
            ->assertOk()
            ->assertSeeInOrder(['ED-EXP', 'ED-NEAR']);

        // 2. ED status filters isolate expired vs near_expired
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('inventory.opname.show', ['opname' => $opname, 'ed_status' => 'expired']))
            ->assertOk()
            ->assertSee('ED-EXP')
            ->assertDontSee('ED-NEAR');

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('inventory.opname.show', ['opname' => $opname, 'ed_status' => 'near_expired']))
            ->assertOk()
            ->assertSee('ED-NEAR')
            ->assertDontSee('ED-EXP');

        // 3. Add a newly found batch with different ED during opname
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.add_batch', $opname), [
                'product_id' => $env['productA']->id,
                'batch_number' => 'ED-BARU',
                'expired_date' => $newFoundDate,
                'physical_stock' => 7,
            ])
            ->assertSessionHas('success');

        $foundBatch = ProductBatch::withoutGlobalScopes()
            ->where('branch_id', $env['branch']->id)
            ->where('batch_number', 'ED-BARU')
            ->firstOrFail();
        $this->assertEquals(0.0, (float) $foundBatch->current_stock);

        // 4. Correct ED & batch number on existing item and approve session
        $nearOpnameItem = $opname->items()->where('product_batch_id', $batchNear->id)->firstOrFail();
        $foundOpnameItem = $opname->items()->where('product_batch_id', $foundBatch->id)->firstOrFail();
        $expOpnameItem = $opname->items()->where('product_batch_id', $batchExpired->id)->firstOrFail();

        $correctedDate = now()->addMonths(8)->toDateString();

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.reconcile', $opname), [
                'action' => 'approve',
                'items' => [
                    [
                        'id' => $nearOpnameItem->id,
                        'physical_stock' => 8,
                        'batch_number' => 'ED-NEAR-REV',
                        'expired_date' => $correctedDate,
                    ],
                    [
                        'id' => $expOpnameItem->id,
                        'physical_stock' => 4,
                        'batch_number' => 'ED-EXP',
                        'expired_date' => $expiredDate,
                    ],
                    [
                        'id' => $foundOpnameItem->id,
                        'physical_stock' => 7,
                        'batch_number' => 'ED-BARU',
                        'expired_date' => $newFoundDate,
                    ],
                ],
            ])
            ->assertRedirect(route('inventory.opname'));

        $batchNear->refresh();
        $foundBatch->refresh();
        $nearOpnameItem->refresh();

        $this->assertEquals('ED-NEAR-REV', $batchNear->batch_number);
        $this->assertEquals($correctedDate, $batchNear->expired_date->toDateString());
        $this->assertStringContainsString('Koreksi ED', (string) $nearOpnameItem->reason);
        $this->assertEquals(7.0, (float) $foundBatch->current_stock);
    }

    public function test_stock_opname_split_batch_splits_five_units_into_two_and_three_with_different_eds(): void
    {
        $env = $this->seedEnvironment();

        $batchOrig = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'ACR-ORIG',
            'expired_date' => '2027-04-21',
            'buy_price' => 3000,
            'initial_stock' => 5,
            'current_stock' => 5,
            'status' => 'active',
        ]);

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.store'), [
                'opname_date' => now()->toDateString(),
                'notes' => 'Uji Pecah Batch 5 -> 2+3',
            ]);

        $opname = StockOpname::withoutGlobalScopes()->where('notes', 'Uji Pecah Batch 5 -> 2+3')->firstOrFail();
        $origItem = $opname->items()->where('product_batch_id', $batchOrig->id)->firstOrFail();

        // Split 5 into 2 (ED 2027-04-21) + 3 (ED 2028-05-21)
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.split_batch', ['opname' => $opname, 'item' => $origItem]), [
                'keep_batch_number' => 'ACR-2027',
                'keep_expired_date' => '2027-04-21',
                'keep_physical_stock' => 2,
                'splits' => [
                    [
                        'batch_number' => 'ACR-2028',
                        'expired_date' => '2028-05-21',
                        'physical_stock' => 3,
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertEquals(2, $opname->items()->count());
        $splitBatch = ProductBatch::withoutGlobalScopes()
            ->where('branch_id', $env['branch']->id)
            ->where('batch_number', 'ACR-2028')
            ->firstOrFail();

        $splitItem = $opname->items()->where('product_batch_id', $splitBatch->id)->firstOrFail();

        // Reconcile opname
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.reconcile', $opname), [
                'action' => 'approve',
                'items' => [
                    [
                        'id' => $origItem->id,
                        'physical_stock' => 2,
                        'batch_number' => 'ACR-2027',
                        'expired_date' => '2027-04-21',
                    ],
                    [
                        'id' => $splitItem->id,
                        'physical_stock' => 3,
                        'batch_number' => 'ACR-2028',
                        'expired_date' => '2028-05-21',
                    ],
                ],
            ])
            ->assertRedirect(route('inventory.opname'));

        $batchOrig->refresh();
        $splitBatch->refresh();

        $this->assertEquals(2.0, (float) $batchOrig->current_stock);
        $this->assertEquals('2027-04-21', $batchOrig->expired_date->toDateString());
        $this->assertEquals(3.0, (float) $splitBatch->current_stock);
        $this->assertEquals('2028-05-21', $splitBatch->expired_date->toDateString());
        $this->assertEquals(
            5.0,
            (float) ProductBatch::withoutGlobalScopes()
                ->where('branch_id', $env['branch']->id)
                ->where('product_id', $env['productA']->id)
                ->sum('current_stock')
        );
    }

    public function test_stock_opname_can_remove_added_zero_stock_item_but_blocks_removing_system_stock_item(): void
    {
        $env = $this->seedEnvironment();

        $batchOrig = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'ORIG-DEL',
            'expired_date' => '2027-04-21',
            'buy_price' => 3000,
            'initial_stock' => 5,
            'current_stock' => 5,
            'status' => 'active',
        ]);

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.store'), [
                'opname_date' => now()->toDateString(),
                'notes' => 'Uji Hapus Item Tambahan',
            ]);

        $opname = StockOpname::withoutGlobalScopes()->where('notes', 'Uji Hapus Item Tambahan')->firstOrFail();
        $origItem = $opname->items()->where('product_batch_id', $batchOrig->id)->firstOrFail();

        // Add an extra 0-system-stock batch
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('inventory.opname.add_batch', $opname), [
                'product_id' => $env['productA']->id,
                'batch_number' => 'TEMP-ADD',
                'expired_date' => '2028-05-21',
                'physical_stock' => 30,
            ])
            ->assertSessionHas('success');

        $addedBatch = ProductBatch::withoutGlobalScopes()->where('batch_number', 'TEMP-ADD')->firstOrFail();
        $addedItem = $opname->items()->where('product_batch_id', $addedBatch->id)->firstOrFail();

        // Removing the original system-stock item must be blocked
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->delete(route('inventory.opname.remove_item', ['opname' => $opname, 'item' => $origItem]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('stock_opname_items', ['id' => $origItem->id]);

        // Removing the added 0-system-stock item succeeds and cleans up empty batch
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->delete(route('inventory.opname.remove_item', ['opname' => $opname, 'item' => $addedItem]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('stock_opname_items', ['id' => $addedItem->id]);
        $this->assertDatabaseMissing('product_batches', ['id' => $addedBatch->id]);
    }

    public function test_sidebar_places_laporan_and_akuntansi_under_penjualan_and_marketing_at_bottom(): void
    {
        $env = $this->seedEnvironment();

        $res = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales'));

        $res->assertOk();
        $html = $res->getContent();

        $posPenjualan = strpos($html, '<!-- 1. Dropdown Accordion: Penjualan -->');
        $posLaporan = strpos($html, '<!-- 2. Dropdown Accordion: Laporan -->');
        $posAkuntansi = strpos($html, '<!-- 3. Dropdown Accordion: Akuntansi & Keuangan -->');
        $posMasterProduk = strpos($html, '<!-- 2. Dropdown Accordion: Master Produk -->');
        $posMarketing = strpos($html, '<!-- Dropdown Accordion: Marketing (Dipindah ke Bawah) -->');
        $posPengaturan = strpos($html, '<!-- 7. Dropdown Accordion: Pengaturan');

        $this->assertNotFalse($posPenjualan);
        $this->assertNotFalse($posLaporan);
        $this->assertNotFalse($posAkuntansi);
        $this->assertNotFalse($posMasterProduk);
        $this->assertNotFalse($posMarketing);
        $this->assertNotFalse($posPengaturan);

        $this->assertTrue($posPenjualan < $posLaporan);
        $this->assertTrue($posLaporan < $posAkuntansi);
        $this->assertTrue($posAkuntansi < $posMasterProduk);
        $this->assertTrue($posMasterProduk < $posMarketing);
        $this->assertTrue($posMarketing < $posPengaturan);
    }

    public function test_sales_report_and_kpi_calculate_op_category_percentage_at_item_level(): void
    {
        $env = $this->seedEnvironment();

        $opClass = ProductClass::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'OP',
            'name' => 'Obat Prioritas',
            'is_active' => true,
        ]);

        $nonClass = ProductClass::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'NON',
            'name' => 'Non Prioritas',
            'is_active' => true,
        ]);

        $cat = ProductCategory::withoutGlobalScopes()->where('tenant_id', $env['tenant']->id)->firstOrFail();

        $opProduct = Product::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'product_category_id' => $cat->id,
            'product_class_id' => $opClass->id,
            'base_unit_id' => $env['unit']->id,
            'code' => 'OP-001',
            'name' => 'Vitamin C Prioritas',
            'buy_price' => 4000,
            'sell_price' => 10000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $nonProduct = Product::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'product_category_id' => $cat->id,
            'product_class_id' => $nonClass->id,
            'base_unit_id' => $env['unit']->id,
            'code' => 'NON-001',
            'name' => 'Obat Biasa NON',
            'buy_price' => 6000,
            'sell_price' => 10000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $uncatProduct = $env['productA']; // product_class_id = null

        $batchOp = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $opProduct->id,
            'batch_number' => 'B-OP-1',
            'expired_date' => now()->addYear()->toDateString(),
            'initial_stock' => 50,
            'current_stock' => 50,
            'buy_price' => 4000,
        ]);

        // Nota campuran: OP (2 * 10000 = 20000, retur 1 = 10000 => net 10000)
        // + NON (1 * 10000 = 10000)
        // + Tidak Berkategori (2 * 5000 = 10000)
        // Total net sales = 30000, OP net sales = 10000 => OP % = 33.33%
        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'staff_name' => 'ANGGI',
            'invoice_number' => 'INV-MIX-OP-1',
            'sale_date' => now(),
            'subtotal' => 40000,
            'grand_total' => 40000,
            'amount_paid' => 40000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $itemOp = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $opProduct->id,
            'product_batch_id' => $batchOp->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 2,
            'unit_price' => 10000,
            'cost_price' => 4000,
            'subtotal' => 20000,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $nonProduct->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 1,
            'unit_price' => 10000,
            'cost_price' => 6000,
            'subtotal' => 10000,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $uncatProduct->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 10000,
        ]);

        $saleReturn = SaleReturn::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'sale_id' => $sale->id,
            'return_number' => 'RET-OP-1',
            'return_date' => now(),
            'total_amount' => 10000,
            'compensation_type' => 'money',
            'refund_method' => 'cash',
            'user_id' => $env['kasir']->id,
            'reason' => 'Kurangi jumlah',
            'status' => 'completed',
        ]);

        SaleReturnItem::create([
            'sale_return_id' => $saleReturn->id,
            'sale_item_id' => $itemOp->id,
            'product_id' => $opProduct->id,
            'product_batch_id' => $batchOp->id,
            'quantity' => 1,
            'refund_price' => 10000,
            'subtotal' => 10000,
        ]);

        // 1. All categories: total net 30000, OP net 10000 (33.33%)
        $resAll = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales', ['staff' => 'ANGGI']));

        $resAll->assertOk()
            ->assertSee('Obat Prioritas (OP)')
            ->assertSee('33,33%');

        $this->assertEquals(30000.0, $resAll->viewData('allClassNetSales'));
        $this->assertEquals(10000.0, $resAll->viewData('opNetSales'));
        $this->assertEquals(33.33, $resAll->viewData('opPercentage'));

        // 2. Filter by OP only: excludes NON & uncategorized items from totals and Detail Transaksi
        $resOp = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales', ['staff' => 'ANGGI', 'product_class' => $opClass->id]));

        $resOp->assertOk()
            ->assertSee('Vitamin C Prioritas')
            ->assertDontSee('Obat Biasa NON')
            ->assertDontSee('Paracetamol 500mg');

        $this->assertEquals(10000.0, $resOp->viewData('netSales'));
        $this->assertEquals(8000.0, $resOp->viewData('totalHpp'));
        $this->assertEquals(2000.0, $resOp->viewData('totalMargin'));
        $this->assertEquals(33.33, $resOp->viewData('selectedCategoryPercentage'));

        // 3. Filter by uncategorized only
        $resUncat = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales', ['staff' => 'ANGGI', 'product_class' => 'uncategorized']));

        $resUncat->assertOk()
            ->assertSee('Paracetamol 500mg')
            ->assertDontSee('Vitamin C Prioritas')
            ->assertDontSee('Obat Biasa NON');
        $this->assertEquals(10000.0, $resUncat->viewData('netSales'));

        // 4. KPI Report & Excel export compute per-staff OP omzet & OP %
        $resKpi = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.kpi', ['branch_id' => $env['branch']->id]));

        $resKpi->assertOk()
            ->assertSee('Obat Prioritas (OP)')
            ->assertSee('33,33%');

        $anggiKpi = collect($resKpi->viewData('cashierSummary'))->firstWhere('cashier_name', 'ANGGI');
        $this->assertNotNull($anggiKpi);
        $this->assertEquals(30000.0, $anggiKpi['total_omzet']);
        $this->assertEquals(10000.0, $anggiKpi['op_omzet']);
        $this->assertEquals(33.33, $anggiKpi['op_pct']);
        $this->assertEquals(2000.0, $anggiKpi['op_margin']);
        $this->assertEquals('30,01% - 35%', $anggiKpi['op_bonus_tier']);
        $this->assertEquals(100000.0, $anggiKpi['op_bonus']);

        $resKpiExcel = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.kpi.export', ['branch_id' => $env['branch']->id]));

        $resKpiExcel->assertOk()
            ->assertSee('Omzet OP (Rp)', false)
            ->assertSee('Bonus OP (Rp)', false)
            ->assertSee('33,33%', false)
            ->assertSee('100000', false);
    }

    public function test_kpi_tiered_op_bonus_calculation_and_custom_tiers(): void
    {
        $env = $this->seedEnvironment();

        $opClass = ProductClass::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'OP',
            'name' => 'Obat Prioritas',
            'is_active' => true,
        ]);

        $nonClass = ProductClass::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'NON',
            'name' => 'Non Prioritas',
            'is_active' => true,
        ]);

        $cat = ProductCategory::withoutGlobalScopes()->where('tenant_id', $env['tenant']->id)->firstOrFail();

        $opProduct = Product::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'product_category_id' => $cat->id,
            'product_class_id' => $opClass->id,
            'base_unit_id' => $env['unit']->id,
            'code' => 'OP-TIER',
            'name' => 'Produk OP Tier',
            'buy_price' => 500,
            'sell_price' => 1000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $nonProduct = Product::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'product_category_id' => $cat->id,
            'product_class_id' => $nonClass->id,
            'base_unit_id' => $env['unit']->id,
            'code' => 'NON-TIER',
            'name' => 'Produk NON Tier',
            'buy_price' => 700,
            'sell_price' => 1000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        // Helper to create 100k sale with exact OP% (20%, 28%, 32%, 38%, 45%)
        $cases = [
            'CITRA' => 20, // < 27% -> 0
            'DINA' => 28,  // 27-30% -> 50.000
            'EKA' => 32,   // 30.01-35% -> 100.000
            'FANI' => 38,  // 35.01-40% -> 150.000
            'GITA' => 45,  // >= 40.01% -> 175.000
        ];

        $seq = 1;
        foreach ($cases as $staff => $opPct) {
            $opAmt = $opPct * 1000;
            $nonAmt = (100 - $opPct) * 1000;

            $sale = Sale::withoutGlobalScopes()->create([
                'tenant_id' => $env['tenant']->id,
                'branch_id' => $env['branch']->id,
                'user_id' => $env['kasir']->id,
                'staff_name' => $staff,
                'invoice_number' => 'INV-TIER-'.$seq++,
                'sale_date' => now(),
                'subtotal' => 100000,
                'grand_total' => 100000,
                'amount_paid' => 100000,
                'payment_method' => 'cash',
                'status' => 'completed',
            ]);

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $opProduct->id,
                'unit_id' => $env['unit']->id,
                'quantity' => $opPct,
                'unit_price' => 1000,
                'cost_price' => 500,
                'subtotal' => $opAmt,
            ]);

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $nonProduct->id,
                'unit_id' => $env['unit']->id,
                'quantity' => 100 - $opPct,
                'unit_price' => 1000,
                'cost_price' => 700,
                'subtotal' => $nonAmt,
            ]);
        }

        $res = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.kpi', ['branch_id' => $env['branch']->id]));

        $res->assertOk();
        $summary = collect($res->viewData('cashierSummary'))->keyBy('cashier_name');

        $this->assertEquals(0.0, $summary['CITRA']['op_bonus']);
        $this->assertEquals(50000.0, $summary['DINA']['op_bonus']);
        $this->assertEquals(100000.0, $summary['EKA']['op_bonus']);
        $this->assertEquals(150000.0, $summary['FANI']['op_bonus']);
        $this->assertEquals(175000.0, $summary['GITA']['op_bonus']);
        $this->assertEquals(475000.0, $res->viewData('totalOpBonus'));

        // Owner updates custom tiers
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('reports.kpi.bonus_tiers'), [
                'tiers' => [
                    ['min_pct' => 25, 'max_pct' => 35, 'bonus' => 75000],
                    ['min_pct' => 35.01, 'max_pct' => null, 'bonus' => 200000],
                ],
            ])
            ->assertSessionHas('success');

        $resCustom = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.kpi', ['branch_id' => $env['branch']->id]));

        $customSummary = collect($resCustom->viewData('cashierSummary'))->keyBy('cashier_name');
        $this->assertEquals(0.0, $customSummary['CITRA']['op_bonus']);
        $this->assertEquals(75000.0, $customSummary['DINA']['op_bonus']);
        $this->assertEquals(75000.0, $customSummary['EKA']['op_bonus']);
        $this->assertEquals(200000.0, $customSummary['FANI']['op_bonus']);
        $this->assertEquals(200000.0, $customSummary['GITA']['op_bonus']);

        // Reset back to default
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('reports.kpi.bonus_tiers'), ['reset_default' => 1])
            ->assertSessionHas('success');

        $resReset = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.kpi', ['branch_id' => $env['branch']->id]));
        $this->assertEquals(475000.0, $resReset->viewData('totalOpBonus'));
    }

    public function test_realistic_complete_testing_seeder_populates_classes_op_sales_care_and_returns(): void
    {
        $env = $this->seedEnvironment();
        $cat = ProductCategory::withoutGlobalScopes()->where('tenant_id', $env['tenant']->id)->firstOrFail();

        foreach (range(1, 5) as $idx) {
            Product::withoutGlobalScopes()->create([
                'tenant_id' => $env['tenant']->id,
                'product_category_id' => $cat->id,
                'base_unit_id' => $env['unit']->id,
                'code' => 'SEED-PRD-'.$idx,
                'name' => 'Obat Seed '.$idx,
                'buy_price' => 10000,
                'sell_price' => 12000 + ($idx * 4000),
                'min_stock' => 5,
                'is_active' => true,
            ]);
        }

        $this->seed(\Database\Seeders\RealisticCompleteTestingSeeder::class);

        $this->assertTrue(ProductClass::withoutGlobalScopes()->where('code', 'OP')->exists());
        $this->assertTrue(ProductClass::withoutGlobalScopes()->where('code', 'NON')->exists());
        $this->assertGreaterThan(0, Sale::withoutGlobalScopes()->where('invoice_number', 'like', 'INV-OPK-%')->count());
        $this->assertGreaterThan(0, SaleReturn::withoutGlobalScopes()->count());
        $this->assertGreaterThan(0, \App\Modules\Sales\Models\PharmacyCareRecord::withoutGlobalScopes()->count());
    }

    public function test_owner_sees_and_can_crud_product_categories_margin_categories_and_classes(): void
    {
        $env = $this->seedEnvironment();

        // Owner (non-superadmin) must see CRUD buttons on all 3 pages
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('products.categories'))
            ->assertOk()
            ->assertSee('+ Tambah Kategori');

        $this->actingAs($env['owner'])
            ->get(route('products.margin_categories'))
            ->assertOk()
            ->assertSee('+ Tambah Kategori');

        $this->actingAs($env['owner'])
            ->get(route('products.classes'))
            ->assertOk()
            ->assertSee('+ Tambah Kelas');

        // 1. Kategori Produk CRUD
        $this->actingAs($env['owner'])
            ->post(route('products.categories.store'), ['code' => 'VIT', 'name' => 'Vitamin Anak'])
            ->assertSessionHas('success');

        $cat = ProductCategory::withoutGlobalScopes()->where('code', 'VIT')->firstOrFail();

        $this->actingAs($env['owner'])
            ->put(route('products.categories.update', $cat), ['code' => 'VIT-2', 'name' => 'Vitamin & Suplemen'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('product_categories', ['id' => $cat->id, 'code' => 'VIT-2', 'name' => 'Vitamin & Suplemen']);

        $this->actingAs($env['owner'])
            ->delete(route('products.categories.destroy', $cat))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('product_categories', ['id' => $cat->id]);

        // 2. Kategori Margin CRUD
        $this->actingAs($env['owner'])
            ->post(route('products.margin_categories.store'), [
                'name' => 'Margin Test',
                'markup_main' => 25,
                'markup_prescription' => 30,
                'markup_wholesale' => 15,
                'is_active' => 1,
            ])
            ->assertSessionHas('success');
        $mc = \App\Modules\Product\Models\MarginCategory::withoutGlobalScopes()->where('name', 'Margin Test')->firstOrFail();

        $this->actingAs($env['owner'])
            ->put(route('products.margin_categories.update', $mc), [
                'name' => 'Margin Test Update',
                'markup_main' => 35,
                'markup_prescription' => 40,
                'markup_wholesale' => 20,
                'is_active' => 1,
            ])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('margin_categories', ['id' => $mc->id, 'name' => 'Margin Test Update']);

        $this->actingAs($env['owner'])
            ->delete(route('products.margin_categories.destroy', $mc))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('margin_categories', ['id' => $mc->id]);

        // 3. Kelas Produk CRUD
        $this->actingAs($env['owner'])
            ->post(route('products.classes.store'), ['code' => 'OP2', 'name' => 'Prioritas 2', 'is_active' => 1])
            ->assertSessionHas('success');
        $pc = ProductClass::withoutGlobalScopes()->where('code', 'OP2')->firstOrFail();

        $this->actingAs($env['owner'])
            ->put(route('products.classes.update', $pc), ['code' => 'OP2U', 'name' => 'Prioritas 2 Updated', 'is_active' => 1])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('product_classes', ['id' => $pc->id, 'code' => 'OP2U', 'name' => 'Prioritas 2 Updated']);

        $this->actingAs($env['owner'])
            ->delete(route('products.classes.destroy', $pc))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('product_classes', ['id' => $pc->id]);
    }

    public function test_realistic_today_230_sales_seeder_creates_230_transactions(): void
    {
        $env = $this->seedEnvironment();

        $this->seed(\Database\Seeders\RealisticToday230SalesSeeder::class);

        $todayStr = now()->toDateString();
        $count = Sale::withoutGlobalScopes()
            ->where('tenant_id', $env['tenant']->id)
            ->whereBetween('sale_date', ["{$todayStr} 00:00:00", "{$todayStr} 23:59:59"])
            ->count();

        $this->assertSame(230, $count);
    }

    public function test_reports_include_approved_sale_returns_from_pos_ui(): void
    {
        $env = $this->seedEnvironment();

        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'staff_name' => 'Alya',
            'invoice_number' => 'INV-APR-RET-1',
            'sale_date' => now(),
            'subtotal' => 20000,
            'grand_total' => 20000,
            'amount_paid' => 20000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $env['productA']->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 4,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'subtotal' => 20000,
        ]);

        // Status 'approved' (as created by SalesService::processReturn)
        $ret = SaleReturn::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'sale_id' => $sale->id,
            'return_number' => 'RET-APR-1',
            'return_date' => now(),
            'total_amount' => 5000,
            'compensation_type' => 'money',
            'refund_method' => 'cash',
            'user_id' => $env['kasir']->id,
            'reason' => 'Retur via POS',
            'status' => 'approved',
        ]);

        SaleReturnItem::create([
            'sale_return_id' => $ret->id,
            'sale_item_id' => $saleItem->id,
            'product_id' => $env['productA']->id,
            'quantity' => 1,
            'refund_price' => 5000,
            'subtotal' => 5000,
        ]);

        $resSales = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.sales'));

        $resSales->assertOk();
        $this->assertEquals(5000.0, $resSales->viewData('totalReturns'));
        $this->assertEquals(15000.0, $resSales->viewData('netSales'));
        $this->assertEquals(3000.0, $resSales->viewData('hppReturns'));

        $resKpi = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.kpi', ['branch_id' => $env['branch']->id]));

        $resKpi->assertOk();
        $this->assertEquals(15000.0, $resKpi->viewData('totalOmzet'));
    }

    public function test_backup_settings_can_be_saved_and_run_to_google_drive_and_email_without_storing_on_server(): void
    {
        $env = $this->seedEnvironment();
        $tenantId = $env['tenant']->id;
        $backupDir = storage_path('app/backups/tenant-' . $tenantId);
        \Illuminate\Support\Facades\File::deleteDirectory($backupDir);

        \Illuminate\Support\Facades\Mail::fake();
        \Illuminate\Support\Facades\Http::fake([
            'https://script.google.com/*' => \Illuminate\Support\Facades\Http::response(['ok' => true], 200),
        ]);

        $saveRes = $this->actingAs($env['owner'])
            ->post(route('settings.customization.save'), [
                'active_tab' => 'backup',
                'backup_enabled' => '1',
                'backup_frequency' => 'daily',
                'backup_time' => '02:30',
                'backup_destinations' => ['google_drive', 'email'],
                'backup_email' => 'owner@apotekhutama.test',
                'backup_gdrive_mode' => 'webhook',
                'backup_gdrive_webhook_url' => 'https://script.google.com/macros/s/test-webhook/exec',
                'backup_gdrive_folder_id' => 'folder-123',
            ]);

        $saveRes->assertRedirect(route('settings.customization', ['tab' => 'backup']));

        $pageRes = $this->actingAs($env['owner'])->get(route('settings.customization', ['tab' => 'backup']));
        $pageRes->assertOk();
        $pageRes->assertSee('Backup Otomatis');
        $pageRes->assertSee('tidak disimpan di server');

        $runRes = $this->actingAs($env['owner'])->post(route('settings.backup.run'));
        $runRes->assertRedirect(route('settings.customization', ['tab' => 'backup']));
        $runRes->assertSessionHas('success');

        $this->assertSame('success', PharmacySetting::getValue($tenantId, 'backup_last_status'));
        $filename = PharmacySetting::getValue($tenantId, 'backup_last_file');
        $this->assertNotEmpty($filename);
        $this->assertDirectoryDoesNotExist($backupDir);

        \Illuminate\Support\Facades\Http::assertSent(function ($request) use ($filename) {
            return str_contains($request->url(), 'script.google.com')
                && $request['filename'] === $filename
                && $request['folder_id'] === 'folder-123'
                && ! empty($request['content_base64']);
        });

        $dlRes = $this->actingAs($env['owner'])->post(route('settings.backup.download_now'));
        $dlRes->assertOk();
        $this->assertStringContainsString('attachment;', (string) $dlRes->headers->get('Content-Disposition'));
        $this->assertDirectoryDoesNotExist($backupDir);

        // User can also disable automatic backup and uncheck all cloud destinations
        $disableRes = $this->actingAs($env['owner'])
            ->post(route('settings.customization.save'), [
                'active_tab' => 'backup',
                'backup_enabled' => '0',
                'backup_destinations' => [],
            ]);
        $disableRes->assertRedirect(route('settings.customization', ['tab' => 'backup']));
        $this->assertSame('0', PharmacySetting::getValue($tenantId, 'backup_enabled'));
        $this->assertSame('[]', PharmacySetting::getValue($tenantId, 'backup_destinations'));
    }

    public function test_scheduled_backup_command_runs_only_when_enabled_and_due(): void
    {
        $env = $this->seedEnvironment();
        $tenantId = $env['tenant']->id;
        $backupDir = storage_path('app/backups/tenant-' . $tenantId);
        \Illuminate\Support\Facades\File::deleteDirectory($backupDir);

        \Illuminate\Support\Facades\Http::fake([
            'https://script.google.com/*' => \Illuminate\Support\Facades\Http::response(['ok' => true], 200),
        ]);

        PharmacySetting::setValue($tenantId, 'backup_enabled', '1');
        PharmacySetting::setValue($tenantId, 'backup_frequency', 'hourly');
        PharmacySetting::setValue($tenantId, 'backup_destinations', json_encode(['google_drive']));
        PharmacySetting::setValue($tenantId, 'backup_gdrive_mode', 'webhook');
        PharmacySetting::setValue($tenantId, 'backup_gdrive_webhook_url', 'https://script.google.com/macros/s/test-cron/exec');

        $exitCode = \Illuminate\Support\Facades\Artisan::call('db:backup', ['--scheduled' => true]);
        $this->assertSame(0, $exitCode);
        $this->assertSame('success', PharmacySetting::getValue($tenantId, 'backup_last_status'));
        $this->assertDirectoryDoesNotExist($backupDir);
    }

    public function test_prescription_dispense_includes_pharmacy_and_extra_fees_and_marks_completed(): void
    {
        $env = $this->seedEnvironment();

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'RX-BATCH-1',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 20,
            'current_stock' => 20,
            'status' => 'active',
        ]);

        $doctor = \App\Modules\Business\Models\Doctor::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'name' => 'dr. Andi',
            'sip_number' => 'SIP-001',
            'is_active' => true,
        ]);

        $pharmacist = \App\Modules\Business\Models\Pharmacist::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'name' => 'Apt. Sinta',
            'sipa_number' => 'SIPA-001',
            'is_active' => true,
        ]);

        // Kasir (without sales.price_override) dispenses prescription directly with Jasa Farmasi 2000 + Extra Fee 1000
        $res = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('prescriptions.store'), [
                'action_mode' => 'dispense',
                'patient_name' => 'Budi Santoso',
                'doctor_id' => $doctor->id,
                'pharmacist_id' => $pharmacist->id,
                'prescription_date' => now()->format('Y-m-d\TH:i'),
                'r_groups' => [
                    ['r_number' => 'R/1', 'pharmacy_fee' => 2000, 'notes' => 'Racik kapsul'],
                ],
                'items' => [
                    [
                        'r_number' => 'R/1',
                        'product_id' => $env['productA']->id,
                        'quantity_prescribed' => 2,
                        'unit_price' => 6000,
                        'dosage_instructions' => '3 x 1 kapsul',
                    ],
                ],
                'payment_method' => 'cash',
                'discount_type' => 'none',
                'discount_value' => 0,
                'extra_fee' => 1000,
                'amount_paid' => 15000,
            ]);

        $res->assertRedirect(route('sales.index'));
        $res->assertSessionHas('success');

        $rx = \App\Modules\Prescription\Models\Prescription::withoutGlobalScopes()->latest('id')->first();
        $this->assertNotNull($rx);
        $this->assertSame('completed', $rx->status);

        $sale = Sale::withoutGlobalScopes()->where('prescription_id', $rx->id)->first();
        $this->assertNotNull($sale);
        // 2 * 6000 (items) + 2000 (jasa farmasi) + 1000 (extra fee) = 15000
        $this->assertEquals(15000.0, (float) $sale->subtotal);
        $this->assertEquals(15000.0, (float) $sale->grand_total);
        $this->assertEquals(0.0, (float) $sale->change_due);

        $salesIndexRes = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('sales.index'));
        $salesIndexRes->assertOk();
        $salesIndexRes->assertSee('Resep Dokter');
        $salesIndexRes->assertSee($sale->invoice_number);

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('prescriptions.index'))
            ->assertRedirect(route('prescriptions.create'));
    }

    public function test_pos_checkout_with_validated_prescription_marks_prescription_completed(): void
    {
        $env = $this->seedEnvironment();

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'RX-BATCH-2',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 20,
            'current_stock' => 20,
            'status' => 'active',
        ]);

        $doctor = \App\Modules\Business\Models\Doctor::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'name' => 'dr. Rina',
            'sip_number' => 'SIP-002',
            'is_active' => true,
        ]);

        $rx = \App\Modules\Prescription\Models\Prescription::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'doctor_id' => $doctor->id,
            'prescription_number' => 'RXP-TEST-01',
            'prescription_date' => now()->toDateString(),
            'patient_name' => 'Siti Aminah',
            'status' => 'validated',
            'validated_at' => now(),
        ]);

        $rxItem = \App\Modules\Prescription\Models\PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'product_id' => $env['productA']->id,
            'quantity_prescribed' => 3,
            'quantity_dispensed' => 0,
            'dosage_instructions' => '3 x 1',
        ]);

        $this->actingAs($env['kasir']);
        TenantContext::setTenant($env['tenant']);
        TenantContext::setBranch($env['branch']);

        /** @var \App\Modules\Sales\Services\SalesService $salesService */
        $salesService = app(\App\Modules\Sales\Services\SalesService::class);
        $sale = $salesService->checkout([
            'items' => [
                ['product_id' => $env['productA']->id, 'quantity' => 3, 'unit_price' => 5000],
            ],
            'prescription_id' => $rx->id,
            'sale_type' => 'prescription',
            'payment_method' => 'cash',
            'amount_paid' => 15000,
        ]);

        $this->assertSame($rx->id, $sale->prescription_id);
        $this->assertSame('completed', $rx->fresh()->status);
        $this->assertEquals(3.0, (float) $rxItem->fresh()->quantity_dispensed);
    }

    public function test_purchase_invoice_show_displays_hpp_trend_and_updates_product_and_unit_prices(): void
    {
        $env = $this->seedEnvironment();

        $boxUnit = ProductUnit::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'BOX',
            'name' => 'Box',
        ]);

        $conversion = \App\Modules\Product\Models\ProductUnitConversion::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'product_id' => $env['productA']->id,
            'from_unit_id' => $boxUnit->id,
            'to_unit_id' => $env['unit']->id,
            'conversion_factor' => 10,
            'sell_price' => 50000,
        ]);

        $prevInv = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'supplier_id' => $env['supplier']->id,
            'user_id' => $env['owner']->id,
            'invoice_number' => 'FAK-PREV-1',
            'invoice_date' => now()->subDays(5)->toDateString(),
            'due_date' => now()->addDays(25)->toDateString(),
            'subtotal' => 30000,
            'grand_total' => 30000,
            'amount_paid' => 0,
            'balance_due' => 30000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $prevInv->id,
            'product_id' => $env['productA']->id,
            'unit_id' => $env['unit']->id,
            'conversion_factor' => 1,
            'batch_number' => 'B-PREV',
            'expired_date' => now()->addYear()->toDateString(),
            'quantity' => 10,
            'base_quantity' => 10,
            'buy_price' => 3000,
            'hpp_per_base_unit' => 3000,
            'subtotal' => 30000,
        ]);

        PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $prevInv->id,
            'product_id' => $env['productB']->id,
            'unit_id' => $env['unit']->id,
            'conversion_factor' => 1,
            'batch_number' => 'B-PREV-2',
            'expired_date' => now()->addYear()->toDateString(),
            'quantity' => 10,
            'base_quantity' => 10,
            'buy_price' => 6000,
            'hpp_per_base_unit' => 6000,
            'subtotal' => 60000,
        ]);

        $currInv = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'supplier_id' => $env['supplier']->id,
            'user_id' => $env['owner']->id,
            'invoice_number' => 'FAK-CURR-1',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 35000,
            'grand_total' => 35000,
            'amount_paid' => 0,
            'balance_due' => 35000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        $currItem = PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $currInv->id,
            'product_id' => $env['productA']->id,
            'unit_id' => $env['unit']->id,
            'conversion_factor' => 1,
            'batch_number' => 'B-CURR',
            'expired_date' => now()->addYear()->toDateString(),
            'quantity' => 10,
            'base_quantity' => 10,
            'buy_price' => 3500,
            'hpp_per_base_unit' => 3500,
            'subtotal' => 35000,
        ]);

        PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $currInv->id,
            'product_id' => $env['productB']->id,
            'unit_id' => $env['unit']->id,
            'conversion_factor' => 1,
            'batch_number' => 'B-CURR-2',
            'expired_date' => now()->addYear()->toDateString(),
            'quantity' => 10,
            'base_quantity' => 10,
            'buy_price' => 5200,
            'hpp_per_base_unit' => 5200,
            'subtotal' => 52000,
        ]);

        $showRes = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('purchasing.invoices.show', $currInv));

        $showRes->assertOk();
        $showRes->assertSee('naik Rp 500');
        $showRes->assertSee('beli sebelumnya Rp 3.000');
        $showRes->assertSee('turun Rp 800');
        $showRes->assertSee('beli sebelumnya Rp 6.000');
        $showRes->assertSee('background-color: #fceeb5;', false);
        $showRes->assertSee('background-color: #c8f3dc;', false);
        $showRes->assertSee('Sesuaikan Harga Jual');
        $showRes->assertSee('harga paket');
        $showRes->assertSee('Resep');
        $showRes->assertSee('Grosir');

        $updateRes = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->put(route('purchasing.invoices.update', $currInv), [
                'invoice_date' => $currInv->invoice_date->toDateString(),
                'due_date' => $currInv->due_date->toDateString(),
                'items' => [
                    [
                        'id' => $currItem->id,
                        'batch_number' => 'B-CURR',
                        'expired_date' => $currItem->expired_date->toDateString(),
                        'product_buy_price' => 3500,
                        'product_sell_price' => 6000,
                        'product_prescription_price' => 6500,
                        'product_wholesale_price' => 5500,
                        'unit_conversions' => [
                            ['id' => $conversion->id, 'sell_price' => 58000],
                        ],
                    ],
                ],
            ]);

        $updateRes->assertRedirect(route('purchasing.invoices.show', $currInv));
        $this->assertEquals(3500.0, (float) $env['productA']->fresh()->buy_price);
        $this->assertEquals(6000.0, (float) $env['productA']->fresh()->sell_price);
        $this->assertEquals(6500.0, (float) $env['productA']->fresh()->prescription_price);
        $this->assertEquals(5500.0, (float) $env['productA']->fresh()->wholesale_price);
        $this->assertEquals(58000.0, (float) $conversion->fresh()->sell_price);
    }

    public function test_product_sales_report_matches_farmalite_columns_with_returns_and_stock(): void
    {
        $env = $this->seedEnvironment();

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'PS-B1',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 20,
            'current_stock' => 12,
            'status' => 'active',
        ]);

        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['owner']->id,
            'invoice_number' => 'INV-PS-1',
            'sale_date' => now(),
            'sale_type' => 'regular',
            'subtotal' => 20000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 20000,
            'amount_paid' => 20000,
            'change_due' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $env['productA']->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 4,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'discount_amount' => 0,
            'subtotal' => 20000,
        ]);

        $ret = SaleReturn::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'sale_id' => $sale->id,
            'return_number' => 'RET-PS-1',
            'return_date' => now(),
            'total_amount' => 5000,
            'compensation_type' => 'money',
            'refund_method' => 'cash',
            'user_id' => $env['owner']->id,
            'reason' => 'Retur uji',
            'status' => 'approved',
        ]);

        SaleReturnItem::create([
            'sale_return_id' => $ret->id,
            'sale_item_id' => $saleItem->id,
            'product_id' => $env['productA']->id,
            'quantity' => 1,
            'refund_price' => 5000,
            'subtotal' => 5000,
        ]);

        $res = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.product_sales', [
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
            ]));

        $res->assertOk();
        $res->assertSee('Laporan Penjualan per Produk');
        $res->assertSee('Paracetamol 500mg');
        $res->assertSee('1x');
        $res->assertSee('20.000');
        $res->assertSee('15.000');
        $res->assertSee('9.000');
        $res->assertSee('6.000');
    }

    public function test_all_parameterless_get_routes_render_without_server_errors(): void
    {
        $env = $this->seedEnvironment();

        // Also seed a super_admin user so superadmin-only routes can be tested cleanly without 500s
        $superAdmin = User::create([
            'tenant_id' => $env['tenant']->id,
            'name' => 'Super Admin Test',
            'email' => 'sa-smoke@apotek.test',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'is_active' => true,
            'current_branch_id' => $env['branch']->id,
        ]);

        $failures = [];
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $uri = $route->uri();
            if (
                str_contains($uri, '{')
                || str_starts_with($uri, 'sanctum/')
                || str_starts_with($uri, '_')
                || $uri === 'up'
                || str_contains($uri, 'export')
                || str_contains($uri, 'download')
                || str_contains($uri, 'logout')
            ) {
                continue;
            }

            $res = $this->actingAs($superAdmin)
                ->withSession(['active_branch_id' => $env['branch']->id])
                ->get('/' . ltrim($uri, '/'));

            if ($res->getStatusCode() >= 500) {
                $failures[] = $uri . ' -> HTTP ' . $res->getStatusCode() . ': ' . ($res->exception?->getMessage() ?? 'Server Error');
            }
        }

        $this->assertSame([], $failures, "Route(s) returned 500:\n" . implode("\n", $failures));

        // Explicitly assert critical interactive pages return 200 OK
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('prescriptions.create'))
            ->assertOk()
            ->assertSee('rxProducts');

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.product_sales'))
            ->assertOk();

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('settings.customization', ['tab' => 'backup']))
            ->assertOk();
    }

    public function test_sales_index_supports_search_status_sale_type_date_and_only_returns_filters(): void
    {
        $env = $this->seedEnvironment();

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'CUST-FLT-1',
            'name' => 'Pasien Filter Resep',
            'is_active' => true,
        ]);

        $rxSale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-RX-FLT',
            'sale_date' => now()->subDays(1),
            'sale_type' => 'prescription',
            'subtotal' => 10000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 10000,
            'amount_paid' => 10000,
            'change_due' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);

        SaleItem::create([
            'sale_id' => $rxSale->id,
            'product_id' => $env['productA']->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'discount_amount' => 0,
            'subtotal' => 10000,
        ]);

        $regSaleWithReturn = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'invoice_number' => 'INV-REG-RET',
            'sale_date' => now(),
            'sale_type' => 'regular',
            'subtotal' => 10000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 10000,
            'amount_paid' => 0,
            'change_due' => 0,
            'balance_due' => 10000,
            'payment_method' => 'credit',
            'payment_status' => 'unpaid',
            'status' => 'completed',
        ]);

        $retItem = SaleItem::create([
            'sale_id' => $regSaleWithReturn->id,
            'product_id' => $env['productB']->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 1,
            'unit_price' => 10000,
            'cost_price' => 6000,
            'discount_amount' => 0,
            'subtotal' => 10000,
        ]);

        $ret = SaleReturn::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'sale_id' => $regSaleWithReturn->id,
            'return_number' => 'RET-FLT-1',
            'return_date' => now(),
            'total_amount' => 10000,
            'compensation_type' => 'money',
            'refund_method' => 'cash',
            'user_id' => $env['kasir']->id,
            'reason' => 'Retur uji filter',
            'status' => 'approved',
        ]);

        SaleReturnItem::create([
            'sale_return_id' => $ret->id,
            'sale_item_id' => $retItem->id,
            'product_id' => $env['productB']->id,
            'quantity' => 1,
            'refund_price' => 10000,
            'subtotal' => 10000,
        ]);

        // Filter by sale_type = prescription
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('sales.index', ['sale_type' => 'prescription']))
            ->assertOk()
            ->assertSee('INV-RX-FLT')
            ->assertDontSee('INV-REG-RET');

        // Filter by payment_status = unpaid & only_returns = 1 & product search
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('sales.index', [
                'search' => 'Amoxicillin',
                'payment_status' => 'unpaid',
                'only_returns' => '1',
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('INV-REG-RET')
            ->assertSee('Ada Retur')
            ->assertDontSee('INV-RX-FLT');
    }

    public function test_product_sales_report_filters_by_staff_and_time_range_and_shows_staff_names(): void
    {
        $env = $this->seedEnvironment();

        $morningSale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['kasir']->id,
            'staff_name' => 'Budi Santoso',
            'invoice_number' => 'INV-TIME-1',
            'sale_date' => now()->format('Y-m-d') . ' 09:30:00',
            'sale_type' => 'regular',
            'subtotal' => 10000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 10000,
            'amount_paid' => 10000,
            'change_due' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);

        SaleItem::create([
            'sale_id' => $morningSale->id,
            'product_id' => $env['productA']->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'discount_amount' => 0,
            'subtotal' => 10000,
        ]);

        $afternoonSale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'user_id' => $env['owner']->id,
            'staff_name' => 'Maya Putri',
            'invoice_number' => 'INV-TIME-2',
            'sale_date' => now()->format('Y-m-d') . ' 16:45:00',
            'sale_type' => 'regular',
            'subtotal' => 20000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 20000,
            'amount_paid' => 20000,
            'change_due' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);

        SaleItem::create([
            'sale_id' => $afternoonSale->id,
            'product_id' => $env['productB']->id,
            'unit_id' => $env['unit']->id,
            'quantity' => 2,
            'unit_price' => 10000,
            'cost_price' => 6000,
            'discount_amount' => 0,
            'subtotal' => 20000,
        ]);

        // Unfiltered shows both products & both staff names
        $allRes = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.product_sales', [
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
            ]));
        $allRes->assertOk();
        $allRes->assertSee('Budi Santoso');
        $allRes->assertSee('Maya Putri');
        $allRes->assertSee('Paracetamol 500mg');
        $allRes->assertSee('Amoxicillin 500mg');

        // Filtered by staff & morning hours shows only Budi Santoso + Paracetamol 500mg
        $filteredRes = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('reports.product_sales', [
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'staff' => 'Budi Santoso',
            ]));
        $filteredRes->assertOk();
        $filteredRes->assertSee('Paracetamol 500mg');
        $filteredRes->assertDontSee('Amoxicillin 500mg');
    }

    public function test_prescription_create_14_columns_conversion_discount_and_etiket_work_end_to_end(): void
    {
        $env = $this->seedEnvironment();

        $boxUnit = ProductUnit::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'BOX-RX',
            'name' => 'Box',
        ]);

        \App\Modules\Product\Models\ProductUnitConversion::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'product_id' => $env['productA']->id,
            'from_unit_id' => $boxUnit->id,
            'to_unit_id' => $env['unit']->id,
            'conversion_factor' => 10,
            'sell_price' => 50000,
        ]);

        $batch = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branch']->id,
            'product_id' => $env['productA']->id,
            'batch_number' => 'RX14-B1',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 50,
            'current_stock' => 50,
            'status' => 'active',
        ]);

        $doctor = \App\Modules\Business\Models\Doctor::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'name' => 'dr. Farmalite',
            'sip_number' => 'SIP-14',
            'is_active' => true,
        ]);

        $createRes = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('prescriptions.create'));

        $createRes->assertOk();
        $createRes->assertSee('Cari (tabel)');
        $createRes->assertSee('Opsi Harga');
        $createRes->assertSee('Putih (dalam)');
        $createRes->assertSee('Kocok');
        $createRes->assertSee('Tambahkan');

        // 1 Box (factor 10) @ 50000 with 10% item discount = 45000, stock decreases by 10 -> 40
        $storeRes = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->post(route('prescriptions.store'), [
                'action_mode' => 'dispense',
                'patient_name' => 'Pasien 14 Kolom',
                'doctor_id' => $doctor->id,
                'prescription_date' => now()->format('Y-m-d\TH:i'),
                'r_groups' => [
                    ['r_number' => 'R/1', 'pharmacy_fee' => 5000, 'notes' => 'Sirup racik'],
                ],
                'items' => [
                    [
                        'r_number' => 'R/1',
                        'product_id' => $env['productA']->id,
                        'quantity_prescribed' => 1,
                        'unit_id' => $boxUnit->id,
                        'price_option' => 'resep',
                        'unit_price' => 50000,
                        'discount_type' => 'percent',
                        'discount_value' => 10,
                        'item_notes' => 'Habiskan',
                        'dosage_instructions' => '3x sehari 1 sendok takar',
                        'etiket_type' => 'biru',
                        'etiket_shake' => '1',
                    ],
                ],
                'payment_method' => 'cash',
                'discount_type' => 'none',
                'discount_value' => 0,
                'amount_paid' => 50000,
            ]);

        $storeRes->assertRedirect(route('sales.index'));
        $this->assertEquals(40.0, (float) $batch->fresh()->current_stock);

        $rx = \App\Modules\Prescription\Models\Prescription::withoutGlobalScopes()->where('patient_name', 'Pasien 14 Kolom')->first();
        $this->assertNotNull($rx);
        $sale = Sale::withoutGlobalScopes()->where('prescription_id', $rx->id)->first();
        $this->assertNotNull($sale);
        // 45000 (after 10% item discount) + 5000 (jasa farmasi) = 50000
        $this->assertEquals(50000.0, (float) $sale->grand_total);

        $etiketRes = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('sales.etiket', $sale->id));
        $etiketRes->assertOk();
        $etiketRes->assertSee('OBAT LUAR');
        $etiketRes->assertSee('KOCOK DAHULU');
        $etiketRes->assertSee('3x sehari 1 sendok takar');
    }

    public function test_invoice_ai_parse_text_supports_multiple_images_and_merges_items(): void
    {
        $env = $this->seedEnvironment();

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->get(route('purchasing.invoices.create'))
            ->assertOk()
            ->assertSee('multiple', false)
            ->assertSee('removeImageAt', false);

        $mockParser = \Mockery::mock(\App\Modules\Purchasing\Services\InvoiceTextParserService::class);
        $mockParser->shouldReceive('parseWithGroq')
            ->twice()
            ->andReturn(
                [
                    'header' => ['supplier_invoice_number' => 'PBF-MULTI-01'],
                    'items' => [['product_id' => $env['productA']->id, 'quantity' => 5, 'buy_price' => 3000]],
                    'unmatched_lines' => [],
                    'parser_mode' => 'Groq Vision',
                ],
                [
                    'header' => ['other_cost_amount' => 2500],
                    'items' => [['product_id' => $env['productB']->id, 'quantity' => 10, 'buy_price' => 6000]],
                    'unmatched_lines' => ['OBAT X'],
                    'parser_mode' => 'Groq Vision',
                ]
            );
        $this->app->instance(\App\Modules\Purchasing\Services\InvoiceTextParserService::class, $mockParser);

        $img1 = UploadedFile::fake()->image('lembar1.jpg', 800, 600);
        $img2 = UploadedFile::fake()->image('lembar2.jpg', 800, 600);

        $res = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branch']->id])
            ->postJson(route('purchasing.invoices.parse_text'), [
                'use_ai' => '1',
                'faktur_images' => [$img1, $img2],
            ]);

        $res->assertOk();
        $res->assertJsonPath('header.supplier_invoice_number', 'PBF-MULTI-01');
        $res->assertJsonPath('header.other_cost_amount', 2500);
        $res->assertJsonCount(2, 'items');
        $res->assertJsonPath('pages_processed', 2);
        $res->assertJsonPath('unmatched_lines.0', 'OBAT X');
    }
}
