<?php

namespace Tests\Feature;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Traits\Auditable;
use App\Models\User;
use App\Modules\Accounting\Models\FixedAsset;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\BranchTransfer;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Voucher;
use App\Modules\Sales\Services\SalesService;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class BackendAndPerformanceFixesTest extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(): array
    {
        $tenant = Tenant::create(['name' => 'Apotek Backend', 'slug' => 'apotek-backend', 'is_active' => true]);
        AccountingService::seedDefaultChartOfAccounts($tenant->id);

        $branchA = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CBG-A',
            'name' => 'Cabang A',
            'is_main' => true,
            'is_active' => true,
        ]);

        $branchB = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CBG-B',
            'name' => 'Cabang B',
            'is_main' => false,
            'is_active' => true,
        ]);

        $ownerRole = Role::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'slug' => 'tenant-owner', 'is_system' => true]);
        $supRole = Role::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Supervisor', 'slug' => 'supervisor', 'is_system' => true]);
        $kasirRole = Role::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Kasir', 'slug' => 'kasir', 'is_system' => true]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branchA->id,
            'name' => 'Owner',
            'email' => 'owner@be.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $owner->roles()->attach($ownerRole->id);

        $supervisor = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branchA->id,
            'name' => 'Supervisor',
            'email' => 'sup@be.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $supervisor->roles()->attach($supRole->id);
        $supervisor->branches()->attach($branchA->id, ['is_default' => true]);

        $kasirA = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branchA->id,
            'name' => 'Kasir A',
            'email' => 'kasira@be.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $kasirA->roles()->attach($kasirRole->id);
        $kasirA->branches()->attach($branchA->id, ['is_default' => true]);

        $kasirB = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branchA->id,
            'name' => 'Kasir B',
            'email' => 'kasirb@be.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $kasirB->roles()->attach($kasirRole->id);
        $kasirB->branches()->attach($branchA->id, ['is_default' => true]);

        $cat = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Generik']);
        $unit = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'TAB', 'name' => 'Tablet']);

        $products = [];
        for ($i = 1; $i <= 5; $i++) {
            $p = Product::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'base_unit_id' => $unit->id,
                'product_category_id' => $cat->id,
                'code' => "OBT-0{$i}",
                'name' => "Obat Uji {$i}",
                'buy_price' => 2000,
                'sell_price' => 3500,
                'min_stock' => 5,
                'is_active' => true,
            ]);
            ProductBatch::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branchA->id,
                'product_id' => $p->id,
                'batch_number' => "BATCH-{$i}",
                'expired_date' => now()->addYear()->toDateString(),
                'buy_price' => 2000,
                'initial_stock' => 50,
                'current_stock' => 50,
                'status' => 'active',
            ]);
            $products[] = $p;
        }

        return compact('tenant', 'branchA', 'branchB', 'owner', 'supervisor', 'kasirA', 'kasirB', 'products');
    }

    public function test_con01_pay_payable_prevents_overpayment_and_rechecks_balance_under_lock(): void
    {
        $env = $this->seedEnvironment();
        $supplier = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'SUP-1',
            'name' => 'PT PBF Test',
            'is_active' => true,
        ]);
        $invoice = PurchaseInvoice::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'supplier_id' => $supplier->id,
            'user_id' => $env['owner']->id,
            'invoice_number' => 'PINV-001',
            'supplier_invoice_number' => 'SUP-001',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'grand_total' => 100000,
            'amount_paid' => 0,
            'balance_due' => 100000,
            'payment_status' => 'unpaid',
            'status' => 'received',
        ]);

        // Pay full balance
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('purchasing.payables.pay', $invoice->id), [
                'amount' => 100000,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'bank',
            ])
            ->assertRedirect(route('purchasing.payables'));

        $this->assertEquals('paid', $invoice->fresh()->payment_status);

        // Second attempt must be rejected with BusinessRuleException error and zero extra payment
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('purchasing.payables.pay', $invoice->id), [
                'amount' => 10000,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'bank',
            ])
            ->assertSessionHas('error');

        $this->assertEquals(1, $invoice->payments()->count());
    }

    public function test_con02_receive_transfer_cannot_be_processed_twice(): void
    {
        $env = $this->seedEnvironment();
        $batch = ProductBatch::withoutGlobalScopes()->where('branch_id', $env['branchA']->id)->firstOrFail();

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('inventory.transfers.store'), [
                'to_branch_id' => $env['branchB']->id,
                'transfer_date' => now()->toDateString(),
                'items' => [['product_batch_id' => $batch->id, 'quantity' => 10]],
            ])
            ->assertRedirect(route('inventory.transfers'));

        $transfer = BranchTransfer::withoutGlobalScopes()->latest('id')->firstOrFail();

        // Receive once at Branch B
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchB']->id])
            ->post(route('inventory.transfers.receive', $transfer->id))
            ->assertRedirect(route('inventory.transfers'));

        $destStockAfterFirst = ProductBatch::withoutGlobalScopes()
            ->where('branch_id', $env['branchB']->id)
            ->where('product_id', $batch->product_id)
            ->sum('current_stock');
        $this->assertEquals(10, (float) $destStockAfterFirst);

        // Attempt to receive second time -> rejected, stock unchanged
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchB']->id])
            ->post(route('inventory.transfers.receive', $transfer->id))
            ->assertSessionHas('error');

        $destStockAfterSecond = ProductBatch::withoutGlobalScopes()
            ->where('branch_id', $env['branchB']->id)
            ->where('product_id', $batch->product_id)
            ->sum('current_stock');
        $this->assertEquals(10, (float) $destStockAfterSecond);
    }

    public function test_sec10_only_shift_owner_or_supervisor_can_close_open_shift(): void
    {
        $env = $this->seedEnvironment();

        $shift = CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'user_id' => $env['kasirA']->id,
            'shift_name' => 'Pagi A',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        // Other kasir cannot close kasir A's shift -> 403
        $this->actingAs($env['kasirB'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('shifts.close', $shift->id), ['actual_cash' => 100000])
            ->assertForbidden();

        $this->assertEquals('open', $shift->fresh()->status);

        // Supervisor can close open shift
        $this->actingAs($env['supervisor'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('shifts.close', $shift->id), ['actual_cash' => 100000])
            ->assertRedirect(route('shifts.index'));

        $this->assertEquals('closed', $shift->fresh()->status);

        // Closing already closed shift is forbidden -> 403
        $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('shifts.close', $shift->id), ['actual_cash' => 100000])
            ->assertForbidden();
    }

    public function test_sec11_internal_exception_does_not_leak(): void
    {
        $env = $this->seedEnvironment();

        $mockSales = Mockery::mock(SalesService::class);
        $mockSales->shouldReceive('checkout')
            ->once()
            ->andThrow(new \RuntimeException('SQLSTATE[HY000] internal secret'));
        $this->app->instance(SalesService::class, $mockSales);

        $resSys = $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['products'][0]->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'amount_paid' => 3500,
            ])
            ->assertStatus(500);

        $this->assertEquals('Terjadi kesalahan sistem, silakan hubungi admin.', $resSys->json('message'));
    }

    public function test_sec11_business_rule_exception_shows_domain_message(): void
    {
        $env = $this->seedEnvironment();

        $mockSales = Mockery::mock(SalesService::class);
        $mockSales->shouldReceive('checkout')
            ->once()
            ->andThrow(new BusinessRuleException('Pesan bisnis aman ditampilkan.'));
        $this->app->instance(SalesService::class, $mockSales);

        $resBiz = $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['products'][0]->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'amount_paid' => 3500,
            ])
            ->assertStatus(422);

        $this->assertEquals('Pesan bisnis aman ditampilkan.', $resBiz->json('message'));
    }

    public function test_perf01_products_index_as_kasir_executes_fewer_than_25_queries(): void
    {
        $env = $this->seedEnvironment();

        // Warm role profile row first as happens after first setup
        $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('products.index'))->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThan(25, count($queries), 'Expected < 25 queries on /products, got '.count($queries));
    }

    public function test_db01_master_business_tables_have_foreign_keys(): void
    {
        foreach (['customers', 'suppliers', 'doctors', 'pharmacists', 'sales_targets'] as $table) {
            $fkColumns = collect(Schema::getForeignKeys($table))
                ->flatMap(fn (array $fk) => $fk['columns'] ?? [])
                ->all();
            $this->assertContains('tenant_id', $fkColumns, "Table {$table} missing tenant_id FK");
        }
    }

    public function test_info03_checkout_requires_open_shift_and_voucher_respects_max_usage(): void
    {
        $env = $this->seedEnvironment();

        PharmacySetting::setValue($env['tenant']->id, 'pos_require_open_shift', '1', $env['branchA']->id);

        // No open shift when branch enforces open shift -> checkout rejected
        $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['products'][0]->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'amount_paid' => 3500,
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['success' => false]);

        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'user_id' => $env['kasirA']->id,
            'shift_name' => 'Pagi',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        $voucher = Voucher::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'code' => 'LIMIT1',
            'name' => 'Kuota 1x',
            'discount_type' => 'fixed',
            'discount_value' => 500,
            'min_purchase' => 1000,
            'usage_count' => 0,
            'max_usage' => 1,
            'is_active' => true,
        ]);

        // First usage succeeds
        $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['products'][0]->id, 'quantity' => 1]],
                'voucher_code' => 'LIMIT1',
                'payment_method' => 'cash',
                'amount_paid' => 3000,
            ])
            ->assertOk();

        $this->assertEquals(1, $voucher->fresh()->usage_count);

        // Second usage rejected because max_usage reached
        $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['products'][0]->id, 'quantity' => 1]],
                'voucher_code' => 'LIMIT1',
                'payment_method' => 'cash',
                'amount_paid' => 3000,
            ])
            ->assertStatus(422);
    }

    public function test_bug03_fixed_asset_cannot_be_depreciated_twice_in_same_month(): void
    {
        $env = $this->seedEnvironment();

        $asset = FixedAsset::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'asset_code' => 'AST-01',
            'name' => 'Kulkas Vaksin',
            'category' => 'Peralatan Apotek',
            'purchase_date' => now()->subMonth()->toDateString(),
            'acquisition_cost' => 12000000,
            'useful_life_months' => 48,
            'accumulated_depreciation' => 0,
            'status' => 'active',
        ]);

        // First depreciation succeeds
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('accounting.fixed_assets.depreciate', $asset->id))
            ->assertSessionHas('success');

        $this->assertEquals(250000, (float) $asset->fresh()->accumulated_depreciation);

        // Second depreciation in same month rejected
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('accounting.fixed_assets.depreciate', $asset->id))
            ->assertSessionHas('error');

        $this->assertEquals(250000, (float) $asset->fresh()->accumulated_depreciation);
    }

    public function test_bug02_auditable_recursively_strips_sensitive_fields(): void
    {
        $helper = new class
        {
            use Auditable;

            public static function sanitize(array $data): array
            {
                return self::stripSensitiveFields($data);
            }
        };

        $cleaned = $helper::sanitize([
            'attributes' => [
                'name' => 'Test User',
                'password' => 'secret-hash',
                'remember_token' => 'tok-123',
                'groq_api_key' => 'gsk_secret',
            ],
            'old' => ['password' => 'old-hash', 'status' => 'active'],
            'new' => ['remember_token' => 'new-tok', 'status' => 'inactive'],
        ]);

        $this->assertArrayNotHasKey('password', $cleaned['attributes']);
        $this->assertArrayNotHasKey('remember_token', $cleaned['attributes']);
        $this->assertArrayNotHasKey('groq_api_key', $cleaned['attributes']);
        $this->assertArrayNotHasKey('password', $cleaned['old']);
        $this->assertArrayNotHasKey('remember_token', $cleaned['new']);
        $this->assertEquals('Test User', $cleaned['attributes']['name']);
    }

    public function test_sec12_oversized_csv_upload_for_products_and_invoice_scan_rejected(): void
    {
        $env = $this->seedEnvironment();

        $bigCsv = UploadedFile::fake()->create('huge.csv', 6000, 'text/csv');

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('products.import.process'), ['file' => $bigCsv])
            ->assertSessionHasErrors('file');

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('purchasing.invoices.scan.process'), ['faktur_file' => $bigCsv])
            ->assertSessionHasErrors('faktur_file');
    }

    public function test_perf02_pos_limits_initial_products_and_search_endpoint_scopes_branch_stock(): void
    {
        $env = $this->seedEnvironment();

        $cat = ProductCategory::withoutGlobalScopes()->where('tenant_id', $env['tenant']->id)->firstOrFail();
        $unit = ProductUnit::withoutGlobalScopes()->where('tenant_id', $env['tenant']->id)->firstOrFail();

        $targetProduct = null;
        for ($i = 1; $i <= 25; $i++) {
            $prod = Product::withoutGlobalScopes()->create([
                'tenant_id' => $env['tenant']->id,
                'product_category_id' => $cat->id,
                'base_unit_id' => $unit->id,
                'code' => 'EXT-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'barcode' => '89999000'.$i,
                'name' => 'Z-Extra Obat '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'buy_price' => 1000,
                'sell_price' => 2500,
                'min_stock' => 5,
                'is_active' => true,
            ]);
            if ($i === 25) {
                $targetProduct = $prod;
            }
        }

        // Branch A has stock 7, Branch B has stock 99
        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'product_id' => $targetProduct->id,
            'batch_number' => 'B-A25',
            'expired_date' => now()->addYear(),
            'initial_stock' => 7,
            'current_stock' => 7,
            'buy_price' => 1000,
            'status' => 'active',
        ]);
        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchB']->id,
            'product_id' => $targetProduct->id,
            'batch_number' => 'B-B25',
            'expired_date' => now()->addYear(),
            'initial_stock' => 99,
            'current_stock' => 99,
            'buy_price' => 1000,
            'status' => 'active',
        ]);

        // Initial POS render limits products to 20
        $posResponse = $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->get(route('sales.pos'));
        $posResponse->assertOk();
        $this->assertCount(20, $posResponse->viewData('products'));

        // Empty JSON search capped at 20
        $defaultJson = $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->getJson(route('sales.pos.products'));
        $defaultJson->assertOk();
        $this->assertCount(20, $defaultJson->json('items'));

        // Exact barcode search finds target product and reports only Branch A stock (7)
        $barcodeJson = $this->actingAs($env['kasirA'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->getJson(route('sales.pos.products', ['q' => '8999900025', 'mode' => 'barcode']));
        $barcodeJson->assertOk();
        $items = $barcodeJson->json('items');
        $this->assertCount(1, $items);
        $this->assertEquals($targetProduct->id, $items[0]['id']);
        $this->assertEquals(7, $items[0]['stock']);
    }
}
