<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Business\Models\Branch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlRbacTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $owner;
    private User $kasir;
    private Role $kasirRole;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Hutama RBAC Test',
            'slug' => 'apotek-hutama-rbac',
            'is_active' => true,
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-GBG',
            'name' => 'Apotek Hutama Grabag',
            'is_main' => true,
            'is_active' => true,
        ]);

        $ownerRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Tenant Owner',
            'slug' => 'tenant-owner',
            'is_system' => true,
        ]);
        $this->kasirRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Kasir',
            'slug' => 'kasir',
            'is_system' => true,
        ]);

        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Owner Hutama',
            'email' => 'owner@rbac.test',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'status' => 'active',
        ]);
        $this->owner->roles()->attach($ownerRole->id);
        $this->owner->branches()->attach($this->branch->id, ['is_default' => true]);

        $this->kasir = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Kasir Shift Grabag',
            'email' => 'kasir@rbac.test',
            'password' => bcrypt('password'),
            'is_super_admin' => false,
            'status' => 'active',
        ]);
        $this->kasir->roles()->attach($this->kasirRole->id);
        $this->kasir->branches()->attach($this->branch->id, ['is_default' => true]);

        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);

        ChartOfAccount::create([
            'tenant_id' => $this->tenant->id,
            'code' => '4-1001',
            'name' => 'Pendapatan OTC',
            'category' => 'revenue',
            'normal_balance' => 'credit',
            'is_active' => true,
        ]);

        $unit = ProductUnit::create(['tenant_id' => $this->tenant->id, 'code' => 'TAB', 'name' => 'Tablet']);
        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'OBT-01',
            'name' => 'Paracetamol Test',
            'base_unit_id' => $unit->id,
            'buy_price' => 4321,
            'sell_price' => 8000,
            'margin_percentage' => 85.14,
            'min_stock' => 5,
            'is_active' => true,
        ]);
    }

    public function test_kasir_shift_1_person_can_do_pos_and_receiving_but_blocked_from_owner_finance(): void
    {
        $this->actingAs($this->kasir)->withSession(['active_branch_id' => $this->branch->id]);

        // Allowed operational pages
        $this->get(route('sales.pos'))->assertOk();
        $this->get(route('inventory.price_check'))->assertOk()->assertSee('4.321'); // Default modal visible because 1-person/shift knows modal
        $this->get(route('purchasing.invoices.create'))->assertOk();
        $this->get(route('inventory.opname'))->assertOk();

        // Blocked owner / finance / audit / access control pages
        $this->get(route('accounting.coa'))->assertRedirect(route('dashboard'));
        $this->get(route('accounting.trial_balance'))->assertRedirect(route('dashboard'));
        $this->get(route('reports.kpi'))->assertRedirect(route('dashboard'));
        $this->get(route('reports.financial'))->assertRedirect(route('dashboard'));
        $this->get(route('users.index'))->assertRedirect(route('dashboard'));
        $this->get(route('settings.access_control'))->assertRedirect(route('dashboard'));
        $this->delete(route('products.destroy', $this->product->id))->assertRedirect(route('dashboard'));
    }

    public function test_owner_can_enable_cost_lock_and_hide_buy_price_and_columns_from_kasir(): void
    {
        // Owner enables lock_cost_margin for Kasir
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branch->id]);

        $this->get(route('settings.access_control'))->assertOk()->assertSee('Pusat Hak Akses');

        $this->postJson(route('settings.access_control.toggle'), [
            'role_id' => $this->kasirRole->id,
            'action' => 'lock_cost',
            'value' => true,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'AccessControl',
            'action' => 'update',
        ]);

        // Switch to Kasir and verify HPP 4.321 is hidden in Price Check, Catalog, and CSV Export
        $this->actingAs($this->kasir)->withSession(['active_branch_id' => $this->branch->id]);

        $this->get(route('inventory.price_check'))
            ->assertOk()
            ->assertDontSee('4.321')
            ->assertSee('8.000');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('4.321')
            ->assertSee('8.000');

        $this->get(route('purchasing.price_compare'))
            ->assertRedirect(route('dashboard'));

        $csvRes = $this->get(route('products.export'))->assertOk();
        $this->assertStringNotContainsString('4321', $csvRes->streamedContent());
        $this->assertStringContainsString('***', $csvRes->streamedContent());
    }

    public function test_owner_can_create_supervisor_and_toggle_menu_permissions_and_dashboard_blocks(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branch->id]);

        // Create Supervisor role
        $this->post(route('settings.access_control.supervisor'))->assertRedirect();
        $this->assertDatabaseHas('roles', ['slug' => 'supervisor']);

        // Disable dashboard block 'sales_today' for Kasir
        $this->postJson(route('settings.access_control.toggle'), [
            'role_id' => $this->kasirRole->id,
            'action' => 'block',
            'key' => 'sales_today',
            'value' => false,
        ])->assertOk();

        // Grant Kasir access to KPI report explicitly
        $this->postJson(route('settings.access_control.toggle'), [
            'role_id' => $this->kasirRole->id,
            'action' => 'permission',
            'key' => 'reports.kpi',
            'value' => true,
        ])->assertOk();

        // Verify Kasir dashboard hides 'Omzet Kasir Hari Ini' block
        $this->actingAs($this->kasir)->withSession(['active_branch_id' => $this->branch->id]);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Omzet Kasir Hari Ini');
    }
}
