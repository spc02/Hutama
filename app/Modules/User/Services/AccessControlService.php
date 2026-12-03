<?php

namespace App\Modules\User\Services;

use App\Models\User;
use App\Modules\User\Models\Role;
use App\Modules\User\Models\RoleAccessProfile;
use Illuminate\Support\Collection;

class AccessControlService
{
    /** @var array<string, RoleAccessProfile> */
    protected array $memoProfiles = [];

    /** @var array<int, Collection<int, RoleAccessProfile>> */
    protected array $memoEffectiveProfiles = [];

    /** @var array<int, bool> */
    protected array $memoCostLocked = [];

    protected static function instance(): self
    {
        return app(self::class);
    }

    public static function clearMemo(): void
    {
        $instance = static::instance();
        $instance->memoProfiles = [];
        $instance->memoEffectiveProfiles = [];
        $instance->memoCostLocked = [];
    }

    /**
     * Full catalog of grouped granular permissions in Apotek Hutama.
     */
    public static function permissionCatalog(): array
    {
        return [
            'Dashboard' => [
                'dashboard.view' => 'Lihat Dashboard Operasional',
                'dashboard.charts' => 'Dashboard Grafik Analitik',
            ],
            'Penjualan & POS' => [
                'sales.pos' => 'Kasir POS (Jualan, Split, Hold, Offline)',
                'sales.price_override' => 'Ubah Harga Satuan di Kasir (Sensitif)',
                'sales.discount' => 'Berikan Diskon Manual di Kasir',
                'sales.view' => 'Daftar Transaksi Penjualan & Struk',
                'sales.receivables' => 'Piutang Pelanggan & Pelunasan',
                'sales.missed' => 'Catatan Obat Kosong (Pasien)',
                'sales.returns' => 'Retur Penjualan Pasien',
                'sales.shifts' => 'Buka & Tutup Shift Kasir',
                'marketing.vouchers' => 'Promo Voucher & WA Blast',
            ],
            'Stok & Obat' => [
                'inventory.price_check' => 'Cek Harga & Stok Lintas Cabang',
                'products.view' => 'Lihat Katalog Obat',
                'products.manage' => 'Tambah, Ubah & Upload Massal Obat',
                'products.delete' => 'Hapus Master Obat (Sensitif)',
                'inventory.stock' => 'Batch FEFO, Kartu Stok, Opname & Mutasi Cabang',
            ],
            'Pembelian (PBF)' => [
                'purchasing.defecta' => 'Buku Defecta & Cek PBF Termurah',
                'purchasing.orders' => 'Surat Pesanan (PO)',
                'purchasing.invoices' => 'Terima Barang, Faktur PBF & Scan Faktur',
                'purchasing.payables' => 'Pelunasan Hutang PBF (AP)',
                'purchasing.returns' => 'Retur Pembelian (PBF)',
            ],
            'Resep Dokter' => [
                'prescriptions.manage' => 'Resep Dokter, Validasi & Etiket',
            ],
            'Keuangan & Akuntansi' => [
                'accounting.expenses' => 'Catat Pengeluaran Operasional & Belanja Online',
                'accounting.reports' => 'Laba Rugi & Neraca',
                'accounting.cash_flow' => 'Laporan Arus Kas (Cash Flow)',
                'accounting.trial_balance' => 'Neraca Saldo & Buku Besar',
                'accounting.journals' => 'Jurnal Umum Double-Entry',
                'accounting.coa' => 'Bagan Akun (COA)',
                'accounting.fixed_assets' => 'Aktiva Tetap & Penyusutan',
            ],
            'Laporan & Audit' => [
                'reports.sales' => 'Laporan Rekap Penjualan Cabang',
                'reports.kpi' => 'Laporan Penilaian KPI (Khusus Owner)',
                'reports.inventory' => 'Laporan Nilai Persediaan & Valuasi Stok',
                'reports.financial' => 'Laporan Laba Rugi & Neraca',
                'reports.regulatory' => 'Laporan BPOM/SIPNAP & Ageing 30/60/90',
                'audit.view' => 'Audit Trail & Log Aktivitas',
            ],
            'Master & Pengaturan' => [
                'master.contacts' => 'Data Supplier, Pelanggan, Dokter, Apoteker',
                'master.shifts' => 'Master Shift Kerja (Maks. 3 Shift)',
                'master.branches' => 'Outlet Cabang & Target Bulanan',
                'users.manage' => 'Kelola Pengguna & Akun',
                'settings.customization' => 'Kustomisasi Struk & Template WA',
                'settings.payment' => 'Pengaturan Pembayaran QRIS (Owner)',
                'settings.integrations' => 'Integrasi API Key AI (Owner)',
                'settings.access_control' => 'Pusat Hak Akses & Kunci Angka Modal',
            ],
            'HR & Karyawan' => [
                'hr.attendance' => 'Absensi & Pengajuan Cuti Karyawan',
                'hr.manage' => 'Kelola Karyawan, Persetujuan Cuti & Penggajian',
            ],
        ];
    }

