<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'is_consignment')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('is_consignment')->default(false)->after('is_active');
            });
        }

        if (! Schema::hasTable('hpp_corrections')) {
            Schema::create('hpp_corrections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->index();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
                $table->decimal('old_hpp', 15, 2)->default(0);
                $table->decimal('new_hpp', 15, 2)->default(0);
                $table->string('reason', 255);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hpp_corrections');

        if (Schema::hasColumn('products', 'is_consignment')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('is_consignment');
            });
        }
    }
};
