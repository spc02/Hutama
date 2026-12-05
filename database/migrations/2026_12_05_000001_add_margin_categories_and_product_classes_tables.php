<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('margin_categories')) {
            Schema::create('margin_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->index();
                $table->string('name');
                $table->decimal('markup_main', 8, 2)->default(0);
                $table->decimal('markup_prescription', 8, 2)->default(0);
                $table->decimal('markup_wholesale', 8, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_classes')) {
            Schema::create('product_classes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->index();
                $table->string('name');
                $table->string('code', 50)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'margin_category_id')) {
                $table->foreignId('margin_category_id')->nullable()->after('product_category_id')->constrained('margin_categories')->nullOnDelete();
            }
            if (! Schema::hasColumn('products', 'product_class_id')) {
                $table->foreignId('product_class_id')->nullable()->after('margin_category_id')->constrained('product_classes')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'product_class_id')) {
                $table->dropConstrainedForeignId('product_class_id');
            }
            if (Schema::hasColumn('products', 'margin_category_id')) {
                $table->dropConstrainedForeignId('margin_category_id');
            }
        });

        Schema::dropIfExists('product_classes');
        Schema::dropIfExists('margin_categories');
    }
};
