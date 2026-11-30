<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sales', 'staff_name')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->string('staff_name', 100)->nullable()->after('user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales', 'staff_name')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropColumn('staff_name');
            });
        }
    }
};
