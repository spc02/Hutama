<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_returns', 'replacement_total')) {
                $table->decimal('replacement_total', 15, 2)->default(0)->after('exchange_notes');
            }
            if (! Schema::hasColumn('sale_returns', 'price_difference')) {
                $table->decimal('price_difference', 15, 2)->default(0)->after('replacement_total');
            }
            if (! Schema::hasColumn('sale_returns', 'replacement_items')) {
                $table->json('replacement_items')->nullable()->after('price_difference');
            }
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_returns', 'replacement_total')) {
                $table->decimal('replacement_total', 15, 2)->default(0)->after('exchange_notes');
            }
            if (! Schema::hasColumn('purchase_returns', 'price_difference')) {
                $table->decimal('price_difference', 15, 2)->default(0)->after('replacement_total');
            }
            if (! Schema::hasColumn('purchase_returns', 'replacement_items')) {
                $table->json('replacement_items')->nullable()->after('price_difference');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            foreach (['replacement_items', 'price_difference', 'replacement_total'] as $col) {
                if (Schema::hasColumn('sale_returns', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            foreach (['replacement_items', 'price_difference', 'replacement_total'] as $col) {
                if (Schema::hasColumn('purchase_returns', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
