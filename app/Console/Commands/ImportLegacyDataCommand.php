<?php

namespace App\Console\Commands;

use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportLegacyDataCommand extends Command
{
    protected $signature = 'apotek:import-legacy 
                            {--file=D:\01_APOTEK_HUTAMA\Backup_Database_Apotek\2026-09-08----11-37-01.sql : Path to SQL dump file} 
                            {--tenant-id=1 : Target Tenant ID} 
                            {--branch-id=1 : Target Branch ID} 
                            {--limit=200 : Maximum products to import (0 for all)}';

    protected $description = 'Import legacy data from iB Apotek 5 database dump into multi-tenant structure';

    public function handle(): int
    {
        $filePath = $this->option('file');
        $tenantId = (int) $this->option('tenant-id');
        $branchId = (int) $this->option('branch-id');
        $limit = (int) $this->option('limit');

        if (!file_exists($filePath)) {
            $this->error("File backup tidak ditemukan: {$filePath}");
            return Command::FAILURE;
        }

        $tenant = Tenant::find($tenantId);
        $branch = Branch::find($branchId);

        if (!$tenant || !$branch) {
            $this->error("Tenant ID {$tenantId} atau Branch ID {$branchId} tidak valid.");
            return Command::FAILURE;
        }

        $this->info("==================================================================");
        $this->info("MIGRASI DATA LEGACY APOTEK (iB Apotek 5 -> ERP Multi-Tenant)");
        $this->info("Target Tenant : {$tenant->name} (ID: {$tenant->id})");
        $this->info("Target Branch : {$branch->name} (ID: {$branch->id})");
        $this->info("Limit Produk  : " . ($limit > 0 ? $limit : 'Semua Produk'));
        $this->info("==================================================================");

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            $this->error("Gagal membuka file backup.");
            return Command::FAILURE;
        }

        $currentTable = null;
        $supplierCount = 0;
        $doctorCount = 0;
        $customerCount = 0;
        $productCount = 0;

        $defaultUnit = ProductUnit::firstOrCreate(
            ['tenant_id' => $tenantId, 'code' => 'Pcs'],
            ['name' => 'Pieces']
        );

        $defaultCategory = ProductCategory::firstOrCreate(
            ['tenant_id' => $tenantId, 'name' => 'Umum'],
            ['code' => 'UMUM']
        );

        while (($line = fgets($handle)) !== false) {
            $trimmed = trim($line);

            if (preg_match('/INSERT INTO [`"]([^`"]+)[`"]\s+VALUES/i', $trimmed, $m)) {
                $currentTable = strtolower($m[1]);
                $valuesPart = substr($trimmed, strpos($trimmed, 'VALUES') + 6);
            } elseif ($currentTable) {
                $valuesPart = $trimmed;
            } else {
                continue;
            }

            // Extract each tuple: ('val1', 'val2', ...)
            preg_match_all("/\(((?:[^'()]*|'([^'\\\\]|\\\\.)*')*)\)/s", $valuesPart, $matches);

            if (!empty($matches[1])) {
                foreach ($matches[1] as $rowString) {
                    $values = str_getcsv($rowString, ',', "'", "\\");

                    // 1. SUPPLIERS
                    if ($currentTable === 'dsuplier') {
                        $code = trim($values[0] ?? '');
                        $name = trim($values[1] ?? '');
                        if (!empty($name) && $name !== '-') {
                            Supplier::updateOrCreate(
                                ['tenant_id' => $tenantId, 'name' => $name],
                                [
                                    'code' => $code ?: ('SPL-' . rand(100, 999)),
                                    'address' => trim($values[2] ?? '') ?: null,
                                    'phone' => trim($values[3] ?? '') ?: null,
                                    'email' => trim($values[4] ?? '') ?: null,
                                    'payment_term_days' => 30,
                                    'is_active' => true,
                                ]
                            );
                            $supplierCount++;
                        }
                    }

                    // 2. DOCTORS
                    elseif ($currentTable === 'ddokter') {
                        $name = trim($values[1] ?? '');
                        if (!empty($name) && $name !== '-') {
                            Doctor::updateOrCreate(
                                ['tenant_id' => $tenantId, 'name' => $name],
                                [
                                    'sip_number' => trim($values[0] ?? '') ?: null,
                                    'specialization' => 'Dokter Mitra',
                                    'address' => trim($values[2] ?? '') ?: null,
                                    'phone' => trim($values[3] ?? '') ?: null,
                                    'is_active' => true,
                                ]
                            );
                            $doctorCount++;
                        }
                    }

                    // 3. CUSTOMERS
                    elseif ($currentTable === 'dpelanggan') {
                        $name = trim($values[1] ?? '');
                        if (!empty($name) && $name !== '-') {
                            Customer::updateOrCreate(
                                ['tenant_id' => $tenantId, 'name' => $name],
                                [
                                    'code' => trim($values[0] ?? '') ?: ('CST-' . rand(1000, 9999)),
                                    'address' => trim($values[2] ?? '') ?: null,
                                    'phone' => trim($values[3] ?? '') ?: null,
                                    'member_level' => 'reguler',
                                    'is_active' => true,
                                ]
                            );
                            $customerCount++;
                        }
                    }

                    // 4. PRODUCTS (dobat)
                    elseif ($currentTable === 'dobat') {
                        if ($limit > 0 && $productCount >= $limit) {
                            continue;
                        }

                        $code = trim($values[0] ?? '');
                        $name = trim($values[1] ?? '');
                        $kategoriName = trim($values[2] ?? '');
                        $stok = (float) (trim($values[3] ?? '') ?: 0);
                        $satuan = trim($values[4] ?? '') ?: (trim($values[7] ?? '') ?: 'Pcs');
                        $hargaBeli = (float) (trim($values[5] ?? '') ?: 0);
                        $hargaJual = (float) (trim($values[15] ?? '') ?: 0);
                        $expiredDate = trim($values[26] ?? '');
                        $batchNumber = trim($values[30] ?? '') ?: 'LEGACY-B1';

                        if (empty($code) || empty($name)) {
                            continue;
                        }

                        // Unit
                        $unit = $defaultUnit;
                        if (!empty($satuan)) {
                            $unit = ProductUnit::firstOrCreate(
                                ['tenant_id' => $tenantId, 'code' => ucfirst(strtolower($satuan))],
                                ['name' => ucfirst(strtolower($satuan))]
                            );
                        }

                        // Category
                        $category = $defaultCategory;
                        if (!empty($kategoriName)) {
                            $category = ProductCategory::firstOrCreate(
                                ['tenant_id' => $tenantId, 'name' => ucfirst(strtolower($kategoriName))],
                                ['code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $kategoriName), 0, 8))]
                            );
                        }

                        $margin = $hargaBeli > 0 ? (($hargaJual - $hargaBeli) / $hargaBeli) * 100 : 0;

                        $product = Product::updateOrCreate(
                            ['tenant_id' => $tenantId, 'code' => $code],
                            [
                                'name' => $name,
                                'product_category_id' => $category->id,
                                'base_unit_id' => $unit->id,
                                'buy_price' => $hargaBeli,
                                'sell_price' => $hargaJual > 0 ? $hargaJual : ($hargaBeli * 1.25),
                                'margin_percentage' => max(0, $margin),
                                'min_stock' => 5,
                                'max_stock' => 100,
                                'requires_prescription' => false,
                                'is_active' => true,
                            ]
                        );

                        // Batch and Stock
                        $validExpDate = '2028-12-31';
                        if (!empty($expiredDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiredDate)) {
                            $validExpDate = $expiredDate;
                        }

                        $batch = ProductBatch::firstOrCreate(
                            [
                                'tenant_id' => $tenantId,
                                'branch_id' => $branchId,
                                'product_id' => $product->id,
                                'batch_number' => $batchNumber,
                            ],
                            [
                                'expired_date' => $validExpDate,
                                'buy_price' => $hargaBeli,
                                'initial_stock' => $stok,
                                'current_stock' => $stok,
                                'status' => 'active',
                            ]
                        );

                        if ($stok > 0) {
                            StockMovement::firstOrCreate(
                                [
                                    'tenant_id' => $tenantId,
                                    'branch_id' => $branchId,
                                    'product_id' => $product->id,
                                    'product_batch_id' => $batch->id,
                                    'reference_type' => 'legacy_migration',
                                ],
                                [
                                    'movement_type' => 'in',
                                    'quantity_in' => $stok,
                                    'quantity_out' => 0,
                                    'before_stock' => 0,
                                    'after_stock' => $stok,
                                    'user_id' => 1,
                                    'notes' => 'Migrasi Saldo Awal iB Apotek 5',
                                ]
                            );
                        }

                        $productCount++;
                    }
                }
            }

            if (str_ends_with($trimmed, ';')) {
                $currentTable = null;
            }
        }

        fclose($handle);

        $this->newLine();
        $this->info("MIGRASI DATA SELESAI!");
        $this->table(
            ['Entitas', 'Jumlah Terimpor'],
            [
                ['Supplier / PBF', $supplierCount],
                ['Dokter Mitra', $doctorCount],
                ['Pelanggan / Pasien', $customerCount],
                ['Produk Obat & Batch', $productCount],
            ]
        );

        return Command::SUCCESS;
    }
}
