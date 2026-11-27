<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Inventory\Models\BranchTransfer;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTransferTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch1;
    protected Branch $branch2;
    protected User $user;
    protected Product $product;
    protected ProductBatch $batch1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Test',
            'slug' => 'apotek-test',
            'status' => 'active',
        ]);

        AccountingService::seedDefaultChartOfAccounts($this->tenant->id);

        $this->branch1 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-MGL',
            'name' => 'Cabang Magelang',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->branch2 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-SBY',
            'name' => 'Cabang Surabaya',
            'is_main' => false,
            'is_active' => true,
        ]);

        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch1->id,
            'name' => 'Owner Test',
            'email' => 'owner@test.com',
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

        $this->batch1 = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch1->id,
            'product_id' => $this->product->id,
            'batch_number' => 'PCT-MGL-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 50,
            'current_stock' => 50,
            'status' => 'active',
        ]);
    }

    public function test_can_create_inter_branch_transfer_and_deduct_stock(): void
    {
        $this->actingAs($this->user);
        session(['active_branch_id' => $this->branch1->id]);
        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch1);

        $response = $this->post(route('inventory.transfers.store'), [
            'to_branch_id' => $this->branch2->id,
            'transfer_date' => now()->toDateString(),
            'notes' => 'Transfer uji coba',
            'items' => [
                [
                    'product_batch_id' => $this->batch1->id,
                    'quantity' => 20,
                ]
            ]
        ]);

        $response->assertRedirect(route('inventory.transfers'));
        $this->assertEquals(30, $this->batch1->fresh()->current_stock);

        $this->assertDatabaseHas('branch_transfers', [
            'tenant_id' => $this->tenant->id,
            'from_branch_id' => $this->branch1->id,
            'to_branch_id' => $this->branch2->id,
            'status' => 'in_transit',
        ]);
    }

    public function test_destination_branch_can_receive_transfer_and_receive_stock(): void
    {
        $this->actingAs($this->user);
        session(['active_branch_id' => $this->branch1->id]);
        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch1);

        $transfer = app(\App\Modules\Inventory\Services\TransferService::class)->createTransfer([
            'from_branch_id' => $this->branch1->id,
            'to_branch_id' => $this->branch2->id,
            'transfer_date' => now()->toDateString(),
            'items' => [
                ['product_batch_id' => $this->batch1->id, 'quantity' => 15]
            ]
        ], $this->user->id);

        $this->assertEquals('in_transit', $transfer->status);

        // Switch to Branch 2 to receive
        session(['active_branch_id' => $this->branch2->id]);
        TenantContext::setBranch($this->branch2);

        $response = $this->post(route('inventory.transfers.receive', $transfer->id));
        $response->assertRedirect(route('inventory.transfers'));

        $this->assertEquals('received', $transfer->fresh()->status);

        // Check stock created in destination branch
        $destBatch = ProductBatch::withoutGlobalScopes()->where('branch_id', $this->branch2->id)
            ->where('batch_number', 'PCT-MGL-01')
            ->first();

        $this->assertNotNull($destBatch);
        $this->assertEquals(15, $destBatch->current_stock);
    }
}
