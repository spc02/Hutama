<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetTransactionsCommand extends Command
{
    protected $signature = 'erp:reset-transactions
                            {--force : Jalankan tanpa konfirmasi interaktif}
                            {--products= : Batasi hanya menyisakan N produk dummy pertama (misal: --products=10)}';

    protected $description = 'Hapus seluruh transaksi penjualan, pembelian, stok batch/mutasi, dan jurnal akuntansi sambil mempertahankan master produk & akun.';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Semua data transaksi penjualan, pembelian, stok batch, dan jurnal akan DIHAPUS PERMANEN (Master Produk & COA tetap aman). Lanjutkan?')) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $tables = [
            // Sales & POS
            'sale_return_items',
            'sale_returns',
            'sale_receivable_payments',
            'sale_items',
            'sales',
            'cashier_shifts',
            'held_carts',
            'missed_sales',
            'prescription_items',
            'prescriptions',

            // Purchasing (PBF)
            'purchase_return_items',
            'purchase_returns',
            'supplier_payments',
            'purchase_invoice_items',
            'purchase_invoices',
            'purchase_order_items',
            'purchase_orders',
            'purchase_defestas',

            // Stock & Inventory
            'stock_opname_items',
            'stock_opnames',
            'stock_adjustment_items',
            'stock_adjustments',
            'branch_transfer_items',
            'branch_transfers',
            'stock_movements',
            'product_batches',
            'hpp_corrections',

            // Accounting, HR operational & Audit
            'journal_entry_lines',
            'journal_entries',
            'fixed_assets',
            'hr_payrolls',
            'hr_attendances',
            'hr_leaves',
            'activity_logs',
            'document_sequences',
        ];

        $keepProducts = $this->option('products') !== null ? max(0, (int) $this->option('products')) : null;
        $trimmedInfo = '';

        Schema::disableForeignKeyConstraints();

        try {
            $cleared = 0;
            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                    $cleared++;
                }
            }

            if ($keepProducts !== null && $keepProducts > 0 && Schema::hasTable('products')) {
                $tenantIds = DB::table('products')->whereNull('deleted_at')->distinct()->pluck('tenant_id');
                $keepIds = [];
                foreach ($tenantIds as $tid) {
                    $ids = DB::table('products')
                        ->where('tenant_id', $tid)
                        ->whereNull('deleted_at')
                        ->orderBy('id')
                        ->limit($keepProducts)
                        ->pluck('id')
                        ->all();
                    $keepIds = array_merge($keepIds, $ids);
                }

                if (! empty($keepIds)) {
                    if (Schema::hasTable('product_unit_conversions')) {
                        DB::table('product_unit_conversions')
                            ->whereNotIn('product_id', $keepIds)
                            ->delete();
                    }
                    $deletedProducts = DB::table('products')
                        ->whereNotIn('id', $keepIds)
                        ->delete();
                    $remainingCount = count($keepIds);
                    $trimmedInfo = " Produk dirapikan: {$remainingCount} produk dipertahankan, {$deletedProducts} produk berlebih dihapus.";
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info("Reset selesai: {$cleared} tabel transaksi/stok/jurnal dikosongkan.{$trimmedInfo}");

        return self::SUCCESS;
    }
}
