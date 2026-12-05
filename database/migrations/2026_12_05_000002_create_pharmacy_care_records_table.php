<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pharmacy_care_records')) {
            Schema::create('pharmacy_care_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->index();
                $table->foreignId('branch_id')->index();
                $table->date('service_date');
                $table->string('service_type', 30); // swamedikasi, pio, konseling, meso, home_care
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->string('patient_name');
                $table->text('complaint');
                $table->text('action_taken');
                $table->string('medicine_info')->nullable();
                $table->string('staff_name', 100);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['branch_id', 'service_date', 'service_type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_care_records');
    }
};
