<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\PrescriptionItem;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Permission;
use App\Modules\User\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $configuredPassword = env('SEED_DEFAULT_PASSWORD');
        $generatedPassword = null;
        if (! is_string($configuredPassword) || trim($configuredPassword) === '') {
            $generatedPassword = Str::password(16);
            $defaultPassword = $generatedPassword;
        } else {
            $defaultPassword = $configuredPassword;
        }

        // 1. Super Admin
        $superAdmin = User::create([
            'name' => 'Super Administrator',
            'email' => 'superadmin@apotek.test',
            'password' => Hash::make($defaultPassword),
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        // 2. Permissions
        $permissionsList = [
            ['name' => 'Lihat Produk', 'slug' => 'product.view', 'module' => 'Product'],
            ['name' => 'Tambah Produk', 'slug' => 'product.create', 'module' => 'Product'],
            ['name' => 'Ubah Produk', 'slug' => 'product.edit', 'module' => 'Product'],
            ['name' => 'Hapus Produk', 'slug' => 'product.delete', 'module' => 'Product'],
            ['name' => 'Lihat Stok', 'slug' => 'inventory.view', 'module' => 'Inventory'],
            ['name' => 'Penyesuaian Stok', 'slug' => 'inventory.adjust', 'module' => 'Inventory'],
            ['name' => 'Stock Opname', 'slug' => 'inventory.opname', 'module' => 'Inventory'],
            ['name' => 'Lihat Pembelian', 'slug' => 'purchasing.view', 'module' => 'Purchasing'],
            ['name' => 'Buat PO', 'slug' => 'purchasing.create', 'module' => 'Purchasing'],
            ['name' => 'Penerimaan Barang', 'slug' => 'purchasing.receive', 'module' => 'Purchasing'],
            ['name' => 'Akses Kasir POS', 'slug' => 'sales.pos', 'module' => 'Sales'],
            ['name' => 'Lihat Penjualan', 'slug' => 'sales.view', 'module' => 'Sales'],
            ['name' => 'Retur Penjualan', 'slug' => 'sales.return', 'module' => 'Sales'],
            ['name' => 'Lihat Resep', 'slug' => 'prescription.view', 'module' => 'Prescription'],
            ['name' => 'Validasi Resep', 'slug' => 'prescription.validate', 'module' => 'Prescription'],
            ['name' => 'Lihat Keuangan', 'slug' => 'accounting.view', 'module' => 'Accounting'],
            ['name' => 'Posting Jurnal', 'slug' => 'accounting.journal', 'module' => 'Accounting'],
            ['name' => 'Laporan Bisnis', 'slug' => 'reporting.view', 'module' => 'Reporting'],
        ];

        $permissionModels = [];
        foreach ($permissionsList as $p) {
            $permissionModels[$p['slug']] = Permission::create($p);
        }

        // 3. Tenant: Apotek Hutama
        $tenant = Tenant::create([
            'name' => 'Apotek Hutama',
            'slug' => 'apotek-hutama',
            'company_name' => 'PT Hutama Medika Farma',
            'email' => 'admin@apotekhutama.test',
            'phone' => '021-5550100',
            'address' => 'Jl. Kesehatan Raya No. 45, Jakarta Pusat',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_expires_at' => now()->addYear(),
        ]);

        // 4. Branches (Grabag & Banyuwangi sesuai Dokumen Kredensial)
        $branch1 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CBG-GBG',
            'name' => 'Apotek Hutama Grabag',
            'address' => 'Jl. Raya Grabag, Magelang, Jawa Tengah',
            'phone' => '0293-362111',
            'sia_number' => 'SIA-3308-2024',
            'is_main' => true,
            'is_active' => true,
        ]);

        $branch2 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CBG-BWI',
            'name' => 'Apotek Hutama Banyuwangi',
            'address' => 'Jl. Raya Banyuwangi, Jawa Timur',
            'phone' => '031-5678901',
            'sia_number' => 'SIA-3578-2024',
            'is_main' => false,
            'is_active' => true,
        ]);

        // 5. Seed Chart of Accounts
        AccountingService::seedDefaultChartOfAccounts($tenant->id);

        // 6. Roles & Permissions
        $ownerRole = Role::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Tenant Owner',
            'slug' => 'tenant-owner',
            'description' => 'Pemilik Perusahaan Apotek',
            'is_system' => true,
        ]);
        $ownerRole->permissions()->sync(array_values(array_map(fn ($pm) => $pm->id, $permissionModels)));

        $apotekerRole = Role::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Apoteker',
            'slug' => 'apoteker',
            'description' => 'Apoteker Penanggung Jawab',
            'is_system' => true,
        ]);
        $apotekerRole->permissions()->sync(array_values(array_map(fn ($pm) => $pm->id, $permissionModels)));

        $kasirRole = Role::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Kasir',
            'slug' => 'kasir',
            'description' => 'Operator Kasir Penjualan POS',
            'is_system' => true,
        ]);
        $kasirRole->permissions()->sync([
            $permissionModels['sales.pos']->id,
            $permissionModels['sales.view']->id,
            $permissionModels['sales.return']->id,
            $permissionModels['product.view']->id,
            $permissionModels['inventory.view']->id,
        ]);

        // 7. Users
        $ownerUser = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branch1->id,
            'name' => 'H. Hutama, S.Farm',
            'email' => 'owner@apotekhutama.test',
            'password' => Hash::make($defaultPassword),
            'status' => 'active',
        ]);
        $ownerUser->roles()->attach($ownerRole->id);
        $ownerUser->branches()->attach([
            $branch1->id => ['is_default' => true],
            $branch2->id => ['is_default' => false],
        ]);

        // Operasional Cabang Grabag
        $kasirGrabag = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branch1->id,
            'name' => 'Operasional Grabag - Budi',
            'email' => 'kasir.grabag@apotekhutama.test',
            'password' => Hash::make($defaultPassword),
            'status' => 'active',
        ]);
        $kasirGrabag->roles()->attach($apotekerRole->id);
        $kasirGrabag->branches()->attach([$branch1->id => ['is_default' => true]]);

        // Operasional Cabang Banyuwangi
        $kasirBanyuwangi = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branch2->id,
            'name' => 'Operasional Banyuwangi - Maya',
            'email' => 'kasir.banyuwangi@apotekhutama.test',
            'password' => Hash::make($defaultPassword),
            'status' => 'active',
        ]);
        $kasirBanyuwangi->roles()->attach($apotekerRole->id);
        $kasirBanyuwangi->branches()->attach([$branch2->id => ['is_default' => true]]);

        if ($generatedPassword !== null && $this->command) {
            $this->command->warn("Password acak seeder dibuat (simpan sekarang, hanya tampil sekali): {$generatedPassword}");
        }

        // 8. Master Business: Suppliers, Doctors, Pharmacists, Customers
        $sup1 = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'PBF-KF',
            'name' => 'PT Kimia Farma Trading & Distribution',
            'contact_person' => 'Bambang Irawan',
            'phone' => '021-3847700',
            'email' => 'order@kftd.co.id',
            'address' => 'Jl. Budi Utomo No. 1, Jakarta',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        $sup2 = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'PBF-KALBE',
            'name' => 'PT Enseval Putera Megatrading (Kalbe Group)',
            'contact_person' => 'Dewi Lestari',
            'phone' => '021-4609042',
            'email' => 'sales@enseval.com',
            'address' => 'Kawasan Industri Pulo Gadung, Jakarta',
            'payment_term_days' => 21,
            'is_active' => true,
        ]);

        $sup3 = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'PBF-AAM',
            'name' => 'PT Anugrah Argon Medica (Dexa Group)',
            'contact_person' => 'Agus Santoso',
            'phone' => '021-75910300',
            'email' => 'cs@anugrah-argon.com',
            'address' => 'Titan Center, Bintaro, Tangerang Selatan',
            'payment_term_days' => 30,
            'is_active' => true,
        ]);

        $doc1 = Doctor::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'dr. Hendra Wijaya, Sp.PD',
            'sip_number' => '446.1/045/SIP.D/2022',
            'specialization' => 'Spesialis Penyakit Dalam',
            'phone' => '081298765432',
            'address' => 'Klinik Pratama Sehat Mandiri, Jakarta',
            'is_active' => true,
        ]);

        $doc2 = Doctor::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'dr. Siti Aminah, Sp.A',
            'sip_number' => '446.1/112/SIP.D/2023',
            'specialization' => 'Spesialis Anak',
            'phone' => '081387654321',
            'address' => 'Pusat Medika Anak Sejahtera',
            'is_active' => true,
        ]);

        $pharmacist = Pharmacist::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $ownerUser->id,
            'branch_id' => $branch1->id,
            'name' => 'apt. Rina Rahmawati, S.Farm',
            'stra_number' => '19880101/STRA-ITB/2012/214321',
            'sipa_number' => '503/012/SIPA/DPMPTSP/2022',
            'phone' => '081122334455',
            'email' => 'owner@apotekhutama.test',
            'is_active' => true,
        ]);

        $cust1 = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CUST-001',
            'name' => 'Budi Santoso',
            'phone' => '081234500001',
            'address' => 'Jl. Cempaka Putih No. 10',
            'member_level' => 'gold',
            'loyalty_points' => 125,
            'is_active' => true,
        ]);

        $cust2 = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CUST-002',
            'name' => 'Ibu Ratna Juwita',
            'phone' => '081234500002',
            'address' => 'Jl. Percetakan Negara No. 24',
            'member_level' => 'silver',
            'loyalty_points' => 60,
            'is_active' => true,
        ]);

        // 9. Master Categories & Units
        $catAnalgesik = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'KAT-01', 'name' => 'Analgesik & Antipiretik']);
        $catAntibiotik = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'KAT-02', 'name' => 'Antibiotik']);
        $catVitamin = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'KAT-03', 'name' => 'Vitamin & Suplemen']);
        $catCerna = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'KAT-04', 'name' => 'Saluran Cerna & Maag']);
        $catKardiovaskular = ProductCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'KAT-05', 'name' => 'Antihipertensi & Jantung']);

        $unitStrip = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'Strip', 'name' => 'Strip']);
        $unitTablet = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'Tablet', 'name' => 'Tablet']);
        $unitBotol = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'Botol', 'name' => 'Botol']);
        $unitTube = ProductUnit::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'Tube', 'name' => 'Tube']);

        // 10. Products Catalog
        $productsData = [
            [
                'code' => 'OBT-001',
                'barcode' => '899999900101',
                'name' => 'Paracetamol 500 mg',
                'generic_name' => 'Paracetamol',
                'dosage_form' => 'Tablet',
                'product_category_id' => $catAnalgesik->id,
                'base_unit_id' => $unitStrip->id,
                'buy_price' => 3500,
                'sell_price' => 5000,
                'margin_percentage' => 42.8,
                'min_stock' => 10,
                'max_stock' => 200,
                'rack_location' => 'Rak A-01',
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'PCT-2026-A1', 'exp' => now()->addMonths(18)->toDateString(), 'stock' => 45, 'cost' => 3500],
                    ['batch_number' => 'PCT-2025-B2', 'exp' => now()->addMonths(2)->toDateString(), 'stock' => 15, 'cost' => 3400], // Near Expired (FEFO test)
                ],
            ],
            [
                'code' => 'OBT-002',
                'barcode' => '899999900102',
                'name' => 'Amoxicillin 500 mg',
                'generic_name' => 'Amoxicillin Trihydrate',
                'dosage_form' => 'Kaplet',
                'product_category_id' => $catAntibiotik->id,
                'base_unit_id' => $unitStrip->id,
                'buy_price' => 5500,
                'sell_price' => 8500,
                'margin_percentage' => 54.5,
                'min_stock' => 15,
                'max_stock' => 150,
                'rack_location' => 'Rak Keras-01',
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'AMX-2026-09', 'exp' => now()->addMonths(14)->toDateString(), 'stock' => 35, 'cost' => 5500],
                ],
            ],
            [
                'code' => 'OBT-003',
                'barcode' => '899999900103',
                'name' => 'Omeprazole 20 mg',
                'generic_name' => 'Omeprazole Sodium',
                'dosage_form' => 'Kapsul',
                'product_category_id' => $catCerna->id,
                'base_unit_id' => $unitStrip->id,
                'buy_price' => 8000,
                'sell_price' => 12500,
                'margin_percentage' => 56.2,
                'min_stock' => 10,
                'max_stock' => 100,
                'rack_location' => 'Rak B-03',
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'OMZ-2027-01', 'exp' => now()->addMonths(24)->toDateString(), 'stock' => 40, 'cost' => 8000],
                ],
            ],
            [
                'code' => 'OBT-004',
                'barcode' => '899999900104',
                'name' => 'Amlodipine 10 mg',
                'generic_name' => 'Amlodipine Besylate',
                'dosage_form' => 'Tablet',
                'product_category_id' => $catKardiovaskular->id,
                'base_unit_id' => $unitStrip->id,
                'buy_price' => 6000,
                'sell_price' => 9500,
                'margin_percentage' => 58.3,
                'min_stock' => 10,
                'max_stock' => 100,
                'rack_location' => 'Rak Keras-02',
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'AML-2026-11', 'exp' => now()->addMonths(16)->toDateString(), 'stock' => 30, 'cost' => 6000],
                ],
            ],
            [
                'code' => 'OBT-005',
                'barcode' => '899999900105',
                'name' => 'Vitamin C 500 mg',
                'generic_name' => 'Ascorbic Acid',
                'dosage_form' => 'Tablet Salut',
                'product_category_id' => $catVitamin->id,
                'base_unit_id' => $unitStrip->id,
                'buy_price' => 4500,
                'sell_price' => 7000,
                'margin_percentage' => 55.5,
                'min_stock' => 20,
                'max_stock' => 200,
                'rack_location' => 'Rak Vit-01',
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'VTC-2027-03', 'exp' => now()->addMonths(20)->toDateString(), 'stock' => 50, 'cost' => 4500],
                ],
            ],
            [
                'code' => 'OBT-006',
                'barcode' => '899999900106',
                'name' => 'Antasida Doen Suspensi 60 ml',
                'generic_name' => 'Al(OH)3 + Mg(OH)2',
                'dosage_form' => 'Suspensi Sirup',
                'product_category_id' => $catCerna->id,
                'base_unit_id' => $unitBotol->id,
                'buy_price' => 7500,
                'sell_price' => 11000,
                'margin_percentage' => 46.6,
                'min_stock' => 10,
                'max_stock' => 80,
                'rack_location' => 'Rak Sirup-01',
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'ATD-2026-12', 'exp' => now()->addMonths(15)->toDateString(), 'stock' => 25, 'cost' => 7500],
                ],
            ],
        ];

        $createdProducts = [];

        foreach ($productsData as $pData) {
            $batches = $pData['batches'];
            unset($pData['batches']);

            $pData['tenant_id'] = $tenant->id;
            $pData['is_active'] = true;
            $prod = Product::withoutGlobalScopes()->create($pData);
            $createdProducts[$prod->code] = $prod;

            $allBranches = [$branch1, $branch2];
            foreach ($allBranches as $branch) {
                foreach ($batches as $bData) {
                    $batch = ProductBatch::withoutGlobalScopes()->create([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $branch->id,
                        'product_id' => $prod->id,
                        'batch_number' => $bData['batch_number'].'-'.$branch->code,
                        'expired_date' => $bData['exp'],
                        'buy_price' => $bData['cost'],
                        'initial_stock' => $bData['stock'],
                        'current_stock' => $bData['stock'],
                        'status' => 'active',
                    ]);

                    // Initial stock movement
                    StockMovement::withoutGlobalScopes()->create([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $branch->id,
                        'product_id' => $prod->id,
                        'product_batch_id' => $batch->id,
                        'movement_type' => 'in',
                        'quantity_in' => $bData['stock'],
                        'quantity_out' => 0,
                        'before_stock' => 0,
                        'after_stock' => $bData['stock'],
                        'reference_type' => 'InitialStock',
                        'reference_id' => $batch->id,
                        'user_id' => $ownerUser->id,
                        'notes' => 'Saldo Awal Migrasi Sistem - '.$branch->name,
                    ]);
                }
            }
        }

        // 11. Active Cashier Shift for each branch
        foreach ([
            ['branch' => $branch1, 'user' => $kasirGrabag, 'shift' => 'Shift Pagi Grabag'],
            ['branch' => $branch2, 'user' => $kasirBanyuwangi, 'shift' => 'Shift Pagi Banyuwangi'],
        ] as $shiftData) {
            CashierShift::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $shiftData['branch']->id,
                'user_id' => $shiftData['user']->id,
                'shift_name' => $shiftData['shift'],
                'started_at' => now()->startOfDay()->addHours(8),
                'starting_cash' => 200000,
                'cash_in' => 0,
                'cash_out' => 0,
                'expected_cash' => 200000,
                'status' => 'open',
            ]);
        }

        // 12. Sample Doctor Prescription for Apoteker Validation
        $rx = Prescription::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch1->id,
            'doctor_id' => $doc1->id,
            'prescription_number' => 'RXP/2026/03/0001',
            'prescription_date' => now()->toDateString(),
            'patient_name' => 'Bpk. Ahmad Dahlan',
            'patient_age' => 54,
            'patient_gender' => 'L',
            'patient_address' => 'Jl. Salemba Raya No. 15',
            'status' => 'pending_validation',
        ]);

        PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'product_id' => $createdProducts['OBT-004']->id, // Amlodipine
            'dosage_instructions' => '1 x 1 tablet tiap pagi sesudah makan',
            'quantity_prescribed' => 3,
            'quantity_dispensed' => 0,
        ]);

        PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'product_id' => $createdProducts['OBT-003']->id, // Omeprazole
            'dosage_instructions' => '1 x 1 kapsul 30 menit sebelum sarapan',
            'quantity_prescribed' => 2,
            'quantity_dispensed' => 0,
        ]);
    }
}
