<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockOpname;
use App\Modules\Inventory\Models\StockOpnameItem;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Services\InvoiceTextParserService;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(): array
    {
        $tenant = Tenant::create(['name' => 'Apotek Audit', 'slug' => 'apotek-audit', 'is_active' => true]);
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
        $supervisorRole = Role::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Supervisor', 'slug' => 'supervisor', 'is_system' => true]);
        $kasirRole = Role::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Kasir', 'slug' => 'kasir', 'is_system' => true]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branchA->id,
            'name' => 'Owner Audit',
            'email' => 'owner@audit.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $owner->roles()->attach($ownerRole->id);
        $owner->branches()->attach([$branchA->id => ['is_default' => true], $branchB->id => ['is_default' => false]]);

        $supervisor = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branchA->id,
            'name' => 'Supervisor Audit',
            'email' => 'supervisor@audit.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $supervisor->roles()->attach($supervisorRole->id);
        $supervisor->branches()->attach($branchA->id, ['is_default' => true]);

        $kasir = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branchA->id,
            'name' => 'Kasir Audit',
            'email' => 'kasir@audit.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $kasir->roles()->attach($kasirRole->id);
        $kasir->branches()->attach($branchA->id, ['is_default' => true]);

        $cat = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Umum']);
        $unit = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'TAB', 'name' => 'Tablet']);

        $product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'base_unit_id' => $unit->id,
            'product_category_id' => $cat->id,
            'code' => 'OBT-100',
            'name' => 'Amoxicillin 500mg',
            'buy_price' => 3000,
            'sell_price' => 5000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchA->id,
            'product_id' => $product->id,
            'batch_number' => 'BATCH-A1',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 100,
            'current_stock' => 100,
            'status' => 'active',
        ]);

        ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchB->id,
            'product_id' => $product->id,
            'batch_number' => 'BATCH-B1',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 100,
            'current_stock' => 100,
            'status' => 'active',
        ]);

        return compact('tenant', 'branchA', 'branchB', 'owner', 'supervisor', 'kasir', 'ownerRole', 'kasirRole', 'product');
    }

    public function test_sec01_credentials_pdf_endpoint_returns_404(): void
    {
        $this->get('/credentials-pdf')->assertNotFound();
        $this->get('/login')->assertDontSee('Dokumen Akun Demo');

        config(['app.demo_credentials' => true, 'app.demo_password' => 'demo-pass']);
        $this->get('/credentials-pdf')->assertOk()->assertSee('demo-pass');
        $this->get('/login')->assertSee('Dokumen Akun Demo');
    }

    public function test_sec02_kasir_cannot_override_price_but_authorized_user_can_and_it_logs(): void
    {
        $env = $this->seedEnvironment();

        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'user_id' => $env['kasir']->id,
            'shift_name' => 'Pagi',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        // Kasir tampers unit_price to 1 -> server ignores and charges 5000
        $resKasir = $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [
                    ['product_id' => $env['product']->id, 'quantity' => 2, 'unit_price' => 1, 'discount_amount' => 1000],
                ],
                'payment_method' => 'cash',
                'amount_paid' => 10000,
            ])
            ->assertOk();

        $saleKasir = Sale::withoutGlobalScopes()->findOrFail($resKasir->json('sale_id'));
        $this->assertEquals(10000, (float) $saleKasir->grand_total);
        $this->assertEquals(5000, (float) $saleKasir->items->first()->unit_price);

        // Authorized Owner overrides price to 6000 -> applied and logged
        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'user_id' => $env['owner']->id,
            'shift_name' => 'Sore',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        $resOwner = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [
                    ['product_id' => $env['product']->id, 'quantity' => 2, 'unit_price' => 6000],
                ],
                'payment_method' => 'cash',
                'amount_paid' => 12000,
            ])
            ->assertOk();

        $saleOwner = Sale::withoutGlobalScopes()->findOrFail($resOwner->json('sale_id'));
        $this->assertEquals(12000, (float) $saleOwner->grand_total);
        $this->assertDatabaseHas('activity_logs', [
            'tenant_id' => $env['tenant']->id,
            'module' => 'Sales',
            'action' => 'price_override',
            'subject_id' => (string) $saleOwner->id,
        ]);
    }

    public function test_sec03_return_rejects_duplicate_full_return_and_caps_refund(): void
    {
        $env = $this->seedEnvironment();

        CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'user_id' => $env['owner']->id,
            'shift_name' => 'Pagi',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        $sale = Sale::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'user_id' => $env['owner']->id,
            'invoice_number' => 'INV/CBG-A/2026/11/0001',
            'sale_date' => now(),
            'sale_type' => 'regular',
            'subtotal' => 10000,
            'grand_total' => 10000,
            'amount_paid' => 10000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $env['product']->id,
            'product_batch_id' => ProductBatch::withoutGlobalScopes()->where('branch_id', $env['branchA']->id)->value('id'),
            'unit_id' => $env['product']->base_unit_id,
            'quantity' => 2,
            'unit_price' => 5000,
            'cost_price' => 3000,
            'discount_amount' => 1000, // net 4500/unit -> max 9000 total
            'subtotal' => 9000,
        ]);

        // First return: full qty=2, even if client tampers refund_price=999999 -> capped to net 4500/unit = 9000
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('sales.returns.store'), [
                'sale_id' => $sale->id,
                'refund_method' => 'cash',
                'reason' => 'Kembalikan semua',
                'items' => [
                    ['sale_item_id' => $saleItem->id, 'quantity' => 2, 'refund_price' => 999999],
                ],
            ])
            ->assertRedirect(route('sales.returns'));

        $this->assertDatabaseHas('sale_returns', [
            'sale_id' => $sale->id,
            'total_amount' => 9000,
        ]);

        // Second return on already fully returned item -> rejected
        $resSecond = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('sales.returns.store'), [
                'sale_id' => $sale->id,
                'refund_method' => 'cash',
                'reason' => 'Coba retur ganda',
                'items' => [
                    ['sale_item_id' => $saleItem->id, 'quantity' => 1],
                ],
            ]);

        $resSecond->assertSessionHas('error');
        $this->assertEquals(1, SaleReturn::withoutGlobalScopes()->where('sale_id', $sale->id)->count());
    }

    public function test_bug01_checkout_in_two_branches_generates_unique_branch_prefixed_numbers(): void
    {
        $env = $this->seedEnvironment();

        foreach ([$env['branchA'], $env['branchB']] as $branch) {
            CashierShift::withoutGlobalScopes()->create([
                'tenant_id' => $env['tenant']->id,
                'branch_id' => $branch->id,
                'user_id' => $env['owner']->id,
                'shift_name' => 'Pagi',
                'started_at' => now(),
                'starting_cash' => 100000,
                'expected_cash' => 100000,
                'status' => 'open',
            ]);
        }

        $resA = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['product']->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'amount_paid' => 5000,
            ])->assertOk();

        $resB = $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchB']->id])
            ->postJson(route('sales.checkout'), [
                'items' => [['product_id' => $env['product']->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'amount_paid' => 5000,
            ])->assertOk();

        $invA = $resA->json('invoice_number');
        $invB = $resB->json('invoice_number');

        $this->assertStringContainsString('/CBG-A/', $invA);
        $this->assertStringContainsString('/CBG-B/', $invB);
        $this->assertNotEquals($invA, $invB);
    }

    public function test_sec04_user_without_role_is_denied_not_unrestricted(): void
    {
        $env = $this->seedEnvironment();

        $rolelessUser = User::create([
            'tenant_id' => $env['tenant']->id,
            'current_branch_id' => $env['branchA']->id,
            'name' => 'Tanpa Role',
            'email' => 'norole@audit.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);

        $this->assertFalse(AccessControlService::isUnrestricted($rolelessUser));
        $this->assertFalse(AccessControlService::can($rolelessUser, 'accounting.view'));

        $this->actingAs($rolelessUser)
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->get(route('accounting.coa'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_sec05_supervisor_cannot_escalate_to_owner_or_use_cross_tenant_role(): void
    {
        $env = $this->seedEnvironment();

        $otherTenant = Tenant::create(['name' => 'Apotek Lain', 'slug' => 'apotek-lain', 'is_active' => true]);
        $otherRole = Role::withoutGlobalScopes()->create(['tenant_id' => $otherTenant->id, 'name' => 'Owner B', 'slug' => 'tenant-owner']);

        // Grant supervisor users.manage permission
        $supRole = Role::withoutGlobalScopes()->where('tenant_id', $env['tenant']->id)->where('slug', 'supervisor')->firstOrFail();
        AccessControlService::getProfileForRole($supRole);

        // Supervisor tries to create tenant-owner -> rejected
        $this->actingAs($env['supervisor'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('users.store'), [
                'name' => 'Escalated Owner',
                'email' => 'esc@audit.test',
                'password' => 'StrongPass123',
                'role_id' => $env['ownerRole']->id,
                'branch_id' => $env['branchA']->id,
            ])
            ->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'esc@audit.test']);

        // Owner tries to assign role from Tenant B -> rejected
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('users.store'), [
                'name' => 'Cross Tenant Role',
                'email' => 'cross@audit.test',
                'password' => 'StrongPass123',
                'role_id' => $otherRole->id,
                'branch_id' => $env['branchA']->id,
            ])
            ->assertSessionHasErrors('role_id');
    }

    public function test_sec06_cross_tenant_owner_cannot_toggle_user_status(): void
    {
        $env = $this->seedEnvironment();

        $tenantB = Tenant::create(['name' => 'Apotek B', 'slug' => 'apotek-b', 'is_active' => true]);
        $branchB = Branch::withoutGlobalScopes()->create(['tenant_id' => $tenantB->id, 'code' => 'B-01', 'name' => 'Cab B', 'is_main' => true, 'is_active' => true]);
        $ownerRoleB = Role::withoutGlobalScopes()->create(['tenant_id' => $tenantB->id, 'name' => 'Owner', 'slug' => 'tenant-owner', 'is_system' => true]);
        $ownerB = User::create([
            'tenant_id' => $tenantB->id,
            'current_branch_id' => $branchB->id,
            'name' => 'Owner B',
            'email' => 'ownerb@audit.test',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $ownerB->roles()->attach($ownerRoleB->id);

        $this->actingAs($ownerB)
            ->withSession(['active_branch_id' => $branchB->id])
            ->post(route('users.toggle', $env['kasir']->id))
            ->assertForbidden();

        $this->assertEquals('active', $env['kasir']->fresh()->status);
    }

    public function test_sec07_cannot_reconcile_opname_item_belonging_to_another_opname(): void
    {
        $env = $this->seedEnvironment();
        $batch = ProductBatch::withoutGlobalScopes()->where('branch_id', $env['branchA']->id)->firstOrFail();

        $opname1 = StockOpname::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'user_id' => $env['owner']->id,
            'opname_number' => 'OPN/1',
            'opname_date' => now()->toDateString(),
            'status' => 'draft',
        ]);
        $opname2 = StockOpname::withoutGlobalScopes()->create([
            'tenant_id' => $env['tenant']->id,
            'branch_id' => $env['branchA']->id,
            'user_id' => $env['owner']->id,
            'opname_number' => 'OPN/2',
            'opname_date' => now()->toDateString(),
            'status' => 'draft',
        ]);
        $foreignItem = StockOpnameItem::create([
            'stock_opname_id' => $opname2->id,
            'product_id' => $env['product']->id,
            'product_batch_id' => $batch->id,
            'system_stock' => 100,
            'physical_stock' => 100,
            'difference' => 0,
        ]);

        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('inventory.opname.reconcile', $opname1->id), [
                'items' => [
                    ['id' => $foreignItem->id, 'physical_stock' => 1],
                ],
            ])
            ->assertSessionHasErrors('items.0.id');

        $this->assertEquals(100, (float) $foreignItem->fresh()->physical_stock);
    }

    public function test_sec08_kasir_cannot_view_or_modify_qris_and_ai_keys_are_encrypted_and_masked(): void
    {
        $env = $this->seedEnvironment();

        // Owner sets QRIS and Gemini API Key
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('settings.customization.save'), [
                'receipt_header' => 'Header Toko',
                'qris_static_payload' => '000201QRISSECRET',
                'gemini_api_key' => 'AIzaSyTestSecretKey1234',
            ])
            ->assertRedirect(route('settings.customization'));

        // Raw DB value must be encrypted, not plaintext
        $rawDbVal = PharmacySetting::where('tenant_id', $env['tenant']->id)
            ->where('setting_key', 'gemini_api_key')
            ->value('setting_value');
        $this->assertNotEquals('AIzaSyTestSecretKey1234', $rawDbVal);
        $this->assertEquals('AIzaSyTestSecretKey1234', PharmacySetting::getDecryptedValue($env['tenant']->id, 'gemini_api_key'));

        // Owner view masks API key (shows only last 4 chars, never full key)
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->get(route('settings.customization'))
            ->assertOk()
            ->assertSee('1234')
            ->assertDontSee('AIzaSyTestSecretKey1234');

        // Empty key submission preserves existing encrypted key
        $this->actingAs($env['owner'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('settings.customization.save'), [
                'receipt_header' => 'Header Toko Update',
                'gemini_api_key' => '',
            ])
            ->assertRedirect(route('settings.customization'));
        $this->assertEquals('AIzaSyTestSecretKey1234', PharmacySetting::getDecryptedValue($env['tenant']->id, 'gemini_api_key'));

        // Kasir cannot see QRIS or masked key, and cannot POST QRIS
        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->get(route('settings.customization'))
            ->assertOk()
            ->assertDontSee('000201QRISSECRET')
            ->assertDontSee('1234');

        $this->actingAs($env['kasir'])
            ->withSession(['active_branch_id' => $env['branchA']->id])
            ->post(route('settings.customization.save'), [
                'qris_static_payload' => '000201HACKED',
            ])
            ->assertForbidden();

        // Gemini API request uses x-goog-api-key header instead of URL query parameter
        PharmacySetting::setValue($env['tenant']->id, 'ai_provider_order', 'gemini');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => '{"items":[]}']]],
                ]],
            ], 200),
        ]);

        TenantContext::setTenant($env['tenant']);
        TenantContext::setBranch($env['branchA']);
        app(InvoiceTextParserService::class)->parseWithAi('PARACETAMOL 1 STRIP', null, collect(), collect());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'generativelanguage.googleapis.com')
                && ! str_contains($request->url(), 'key=')
                && $request->hasHeader('x-goog-api-key', 'AIzaSyTestSecretKey1234');
        });
    }

    public function test_sec09_login_rate_limited_after_five_attempts(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $res = $this->post('/login', [
                'email' => 'bruteforce@audit.test',
                'password' => 'wrong-password',
            ]);
            $this->assertNotEquals(429, $res->getStatusCode());
        }

        $res6 = $this->post('/login', [
            'email' => 'bruteforce@audit.test',
            'password' => 'wrong-password',
        ]);
        $res6->assertStatus(429);
    }
}
