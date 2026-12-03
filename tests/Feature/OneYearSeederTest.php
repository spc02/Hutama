<?php

namespace Tests\Feature;

use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleReturn;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RealisticOneYearSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OneYearSeederTest extends TestCase
{
    use RefreshDatabase;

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

        // Verify span covers ~11-12 months
        $monthsSpan = now()->parse($minSaleDate)->diffInMonths(now()->parse($maxSaleDate));
        $this->assertGreaterThanOrEqual(10, $monthsSpan);
    }
}