    /**
     * Catalog of table columns controllable per role.
     */
    public static function columnCatalog(): array
    {
        return [
            'products_index' => [
                'label' => 'Katalog Master Obat',
                'group' => 'Stok & Obat',
                'columns' => [
                    'code' => ['label' => 'Kode & Barcode', 'locked' => true, 'sensitive' => false],
                    'name' => ['label' => 'Nama Produk & Zat Aktif', 'locked' => true, 'sensitive' => false],
                    'category' => ['label' => 'Kategori', 'locked' => false, 'sensitive' => false],
                    'buy_price' => ['label' => 'Harga Beli (HPP)', 'locked' => false, 'sensitive' => true],
                    'sell_price' => ['label' => 'Harga Jual', 'locked' => false, 'sensitive' => false],
                    'margin' => ['label' => 'Margin %', 'locked' => false, 'sensitive' => true],
                    'stock' => ['label' => 'Total Stok', 'locked' => false, 'sensitive' => false],
                    'type' => ['label' => 'Tipe / Golongan', 'locked' => false, 'sensitive' => false],
                ],
            ],
            'price_check' => [
                'label' => 'Halaman Cek Harga & Stok',
                'group' => 'Stok & Obat',
                'columns' => [
                    'name' => ['label' => 'Nama Obat & Zat Aktif', 'locked' => true, 'sensitive' => false],
                    'rack' => ['label' => 'Rak & Golongan', 'locked' => false, 'sensitive' => false],
                    'buy_price' => ['label' => 'Harga Beli (HPP)', 'locked' => false, 'sensitive' => true],
                    'sell_price' => ['label' => 'Harga Jual Kasir', 'locked' => false, 'sensitive' => false],
                    'branches' => ['label' => 'Stok Lintas Cabang', 'locked' => false, 'sensitive' => false],
                ],
            ],
            'sales_index' => [
                'label' => 'Daftar Transaksi Penjualan',
                'group' => 'Penjualan',
                'columns' => [
                    'invoice' => ['label' => 'No. Faktur', 'locked' => true, 'sensitive' => false],
                    'date' => ['label' => 'Waktu & Kasir', 'locked' => false, 'sensitive' => false],
                    'customer' => ['label' => 'Pelanggan', 'locked' => false, 'sensitive' => false],
                    'method' => ['label' => 'Metode Bayar', 'locked' => false, 'sensitive' => false],
                    'discount' => ['label' => 'Diskon', 'locked' => false, 'sensitive' => false],
                    'total' => ['label' => 'Total Nota', 'locked' => false, 'sensitive' => false],
                ],
            ],
            'purchasing_invoices' => [
                'label' => 'Faktur & Penerimaan PBF',
                'group' => 'Pembelian (PBF)',
                'columns' => [
                    'invoice' => ['label' => 'No. Faktur', 'locked' => true, 'sensitive' => false],
                    'supplier' => ['label' => 'Supplier PBF', 'locked' => false, 'sensitive' => false],
                    'dates' => ['label' => 'Tanggal & Tempo', 'locked' => false, 'sensitive' => false],
                    'total' => ['label' => 'Total Nilai Faktur', 'locked' => false, 'sensitive' => true],
                    'status' => ['label' => 'Status Pembayaran', 'locked' => false, 'sensitive' => false],
                ],
            ],
        ];
    }

    /**
     * Catalog of dashboard blocks toggleable per role.
     */
    public static function dashboardBlockCatalog(): array
    {
        return [
            'sales_today' => 'Penjualan & Nota Hari Ini',
            'prescriptions_today' => 'Resep Dokter Hari Ini',
            'low_stock' => 'Peringatan Stok Menipis',
            'near_expiry' => 'Batch Dekat Expired (< 90 Hari)',
            'branch_target' => 'Target Bulanan & Lomba Antar Cabang',
            'recent_sales' => 'Tabel Transaksi Kasir Terakhir',
            'shift_status' => 'Kartu Status Shift Kasir',
            'low_stock_list' => 'Daftar Perhatian Stok Menipis (Defecta)',
            'quick_links' => 'Akses Cepat Modul Utama',
        ];
    }

