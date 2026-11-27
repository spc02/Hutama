<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Kategori Produk
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->string('code', 50)->nullable();
            $table->string('name');
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'name']);
        });

        // 2. Satuan Produk (Box, Strip, Botol, Tablet, dll)
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->string('code', 30);
            $table->string('name');
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
        });

        // 3. Master Produk Obat & Alkes
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('product_category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->foreignId('base_unit_id')->constrained('product_units');
            $table->string('code', 50);
            $table->string('barcode', 100)->nullable();
            $table->string('name');
            $table->string('generic_name')->nullable(); // Zat aktif / nama generik
            $table->string('dosage_form', 50)->nullable(); // Tablet, Sirup, Salep, Injeksi
            $table->decimal('buy_price', 15, 2)->default(0);
            $table->decimal('sell_price', 15, 2)->default(0);
            $table->decimal('margin_percentage', 8, 2)->default(0);
            $table->decimal('min_stock', 12, 2)->default(5);
            $table->decimal('max_stock', 12, 2)->default(100);
            $table->string('rack_location', 50)->nullable();
            $table->boolean('requires_prescription')->default(false); // Obat keras / resep
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'barcode']);
            $table->index(['tenant_id', 'name']);
        });

        // 4. Konversi Satuan Produk (misal: 1 Box = 10 Strip, 1 Strip = 10 Tablet)
        Schema::create('product_unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('from_unit_id')->constrained('product_units');
            $table->foreignId('to_unit_id')->constrained('product_units');
            $table->decimal('conversion_factor', 12, 4); // Misal: 10
            $table->decimal('sell_price', 15, 2)->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'from_unit_id', 'to_unit_id'], 'prod_unit_conv_unique');
        });

        // 5. Batch & Tanggal Kedaluwarsa (FEFO: First Expired First Out)
        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('batch_number', 100);
            $table->date('expired_date');
            $table->decimal('buy_price', 15, 2)->default(0);
            $table->decimal('current_stock', 12, 2)->default(0);
            $table->decimal('initial_stock', 12, 2)->default(0);
            $table->string('status', 30)->default('active'); // active, expired, quarantined, empty
            $table->timestamps();

            $table->index(['tenant_id', 'branch_id', 'product_id']);
            $table->index(['expired_date', 'status']);
        });

        // 6. Kartu Stok / Ledger Mutasi Persediaan
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->string('movement_type', 30); // in, out, sale, purchase, opname, adjustment, transfer
            $table->decimal('quantity_in', 12, 2)->default(0);
            $table->decimal('quantity_out', 12, 2)->default(0);
            $table->decimal('before_stock', 12, 2)->default(0);
            $table->decimal('after_stock', 12, 2)->default(0);
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('user_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'branch_id', 'product_id', 'created_at']);
        });

        // 7. Stock Opname & Penyesuaian Fisik
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->string('opname_number', 50);
            $table->date('opname_date');
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->string('status', 30)->default('draft'); // draft, submitted, approved, rejected
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'opname_number']);
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->decimal('system_stock', 12, 2);
            $table->decimal('physical_stock', 12, 2);
            $table->decimal('difference', 12, 2);
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        // 8. Stock Adjustments (Penyesuaian Stok Terverifikasi)
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->string('adjustment_number', 50);
            $table->date('adjustment_date');
            $table->foreignId('user_id')->constrained('users');
            $table->string('reason');
            $table->string('status', 30)->default('approved');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'adjustment_number']);
        });

        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained('stock_adjustments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->string('type', 10); // in / out
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('product_batches');
        Schema::dropIfExists('product_unit_conversions');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('product_categories');
    }
};
