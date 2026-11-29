<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_returns', 'compensation_type')) {
                $table->string('compensation_type', 30)->default('money')->after('total_amount'); // money, goods
            }
            if (! Schema::hasColumn('sale_returns', 'exchange_notes')) {
                $table->string('exchange_notes', 255)->nullable()->after('compensation_type');
            }
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_returns', 'compensation_type')) {
                $table->string('compensation_type', 30)->default('money')->after('total_return_amount'); // money, goods
            }
            if (! Schema::hasColumn('purchase_returns', 'replacement_received')) {
                $table->boolean('replacement_received')->default(false)->after('compensation_type');
            }
            if (! Schema::hasColumn('purchase_returns', 'exchange_notes')) {
                $table->string('exchange_notes', 255)->nullable()->after('replacement_received');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            if (Schema::hasColumn('sale_returns', 'exchange_notes')) {
                $table->dropColumn('exchange_notes');
            }
            if (Schema::hasColumn('sale_returns', 'compensation_type')) {
                $table->dropColumn('compensation_type');
            }
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_returns', 'exchange_notes')) {
                $table->dropColumn('exchange_notes');
            }
            if (Schema::hasColumn('purchase_returns', 'replacement_received')) {
                $table->dropColumn('replacement_received');
            }
            if (Schema::hasColumn('purchase_returns', 'compensation_type')) {
                $table->dropColumn('compensation_type');
            }
        });
    }
};