    /**
     * Default permissions & configuration per role slug tailored for 1-person-per-shift branches.
     */
    public static function defaultProfileForRole(Role $role): array
    {
        $allKeys = collect(static::permissionCatalog())->flatMap(fn ($items) => array_keys($items))->all();

        if (in_array($role->slug, ['tenant-owner', 'super-admin', 'supervisor'], true)) {
            $perms = array_fill_keys($allKeys, true);
            if ($role->slug === 'supervisor') {
                $perms['master.branches'] = false;
                $perms['settings.payment'] = false;
                $perms['settings.integrations'] = false;
            }

            return [
                'lock_cost_margin' => false,
                'menu_mode' => 'full',
                'permissions' => $perms,
                'hidden_columns' => [],
                'dashboard_blocks' => array_fill_keys(array_keys(static::dashboardBlockCatalog()), true),
            ];
        }

        if ($role->slug === 'apoteker') {
            $allowed = [
                'dashboard.view', 'dashboard.charts',
                'sales.pos', 'sales.view', 'sales.receivables', 'sales.missed', 'sales.returns', 'sales.shifts', 'marketing.vouchers', 'accounting.expenses',
                'inventory.price_check', 'products.view', 'products.manage', 'inventory.stock',
                'purchasing.defecta', 'purchasing.orders', 'purchasing.invoices', 'purchasing.payables', 'purchasing.returns',
                'prescriptions.manage',
                'reports.sales', 'reports.inventory', 'reports.regulatory',
                'master.contacts', 'master.shifts', 'settings.customization',
                'hr.attendance',
            ];
            $perms = [];
            foreach ($allKeys as $k) {
                $perms[$k] = in_array($k, $allowed, true);
            }

            return [
                'lock_cost_margin' => false, // Staff cabang di study case sudah tahu modal
                'menu_mode' => 'simple',
                'permissions' => $perms,
                'hidden_columns' => [],
                'dashboard_blocks' => array_fill_keys(array_keys(static::dashboardBlockCatalog()), true),
            ];
        }

        // Default: kasir (1 orang per shift merangkap stok & penerimaan PBF harian)
        $kasirAllowed = [
            'dashboard.view',
            'sales.pos', 'sales.view', 'sales.receivables', 'sales.missed', 'sales.returns', 'sales.shifts', 'marketing.vouchers', 'accounting.expenses',
            'inventory.price_check', 'products.view', 'products.manage', 'inventory.stock',
            'purchasing.defecta', 'purchasing.orders', 'purchasing.invoices', 'purchasing.returns',
            'prescriptions.manage',
            'reports.sales', 'reports.regulatory',
            'master.contacts', 'master.shifts', 'settings.customization',
            'hr.attendance',
        ];
        $perms = [];
        foreach ($allKeys as $k) {
            $perms[$k] = in_array($k, $kasirAllowed, true);
        }

        return [
            'lock_cost_margin' => false, // Default OFF karena petugas shift sudah pegang faktur & modal; Owner bisa ON-kan kapan saja
            'menu_mode' => 'simple',
            'permissions' => $perms,
            'hidden_columns' => [],
            'dashboard_blocks' => array_fill_keys(array_keys(static::dashboardBlockCatalog()), true),
        ];
    }

    public static function getProfileForRole(Role $role): RoleAccessProfile
    {
        $cacheKey = $role->tenant_id.':'.$role->id;
        $instance = static::instance();
        if (isset($instance->memoProfiles[$cacheKey])) {
            return $instance->memoProfiles[$cacheKey];
        }

        $existing = RoleAccessProfile::where('tenant_id', $role->tenant_id)
            ->where('role_id', $role->id)
            ->first();

        $defaults = static::defaultProfileForRole($role);

        if (! $existing) {
            return $instance->memoProfiles[$cacheKey] = RoleAccessProfile::create(array_merge([
                'tenant_id' => $role->tenant_id,
                'role_id' => $role->id,
            ], $defaults));
        }

        // Fill newly introduced keys cleanly without overwriting saved toggles
        $mergedPerms = array_merge($defaults['permissions'], $existing->permissions ?? []);
        $mergedBlocks = array_merge($defaults['dashboard_blocks'], $existing->dashboard_blocks ?? []);

        $existing->permissions = $mergedPerms;
        $existing->dashboard_blocks = $mergedBlocks;
        $existing->hidden_columns = $existing->hidden_columns ?? [];

        return $instance->memoProfiles[$cacheKey] = $existing;
    }

