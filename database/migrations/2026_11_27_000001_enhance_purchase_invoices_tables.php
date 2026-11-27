<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->string('sales_name', 100)->nullable()->after('supplier_id');
            $table->string('receiving_location', 100)->default('Pelayanan')->after('branch_id');
            $table->timestamp('received_at')->nullable()->after('invoice_date');
            $table->string('payment_type', 20)->default('kredit')->after('due_date');
            $table->unsignedInteger('payment_term_days')->default(7)->after('payment_type');
            $table->string('discount_type', 20)->default('percent')->after('subtotal');
            $table->decimal('discount_percent', 5, 2)->default(0)->after('discount_type');
            $table->decimal('discount_1', 5, 2)->default(0)->after('discount_percent');
            $table->decimal('discount_2', 5, 2)->default(0)->after('discount_1');
            $table->decimal('discount_3', 5, 2)->default(0)->after('discount_2');
            $table->boolean('discount_reduces_hpp')->default(true)->after('discount_amount');
            $table->decimal('default_ppn_percent', 5, 2)->default(0)->after('discount_reduces_hpp');
            $table->decimal('cashback_amount', 15, 2)->default(0)->after('tax_amount');
            $table->decimal('other_cost_amount', 15, 2)->default(0)->after('cashback_amount');
        });

        Schema::table('purchase_invoice_items', function (Blueprint $table) {
            $table->decimal('conversion_factor', 12, 4)->default(1)->after('unit_id');
            $table->decimal('base_quantity', 12, 2)->default(0)->after('quantity');
            $table->decimal('hpp_per_base_unit', 15, 2)->default(0)->after('buy_price');
            $table->decimal('tax_percentage', 5, 2)->default(0)->after('discount_percentage');
            $table->decimal('hpp_acquisition', 15, 2)->default(0)->after('tax_percentage');
            $table->string('notes', 255)->nullable()->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_invoice_items', function (Blueprint $table) {
            $table->dropColumn([
                'conversion_factor',
                'base_quantity',
                'hpp_per_base_unit',
                'tax_percentage',
                'hpp_acquisition',
                'notes',
            ]);
        });

        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropColumn([
                'sales_name',
                'receiving_location',
                'received_at',
                'payment_type',
                'payment_term_days',
                'discount_type',
                'discount_percent',
                'discount_1',
                'discount_2',
                'discount_3',
                'discount_reduces_hpp',
                'default_ppn_percent',
                'cashback_amount',
                'other_cost_amount',
            ]);
        });
    }
};
