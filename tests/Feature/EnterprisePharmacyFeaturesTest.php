<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\FixedAsset;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\Voucher;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnterprisePharmacyFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Branch $branchGrabag;

    private Branch $branchBanyuwangi;

    private User $owner;

    private ProductUnit $unit;

    private Product $productRegular;

    private Product $productPsikotropika;

    private Customer $customer;

    private Supplier $supplierA;

    private Supplier $supplierB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Hutama Group',
            'slug' => 'apotek-hutama',
            'is_active' => true,
        ]);

        $this->branchGrabag = Branch::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-GBG',
            'name' => 'Apotek Hutama Grabag',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->branchBanyuwangi = Branch::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-BWI',
            'name' => 'Apotek Hutama Banyuwangi',
            'is_main' => false,
            'is_active' => true,
        ]);

        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner Hutama',
            'email' => 'owner@apotekhutama.test',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);
        $this->owner->branches()->attach([$this->branchGrabag->id, $this->branchBanyuwangi->id]);

        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branchGrabag);

        $coaSeed = [
            ['1-1001', 'Kas di Kasir', 'asset', 'debit'],
            ['1-1002', 'Kas di Bank', 'asset', 'debit'],
            ['1-1003', 'Piutang Pelanggan', 'asset', 'debit'],
            ['1-1004', 'Persediaan Obat & Alkes', 'asset', 'debit'],
            ['2-1001', 'Hutang Usaha', 'liability', 'credit'],
            ['4-1001', 'Pendapatan Penjualan OTC', 'revenue', 'credit'],
            ['4-1002', 'Pendapatan Penjualan Resep', 'revenue', 'credit'],
            ['5-1001', 'HPP Obat', 'expense', 'debit'],
            ['6-1002', 'Beban Operasional & Utilitas', 'expense', 'debit'],
        ];
        foreach ($coaSeed as [$code, $name, $cat, $normal]) {
            ChartOfAccount::create([
                'tenant_id' => $this->tenant->id,
                'code' => $code,
                'name' => $name,
                'category' => $cat,
                'normal_balance' => $normal,
                'is_active' => true,
            ]);
        }

        $category = ProductCategory::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'OBT',
            'name' => 'Obat Umum',
        ]);
        $this->unit = ProductUnit::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'TAB',
            'name' => 'Tablet',
        ]);

        $this->productRegular = Product::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'OBT-PCM',
            'barcode' => '899000111222',
            'name' => 'Paracetamol 500mg',
            'generic_name' => 'Paracetamol',
            'product_category_id' => $category->id,
            'base_unit_id' => $this->unit->id,
            'buy_price' => 500,
            'sell_price' => 1000,
            'min_stock' => 10,
            'drug_class' => 'bebas',
            'is_active' => true,
        ]);

        $this->productPsikotropika = Product::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'OBT-DZP',
            'name' => 'Diazepam 5mg',
            'generic_name' => 'Diazepam',
            'product_category_id' => $category->id,
            'base_unit_id' => $this->unit->id,
            'buy_price' => 1500,
            'sell_price' => 2500,
            'min_stock' => 5,
            'drug_class' => 'psikotropika',
            'requires_prescription' => true,
            'is_active' => true,
        ]);

        ProductBatch::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchGrabag->id,
            'product_id' => $this->productRegular->id,
            'batch_number' => 'B-PCM-1',
            'expired_date' => now()->addYear()->toDateString(),
            'initial_stock' => 200,
            'current_stock' => 200,
            'buy_price' => 500,
            'status' => 'active',
        ]);

        ProductBatch::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchBanyuwangi->id,
            'product_id' => $this->productRegular->id,
            'batch_number' => 'B-PCM-BWI',
            'expired_date' => now()->addYear()->toDateString(),
            'initial_stock' => 120,
            'current_stock' => 120,
            'buy_price' => 500,
            'status' => 'active',
        ]);

        ProductBatch::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchGrabag->id,
            'product_id' => $this->productPsikotropika->id,
            'batch_number' => 'B-DZP-1',
            'expired_date' => now()->addYear()->toDateString(),
            'initial_stock' => 50,
            'current_stock' => 50,
            'buy_price' => 1500,
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CUST-01',
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'member_level' => 'gold',
            'is_active' => true,
        ]);

        $this->supplierA = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SUP-KF',
            'name' => 'PT Kimia Farma Trading',
            'is_active' => true,
        ]);
        $this->supplierB = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SUP-ENSEV',
            'name' => 'PT Enseval Putera Megatrading',
            'is_active' => true,
        ]);
    }

    public function test_pos_split_payment_voucher_and_hold_cart(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branchGrabag->id]);

        // 1. Create voucher
        $this->post(route('marketing.vouchers.store'), [
            'code' => 'HEMAT10',
            'name' => 'Diskon 10 Persen',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_purchase' => 5000,
        ])->assertRedirect(route('marketing.vouchers'));

        $this->assertDatabaseHas('vouchers', ['code' => 'HEMAT10', 'is_active' => true]);

        // Validate voucher API
        $this->postJson(route('sales.voucher.validate'), [
            'code' => 'HEMAT10',
            'subtotal' => 20000,
        ])->assertOk()->assertJson(['success' => true, 'discount' => 2000]);

        // 2. Hold cart
        $holdRes = $this->postJson(route('sales.hold'), [
            'customer_label' => 'Antri Resep #1',
            'items' => [
                ['id' => $this->productRegular->id, 'name' => 'Paracetamol 500mg', 'price' => 1000, 'quantity' => 20],
            ],
        ])->assertOk()->json();

        $heldId = $holdRes['held_cart']['id'];
        $this->assertDatabaseHas('held_carts', ['id' => $heldId, 'label' => 'Antri Resep #1']);

        // 0. Open shift for owner at Grabag before POS checkout
        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchGrabag->id,
            'user_id' => $this->owner->id,
            'shift_name' => 'Pagi Test',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        // 3. Checkout with Split Payment + Voucher + Held Cart auto-cleanup
        // 20 x 1000 = 20,000 - 10% voucher (2,000) = 18,000 grand_total
        // Split: 8,000 cash + 10,000 qris = 18,000
        $res = $this->postJson(route('sales.checkout'), [
            'items' => [
                ['product_id' => $this->productRegular->id, 'quantity' => 20, 'unit_price' => 1000],
            ],
            'voucher_code' => 'HEMAT10',
            'payment_method' => 'split',
            'amount_paid' => 18000,
            'payment_details' => [
                ['method' => 'cash', 'amount' => 8000],
                ['method' => 'qris', 'amount' => 10000],
            ],
            'held_cart_id' => $heldId,
        ])->assertOk()->assertJson(['success' => true, 'grand_total' => 18000]);

        $saleId = $res->json('sale_id');
        $sale = Sale::findOrFail($saleId);
        $this->assertEquals('split', $sale->payment_method);
        $this->assertEquals('HEMAT10', $sale->voucher_code);
        $this->assertCount(2, $sale->payment_details);
        $this->assertDatabaseMissing('held_carts', ['id' => $heldId]);
        $this->assertEquals(1, Voucher::where('code', 'HEMAT10')->value('usage_count'));

        // Verify double-entry journal lines sum balanced
        $journal = JournalEntry::where('reference_type', 'Sale')->where('reference_id', $saleId)->firstOrFail();
        $this->assertEquals(
            (float) $journal->lines()->sum('debit'),
            (float) $journal->lines()->sum('credit')
        );
    }

    public function test_credit_receivables_settlement_and_ageing_report(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branchGrabag->id]);

        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchGrabag->id,
            'user_id' => $this->owner->id,
            'shift_name' => 'Piutang Test',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        // Credit sale with DP 10,000 out of 50,000 due 45 days ago (tests 31-60 bucket)
        $res = $this->postJson(route('sales.checkout'), [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $this->productRegular->id, 'quantity' => 50, 'unit_price' => 1000],
            ],
            'payment_method' => 'credit',
            'amount_paid' => 10000,
            'due_date' => now()->subDays(45)->toDateString(),
        ])->assertOk()->assertJson([
            'success' => true,
            'payment_status' => 'partial',
            'balance_due' => 40000,
        ]);

        $sale = Sale::findOrFail($res->json('sale_id'));
        $this->get(route('sales.receivables'))->assertOk()->assertSee($sale->invoice_number);
        $this->get(route('reports.ageing'))->assertOk()->assertSee($sale->invoice_number)->assertSee('31-60');

        // Pay remaining 40,000
        $this->post(route('sales.receivables.pay', $sale->id), [
            'amount' => 40000,
            'payment_method' => 'transfer',
            'payment_date' => now()->toDateString(),
            'notes' => 'Lunas via BCA',
        ])->assertRedirect(route('sales.receivables'));

        $sale->refresh();
        $this->assertEquals('paid', $sale->payment_status);
        $this->assertEquals(0, (float) $sale->balance_due);
    }

    public function test_missed_sales_and_conversion_to_defecta(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branchGrabag->id]);

        $this->post(route('sales.missed.store'), [
            'product_id' => $this->productRegular->id,
            'requested_name' => 'Paracetamol Syrup Anak',
            'qty_requested' => 5,
            'unit_name' => 'Botol',
            'estimated_lost_value' => 75000,
            'send_to_defecta' => 1,
        ])->assertRedirect(route('sales.missed'));

        $this->assertDatabaseHas('missed_sales', [
            'product_name' => 'Paracetamol Syrup Anak',
            'status' => 'defecta',
        ]);
        $this->assertDatabaseHas('purchase_defestas', [
            'product_id' => $this->productRegular->id,
            'status' => 'pending',
        ]);
    }

    public function test_bulk_csv_import_export_price_check_and_regulatory_report(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branchGrabag->id]);

        // Bulk import CSV text
        $csv = "code,barcode,name,generic_name,category_name,unit_code,drug_class,buy_price,sell_price,min_stock,rack_location,initial_batch,expired_date,initial_stock\n"
             ."OBT-999,899999000111,Alprazolam 1mg Tab,Alprazolam,Psikotropika,TAB,psikotropika,2000,3500,10,Lemari Psiko,B-ALP1,2028-05-01,30\n";

        $this->post(route('products.import.process'), ['csv_text' => $csv])
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'code' => 'OBT-999',
            'drug_class' => 'psikotropika',
            'requires_prescription' => true,
        ]);

        // Export & Template download
        $this->get(route('products.import.template'))->assertOk();
        $this->get(route('products.export'))->assertOk();

        // Cross-branch price check
        $this->get(route('inventory.price_check', ['search' => 'Paracetamol']))
            ->assertOk()
            ->assertSee('Paracetamol 500mg')
            ->assertSee('200')
            ->assertSee('120');

        // Regulatory report & Excel export
        $this->get(route('reports.regulatory', ['drug_class' => 'psikotropika']))
            ->assertOk()
            ->assertSee('Diazepam 5mg')
            ->assertSee('Alprazolam 1mg Tab');

        $this->get(route('reports.regulatory.export', ['drug_class' => 'psikotropika']))->assertOk();
    }

    public function test_pbf_price_compare_and_scan_faktur_pbf(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branchGrabag->id]);

        // Seed 2 purchase invoices with different supplier prices
        $inv1 = PurchaseInvoice::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchGrabag->id,
            'supplier_id' => $this->supplierA->id,
            'invoice_number' => 'INV/PB-001',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 60000,
            'grand_total' => 60000,
            'balance_due' => 60000,
            'payment_status' => 'unpaid',
            'status' => 'posted',
            'user_id' => $this->owner->id,
        ]);
        PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $inv1->id,
            'product_id' => $this->productRegular->id,
            'unit_id' => $this->unit->id,
            'batch_number' => 'B1',
            'expired_date' => now()->addYear()->toDateString(),
            'quantity' => 100,
            'buy_price' => 600,
            'subtotal' => 60000,
        ]);

        $inv2 = PurchaseInvoice::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchGrabag->id,
            'supplier_id' => $this->supplierB->id,
            'invoice_number' => 'INV/PB-002',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 45000,
            'grand_total' => 45000,
            'balance_due' => 45000,
            'payment_status' => 'unpaid',
            'status' => 'posted',
            'user_id' => $this->owner->id,
        ]);
        PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $inv2->id,
            'product_id' => $this->productRegular->id,
            'unit_id' => $this->unit->id,
            'batch_number' => 'B2',
            'expired_date' => now()->addYear()->toDateString(),
            'quantity' => 100,
            'buy_price' => 450,
            'subtotal' => 45000,
        ]);

        $this->get(route('purchasing.price_compare'))
            ->assertOk()
            ->assertSee('PT Enseval Putera Megatrading')
            ->assertSee('450');

        // Scan faktur PBF text -> redirects to create invoice with scanned items in session
        $scanRes = $this->post(route('purchasing.invoices.scan.process'), [
            'supplier_id' => $this->supplierB->id,
            'supplier_invoice_number' => 'FKT-OCR-01',
            'faktur_text' => 'OBT-PCM | BATCH-SCAN-1 | 2028-12-01 | 50 | 450',
        ]);
        $scanRes->assertRedirect(route('purchasing.invoices.create'));
        $scanRes->assertSessionHas('scanned_faktur_items');
    }

    public function test_targets_advanced_accounting_and_customization(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branchGrabag->id]);

        // Monthly targets
        $month = now()->format('Y-m');
        $this->post(route('targets.store'), [
            'year_month' => $month,
            'targets' => [
                $this->branchGrabag->id => 50000000,
                $this->branchBanyuwangi->id => 45000000,
            ],
        ])->assertRedirect(route('targets.index', ['month' => $month]));

        $this->assertDatabaseHas('sales_targets', [
            'branch_id' => $this->branchGrabag->id,
            'month' => $month,
            'target_amount' => 50000000,
        ]);
        $this->get(route('targets.index'))->assertOk()->assertSee('Apotek Hutama Grabag');

        // Expense entry
        $this->post(route('accounting.expenses.store'), [
            'entry_date' => now()->toDateString(),
            'expense_account_code' => '6-1002',
            'payment_source' => '1-1001',
            'amount' => 350000,
            'description' => 'Listrik & Air Apotek Grabag',
        ])->assertRedirect(route('accounting.expenses'));

        // Fixed asset + monthly depreciation
        $this->post(route('accounting.fixed_assets.store'), [
            'code' => 'AST-KLK',
            'name' => 'Kulkas Vaksin Medical',
            'category' => 'Peralatan Medis',
            'acquisition_date' => now()->toDateString(),
            'acquisition_cost' => 12000000,
            'useful_life_months' => 48,
            'post_journal' => 1,
        ])->assertRedirect(route('accounting.fixed_assets'));

        $asset = FixedAsset::where('asset_code', 'AST-KLK')->firstOrFail();
        $this->post(route('accounting.fixed_assets.depreciate', $asset->id))->assertRedirect();
        $this->assertEquals(250000, (float) $asset->fresh()->accumulated_depreciation);

        // Trial Balance & Cash Flow views
        $this->get(route('accounting.trial_balance'))->assertOk()->assertSee('Neraca Saldo');
        $this->get(route('accounting.cash_flow'))->assertOk()->assertSee('Arus Kas');

        // Customization & thermal receipt header/footer reflection
        $this->post(route('settings.customization.save'), [
            'receipt_header' => 'CABANG GRABAG BUKA 24 JAM',
            'receipt_footer' => 'Terima kasih semoga sehat selalu!',
            'qris_static_payload' => '0002010102115802ID63041234',
        ])->assertRedirect(route('settings.customization'));

        $this->assertEquals('CABANG GRABAG BUKA 24 JAM', PharmacySetting::getValue($this->tenant->id, 'receipt_header', $this->branchGrabag->id));
    }
}
