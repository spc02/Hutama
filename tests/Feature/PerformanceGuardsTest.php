<?php

namespace Tests\Feature;

use App\Core\Support\TenantContext;
use App\Models\User;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\AuditLog\Models\ActivityLog;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Services\DatabaseBackupService;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Guards added to keep heavy pages and background jobs from exhausting shared-hosting limits.
 */
class PerformanceGuardsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Tenant $tenant;

    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Guard Test',
            'slug' => 'apotek-guard-test',
            'is_active' => true,
        ]);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-GRD',
            'name' => 'Cabang Guard',
            'is_main' => true,
            'is_active' => true,
        ]);

        AccountingService::seedDefaultChartOfAccounts($this->tenant->id);

        $role = Role::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Supervisor',
            'slug' => 'supervisor',
            'is_system' => true,
        ]);

        $this->user = User::create([
            'name' => 'Guard User',
            'email' => 'guard@apotek.test',
            'password' => bcrypt('password'),
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'is_active' => true,
        ]);
        $this->user->roles()->attach($role->id);
        $this->user->branches()->attach($this->branch->id, ['is_default' => true]);

        TenantContext::setTenant($this->tenant);
        TenantContext::setBranch($this->branch);
    }

    public function test_report_date_range_longer_than_92_days_is_capped_with_notice(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.sales', [
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]));

        $response->assertOk();
        $response->assertViewHas('startDate', '2026-01-01');
        $response->assertViewHas('endDate', '2026-04-02');
        $response->assertSee('dibatasi maksimal 92 hari', false);
    }

    public function test_report_date_range_within_limit_is_unchanged(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.sales', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]));

        $response->assertOk();
        $response->assertViewHas('startDate', '2026-11-01');
        $response->assertViewHas('endDate', '2026-11-30');
        $response->assertDontSee('dibatasi maksimal', false);
    }

    public function test_other_reports_render_with_capped_long_range(): void
    {
        $params = ['start_date' => '2025-01-01', 'end_date' => '2026-12-31'];

        foreach (['reports.daily', 'reports.product_sales', 'reports.regulatory', 'reports.revenue', 'reports.cash_flow'] as $routeName) {
            $response = $this->actingAs($this->user)->get(route($routeName, $params));
            $this->assertContains($response->status(), [200, 302], "{$routeName} returned {$response->status()}");
        }

        $this->actingAs($this->user)->get(route('reports.daily', $params))->assertViewHas('endDate', '2025-04-02');
    }

    public function test_report_exports_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($this->user)->get(route('reports.sales.export'))->assertOk();
        }

        $this->actingAs($this->user)->get(route('reports.sales.export'))->assertStatus(429);
    }

    public function test_activity_logs_older_than_90_days_are_pruned(): void
    {
        $old = ActivityLog::create([
            'tenant_id' => $this->tenant->id,
            'module' => 'Test',
            'action' => 'created',
            'description' => 'old entry',
            'created_at' => now()->subDays(91),
        ]);
        $recent = ActivityLog::create([
            'tenant_id' => $this->tenant->id,
            'module' => 'Test',
            'action' => 'created',
            'description' => 'recent entry',
            'created_at' => now()->subDays(10),
        ]);

        Artisan::call('model:prune', ['--model' => [ActivityLog::class]]);

        $this->assertDatabaseMissing('activity_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $recent->id]);
    }

    public function test_downloadable_backup_is_streamed_to_a_valid_gzip_file(): void
    {
        $info = app(DatabaseBackupService::class)->generateDownloadableBackup($this->tenant->id);

        try {
            $this->assertFileExists($info['path']);
            $this->assertStringEndsWith('.gz', $info['filename']);
            $this->assertSame('application/gzip', $info['mime_type']);

            $sql = (string) gzdecode((string) file_get_contents($info['path']));
            $this->assertStringContainsString('CREATE TABLE', $sql);
            $this->assertStringContainsString('Apotek Guard Test', $sql);
        } finally {
            @unlink($info['path']);
        }
    }
}
