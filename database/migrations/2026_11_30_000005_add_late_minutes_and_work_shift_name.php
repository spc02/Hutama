<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hr_attendances', 'late_minutes')) {
            Schema::table('hr_attendances', function (Blueprint $table) {
                $table->unsignedInteger('late_minutes')->default(0)->after('status');
            });
        }

        if (! Schema::hasColumn('sales', 'work_shift_name')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->string('work_shift_name', 80)->nullable()->after('staff_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hr_attendances', 'late_minutes')) {
            Schema::table('hr_attendances', function (Blueprint $table) {
                $table->dropColumn('late_minutes');
            });
        }

        if (Schema::hasColumn('sales', 'work_shift_name')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropColumn('work_shift_name');
            });
        }
    }
};
