<?php

namespace Database\Seeders;

use App\Core\Support\DocumentNumberGenerator;
use App\Modules\Accounting\Models\ChartOfAccount;
use App\Modules\Accounting\Models\FixedAsset;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\JournalEntryLine;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\AuditLog\Models\ActivityLog;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\SalesTarget;
use App\Modules\Business\Models\Supplier;
use App\Modules\Inventory\Models\BranchTransfer;
use App\Modules\Inventory\Models\BranchTransferItem;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\StockOpname;
use App\Modules\Inventory\Models\StockOpnameItem;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\PrescriptionItem;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Purchasing\Models\PurchaseDefecta;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\PurchaseOrderItem;
use App\Modules\Purchasing\Models\SupplierPayment;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\Sales\Models\HeldCart;
use App\Modules\Sales\Models\MissedSale;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleItem;
use App\Modules\Sales\Models\SaleReceivablePayment;
use App\Modules\Sales\Models\Voucher;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use App\Modules\User\Services\AccessControlService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RealisticThreeMonthsSeeder extends Seeder
{
    private int $jrnCounter = 100;

    private function postJournalSafe(
        int $tenantId,
        int $branchId,
        int $userId,
        string $description,
        array $lines,
        string $referenceType,
        ?int $referenceId,
        string $entryDate
    ): void {
        $this->jrnCounter++;
        $coaIds = ChartOfAccount::where('tenant_id', $tenantId)->pluck('id', 'code');
        $totalDebit = round(array_sum(array_column($lines, 'debit')), 2);
        $totalCredit = round(array_sum(array_column($lines, 'credit')), 2);
        $entryNumber = sprintf('JRN/%s/%05d', substr($entryDate, 0, 7), $this->jrnCounter);

        $entry = JournalEntry::create([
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

        foreach ($lines as $line) {
            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'chart_of_account_id' => $coaIds[$line['account_code']],
                'debit' => round($line['debit'], 2),
                'credit' => round($line['credit'], 2),
                'memo' => $line['memo'] ?? null,
            ]);
        }
    }

    public function run(): void
    {
        if (Sale::count() >= 50) {
            $this->command?->info('Data 3 bulan sudah pernah di-seed (>= 50 transaksi). Lewati duplikasi.');
            return;
        }

        DB::transaction(function () {
            $tenant = Tenant::firstOrFail();
            $tenantId = $tenant->id;

            $grabag = Branch::where('code', 'CBG-GBG')->first() ?? Branch::where('is_active', true)->orderBy('id')->firstOrFail();
            $bwi = Branch::where('code', 'CBG-BWI')->first() ?? Branch::where('id', '!=', $grabag->id)->where('is_active', true)->firstOrFail();

            $ownerUser = DB::table('users')->where('email', 'owner@apotekhutama.test')->first() ?? DB::table('users')->first();
            $apotekerUser = DB::table('users')->where('email', 'apoteker@apotekhutama.test')->first() ?? $ownerUser;
            $kasirGrabag = DB::table('users')->where('email', 'kasir.grabag@apotekhutama.test')->first() ?? $ownerUser;
            $kasirBwi = DB::table('users')->where('email', 'kasir.banyuwangi@apotekhutama.test')->first() ?? $ownerUser;

            Auth::loginUsingId($ownerUser->id);
            $this->jrnCounter = (int) (JournalEntry::max('id') ?? 0) + 100;

            // Ensure Roles & Access Profiles initialized
            foreach (Role::where('tenant_id', $tenantId)->get() as $role) {
                AccessControlService::getProfileForRole($role);
            }

            // Ensure Extra COA
            AccountingService::seedDefaultChartOfAccounts($tenantId);
            ChartOfAccount::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => '1-2001'],
                ['name' => 'Aktiva Tetap & Peralatan Apotek', 'category' => 'asset', 'normal_balance' => 'debit', 'is_active' => true]
            );
            ChartOfAccount::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => '1-2002'],
                ['name' => 'Akumulasi Penyusutan Aktiva Tetap', 'category' => 'asset', 'normal_balance' => 'credit', 'is_active' => true]
            );
            ChartOfAccount::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => '6-1003'],
                ['name' => 'Beban Penyusutan Aktiva Tetap', 'category' => 'expense', 'normal_balance' => 'debit', 'is_active' => true]
            );

            $accounting = app(AccountingService::class);

            // 1. Categories & Units
            $catMap = [
                'KAT-01' => 'Analgesik & Antipiretik',
                'KAT-02' => 'Antibiotik',
                'KAT-03' => 'Vitamin & Suplemen',
                'KAT-04' => 'Saluran Cerna & Maag',
                'KAT-05' => 'Antihipertensi & Jantung',
                'KAT-06' => 'Alkes & P3K',
                'KAT-07' => 'Batuk, Flu & Alergi',
                'KAT-08' => 'Terkendali (Psikotropika / Narkotika / Prekursor / OOT)',
            ];
            $categories = [];
            foreach ($catMap as $code => $name) {
                $cat = ProductCategory::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $code],
                    ['name' => $name]
                );
                $categories[$code] = $cat->id;
            }

            $unitMap = ['Strip', 'Tablet', 'Botol', 'Tube', 'Box', 'Pcs', 'Sachet'];
            $units = [];
            foreach ($unitMap as $uName) {
                $u = ProductUnit::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $uName],
                    ['name' => $uName]
                );
                $units[$uName] = $u->id;
            }

            // 2. Suppliers (PBF)
            $pbfDefs = [
                ['SUP-KF', 'PT Kimia Farma Trading & Distribution', 'Jl. Jend. Sudirman No. 45, Semarang', '024-8311220', 'Bpk. Hendra', 30],
                ['SUP-ENS', 'PT Enseval Putera Megatrading', 'Jl. Kaligawe KM 5, Semarang', '024-6581234', 'Ibu Sari', 30],
                ['SUP-BSP', 'PT Bina San Prima (BSP)', 'Jl. Pemuda No. 88, Yogyakarta', '0274-512345', 'Bpk. Doni', 21],
                ['SUP-MBS', 'PT Mensa Bina Sukses', 'Jl. Raya Magelang KM 7', '0293-364512', 'Ibu Maya', 14],
                ['SUP-AAM', 'PT Anugrah Argon Medica', 'Jl. Basuki Rahmat No. 12, Surabaya', '031-5342211', 'Bpk. Teguh', 30],
            ];
            $suppliers = [];
            foreach ($pbfDefs as [$code, $name, $addr, $phone, $pic, $term]) {
                $sup = Supplier::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $code],
                    ['name' => $name, 'address' => $addr, 'phone' => $phone, 'contact_person' => $pic, 'payment_term_days' => $term, 'is_active' => true]
                );
                $suppliers[$code] = $sup;
            }
            $allSuppliers = Supplier::where('tenant_id', $tenantId)->where('is_active', true)->get();

            // 3. Customers / Pasien Member
            $custDefs = [
                ['CUST-KLN1', 'Klinik Pratama Sejahtera Grabag', '081228901122', 'Jl. Raya Grabag No. 14', 'platinum', 420],
                ['CUST-KLN2', 'Klinik Bersalin Melati Banyuwangi', '081336778899', 'Jl. Gajah Mada No. 21, Banyuwangi', 'platinum', 310],
                ['CUST-003', 'Bpk. Ahmad Fauzi', '081215443322', 'Grabag Krajan RT 02/01', 'gold', 150],
                ['CUST-004', 'Ibu Siti Aminah', '085643221100', 'Banyuwangi Kota', 'gold', 120],
                ['CUST-005', 'Bpk. Slamet Riyadi', '081328776655', 'Secang, Magelang', 'silver', 65],
                ['CUST-006', 'Ibu Dewi Lestari', '082134556677', 'Rogojampi, Banyuwangi', 'silver', 80],
                ['CUST-007', 'Sdr. Riko Pratama', '087738112233', 'Grabag Selatan', 'regular', 25],
                ['CUST-008', 'Ibu Kartini Wulandari', '081904556611', 'Genteng, Banyuwangi', 'gold', 190],
                ['CUST-009', 'Bpk. Agus Santoso', '085292334455', 'Ngablak, Magelang', 'silver', 45],
                ['CUST-010', 'Ibu Nurul Hidayah', '081234987654', 'Kalipuro, Banyuwangi', 'regular', 30],
            ];
            foreach ($custDefs as [$code, $name, $phone, $addr, $lvl, $pts]) {
                Customer::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $code],
                    ['name' => $name, 'phone' => $phone, 'address' => $addr, 'member_level' => $lvl, 'loyalty_points' => $pts, 'is_active' => true]
                );
            }
            $customers = Customer::where('tenant_id', $tenantId)->where('is_active', true)->get();
            $clinicGrabag = $customers->firstWhere('code', 'CUST-KLN1') ?? $customers->first();
            $clinicBwi = $customers->firstWhere('code', 'CUST-KLN2') ?? $customers->last();

            // 4. Doctors & Pharmacists
            $docDefs = [
                ['dr. Hendra Wijaya, Sp.PD', '503/SIP-D/0112/2024', 'Penyakit Dalam', '081226001122'],
                ['dr. Ratna Kumala', '503/SIP-D/0244/2025', 'Dokter Umum', '081336004455'],
                ['dr. Budi Santoso, Sp.A', '503/SIP-D/0319/2024', 'Anak', '081290887766'],
            ];
            foreach ($docDefs as [$name, $sip, $spec, $phone]) {
                Doctor::firstOrCreate(
                    ['tenant_id' => $tenantId, 'name' => $name],
                    ['sip_number' => $sip, 'specialization' => $spec, 'phone' => $phone, 'is_active' => true]
                );
            }
            $doctors = Doctor::where('tenant_id', $tenantId)->get();

            Pharmacist::firstOrCreate(
                ['tenant_id' => $tenantId, 'branch_id' => $grabag->id],
                ['user_id' => $apotekerUser->id, 'name' => 'apt. Rina Rahmawati, S.Farm', 'stra_number' => '19930512/STRA-UII/2018/21104', 'sipa_number' => '503/SIPA/GBG/001/2024', 'phone' => '081225001100', 'is_active' => true]
            );
            Pharmacist::firstOrCreate(
                ['tenant_id' => $tenantId, 'branch_id' => $bwi->id],
                ['user_id' => $apotekerUser->id, 'name' => 'apt. Aditya Pratama, S.Farm', 'stra_number' => '19940819/STRA-UNAIR/2019/24511', 'sipa_number' => '503/SIPA/BWI/002/2024', 'phone' => '081336002211', 'is_active' => true]
            );
            $pharmacistGrabag = Pharmacist::where('branch_id', $grabag->id)->first();
            $pharmacistBwi = Pharmacist::where('branch_id', $bwi->id)->first();

            // 5. Realistic Master Products (24 items covering Bebas, Bebas Terbatas, Keras, Psikotropika, Narkotika, Prekursor, OOT)
            $productCatalog = [
                // [code, barcode, name, generic, cat, unit, drug_class, rx, buy, sell, min, max, rack]
                ['OBT-SNM', '8992696401112', 'Sanmol 500mg Strip', 'Paracetamol', 'KAT-01', 'Strip', 'bebas', false, 2400, 3500, 25, 200, 'Rak A-01'],
                ['OBT-PRM', '8992696401129', 'Promag Tablet Kunyah', 'Hydrotalcite + Mg(OH)2', 'KAT-04', 'Strip', 'bebas', false, 6800, 9500, 20, 150, 'Rak A-02'],
                ['OBT-OBH', '8998899100215', 'OBH Combi Batuk Flu 100ml', 'Succus Liquiritiae + Paracetamol', 'KAT-07', 'Botol', 'bebas_terbatas', false, 14500, 19500, 15, 100, 'Rak A-03'],
                ['OBT-TLK', '8998899200118', 'Tolak Angin Cair Box (12s)', 'Herbal Terstandar', 'KAT-03', 'Box', 'bebas', false, 36000, 46000, 10, 80, 'Rak A-04'],
                ['OBT-ENV', '8998899300115', 'Enervon-C Multivitamin Strip', 'Vitamin C + B Complex', 'KAT-03', 'Strip', 'bebas', false, 5200, 7500, 20, 150, 'Rak A-05'],
                ['OBT-NRB', '8998899300221', 'Neurobion Forte Strip', 'Vitamin B1 + B6 + B12', 'KAT-03', 'Strip', 'bebas', false, 28500, 37000, 10, 80, 'Rak A-06'],
                ['OBT-BTD', '8998899400112', 'Betadine Solution 30ml', 'Povidone Iodine 10%', 'KAT-06', 'Botol', 'bebas_terbatas', false, 18000, 24000, 10, 60, 'Rak C-01'],
                ['OBT-DCL', '8998899500119', 'Decolgen Flu Tablet Strip', 'Paracetamol + PPA + CTM', 'KAT-07', 'Strip', 'bebas_terbatas', false, 2300, 3500, 20, 120, 'Rak A-07'],
                ['OBT-INS', '8998899600116', 'Insto Tetes Mata 7.5ml', 'Tetrahydrozoline HCl', 'KAT-06', 'Botol', 'bebas_terbatas', false, 13500, 18500, 12, 70, 'Rak C-02'],
                ['OBT-AMX', '8998899700113', 'Amoxicillin 500mg Strip', 'Amoxicillin Trihydrate', 'KAT-02', 'Strip', 'keras', true, 4800, 8000, 20, 180, 'Rak B-01'],
                ['OBT-CFD', '8998899700120', 'Cefadroxil 500mg Strip', 'Cefadroxil Monohydrate', 'KAT-02', 'Strip', 'keras', true, 9500, 15000, 15, 100, 'Rak B-02'],
                ['OBT-CIP', '8998899700137', 'Ciprofloxacin 500mg Strip', 'Ciprofloxacin HCl', 'KAT-02', 'Strip', 'keras', true, 5800, 9500, 15, 100, 'Rak B-03'],
                ['OBT-AML5', '8998899800110', 'Amlodipine 5mg Strip', 'Amlodipine Besylate', 'KAT-05', 'Strip', 'keras', true, 3200, 6000, 25, 160, 'Rak B-04'],
                ['OBT-AML10', '8998899800127', 'Amlodipine 10mg Strip', 'Amlodipine Besylate', 'KAT-05', 'Strip', 'keras', true, 4500, 8000, 20, 120, 'Rak B-05'],
                ['OBT-MTF', '8998899800134', 'Metformin 500mg Strip', 'Metformin HCl', 'KAT-05', 'Strip', 'keras', true, 2600, 5000, 25, 160, 'Rak B-06'],
                ['OBT-SMV', '8998899800141', 'Simvastatin 10mg Strip', 'Simvastatin', 'KAT-05', 'Strip', 'keras', true, 3500, 6500, 20, 120, 'Rak B-07'],
                ['OBT-OMP', '8998899400228', 'Omeprazole 20mg Strip', 'Omeprazole', 'KAT-04', 'Strip', 'keras', true, 5500, 9500, 20, 140, 'Rak B-08'],
                ['OBT-MCZ', '8998899400334', 'Miconazole Krim 10g Tube', 'Miconazole Nitrate 2%', 'KAT-06', 'Tube', 'bebas_terbatas', false, 6200, 10000, 10, 60, 'Rak C-03'],
                ['OBT-KSA', '8998899600222', 'Kassa Steril Husada Box', 'Kassa Hydrofil Steril', 'KAT-06', 'Box', 'bebas', false, 4500, 7500, 15, 100, 'Rak C-04'],
                // Golongan Regulasi BPOM / Kemenkes
                ['OBT-DZP', '8998899900117', 'Diazepam 5mg Tablet', 'Diazepam', 'KAT-08', 'Tablet', 'psikotropika', true, 1200, 2500, 20, 150, 'Lemari Psikotropika'],
                ['OBT-ALP', '8998899900124', 'Alprazolam 0.5mg Tablet', 'Alprazolam', 'KAT-08', 'Tablet', 'psikotropika', true, 1800, 3500, 15, 120, 'Lemari Psikotropika'],
                ['OBT-COD', '8998899900131', 'Codein 10mg Tablet', 'Codeine Phosphate', 'KAT-08', 'Tablet', 'narkotika', true, 2100, 4000, 15, 100, 'Lemari Narkotika'],
                ['OBT-TRM', '8998899900148', 'Tremenza Tablet Strip', 'Pseudoephedrine + Triprolidine', 'KAT-08', 'Strip', 'prekursor', true, 16500, 23000, 12, 80, 'Rak Prekursor'],
                ['OBT-TMD', '8998899900155', 'Tramadol 50mg Kapsul Strip', 'Tramadol HCl', 'KAT-08', 'Strip', 'oot', true, 9000, 15000, 10, 60, 'Lemari OOT'],
            ];

            $products = collect();
            foreach ($productCatalog as $row) {
                [$code, $barcode, $name, $generic, $catCode, $unitName, $drugClass, $rx, $buy, $sell, $min, $max, $rack] = $row;
                $margin = $buy > 0 ? (($sell - $buy) / $buy) * 100 : 0;
                $prod = Product::withoutGlobalScopes()->updateOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $code],
                    [
                        'barcode' => $barcode,
                        'name' => $name,
                        'generic_name' => $generic,
                        'product_category_id' => $categories[$catCode],
                        'base_unit_id' => $units[$unitName],
                        'buy_price' => $buy,
                        'sell_price' => $sell,
                        'margin_percentage' => round($margin, 2),
                        'min_stock' => $min,
                        'max_stock' => $max,
                        'drug_class' => $drugClass,
                        'requires_prescription' => $rx,
                        'rack_location' => $rack,
                        'is_active' => true,
                    ]
                );
                $products->push($prod);
            }
            $allProducts = Product::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();

            // 6. Opening Cash & Capital Journal on 2026-08-26 (90 days ago)
            $openDate = Carbon::today()->subDays(92)->toDateString();
            $this->postJournalSafe(
                tenantId: $tenantId,
                branchId: $grabag->id,
                userId: $ownerUser->id,
                description: 'Setoran Modal Awal Operasional Apotek Hutama (Grabag & Banyuwangi)',
                lines: [
                    ['account_code' => '1-1001', 'debit' => 15000000, 'credit' => 0, 'memo' => 'Modal Tunai Kasir Grabag & Banyuwangi'],
                    ['account_code' => '1-1002', 'debit' => 95000000, 'credit' => 0, 'memo' => 'Saldo Awal Rekening Bank Operasional'],
                    ['account_code' => '3-1001', 'debit' => 0, 'credit' => 110000000, 'memo' => 'Modal Pemilik Awal'],
                ],
                referenceType: 'OpeningBalance',
                referenceId: null,
                entryDate: $openDate
            );

            // 7. Purchase Orders & Purchase Invoices across 3 months (for both branches & multi-supplier price compare)
            $today = Carbon::today();
            $batchesByBranch = [$grabag->id => [], $bwi->id => []];

            // Create initial stock-in purchase invoices for each branch across months (-88, -62, -38, -14, -5 days)
            $invoiceWaves = [
                ['branch' => $grabag, 'user' => $kasirGrabag, 'days_ago' => 88, 'sup' => $suppliers['SUP-KF'], 'paid' => 'paid', 'due_offset' => 30, 'price_factor' => 1.00],
                ['branch' => $grabag, 'user' => $kasirGrabag, 'days_ago' => 70, 'sup' => $suppliers['SUP-ENS'], 'paid' => 'unpaid', 'due_offset' => 20, 'price_factor' => 0.96], // overdue 50d (31-60 bucket)
                ['branch' => $grabag, 'user' => $apotekerUser, 'days_ago' => 55, 'sup' => $suppliers['SUP-BSP'], 'paid' => 'paid', 'due_offset' => 30, 'price_factor' => 1.03],
                ['branch' => $grabag, 'user' => $kasirGrabag, 'days_ago' => 35, 'sup' => $suppliers['SUP-ENS'], 'paid' => 'unpaid', 'due_offset' => 20, 'price_factor' => 0.95], // overdue 15d (1-30 bucket)
                ['branch' => $grabag, 'user' => $kasirGrabag, 'days_ago' => 12, 'sup' => $suppliers['SUP-AAM'], 'paid' => 'unpaid', 'due_offset' => 30, 'price_factor' => 1.01], // current (not due yet)
                ['branch' => $bwi, 'user' => $kasirBwi, 'days_ago' => 85, 'sup' => $suppliers['SUP-KF'], 'paid' => 'paid', 'due_offset' => 30, 'price_factor' => 1.00],
                ['branch' => $bwi, 'user' => $kasirBwi, 'days_ago' => 65, 'sup' => $suppliers['SUP-MBS'], 'paid' => 'paid', 'due_offset' => 14, 'price_factor' => 1.04],
                ['branch' => $bwi, 'user' => $kasirBwi, 'days_ago' => 42, 'sup' => $suppliers['SUP-ENS'], 'paid' => 'unpaid', 'due_offset' => 14, 'price_factor' => 0.96], // overdue 28d (1-30 bucket)
                ['branch' => $bwi, 'user' => $apotekerUser, 'days_ago' => 18, 'sup' => $suppliers['SUP-AAM'], 'paid' => 'partial', 'due_offset' => 30, 'price_factor' => 0.98],
                ['branch' => $bwi, 'user' => $kasirBwi, 'days_ago' => 4, 'sup' => $suppliers['SUP-BSP'], 'paid' => 'unpaid', 'due_offset' => 21, 'price_factor' => 1.02],
            ];

            foreach ($invoiceWaves as $wIdx => $wave) {
                $br = $wave['branch'];
                $invDate = $today->copy()->subDays($wave['days_ago']);
                $dueDate = $invDate->copy()->addDays($wave['due_offset']);
                $sup = $wave['sup'];

                // Create PO first
                $poNo = sprintf('PO-%s-%s-%03d', $br->code, $invDate->format('ym'), $wIdx + 10);
                $po = PurchaseOrder::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $br->id,
                    'supplier_id' => $sup->id,
                    'po_number' => $poNo,
                    'order_date' => $invDate->copy()->subDays(2)->toDateString(),
                    'expected_delivery_date' => $invDate->toDateString(),
                    'status' => 'received_full',
                    'user_id' => $wave['user']->id,
                    'approved_by' => $ownerUser->id,
                    'notes' => "Pengadaan rutin {$br->name}",
                ]);

                $invNo = sprintf('PB-%s-%s-%03d', $br->code, $invDate->format('ym'), $wIdx + 10);
                $inv = PurchaseInvoice::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $br->id,
                    'supplier_id' => $sup->id,
                    'purchase_order_id' => $po->id,
                    'invoice_number' => $invNo,
                    'supplier_invoice_number' => 'FKT-' . strtoupper(substr($sup->code, 4)) . '-' . $invDate->format('ymd') . ($wIdx + 1),
                    'invoice_date' => $invDate->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'payment_status' => 'unpaid',
                    'user_id' => $wave['user']->id,
                    'notes' => 'Faktur pembelian terverifikasi',
                ]);

                $subtotal = 0;
                // Pick products for this wave: first wave gets all products with high qty, subsequent waves replenish fast-movers
                $waveProducts = ($wIdx === 0 || $wIdx === 5)
                    ? $allProducts
                    : $allProducts->filter(fn ($p, $i) => (($i + $wIdx) % 2 === 0));

                foreach ($waveProducts as $pIdx => $prod) {
                    $qty = ($wIdx === 0 || $wIdx === 5) ? 140 : 60;
                    // Make 2 items intentionally low-stock at end for Defecta realism
                    if ($prod->code === 'OBT-INS' || $prod->code === 'OBT-BTD') {
                        $qty = ($wIdx === 0 || $wIdx === 5) ? 28 : 10;
                    }

                    $buyPrice = round((float) $prod->buy_price * $wave['price_factor'], -1);
                    if ($buyPrice <= 0) {
                        $buyPrice = (float) $prod->buy_price;
                    }
                    $lineTotal = $qty * $buyPrice;
                    $subtotal += $lineTotal;

                    PurchaseOrderItem::create([
                        'purchase_order_id' => $po->id,
                        'product_id' => $prod->id,
                        'unit_id' => $prod->base_unit_id,
                        'quantity_ordered' => $qty,
                        'quantity_received' => $qty,
                        'buy_price' => $buyPrice,
                        'subtotal' => $lineTotal,
                    ]);

                    $ed = $today->copy()->addMonths(16 + ($pIdx % 14));
                    // Create a few near-expiry batches (< 75 days) & 1 expired batch for alert widgets!
                    if ($wIdx === 0 && $pIdx === 2) {
                        $ed = $today->copy()->addDays(38);
                    } elseif ($wIdx === 5 && $pIdx === 3) {
                        $ed = $today->copy()->addDays(55);
                    } elseif ($wIdx === 0 && $pIdx === 17) {
                        $ed = $today->copy()->subDays(12); // expired batch!
                    }

                    $batchNo = sprintf('B%s-%02d%02d', substr($prod->code, -3), $wIdx + 1, $pIdx + 1);

                    PurchaseInvoiceItem::create([
                        'purchase_invoice_id' => $inv->id,
                        'product_id' => $prod->id,
                        'unit_id' => $prod->base_unit_id,
                        'batch_number' => $batchNo,
                        'expired_date' => $ed->toDateString(),
                        'quantity' => $qty,
                        'buy_price' => $buyPrice,
                        'subtotal' => $lineTotal,
                    ]);

                    $batch = ProductBatch::create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $br->id,
                        'product_id' => $prod->id,
                        'batch_number' => $batchNo,
                        'expired_date' => $ed->toDateString(),
                        'initial_stock' => $qty,
                        'current_stock' => $qty,
                        'buy_price' => $buyPrice,
                        'status' => 'active',
                    ]);

                    $mv = StockMovement::create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $br->id,
                        'product_id' => $prod->id,
                        'product_batch_id' => $batch->id,
                        'movement_type' => 'in',
                        'quantity_in' => $qty,
                        'quantity_out' => 0,
                        'before_stock' => 0,
                        'after_stock' => $qty,
                        'reference_type' => 'PurchaseInvoice',
                        'reference_id' => $inv->id,
                        'user_id' => $wave['user']->id,
                        'notes' => "Penerimaan {$invNo} ({$sup->name})",
                    ]);
                    DB::table('stock_movements')->where('id', $mv->id)->update([
                        'created_at' => $invDate->copy()->setTime(10, 15),
                        'updated_at' => $invDate->copy()->setTime(10, 15),
                    ]);

                    $batchesByBranch[$br->id][$prod->id][] = $batch;
                }

                $po->update(['subtotal' => $subtotal, 'grand_total' => $subtotal]);

                $amtPaid = 0;
                if ($wave['paid'] === 'paid') {
                    $amtPaid = $subtotal;
                } elseif ($wave['paid'] === 'partial') {
                    $amtPaid = round($subtotal * 0.4, -3);
                }
                $bal = max(0, $subtotal - $amtPaid);

                $inv->update([
                    'subtotal' => $subtotal,
                    'grand_total' => $subtotal,
                    'amount_paid' => $amtPaid,
                    'balance_due' => $bal,
                    'payment_status' => $wave['paid'],
                ]);

                // Post Purchase Invoice Journal: Debit Persediaan (1-1004), Credit Hutang (2-1001)
                $this->postJournalSafe(
                    tenantId: $tenantId,
                    branchId: $br->id,
                    userId: $wave['user']->id,
                    description: "Faktur PBF {$sup->name} [{$invNo}]",
                    lines: [
                        ['account_code' => '1-1004', 'debit' => $subtotal, 'credit' => 0, 'memo' => "Persediaan masuk {$invNo}"],
                        ['account_code' => '2-1001', 'debit' => 0, 'credit' => $subtotal, 'memo' => "Hutang PBF {$sup->name}"],
                    ],
                    referenceType: 'PurchaseInvoice',
                    referenceId: $inv->id,
                    entryDate: $invDate->toDateString()
                );

                // Record SupplierPayment if paid or partial
                if ($amtPaid > 0) {
                    $payDate = $invDate->copy()->addDays(min($wave['days_ago'], 10));
                    $sp = SupplierPayment::create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $br->id,
                        'supplier_id' => $sup->id,
                        'purchase_invoice_id' => $inv->id,
                        'user_id' => $ownerUser->id,
                        'payment_number' => sprintf('SPAY-%s-%03d', $payDate->format('ym'), $wIdx + 1),
                        'payment_date' => $payDate->toDateString(),
                        'amount' => $amtPaid,
                        'payment_method' => 'transfer',
                        'notes' => "Transfer pelunasan {$invNo}",
                    ]);
                    $this->postJournalSafe(
                        tenantId: $tenantId,
                        branchId: $br->id,
                        userId: $ownerUser->id,
                        description: "Pembayaran Hutang PBF {$sup->name} [{$invNo}]",
                        lines: [
                            ['account_code' => '2-1001', 'debit' => $amtPaid, 'credit' => 0, 'memo' => "Pelunasan {$invNo}"],
                            ['account_code' => '1-1002', 'debit' => 0, 'credit' => $amtPaid, 'memo' => "Transfer Bank BCA {$sp->payment_number}"],
                        ],
                        referenceType: 'SupplierPayment',
                        referenceId: $sp->id,
                        entryDate: $payDate->toDateString()
                    );
                }
            }

            // 8. Vouchers Promo
            Voucher::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'HUTAMA10'],
                ['name' => 'Diskon Member Sehat 10%', 'discount_type' => 'percent', 'discount_value' => 10, 'min_purchase' => 50000, 'valid_until' => $today->copy()->addDays(35)->toDateString(), 'usage_count' => 14, 'is_active' => true]
            );
            Voucher::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'SEHAT15K'],
                ['name' => 'Potongan Belanja Rp 15.000', 'discount_type' => 'fixed', 'discount_value' => 15000, 'min_purchase' => 150000, 'valid_until' => $today->copy()->addDays(20)->toDateString(), 'usage_count' => 8, 'is_active' => true]
            );
            Voucher::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'VITAMIN20'],
                ['name' => 'Promo Vitamin Akhir Bulan', 'discount_type' => 'fixed', 'discount_value' => 20000, 'min_purchase' => 200000, 'valid_until' => $today->copy()->addDays(10)->toDateString(), 'usage_count' => 5, 'is_active' => true]
            );

            // 9. Prescriptions + 90 Days Realistic Sales (Grabag & Banyuwangi)
            $otcPool = $allProducts->whereIn('drug_class', ['bebas', 'bebas_terbatas'])->values();
            $rxPool = $allProducts->whereIn('drug_class', ['keras', 'psikotropika', 'narkotika', 'prekursor', 'oot'])->values();

            $saleSeq = 100;
            $rxSeq = 100;

            for ($d = 90; $d >= 0; $d--) {
                $date = $today->copy()->subDays($d);
                // Skip slight variance per day: Grabag 2-3 tx/day, Banyuwangi 2-3 tx/day
                foreach ([$grabag, $bwi] as $brIdx => $br) {
                    $cashier = $br->id === $grabag->id ? $kasirGrabag : $kasirBwi;
                    $pharmacist = $br->id === $grabag->id ? $pharmacistGrabag : $pharmacistBwi;
                    $txTodayCount = ($d === 0) ? 3 : ((($d + $brIdx) % 3 === 0) ? 3 : 2);

                    // Create a realistic closed shift every 3 days (and 1 OPEN shift today in Grabag!)
                    $shift = null;
                    if ($d === 0 && $br->id === $grabag->id) {
                        $shift = CashierShift::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $br->id,
                            'user_id' => $cashier->id,
                            'shift_name' => 'Shift Pagi',
                            'started_at' => $date->copy()->setTime(8, 0),
                            'starting_cash' => 300000,
                            'cash_in' => 0,
                            'expected_cash' => 300000,
                            'status' => 'open',
                        ]);
                    } elseif ($d > 0 && $d % 3 === 0) {
                        $shiftCashIn = 220000 + (($d * 17000) % 450000);
                        $expected = 250000 + $shiftCashIn;
                        $diff = ($d % 9 === 0) ? -5000 : 0;
                        CashierShift::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $br->id,
                            'user_id' => $cashier->id,
                            'shift_name' => ($d % 6 === 0) ? 'Shift Siang' : 'Shift Pagi',
                            'started_at' => $date->copy()->setTime(8, 0),
                            'ended_at' => $date->copy()->setTime(15, 0),
                            'starting_cash' => 250000,
                            'cash_in' => $shiftCashIn,
                            'cash_out' => 0,
                            'expected_cash' => $expected,
                            'actual_cash' => $expected + $diff,
                            'difference' => $diff,
                            'notes' => $diff < 0 ? 'Selisih receh kembalian' : 'Rekonsiliasi sesuai',
                            'status' => 'closed',
                        ]);
                    }

                    for ($t = 0; $t < $txTodayCount; $t++) {
                        $saleSeq++;
                        $hour = 8 + (($t * 4 + $d) % 12);
                        $minute = ($d * 13 + $t * 17) % 60;
                        $txAt = $date->copy()->setTime($hour, $minute);

                        $isRx = (($saleSeq % 5) === 0);
                        $prescriptionId = null;

                        if ($isRx) {
                            $rxSeq++;
                            $doc = $doctors[$rxSeq % $doctors->count()];
                            $cust = $customers[$rxSeq % $customers->count()];
                            $rx = Prescription::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $br->id,
                                'doctor_id' => $doc->id,
                                'pharmacist_id' => $pharmacist->id,
                                'prescription_number' => sprintf('RXP-%s-%04d', $date->format('ym'), $rxSeq),
                                'prescription_date' => $date->toDateString(),
                                'patient_name' => $cust->name,
                                'patient_age' => 28 + ($rxSeq % 38),
                                'patient_gender' => ($rxSeq % 2 === 0) ? 'L' : 'P',
                                'status' => 'dispensed',
                                'pharmacist_notes' => 'Resep telah diskrining & diserahkan dengan KIE',
                                'validated_at' => $txAt,
                            ]);
                            $prescriptionId = $rx->id;
                        }

                        // Select 2-3 products for this cart
                        $cartItems = [];
                        $itemCount = 2 + ($saleSeq % 2);
                        for ($k = 0; $k < $itemCount; $k++) {
                            if ($isRx && $k === 0) {
                                $prod = $rxPool[($saleSeq + $k) % $rxPool->count()];
                            } else {
                                $prod = $otcPool[($saleSeq + $k * 3) % $otcPool->count()];
                            }
                            if (isset($cartItems[$prod->id])) {
                                continue;
                            }
                            $qty = ($prod->drug_class === 'narkotika' || $prod->drug_class === 'psikotropika') ? 4 : (1 + (($saleSeq + $k) % 4));
                            $cartItems[$prod->id] = ['product' => $prod, 'qty' => $qty];
                        }

                        $subtotal = 0;
                        $totalCost = 0;
                        $preparedItems = [];

                        foreach ($cartItems as $entry) {
                            /** @var Product $prod */
                            $prod = $entry['product'];
                            $qty = $entry['qty'];

                            // Deduct from active batch with stock > 0
                            $batch = ProductBatch::where('branch_id', $br->id)
                                ->where('product_id', $prod->id)
                                ->where('current_stock', '>=', $qty)
                                ->whereDate('expired_date', '>', $today->toDateString())
                                ->orderBy('expired_date', 'asc')
                                ->first();

                            if (!$batch) {
                                continue;
                            }

                            $before = (float) $batch->current_stock;
                            $batch->decrement('current_stock', $qty);
                            $after = $before - $qty;

                            $unitPrice = (float) $prod->sell_price;
                            $costPrice = (float) $batch->buy_price;
                            $lineSub = $qty * $unitPrice;
                            $subtotal += $lineSub;
                            $totalCost += ($qty * $costPrice);

                            $preparedItems[] = [
                                'product_id' => $prod->id,
                                'product_batch_id' => $batch->id,
                                'unit_id' => $prod->base_unit_id,
                                'quantity' => $qty,
                                'unit_price' => $unitPrice,
                                'cost_price' => $costPrice,
                                'discount_amount' => 0,
                                'subtotal' => $lineSub,
                                'batch' => $batch,
                                'before' => $before,
                                'after' => $after,
                            ];

                            if ($isRx && $prescriptionId) {
                                PrescriptionItem::create([
                                    'prescription_id' => $prescriptionId,
                                    'product_id' => $prod->id,
                                    'quantity_prescribed' => $qty,
                                    'quantity_dispensed' => $qty,
                                    'dosage_instructions' => '3x1 tablet sesudah makan',
                                ]);
                            }
                        }

                        if (empty($preparedItems)) {
                            continue;
                        }

                        // Payment methods distribution
                        $voucherCode = null;
                        $discount = 0;
                        if ($subtotal >= 50000 && ($saleSeq % 14) === 0) {
                            $voucherCode = 'HUTAMA10';
                            $discount = round($subtotal * 0.10, -2);
                        }

                        $grandTotal = max(0, $subtotal - $discount);
                        $mod = $saleSeq % 20;
                        $paymentMethod = 'cash';
                        $paymentDetails = null;
                        $paymentStatus = 'paid';
                        $dueDate = null;
                        $balanceDue = 0;
                        $amountPaid = $grandTotal;
                        $changeDue = 0;
                        $custId = ($saleSeq % 3 === 0) ? $customers[$saleSeq % $customers->count()]->id : null;

                        if ($mod === 4 || $mod === 15) {
                            $paymentMethod = 'qris';
                        } elseif ($mod === 7) {
                            $paymentMethod = 'transfer';
                        } elseif ($mod === 11) {
                            $paymentMethod = 'debit';
                        } elseif ($mod === 13) {
                            $paymentMethod = 'split';
                            $halfCash = round($grandTotal * 0.4, -2);
                            $halfQris = $grandTotal - $halfCash;
                            $paymentDetails = [
                                ['method' => 'cash', 'amount' => $halfCash],
                                ['method' => 'qris', 'amount' => $halfQris],
                            ];
                        } elseif ($mod === 18 && $d >= 5) {
                            // Credit / Piutang Tempo to clinic customer across 0-30, 31-60, 61-90 buckets
                            $paymentMethod = 'credit';
                            $custId = $br->id === $grabag->id ? $clinicGrabag->id : $clinicBwi->id;
                            $dueDate = $date->copy()->addDays(15)->toDateString();
                            $amountPaid = ($d > 40) ? round($grandTotal * 0.3, -2) : 0;
                            $balanceDue = $grandTotal - $amountPaid;
                            $paymentStatus = $amountPaid > 0 ? 'partial' : 'unpaid';
                        } else {
                            // Cash rounding up for realistic change
                            $amountPaid = (int) (ceil($grandTotal / 10000) * 10000);
                            $changeDue = max(0, $amountPaid - $grandTotal);
                        }

                        $invNumber = sprintf('INV-%s-%s-%04d', $br->code, $date->format('ym'), $saleSeq);
                        $sale = Sale::create([
                            'tenant_id' => $tenantId,
                            'branch_id' => $br->id,
                            'cashier_shift_id' => $shift?->id,
                            'user_id' => $cashier->id,
                            'customer_id' => $custId,
                            'prescription_id' => $prescriptionId,
                            'invoice_number' => $invNumber,
                            'sale_date' => $txAt,
                            'sale_type' => $isRx ? 'prescription' : 'regular',
                            'subtotal' => $subtotal,
                            'discount_amount' => $discount,
                            'voucher_code' => $voucherCode,
                            'tax_amount' => 0,
                            'grand_total' => $grandTotal,
                            'amount_paid' => $amountPaid,
                            'change_due' => $changeDue,
                            'balance_due' => $balanceDue,
                            'due_date' => $dueDate,
                            'payment_method' => $paymentMethod,
                            'payment_status' => $paymentStatus,
                            'payment_details' => $paymentDetails,
                            'status' => 'completed',
                        ]);
                        DB::table('sales')->where('id', $sale->id)->update(['created_at' => $txAt, 'updated_at' => $txAt]);

                        foreach ($preparedItems as $pi) {
                            SaleItem::create([
                                'sale_id' => $sale->id,
                                'product_id' => $pi['product_id'],
                                'product_batch_id' => $pi['product_batch_id'],
                                'unit_id' => $pi['unit_id'],
                                'quantity' => $pi['quantity'],
                                'unit_price' => $pi['unit_price'],
                                'cost_price' => $pi['cost_price'],
                                'discount_amount' => 0,
                                'subtotal' => $pi['subtotal'],
                            ]);

                            $mv = StockMovement::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $br->id,
                                'product_id' => $pi['product_id'],
                                'product_batch_id' => $pi['product_batch_id'],
                                'movement_type' => 'out',
                                'quantity_in' => 0,
                                'quantity_out' => $pi['quantity'],
                                'before_stock' => $pi['before'],
                                'after_stock' => $pi['after'],
                                'reference_type' => 'Sale',
                                'reference_id' => $sale->id,
                                'user_id' => $cashier->id,
                                'notes' => "Penjualan POS {$invNumber}",
                            ]);
                            DB::table('stock_movements')->where('id', $mv->id)->update(['created_at' => $txAt, 'updated_at' => $txAt]);
                        }

                        if ($shift && $paymentMethod === 'cash') {
                            $shift->increment('cash_in', $grandTotal);
                            $shift->increment('expected_cash', $grandTotal);
                        }

                        if ($paymentMethod === 'credit' && $amountPaid > 0) {
                            SaleReceivablePayment::create([
                                'tenant_id' => $tenantId,
                                'branch_id' => $br->id,
                                'sale_id' => $sale->id,
                                'user_id' => $cashier->id,
                                'payment_date' => $date->toDateString(),
                                'amount' => $amountPaid,
                                'payment_method' => 'cash',
                                'notes' => 'Uang muka (DP) tempo klinik',
                            ]);
                        }

                        // Journal Double-Entry
                        $revAcc = $isRx ? '4-1002' : '4-1001';
                        $jLines = [];
                        if ($paymentMethod === 'credit') {
                            if ($amountPaid > 0) {
                                $jLines[] = ['account_code' => '1-1001', 'debit' => $amountPaid, 'credit' => 0, 'memo' => "DP Piutang {$invNumber}"];
                            }
                            if ($balanceDue > 0) {
                                $jLines[] = ['account_code' => '1-1003', 'debit' => $balanceDue, 'credit' => 0, 'memo' => "Piutang {$invNumber}"];
                            }
                            $jLines[] = ['account_code' => $revAcc, 'debit' => 0, 'credit' => $grandTotal, 'memo' => "Pendapatan {$invNumber}"];
                        } elseif ($paymentMethod === 'split') {
                            $cAmt = $paymentDetails[0]['amount'];
                            $bAmt = $paymentDetails[1]['amount'];
                            $jLines[] = ['account_code' => '1-1001', 'debit' => $cAmt, 'credit' => 0, 'memo' => "Split Tunai {$invNumber}"];
                            $jLines[] = ['account_code' => '1-1002', 'debit' => $bAmt, 'credit' => 0, 'memo' => "Split QRIS {$invNumber}"];
                            $jLines[] = ['account_code' => $revAcc, 'debit' => 0, 'credit' => $grandTotal, 'memo' => "Pendapatan Split {$invNumber}"];
                        } else {
                            $cAcc = $paymentMethod === 'cash' ? '1-1001' : '1-1002';
                            $jLines[] = ['account_code' => $cAcc, 'debit' => $grandTotal, 'credit' => 0, 'memo' => "Penerimaan {$invNumber}"];
                            $jLines[] = ['account_code' => $revAcc, 'debit' => 0, 'credit' => $grandTotal, 'memo' => "Pendapatan {$invNumber}"];
                        }

                        if ($totalCost > 0) {
                            $jLines[] = ['account_code' => '5-1001', 'debit' => $totalCost, 'credit' => 0, 'memo' => "HPP {$invNumber}"];
                            $jLines[] = ['account_code' => '1-1004', 'debit' => 0, 'credit' => $totalCost, 'memo' => "Persediaan keluar {$invNumber}"];
                        }

                        $this->postJournalSafe(
                            tenantId: $tenantId,
                            branchId: $br->id,
                            userId: $cashier->id,
                            description: "Penjualan POS [{$invNumber}]",
                            lines: $jLines,
                            referenceType: 'Sale',
                            referenceId: $sale->id,
                            entryDate: $date->toDateString()
                        );
                    }
                }
            }

            // 10. Monthly Operational Expenses (Gaji, Listrik/Air, Sewa/Internet) for Sept, Oct, Nov 2026
            foreach ([2, 1, 0] as $mBack) {
                $expDate = $today->copy()->subMonths($mBack)->day(min(25, $today->day));
                $monthName = $expDate->translatedFormat('F Y');

                $this->postJournalSafe(
                    tenantId: $tenantId,
                    branchId: $grabag->id,
                    userId: $ownerUser->id,
                    description: "Beban Gaji Staf & Apoteker {$monthName}",
                    lines: [
                        ['account_code' => '6-1001', 'debit' => 9500000, 'credit' => 0, 'memo' => "Gaji {$monthName}"],
                        ['account_code' => '1-1002', 'debit' => 0, 'credit' => 9500000, 'memo' => 'Transfer Gaji Karyawan'],
                    ],
                    referenceType: 'Expense',
                    referenceId: null,
                    entryDate: $expDate->toDateString()
                );

                $this->postJournalSafe(
                    tenantId: $tenantId,
                    branchId: $grabag->id,
                    userId: $ownerUser->id,
                    description: "Beban Listrik, Air & Internet 2 Cabang {$monthName}",
                    lines: [
                        ['account_code' => '6-1002', 'debit' => 1450000, 'credit' => 0, 'memo' => "Utilitas {$monthName}"],
                        ['account_code' => '1-1001', 'debit' => 0, 'credit' => 1450000, 'memo' => 'Pembayaran Utilitas'],
                    ],
                    referenceType: 'Expense',
                    referenceId: null,
                    entryDate: $expDate->toDateString()
                );
            }

            // 11. Fixed Assets + Accumulated Depreciation
            $assetsDefs = [
                [$grabag->id, 'AST-KLK-01', 'Kulkas Vaksin Medical GEA 200L', 'Peralatan Farmasi', 14500000, 48],
                [$grabag->id, 'AST-POS-01', 'Paket Komputer Kasir + Scanner + Printer Thermal', 'Komputer & POS', 7200000, 36],
                [$bwi->id, 'AST-POS-02', 'Paket Komputer Kasir + Printer Banyuwangi', 'Komputer & POS', 7200000, 36],
                [$bwi->id, 'AST-ETL-01', 'Rak Gondola & Etalase Kaca Apotek', 'Inventaris Toko', 12000000, 60],
            ];
            foreach ($assetsDefs as [$brId, $code, $name, $cat, $cost, $life]) {
                $monthlyDep = round($cost / $life, 2);
                $accum = $monthlyDep * 2;
                $asset = FixedAsset::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $brId,
                    'asset_code' => $code,
                    'name' => $name,
                    'category' => $cat,
                    'purchase_date' => $today->copy()->subMonths(3)->toDateString(),
                    'acquisition_cost' => $cost,
                    'useful_life_months' => $life,
                    'accumulated_depreciation' => $accum,
                    'status' => 'active',
                ]);
                $this->postJournalSafe(
                    tenantId: $tenantId,
                    branchId: $brId,
                    userId: $ownerUser->id,
                    description: "Penyusutan 2 Bulan [{$code}] {$name}",
                    lines: [
                        ['account_code' => '6-1003', 'debit' => $accum, 'credit' => 0, 'memo' => "Penyusutan {$name}"],
                        ['account_code' => '1-2002', 'debit' => 0, 'credit' => $accum, 'memo' => "Akumulasi Penyusutan {$code}"],
                    ],
                    referenceType: 'FixedAssetDep',
                    referenceId: $asset->id,
                    entryDate: $today->copy()->subDays(5)->toDateString()
                );
            }

            // 12. Monthly Sales Targets (3 months) for Grabag & Banyuwangi
            for ($mBack = 2; $mBack >= 0; $mBack--) {
                $ym = $today->copy()->subMonths($mBack)->format('Y-m');
                SalesTarget::updateOrCreate(
                    ['tenant_id' => $tenantId, 'branch_id' => $grabag->id, 'month' => $ym],
                    ['target_amount' => 15000000, 'notes' => 'Target rutin cabang Grabag']
                );
                SalesTarget::updateOrCreate(
                    ['tenant_id' => $tenantId, 'branch_id' => $bwi->id, 'month' => $ym],
                    ['target_amount' => 12500000, 'notes' => 'Target ekspansi cabang Banyuwangi']
                );
            }

            // 13. Buku Defecta, Missed Sales, Held Carts, Branch Transfers, Stock Opnames
            $lowProd1 = $allProducts->firstWhere('code', 'OBT-INS');
            $lowProd2 = $allProducts->firstWhere('code', 'OBT-BTD');
            if ($lowProd1) {
                PurchaseDefecta::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $grabag->id,
                    'product_id' => $lowProd1->id,
                    'suggested_qty' => 24,
                    'requested_qty' => 30,
                    'preferred_supplier_id' => $suppliers['SUP-ENS']->id,
                    'status' => 'pending',
                    'notes' => 'Stok menipis menjelang akhir bulan',
                    'user_id' => $kasirGrabag->id,
                ]);
            }
            if ($lowProd2) {
                PurchaseDefecta::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $bwi->id,
                    'product_id' => $lowProd2->id,
                    'suggested_qty' => 15,
                    'requested_qty' => 20,
                    'preferred_supplier_id' => $suppliers['SUP-KF']->id,
                    'status' => 'pending',
                    'notes' => 'Permintaan P3K tinggi',
                    'user_id' => $kasirBwi->id,
                ]);
            }

            $missedItems = [
                [$grabag->id, $kasirGrabag->id, 'Insulin Lantus SoloStar Pen', 2, '081228776611', 'Pasien DM rutin minta dikabari', 'open'],
                [$grabag->id, $kasirGrabag->id, 'Ventolin Nebules 2.5mg Box', 5, '085643009911', 'Sering ditanyakan malam hari', 'open'],
                [$grabag->id, $apotekerUser->id, 'Insto Tetes Mata 7.5ml', 4, null, 'Stok habis pas sore', 'defecta'],
                [$bwi->id, $kasirBwi->id, 'Oxycan Oksigen Portabel 500cc', 3, '081336119988', 'Banyak dicari wisatawan Ijen', 'open'],
                [$bwi->id, $kasirBwi->id, 'Sanmol Drop Bayi 15ml', 3, '081904223344', 'Pasien anak', 'open'],
            ];
            foreach ($missedItems as [$brId, $uId, $pName, $qty, $contact, $note, $st]) {
                MissedSale::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $brId,
                    'user_id' => $uId,
                    'product_name' => $pName,
                    'requested_qty' => $qty,
                    'customer_contact' => $contact,
                    'notes' => $note,
                    'status' => $st,
                ]);
            }

            $pcm = $allProducts->firstWhere('code', 'OBT-SNM');
            $env = $allProducts->firstWhere('code', 'OBT-ENV');
            if ($pcm && $env) {
                HeldCart::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $grabag->id,
                    'user_id' => $kasirGrabag->id,
                    'label' => 'Bpk. Ahmad Fauzi - Ambil ATM',
                    'items' => [
                        ['id' => $pcm->id, 'name' => $pcm->name, 'price' => (float) $pcm->sell_price, 'unit' => 'Strip', 'quantity' => 3, 'stock' => 50],
                        ['id' => $env->id, 'name' => $env->name, 'price' => (float) $env->sell_price, 'unit' => 'Strip', 'quantity' => 2, 'stock' => 40],
                    ],
                    'notes' => 'Pasien ke ATM BRI sebelah',
                ]);
            }

            // Inter-branch Transfer (1 received, 1 in_transit)
            if ($pcm) {
                $srcBatch = ProductBatch::where('branch_id', $grabag->id)->where('product_id', $pcm->id)->where('current_stock', '>', 20)->first();
                if ($srcBatch) {
                    $tf = BranchTransfer::create([
                        'tenant_id' => $tenantId,
                        'transfer_number' => 'TRF-' . $today->format('ym') . '-001',
                        'from_branch_id' => $grabag->id,
                        'to_branch_id' => $bwi->id,
                        'transfer_date' => $today->copy()->subDays(15)->toDateString(),
                        'user_id' => $kasirGrabag->id,
                        'received_by' => $kasirBwi->id,
                        'received_at' => $today->copy()->subDays(13),
                        'status' => 'received',
                        'notes' => 'Bantu stok Sanmol Banyuwangi',
                    ]);
                    BranchTransferItem::create([
                        'branch_transfer_id' => $tf->id,
                        'product_id' => $pcm->id,
                        'product_batch_id' => $srcBatch->id,
                        'quantity' => 15,
                        'received_quantity' => 15,
                    ]);
                }
            }

            // Stock Opname
            $opn = StockOpname::create([
                'tenant_id' => $tenantId,
                'branch_id' => $grabag->id,
                'opname_number' => 'OPN-GBG-' . $today->copy()->subMonth()->format('ym'),
                'opname_date' => $today->copy()->subDays(26)->toDateString(),
                'user_id' => $kasirGrabag->id,
                'approved_by' => $apotekerUser->id,
                'status' => 'approved',
                'notes' => 'Stock opname bulanan Grabag Oktober',
            ]);
            foreach ($allProducts->take(4) as $opProd) {
                $opBatch = ProductBatch::where('branch_id', $grabag->id)->where('product_id', $opProd->id)->first();
                if ($opBatch) {
                    StockOpnameItem::create([
                        'stock_opname_id' => $opn->id,
                        'product_id' => $opProd->id,
                        'product_batch_id' => $opBatch->id,
                        'system_stock' => $opBatch->current_stock,
                        'physical_stock' => $opBatch->current_stock,
                        'difference' => 0,
                        'reason' => 'Sesuai fisik rak',
                    ]);
                }
            }

            // Customization Settings
            PharmacySetting::setValue($tenantId, 'receipt_header', 'Melayani Dengan Hati, Resmi & Terpercaya');
            PharmacySetting::setValue($tenantId, 'receipt_footer', 'Terima kasih telah berbelanja di Apotek Hutama. Semoga lekas sembuh & sehat selalu!');
            PharmacySetting::setValue($tenantId, 'qris_static_payload', '00020101021126570011ID.CO.BRI.WWW011893600002000012345602150000000000012340303UMI51440014ID.CO.QRIS.WWW0215ID10200123456780303UMI5204591253033605802ID5913APOTEK HUTAMA6008MAGELANG6105561966304A1B2');

            ActivityLog::create([
                'tenant_id' => $tenantId,
                'branch_id' => $grabag->id,
                'user_id' => $ownerUser->id,
                'module' => 'System',
                'action' => 'seed',
                'description' => 'Inisialisasi data operasional realistis 3 bulan terakhir untuk Cabang Grabag & Banyuwangi',
            ]);
        });
    }
}
