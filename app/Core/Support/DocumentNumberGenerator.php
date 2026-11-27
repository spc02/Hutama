<?php

namespace App\Core\Support;

use App\Modules\Business\Models\Branch;
use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    /**
     * Generate unique document number with locking to avoid race condition.
     * Example: INV/CBG-GBG/2026/11/0001 or PO/2026/11/0001
     */
    public static function generate(string $type, int $tenantId, ?int $branchId = null, string $prefix = 'DOC'): string
    {
        return DB::transaction(function () use ($type, $tenantId, $branchId, $prefix) {
            $year = date('Y');
            $month = date('m');

            $sequenceRecord = DB::table('document_sequences')
                ->where('tenant_id', $tenantId)
                ->where('document_type', $type)
                ->where('year', $year)
                ->where('month', $month)
                ->where(function ($q) use ($branchId) {
                    if ($branchId) {
                        $q->where('branch_id', $branchId);
                    } else {
                        $q->whereNull('branch_id');
                    }
                })
                ->lockForUpdate()
                ->first();

            $nextNumber = 1;

            if ($sequenceRecord) {
                $nextNumber = $sequenceRecord->last_number + 1;
                DB::table('document_sequences')
                    ->where('id', $sequenceRecord->id)
                    ->update([
                        'last_number' => $nextNumber,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('document_sequences')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'document_type' => $type,
                    'prefix' => $prefix,
                    'year' => $year,
                    'month' => $month,
                    'last_number' => $nextNumber,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $branchSegment = null;
            if ($branchId) {
                $rawCode = (string) Branch::withoutGlobalScopes()->where('id', $branchId)->value('code');
                $cleaned = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $rawCode) ?? '');
                if ($cleaned !== '') {
                    $branchSegment = $cleaned;
                }
            }

            if ($branchSegment !== null) {
                return sprintf('%s/%s/%s/%s/%04d', $prefix, $branchSegment, $year, $month, $nextNumber);
            }

            return sprintf('%s/%s/%s/%04d', $prefix, $year, $month, $nextNumber);
        });
    }
}
