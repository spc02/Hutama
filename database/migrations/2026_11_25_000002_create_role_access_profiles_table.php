<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_access_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->boolean('lock_cost_margin')->default(false);
            $table->string('menu_mode', 20)->default('full'); // simple | full
            $table->json('permissions')->nullable();
            $table->json('hidden_columns')->nullable();
            $table->json('dashboard_blocks')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_access_profiles');
    }
};
