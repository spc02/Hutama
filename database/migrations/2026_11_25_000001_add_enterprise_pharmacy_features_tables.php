<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Product drug classification (for BPOM / Kemenkes reporting)
        if (!Schema::hasColumn('products', 'drug_class')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('drug_class', 40)->default('obat_bebas')->after('requires_prescription');
            });
        }

        // 2. Sales extensions for Split Payment, Receivables (Piutang), & Voucher Promo
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'due_date')) {
                $table->date('due_date')->nullable()->after('sale_date');
            }
            if (!Schema::hasColumn('sales', 'balance_due')) {
                $table->decimal('balance_due', 15, 2)->default(0)->after('change_due');
            }
            if (!Schema::hasColumn('sales', 'payment_status')) {
                $table->string('payment_status', 20)->default('paid')->after('payment_method');
            }
            if (!Schema::hasColumn('sales', 'payment_details')) {
                $table->json('payment_details')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('sales', 'voucher_code')) {
                $table->string('voucher_code', 50)->nullable()->after('discount_amount');
            }
        });

        // 3. Pelunasan Piutang Penjualan
        Schema::create('sale_receivable_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 50)->default('cash');
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // 4. Simpan Keranjang Sementara (Hold Transaction)
        Schema::create('held_carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->foreignId('user_id')->constrained('users');
            $table->string('label', 100);
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->json('items');
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. Permintaan Tak Terlayani (Missed Sales)
        Schema::create('missed_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->foreignId('user_id')->constrained('users');
            $table->string('product_name');
            $table->decimal('requested_qty', 12, 2)->default(1);
            $table->string('customer_contact', 100)->nullable();
            $table->string('notes')->nullable();
            $table->string('status', 30)->default('open'); // open, defecta
            $table->timestamps();
        });

        // 6. Voucher & Promo Pelanggan
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->string('code', 50);
            $table->string('name');
            $table->string('discount_type', 20)->default('percent'); // percent, fixed
            $table->decimal('discount_value', 15, 2);
            $table->decimal('min_purchase', 15, 2)->default(0);
            $table->date('valid_until')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
        });

        // 7. Target Penjualan Bulanan per Cabang
        Schema::create('sales_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->string('month', 7); // YYYY-MM
            $table->decimal('target_amount', 15, 2);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'branch_id', 'month']);
        });

        // 8. Aktiva Tetap (Fixed Assets)
        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->index();
            $table->string('asset_code', 50);
            $table->string('name');
            $table->string('category', 80); // Peralatan Apotek, Komputer/POS, Renovasi, Kendaraan
            $table->date('purchase_date');
            $table->decimal('acquisition_cost', 15, 2);
            $table->unsignedInteger('useful_life_months')->default(48);
            $table->decimal('accumulated_depreciation', 15, 2)->default(0);
            $table->string('status', 30)->default('active');
            $table->timestamps();
        });

        // 9. Kustomisasi Lanjutan (Struk, QRIS Dinamis, Template WA)
        Schema::create('pharmacy_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index();
            $table->foreignId('branch_id')->nullable()->index();
            $table->string('setting_key', 100);
            $table->text('setting_value')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'branch_id', 'setting_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_settings');
        Schema::dropIfExists('fixed_assets');
        Schema::dropIfExists('sales_targets');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('missed_sales');
        Schema::dropIfExists('held_carts');
        Schema::dropIfExists('sale_receivable_payments');
    }
};