    public static function isUnrestricted(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->is_super_admin) {
            return true;
        }

        return $user->hasRole(['super-admin', 'tenant-owner', 'tenant-admin']);
    }

    public static function getEffectiveProfiles(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        $instance = static::instance();
        if (isset($instance->memoEffectiveProfiles[$user->id])) {
            return $instance->memoEffectiveProfiles[$user->id];
        }

        $user->loadMissing('roles');
        if ($user->roles->isEmpty()) {
            return $instance->memoEffectiveProfiles[$user->id] = collect();
        }

        return $instance->memoEffectiveProfiles[$user->id] = $user->roles->map(fn (Role $r) => static::getProfileForRole($r));
    }

    public static function can(?User $user, string $permissionKey): bool
    {
        if (! $user) {
            return false;
        }
        if (static::isUnrestricted($user)) {
            return true;
        }

        $costSensitiveAccountingKeys = [
            'accounting.reports',
            'accounting.trial_balance',
            'accounting.journals',
            'accounting.coa',
            'accounting.fixed_assets',
        ];

        $granularAccountingKeys = array_merge($costSensitiveAccountingKeys, ['accounting.cash_flow']);

        if (static::isCostLocked($user) && in_array($permissionKey, array_merge(['accounting.view', 'reports.financial', 'reports.inventory', 'reports.kpi'], $costSensitiveAccountingKeys), true)) {
            return false;
        }

        foreach (static::getEffectiveProfiles($user) as $profile) {
            if (! empty($profile->permissions[$permissionKey])) {
                return true;
            }
            if (in_array($permissionKey, $granularAccountingKeys, true) && ! array_key_exists($permissionKey, $profile->permissions ?? [])) {
                if (! empty($profile->permissions['accounting.view'])) {
                    return true;
                }
            }
            if ($permissionKey === 'accounting.expenses' && ! array_key_exists('accounting.expenses', $profile->permissions ?? [])) {
                if (! empty($profile->permissions['accounting.view']) || ! empty($profile->permissions['sales.pos'])) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function isCostLocked(?User $user): bool
    {
        if (! $user || static::isUnrestricted($user)) {
            return false;
        }

        $instance = static::instance();
        if (isset($instance->memoCostLocked[$user->id])) {
            return $instance->memoCostLocked[$user->id];
        }

        if ($user->hasRole('supervisor')) {
            return $instance->memoCostLocked[$user->id] = false;
        }
        $profiles = static::getEffectiveProfiles($user);
        if ($profiles->isEmpty()) {
            return $instance->memoCostLocked[$user->id] = false;
        }

        // Locked only if ALL assigned roles have lock_cost_margin enabled
        return $instance->memoCostLocked[$user->id] = $profiles->every(fn (RoleAccessProfile $p) => (bool) $p->lock_cost_margin);
    }

    public static function canViewColumn(?User $user, string $tableKey, string $columnKey): bool
    {
        if (! $user || static::isUnrestricted($user)) {
            return true;
        }

        $colDef = static::columnCatalog()[$tableKey]['columns'][$columnKey] ?? null;
        if ($colDef && ! empty($colDef['locked'])) {
            return true;
        }
        if ($colDef && ! empty($colDef['sensitive']) && static::isCostLocked($user)) {
            return false;
        }

        $profiles = static::getEffectiveProfiles($user);
        if ($profiles->isEmpty()) {
            return true;
        }

        // Visible if at least one role does NOT hide this column
        foreach ($profiles as $profile) {
            $hidden = $profile->hidden_columns[$tableKey] ?? [];
            if (! in_array($columnKey, $hidden, true)) {
                return true;
            }
        }

        return false;
    }

    public static function canViewBlock(?User $user, string $blockKey): bool
    {
        if (! $user || static::isUnrestricted($user)) {
            return true;
        }
        foreach (static::getEffectiveProfiles($user) as $profile) {
            if (! array_key_exists($blockKey, $profile->dashboard_blocks ?? []) || ! empty($profile->dashboard_blocks[$blockKey])) {
                return true;
            }
        }

        return false;
    }

    public static function getMenuMode(?User $user): string
    {
        if (! $user || static::isUnrestricted($user)) {
            return 'full';
        }
        $sessionPref = session('user_menu_mode');
        if (in_array($sessionPref, ['simple', 'full'], true)) {
            return $sessionPref;
        }
        $profiles = static::getEffectiveProfiles($user);

        return $profiles->contains(fn ($p) => $p->menu_mode === 'full') ? 'full' : 'simple';
    }
}
