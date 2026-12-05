<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacy_care_records', function (Blueprint $table) {
            if (! Schema::hasColumn('pharmacy_care_records', 'service_time')) {
                $table->string('service_time', 10)->nullable()->after('service_date');
            }
            if (! Schema::hasColumn('pharmacy_care_records', 'patient_age')) {
                $table->unsignedInteger('patient_age')->nullable()->after('patient_name');
            }
            if (! Schema::hasColumn('pharmacy_care_records', 'patient_gender')) {
                $table->string('patient_gender', 10)->nullable()->after('patient_age');
            }
            if (! Schema::hasColumn('pharmacy_care_records', 'patient_phone')) {
                $table->string('patient_phone', 30)->nullable()->after('patient_gender');
            }
            if (! Schema::hasColumn('pharmacy_care_records', 'pharmacist_assessment')) {
                $table->text('pharmacist_assessment')->nullable()->after('complaint');
            }
            if (! Schema::hasColumn('pharmacy_care_records', 'follow_up_date')) {
                $table->date('follow_up_date')->nullable()->after('medicine_info');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pharmacy_care_records', function (Blueprint $table) {
            foreach (['service_time', 'patient_age', 'patient_gender', 'patient_phone', 'pharmacist_assessment', 'follow_up_date'] as $col) {
                if (Schema::hasColumn('pharmacy_care_records', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
