<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleReturn;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitCostRevenueReportTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $owner;
    private User $andi;
    private User $budi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Hutama Unit Cost Test',
            'slug' => 'apotek-hutama-unit-cost',
            'is_active' => true,
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-GBG',
            'name' => 'Apotek Hutama Grabag',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Owner Hutama',
            'email' => 'owner@uc.test',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->andi = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Andi',
            'email' => 'andi@uc.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);

        $this->budi = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Budi',
            'email' => 'budi@uc.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);

        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);
    }

    public function test_exact_case_nov_6_andi_738000_26_transactions_equals_28385(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branch->id]);

        // 26 transactions totaling Rp 738.000 on 2026-11-06 for Andi (10 x 30.000 + 16 x 27.375 = 738.000)
        for ($i = 1; $i <= 26; $i++) {
            $amt = $i <= 10 ? 30000 : 27375;
            Sale::create([
                'tenant_id' => $this->tenant->id,
                'branch_id' => $this->branch->id,
                'user_id' => $this->andi->id,
                'invoice_number' => sprintf('INV-ANDI-%03d', $i),
                'sale_date' => "2026-11-06 10:" . str_pad((string) $i, 2, '0', STR_PAD_LEFT) . ":00",
                'sale_type' => 'regular',
                'subtotal' => $amt,
                'grand_total' => $amt,
                'amount_paid' => $amt,
                'payment_method' => 'cash',
                'status' => 'completed',
            ]);
        }

        $response = $this->get(route('reports.revenue', ['date' => '2026-11-06', 'filter_mode' => 'date']));

        $response->assertOk()
            ->assertSee('Andi')
            ->assertSee('Rp 738.000')
            ->assertSee('26')
            ->assertSee('Rp 28.385');

        // Consistent in KPI report too
        $this->get(route('reports.kpi', ['start_date' => '2026-11-06', 'end_date' => '2026-11-06']))
            ->assertOk()
            ->assertSee('Andi')
            ->assertSee('Rp 738.000')
            ->assertSee('Rp 28.385');
    }

    public function test_excludes_cancelled_and_refunded_transactions_and_uses_weighted_overall_unit_cost(): void
    {
        $this->actingAs($this->owner)->withSession(['active_branch_id' => $this->branch->id]);

        // Andi: 26 valid tx = 738.000
        for ($i = 1; $i <= 26; $i++) {
            $amt = $i <= 10 ? 30000 : 27375;
            Sale::create([
                'tenant_id' => $this->tenant->id,
                'branch_id' => $this->branch->id,
                'user_id' => $this->andi->id,
                'invoice_number' => sprintf('INV-ANDI-W-%03d', $i),
                'sale_date' => '2026-11-06 11:00:00',
                'sale_type' => 'regular',
                'subtotal' => $amt,
                'grand_total' => $amt,
                'amount_paid' => $amt,
                'payment_method' => 'cash',
                'status' => 'completed',
            ]);
        }

        // Cancelled sale (must be ignored)
        Sale::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->andi->id,
            'invoice_number' => 'INV-CANCELLED',
            'sale_date' => '2026-11-06 12:00:00',
            'sale_type' => 'regular',
            'subtotal' => 500000,
            'grand_total' => 500000,
            'amount_paid' => 500000,
            'payment_method' => 'cash',
            'status' => 'cancelled',
        ]);

        // Fully refunded sale (must be excluded from both net revenue and trx count)
        $refundedSale = Sale::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->andi->id,
            'invoice_number' => 'INV-FULL-REFUND',
            'sale_date' => '2026-11-06 13:00:00',
            'sale_type' => 'regular',
            'subtotal' => 200000,
            'grand_total' => 200000,
            'amount_paid' => 200000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        SaleReturn::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'sale_id' => $refundedSale->id,
            'return_number' => 'SRT-FULL-1',
            'return_date' => '2026-11-06 14:00:00',
            'total_amount' => 200000,
            'refund_method' => 'cash',
            'user_id' => $this->owner->id,
            'reason' => 'Salah beli pasien',
            'status' => 'completed',
        ]);

        // Budi: 4 tx totaling 262.000 (Unit Cost Budi = 65.500)
        // Overall Revenue = 738.000 + 262.000 = 1.000.000; Overall Trx = 26 + 4 = 30
        // Weighted Overall Unit Cost = 1.000.000 / 30 = 33.333 (NOT (28.385 + 65.500)/2 = 46.943)
        for ($j = 1; $j <= 4; $j++) {
            Sale::create([
                'tenant_id' => $this->tenant->id,
                'branch_id' => $this->branch->id,
                'user_id' => $this->budi->id,
                'invoice_number' => sprintf('INV-BUDI-%03d', $j),
                'sale_date' => '2026-11-06 15:00:00',
                'sale_type' => 'regular',
                'subtotal' => 65500,
                'grand_total' => 65500,
                'amount_paid' => 65500,
                'payment_method' => 'cash',
                'status' => 'completed',
            ]);
        }

        // Filter monthly 2026-11
        $resAll = $this->get(route('reports.revenue', ['month' => '2026-11', 'filter_mode' => 'month']));
        $resAll->assertOk()
            ->assertSee('Rp 1.000.000')
            ->assertSee('30 Transaksi')
            ->assertSee('Rp 33.333')
            ->assertSee('2 Karyawan')
            ->assertSee('Rp 28.385')
            ->assertSee('Rp 65.500');

        // Filter by employee search = "Budi"
        $resBudi = $this->get(route('reports.revenue', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'search' => 'Budi',
        ]));
        $resBudi->assertOk()
            ->assertSee('Rp 262.000')
            ->assertSee('Rp 65.500')
            ->assertDontSee('Rp 738.000');

        // Zero transactions case
        $resEmpty = $this->get(route('reports.revenue', ['date' => '2025-01-01', 'filter_mode' => 'date']));
        $resEmpty->assertOk()
            ->assertSee('Rp 0')
            ->assertSee('0 Transaksi');
    }
}
