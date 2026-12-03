<?php

namespace Tests\Feature;

use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleReturn;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RealisticOneYearSeeder;
use Database\Seeders\RealisticThreeYearsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OneYearSeederTest extends TestCase
{
    use RefreshDatabase;

    private function cashBankBalanceUpTo(string $date): float
    {
        $cashCoaIds = ChartOfAccount::withoutGlobalScopes()
            ->whereIn('code', ['1-1001', '1-1002'])
            ->pluck('id');

        $row = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->whereIn('journal_entry_lines.chart_of_account_id', $cashCoaIds)
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $date)
            ->selectRaw('COALESCE(SUM(debit), 0) - COALESCE(SUM(credit), 0) as balance')
            ->first();

        return (float) ($row->balance ?? 0);
    }

    public function test_realistic_one_year_seeder_generates_complete_12_month_dataset(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(RealisticOneYearSeeder::class);

        $minSaleDate = Sale::withoutGlobalScopes()->min('sale_date');
        $maxSaleDate = Sale::withoutGlobalScopes()->max('sale_date');

        $this->assertNotNull($minSaleDate);
        $this->assertNotNull($maxSaleDate);
        $this->assertGreaterThanOrEqual(200, Sale::withoutGlobalScopes()->count());
        $this->assertGreaterThanOrEqual(30, PurchaseInvoice::withoutGlobalScopes()->count());
        $this->assertGreaterThanOrEqual(2, SaleReturn::withoutGlobalScopes()->count());
        $this->assertGreaterThanOrEqual(200, JournalEntry::withoutGlobalScopes()->count());
        $this->assertGreaterThan(0, $this->cashBankBalanceUpTo(now()->toDateString()));

        $todayTxCount = Sale::withoutGlobalScopes()
            ->whereDate('sale_date', now()->toDateString())
            ->count();
        $this->assertGreaterThanOrEqual(80, $todayTxCount);

        // Verify span covers ~11-12 months
        $monthsSpan = now()->parse($minSaleDate)->diffInMonths(now()->parse($maxSaleDate));
        $this->assertGreaterThanOrEqual(10, $monthsSpan);
    }

    public function test_realistic_three_years_seeder_starts_2024_with_positive_cash_flow(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(RealisticThreeYearsSeeder::class);

        $minJournalDate = JournalEntry::withoutGlobalScopes()->min('entry_date');
        $this->assertSame('2024-01-02', substr((string) $minJournalDate, 0, 10));
        $this->assertGreaterThan(0, $this->cashBankBalanceUpTo('2026-11-30'));
        $this->assertGreaterThan(0, $this->cashBankBalanceUpTo(now()->toDateString()));

        $todayTxCount = Sale::withoutGlobalScopes()
            ->whereDate('sale_date', now()->toDateString())
            ->count();
        $this->assertGreaterThanOrEqual(80, $todayTxCount);
    }
}
