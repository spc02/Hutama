<?php

namespace App\Modules\Accounting\Services;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    /**
     * Create double-entry journal ensuring Total Debit === Total Credit.
     */
    public function postJournal(
        string $description,
        array $lines, // array of ['account_code' => '...', 'debit' => ..., 'credit' => ..., 'memo' => '...']
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $entryDate = null,
        ?int $tenantId = null,
        ?int $branchId = null
    ): JournalEntry {
        return DB::transaction(function () use ($description, $lines, $referenceType, $referenceId, $entryDate, $tenantId, $branchId) {
            $tenantId = $tenantId ?? TenantContext::getTenantId();
            $branchId = $branchId ?? TenantContext::getBranchId();
            $entryDate = $entryDate ?? now()->toDateString();
            $userId = auth()->id();

            $totalDebit = 0;
            $totalCredit = 0;
            $preparedLines = [];

            foreach ($lines as $line) {
                $debit = round((float) ($line['debit'] ?? 0), 2);
                $credit = round((float) ($line['credit'] ?? 0), 2);

                if ($debit == 0 && $credit == 0) {
                    continue;
                }

                $account = ChartOfAccount::where('tenant_id', $tenantId)
                    ->where('code', $line['account_code'])
                    ->first();

                if (! $account) {
                    throw new BusinessRuleException("Bagan Akun (COA) dengan kode '{$line['account_code']}' tidak ditemukan untuk tenant ini.");
                }

                $totalDebit += $debit;
                $totalCredit += $credit;

                $preparedLines[] = [
                    'chart_of_account_id' => $account->id,
                    'debit' => $debit,
                    'credit' => $credit,
                    'memo' => $line['memo'] ?? null,
                ];
            }

            // Financial Integrity Principle: Total Debit must equal Total Credit
            if (abs($totalDebit - $totalCredit) > 0.01) {
                throw new BusinessRuleException(sprintf(
                    'Jurnal tidak balance! Total Debit (Rp %s) tidak sama dengan Total Kredit (Rp %s).',
                    number_format($totalDebit, 2),
                    number_format($totalCredit, 2)
                ));
            }

            $entryNumber = DocumentNumberGenerator::generate('journal', $tenantId, $branchId, 'JRN');

            $journalEntry = JournalEntry::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'entry_number' => $entryNumber,
                'entry_date' => $entryDate,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => 'posted',
                'user_id' => $userId,
            ]);

            foreach ($preparedLines as $pLine) {
                JournalEntryLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'chart_of_account_id' => $pLine['chart_of_account_id'],
                    'debit' => $pLine['debit'],
                    'credit' => $pLine['credit'],
                    'memo' => $pLine['memo'],
                ]);
            }

            return $journalEntry;
        });
    }

    /**
     * Default Chart of Accounts Seeder for a new tenant.
     */
    public static function seedDefaultChartOfAccounts(int $tenantId): void
    {
        $defaultCoa = [
            // Aset Lancar
            ['code' => '1-1001', 'name' => 'Kas di Kasir (Kas Operasional)', 'category' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '1-1002', 'name' => 'Kas di Bank / Rekening Operasional', 'category' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '1-1003', 'name' => 'Piutang Pelanggan / Asuransi / Resep', 'category' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '1-1004', 'name' => 'Persediaan Obat & Alkes', 'category' => 'asset', 'normal_balance' => 'debit'],

            // Kewajiban
            ['code' => '2-1001', 'name' => 'Hutang Usaha (PBF / Supplier)', 'category' => 'liability', 'normal_balance' => 'credit'],
            ['code' => '2-1002', 'name' => 'Hutang Konsinyasi Obat', 'category' => 'liability', 'normal_balance' => 'credit'],

            // Ekuitas
            ['code' => '3-1001', 'name' => 'Modal Pemilik', 'category' => 'equity', 'normal_balance' => 'credit'],
            ['code' => '3-1002', 'name' => 'Laba Ditahan', 'category' => 'equity', 'normal_balance' => 'credit'],

            // Pendapatan
            ['code' => '4-1001', 'name' => 'Pendapatan Penjualan Obat Bebas (OTC)', 'category' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '4-1002', 'name' => 'Pendapatan Penjualan Resep Dokter', 'category' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '4-1003', 'name' => 'Pendapatan Jasa Resep / Embalase', 'category' => 'revenue', 'normal_balance' => 'credit'],

            // Beban
            ['code' => '5-1001', 'name' => 'Harga Pokok Penjualan (HPP) Obat', 'category' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '5-1002', 'name' => 'Beban Selisih Stok / Opname', 'category' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '5-1003', 'name' => 'Beban Kerusakan & Obat Expired', 'category' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6-1001', 'name' => 'Beban Gaji Karyawan & Apoteker', 'category' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6-1002', 'name' => 'Beban Operasional & Utilitas', 'category' => 'expense', 'normal_balance' => 'debit'],
        ];

        foreach ($defaultCoa as $item) {
            ChartOfAccount::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $item['code']],
                array_merge($item, ['tenant_id' => $tenantId, 'is_system' => true, 'is_active' => true])
            );
        }
    }
}
