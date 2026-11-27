<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Services\SalesService;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyFefoAndSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_checkout_uses_fefo_and_posts_balanced_accounting_journal(): void
    {
        $tenant = Tenant::create(['name' => 'Apotek Test FEFO', 'slug' => 'apotek-test-fefo']);
        $branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'TEST-01',
            'name' => 'Cabang Test',
            'is_main' => true,
            'is_active' => true,
        ]);

        AccountingService::seedDefaultChartOfAccounts($tenant->id);

        $kasirRole = Role::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Kasir',
            'slug' => 'kasir',
            'is_system' => true,
        ]);

        $kasir = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branch->id,
            'name' => 'Kasir Uji',
            'email' => 'kasir.uji@test.com',
            'password' => bcrypt('secret123'),
        ]);
        $kasir->roles()->attach($kasirRole->id);

        $this->actingAs($kasir);
        TenantContext::setTenant($tenant);
        TenantContext::setBranch($branch);

        $unit = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'Strip', 'name' => 'Strip']);
        $product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'base_unit_id' => $unit->id,
            'code' => 'TEST-PCT',
            'name' => 'Paracetamol 500mg Uji',
            'buy_price' => 3000,
            'sell_price' => 5000,
            'is_active' => true,
        ]);

        // Batch 1: Expires soon (2 months from now) - Stock: 15
        $batchNearExp = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'batch_number' => 'BATCH-NEAR-EXP',
            'expired_date' => now()->addMonths(2)->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 15,
            'current_stock' => 15,
            'status' => 'active',
        ]);

        // Batch 2: Expires later (18 months from now) - Stock: 50
        $batchLaterExp = ProductBatch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'batch_number' => 'BATCH-LATER-EXP',
            'expired_date' => now()->addMonths(18)->toDateString(),
            'buy_price' => 3000,
            'initial_stock' => 50,
            'current_stock' => 50,
            'status' => 'active',
        ]);

        // Open Cashier Shift
        $shift = CashierShift::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'user_id' => $kasir->id,
            'shift_name' => 'Pagi',
            'started_at' => now(),
            'starting_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);

        // Execute checkout of 20 items (FEFO must take 15 from Batch 1, and 5 from Batch 2)
        $salesService = app(SalesService::class);
        $sale = $salesService->checkout([
            'items' => [
                ['product_id' => $product->id, 'quantity' => 20, 'unit_price' => 5000],
            ],
            'payment_method' => 'cash',
            'amount_paid' => 100000,
        ]);

        // Verify Sale created
        $this->assertEquals(100000, $sale->grand_total);
        $this->assertEquals(20, $sale->items->sum('quantity'));

        // Verify FEFO: Batch 1 is empty (0), Batch 2 has 45 left (50 - 5)
        $batchNearExp->refresh();
        $batchLaterExp->refresh();
        $this->assertEquals(0, $batchNearExp->current_stock);
        $this->assertEquals('empty', $batchNearExp->status);
        $this->assertEquals(45, $batchLaterExp->current_stock);

        // Verify Double-Entry Accounting Journal
        $journal = JournalEntry::withoutGlobalScopes()->where('reference_id', $sale->id)->first();
        $this->assertNotNull($journal);
        $this->assertEquals($journal->total_debit, $journal->total_credit);
        $this->assertTrue($journal->total_debit > 0);

        // Verify Shift kasir cash_in updated
        $shift->refresh();
        $this->assertEquals(100000, $shift->cash_in);
        $this->assertEquals(200000, $shift->expected_cash);
    }
}
