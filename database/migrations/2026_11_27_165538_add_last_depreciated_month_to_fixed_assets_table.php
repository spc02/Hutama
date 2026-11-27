<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixed_assets', function (Blueprint $table) {
            if (! Schema::hasColumn('fixed_assets', 'last_depreciated_month')) {
                $table->string('last_depreciated_month', 7)->nullable()->after('accumulated_depreciation');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fixed_assets', function (Blueprint $table) {
            if (Schema::hasColumn('fixed_assets', 'last_depreciated_month')) {
                $table->dropColumn('last_depreciated_month');
            }
        });
    }
};
