<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class RealisticSaleReturnsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RealisticMonthlyReturnsSeeder::class);
    }
}
