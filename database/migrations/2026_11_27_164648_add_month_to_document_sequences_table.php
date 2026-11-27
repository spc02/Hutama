<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('document_sequences', 'month')) {
            Schema::table('document_sequences', function (Blueprint $table) {
                $table->string('month', 2)->default('01')->after('year');
            });

            DB::table('document_sequences')->update(['month' => now()->format('m')]);
        }

        Schema::table('document_sequences', function (Blueprint $table) {
            $table->dropUnique('tenant_branch_doc_year_unique');
            $table->unique(['tenant_id', 'branch_id', 'document_type', 'year', 'month'], 'tenant_branch_doc_year_month_unique');
        });
    }

    public function down(): void
    {
        Schema::table('document_sequences', function (Blueprint $table) {
            $table->dropUnique('tenant_branch_doc_year_month_unique');
            $table->unique(['tenant_id', 'branch_id', 'document_type', 'year'], 'tenant_branch_doc_year_unique');
            $table->dropColumn('month');
        });
    }
};
