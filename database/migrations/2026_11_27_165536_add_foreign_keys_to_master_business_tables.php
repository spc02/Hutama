<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $targets = [
            ['table' => 'customers', 'column' => 'tenant_id', 'ref_table' => 'tenants', 'on_delete' => 'cascade'],
            ['table' => 'suppliers', 'column' => 'tenant_id', 'ref_table' => 'tenants', 'on_delete' => 'cascade'],
            ['table' => 'doctors', 'column' => 'tenant_id', 'ref_table' => 'tenants', 'on_delete' => 'cascade'],
            ['table' => 'pharmacists', 'column' => 'tenant_id', 'ref_table' => 'tenants', 'on_delete' => 'cascade'],
            ['table' => 'pharmacists', 'column' => 'branch_id', 'ref_table' => 'branches', 'on_delete' => 'null'],
            ['table' => 'sales_targets', 'column' => 'tenant_id', 'ref_table' => 'tenants', 'on_delete' => 'cascade'],
            ['table' => 'sales_targets', 'column' => 'branch_id', 'ref_table' => 'branches', 'on_delete' => 'cascade'],
        ];

        foreach ($targets as $spec) {
            $tableName = $spec['table'];
            $column = $spec['column'];
            $refTable = $spec['ref_table'];

            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, $column)) {
                continue;
            }

            $existingFks = Schema::getForeignKeys($tableName);
            $hasFk = collect($existingFks)->contains(fn (array $fk) => in_array($column, $fk['columns'] ?? [], true));
            if ($hasFk) {
                continue;
            }

            $hasOrphans = DB::table($tableName)
                ->whereNotNull($column)
                ->whereNotIn($column, DB::table($refTable)->select('id'))
                ->exists();

            if ($hasOrphans) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($column, $refTable, $spec) {
                $fk = $table->foreign($column)->references('id')->on($refTable);
                if ($spec['on_delete'] === 'null') {
                    $fk->nullOnDelete();
                } else {
                    $fk->cascadeOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        $targets = [
            ['table' => 'sales_targets', 'column' => 'branch_id'],
            ['table' => 'sales_targets', 'column' => 'tenant_id'],
            ['table' => 'pharmacists', 'column' => 'branch_id'],
            ['table' => 'pharmacists', 'column' => 'tenant_id'],
            ['table' => 'doctors', 'column' => 'tenant_id'],
            ['table' => 'suppliers', 'column' => 'tenant_id'],
            ['table' => 'customers', 'column' => 'tenant_id'],
        ];

        foreach ($targets as $spec) {
            $tableName = $spec['table'];
            $column = $spec['column'];
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            $existingFks = Schema::getForeignKeys($tableName);
            $hasFk = collect($existingFks)->contains(fn (array $fk) => in_array($column, $fk['columns'] ?? [], true));
            if (! $hasFk) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($column) {
                $table->dropForeign([$column]);
            });
        }
    }
};
