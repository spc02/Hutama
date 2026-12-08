<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem ERP Apotek') | ERP Apotek Hutama</title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('apotek_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @if(file_exists(public_path('build/assets/instrument-sans-400-normal-DRC__1Mx.woff2')))
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('build/assets/instrument-sans-400-normal-DRC__1Mx.woff2') }}" crossorigin>
    @endif
    @if(file_exists(public_path('build/assets/instrument-sans-500-normal-Dk9ku72i.woff2')))
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('build/assets/instrument-sans-500-normal-Dk9ku72i.woff2') }}" crossorigin>
    @endif
    @if(file_exists(public_path('build/assets/instrument-sans-600-normal-B7fBEWYG.woff2')))
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('build/assets/instrument-sans-600-normal-B7fBEWYG.woff2') }}" crossorigin>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        .sidebar-scroll { contain: layout style; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.2); border-radius: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.4); }

        /* Global Dark Mode Palette */
        html.dark body { background-color: #0b1120; color: #e2e8f0; }
        html.dark .bg-slate-50, html.dark .bg-slate-100, html.dark .bg-slate-100\/75 { background-color: #0f172a !important; }
        html.dark .bg-white { background-color: #1e293b !important; }
        html.dark header { background-color: #0f172a !important; border-color: #1e293b !important; }
        html.dark main { background-color: #0b1120 !important; }
        html.dark .text-slate-900 { color: #f8fafc !important; }
        html.dark .text-slate-800 { color: #f1f5f9 !important; }
        html.dark .text-slate-700 { color: #cbd5e1 !important; }
        html.dark .text-slate-600 { color: #94a3b8 !important; }
        html.dark .text-slate-500 { color: #94a3b8 !important; }
        html.dark .border-slate-200, html.dark .border-slate-100 { border-color: #334155 !important; }
        html.dark .border-slate-300 { border-color: #475569 !important; }
        html.dark .divide-slate-200 > :not(:last-child), html.dark .divide-slate-100 > :not(:last-child) { border-color: #334155 !important; }
        html.dark input:not([type="checkbox"]):not([type="radio"]), html.dark select, html.dark textarea {
            background-color: #0f172a !important;
            color: #f1f5f9 !important;
            border-color: #475569 !important;
        }
        html.dark input::placeholder, html.dark textarea::placeholder { color: #64748b !important; }
        html.dark thead, html.dark thead tr { background-color: #0f172a !important; }
        html.dark tbody tr:hover { background-color: rgba(51, 65, 85, 0.45) !important; }
        /* Garis & latar dengan opacity (/50, /60, /80) yang belum tertangkap aturan di atas */
        html.dark .border-slate-200\/50, html.dark .border-slate-200\/60, html.dark .border-slate-200\/70, html.dark .border-slate-200\/80,
        html.dark .border-slate-100\/50, html.dark .border-slate-100\/80, html.dark .border-white { border-color: #334155 !important; }
        html.dark .hover\:border-slate-300:hover, html.dark .hover\:border-slate-400:hover { border-color: #64748b !important; }
        html.dark .bg-slate-50\/50, html.dark .bg-slate-50\/60, html.dark .bg-slate-50\/70, html.dark .bg-slate-50\/80,
        html.dark .bg-white\/80, html.dark .bg-white\/90 { background-color: rgba(15, 23, 42, 0.6) !important; }
        /* Track progress bar & elemen abu-abu terang */
        html.dark .bg-slate-200 { background-color: #334155 !important; }
        html.dark .bg-slate-300 { background-color: #475569 !important; }
        html.dark .hover\:bg-slate-50:hover, html.dark .hover\:bg-slate-100:hover { background-color: rgba(51, 65, 85, 0.45) !important; }

        /* Global Searchable Select */
        .ss-wrap { position: relative; width: 100%; }
        .ss-native-hidden {
            position: absolute !important;
            opacity: 0 !important;
            pointer-events: none !important;
            width: 1px !important;
            height: 1px !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .ss-trigger {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.45rem 0.65rem;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            line-height: 1.25rem;
            color: #0f172a;
            text-align: left;
            cursor: pointer;
            transition: border-color 0.12s ease;
        }
        .ss-trigger:hover { border-color: #94a3b8; }
        .ss-trigger:focus { outline: none; border-color: #0f172a; box-shadow: 0 0 0 1px #0f172a; }
        .ss-trigger-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }
        .ss-trigger-placeholder { color: #64748b; }
        .ss-dropdown {
            position: fixed;
            z-index: 9999;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.22);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .ss-search-box {
            padding: 0.45rem;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .ss-search-input {
            width: 100%;
            padding: 0.4rem 0.6rem;
            font-size: 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
            background: #ffffff;
            color: #0f172a;
        }
        .ss-search-input:focus { outline: none; border-color: #059669; }
        .ss-list { max-height: 240px; overflow-y: auto; padding: 0.25rem; }
        .ss-item {
            padding: 0.45rem 0.6rem;
            font-size: 0.75rem;
            color: #1e293b;
            border-radius: 0.3rem;
            cursor: pointer;
            line-height: 1.3;
        }
        .ss-item:hover, .ss-item.is-highlighted { background: #ecfdf5; color: #065f46; }
        .ss-item.is-selected { background: #0f172a; color: #ffffff; font-weight: 600; }
        .ss-empty { padding: 0.75rem; text-align: center; font-size: 0.75rem; color: #64748b; }
        html.dark .ss-trigger { background: #0f172a !important; border-color: #475569 !important; color: #f1f5f9 !important; }
        html.dark .ss-dropdown { background: #1e293b !important; border-color: #475569 !important; }
        html.dark .ss-search-box { background: #0f172a !important; border-color: #334155 !important; }
        html.dark .ss-item { color: #e2e8f0; }
        html.dark .ss-item:hover, html.dark .ss-item.is-highlighted { background: #064e3b; color: #ecfdf5; }
    </style>
</head>
<body class="h-screen w-screen overflow-hidden text-slate-800 antialiased font-sans select-none"
    x-data="{
        mobileSidebar: false,
        sidebarCollapsed: false,
        isFullscreen: false,
        darkMode: document.documentElement.classList.contains('dark'),
        toggleDarkMode() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            try { localStorage.setItem('apotek_theme', this.darkMode ? 'dark' : 'light'); } catch (e) {}
        },
        commandPalette: false,
        shortcutModal: false,
        tutorialModal: false,
        tutorialStep: 1,
        totalTutorialSteps: 7,
        defaultTutorialStep: {{
            request()->routeIs('sales.*', 'prescriptions.*', 'shifts.*') ? 1 : (
            request()->routeIs('products.*', 'inventory.*') ? 2 : (
            request()->routeIs('purchasing.*') ? 3 : (
            request()->routeIs('accounting.*') ? 4 : (
            request()->routeIs('suppliers.*', 'customers.*', 'doctors.*', 'pharmacists.*', 'branches.*', 'users.*') ? 5 : (
            request()->routeIs('reports.*', 'audit.*') ? 6 : 7)))))
        }},
        startTutorial(step = null) {
            this.tutorialStep = step ?? this.defaultTutorialStep;
            this.tutorialModal = true;
        },
        nextTutorial() {
            if (this.tutorialStep < this.totalTutorialSteps) {
                this.tutorialStep++;
            } else {
                this.finishTutorial();
            }
        },
        prevTutorial() {
            if (this.tutorialStep > 1) {
                this.tutorialStep--;
            }
        },
        finishTutorial() {
            this.tutorialModal = false;
            try { localStorage.setItem('apotek_tutorial_seen_v2', 'true'); } catch (e) {}
        },
        init() {
            try {
                if (!localStorage.getItem('apotek_tutorial_seen_v2')) {
                    setTimeout(() => { this.tutorialModal = true; }, 1000);
                }
            } catch (e) {}
        },
        searchQuery: '',
        openSubmenu: {
            dashboard: {{ request()->routeIs('dashboard*') ? 'true' : 'false' }},
            sales: {{ request()->routeIs('sales.*', 'prescriptions.*', 'shifts.*') ? 'true' : 'false' }},
            marketing: {{ request()->routeIs('marketing.*') ? 'true' : 'false' }},
            inventory: {{ request()->routeIs('products.*') ? 'true' : 'false' }},
            stock: {{ request()->routeIs('inventory.*') ? 'true' : 'false' }},
            purchasing: {{ request()->routeIs('purchasing.*') ? 'true' : 'false' }},
            accounting: {{ request()->routeIs('accounting.*') ? 'true' : 'false' }},
            master: {{ request()->routeIs('suppliers.*', 'customers.*', 'doctors.*', 'pharmacists.*', 'branches.*', 'work_shifts.*') ? 'true' : 'false' }},
            hr: {{ request()->routeIs('hr.*') ? 'true' : 'false' }},
            reports: {{ request()->routeIs('reports.*', 'audit.*') ? 'true' : 'false' }},
            settings: {{ request()->routeIs('settings.*', 'users.*') ? 'true' : 'false' }}
        },
        toggleSubmenu(menu) {
            const nextState = !this.openSubmenu[menu];
            Object.keys(this.openSubmenu).forEach(k => {
                this.openSubmenu[k] = false;
            });
            this.openSubmenu[menu] = nextState;
        },
        toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else if (document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        },
        menus: [
            { title: 'Point of Sale (POS)', url: '{{ route('sales.pos') }}', group: 'Penjualan', hotkey: 'F2' },
            { title: 'Daftar Transaksi Penjualan', url: '{{ route('sales.index') }}', group: 'Penjualan', hotkey: '' },
            { title: 'Piutang Pelanggan & Pelunasan', url: '{{ route('sales.receivables') }}', group: 'Penjualan', hotkey: '' },
            { title: 'Catatan Obat Kosong (Pasien)', url: '{{ route('sales.missed') }}', group: 'Penjualan', hotkey: '' },
            { title: 'Promo Voucher & WA Blast', url: '{{ route('marketing.vouchers') }}', group: 'Penjualan', hotkey: '' },
            { title: 'Penjualan Resep Dokter', url: '{{ route('prescriptions.create') }}', group: 'Penjualan', hotkey: '' },
            { title: 'Shift Kasir & Rekonsiliasi', url: '{{ route('shifts.index') }}', group: 'Penjualan', hotkey: '' },
            { title: 'Retur Penjualan Pasien', url: '{{ route('sales.returns') }}', group: 'Penjualan', hotkey: '' },
            { title: 'Cek Harga & Stok Lintas Cabang', url: '{{ route('inventory.price_check') }}', group: 'Stok & Obat', hotkey: '' },
            { title: 'Katalog Produk Obat', url: '{{ route('products.index') }}', group: 'Stok & Obat', hotkey: '' },
            { title: 'Upload Ribuan Obat (CSV)', url: '{{ route('products.import') }}', group: 'Stok & Obat', hotkey: '' },
            { title: 'Batch & Expired (FEFO)', url: '{{ route('inventory.batches') }}', group: 'Stok & Obat', hotkey: '' },
            { title: 'Kartu Stok Mutasi', url: '{{ route('inventory.stock_card') }}', group: 'Stok & Obat', hotkey: '' },
            { title: 'Stock Opname Fisik', url: '{{ route('inventory.opname') }}', group: 'Stok & Obat', hotkey: '' },
            { title: 'Penyesuaian Stok', url: '{{ route('inventory.adjustments') }}', group: 'Stok & Obat', hotkey: '' },
            { title: 'Mutasi Antar-Cabang', url: '{{ route('inventory.transfers') }}', group: 'Stok & Obat', hotkey: '' },
            { title: 'Buku Defecta (Kebutuhan)', url: '{{ route('purchasing.defecta') }}', group: 'Pembelian PBF', hotkey: '' },
            { title: 'Cek Supplier PBF Termurah', url: '{{ route('purchasing.price_compare') }}', group: 'Pembelian PBF', hotkey: '' },
            { title: 'Surat Pesanan (PO)', url: '{{ route('purchasing.orders') }}', group: 'Pembelian PBF', hotkey: '' },
            { title: 'Faktur & Penerimaan Barang', url: '{{ route('purchasing.invoices') }}', group: 'Pembelian PBF', hotkey: '' },
            { title: 'Hutang Dagang Supplier (AP)', url: '{{ route('purchasing.payables') }}', group: 'Pembelian PBF', hotkey: '' },
            { title: 'Retur Pembelian PBF', url: '{{ route('purchasing.returns') }}', group: 'Pembelian PBF', hotkey: '' },
            { title: 'Chart of Accounts (COA)', url: '{{ route('accounting.coa') }}', group: 'Keuangan', hotkey: '' },
            { title: 'Jurnal Umum Double-Entry', url: '{{ route('accounting.journals') }}', group: 'Keuangan', hotkey: '' },
            { title: 'Buku Besar (General Ledger)', url: '{{ route('accounting.ledger') }}', group: 'Keuangan', hotkey: '' },
            { title: 'Neraca Saldo (Trial Balance)', url: '{{ route('accounting.trial_balance') }}', group: 'Keuangan', hotkey: '' },
            { title: 'Laporan Arus Kas (Cash Flow)', url: '{{ route('accounting.cash_flow') }}', group: 'Keuangan', hotkey: '' },
            { title: 'Catatan Biaya Operasional', url: '{{ route('accounting.expenses') }}', group: 'Keuangan', hotkey: '' },
            { title: 'Aktiva Tetap & Penyusutan', url: '{{ route('accounting.fixed_assets') }}', group: 'Keuangan', hotkey: '' },
            { title: 'Laporan Harian & Bulanan', url: '{{ route('reports.daily') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Penjualan', url: '{{ route('reports.sales') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Penjualan per Produk', url: '{{ route('reports.product_sales') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Jatuh Tempo 30/60/90 Hari', url: '{{ route('reports.ageing') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Nilai Stok Persediaan', url: '{{ route('reports.inventory') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Laba Rugi & Neraca', url: '{{ route('reports.financial') }}', group: 'Laporan', hotkey: '' },
            { title: 'Penilaian KPI (Khusus Owner)', url: '{{ route('reports.kpi') }}', group: 'Laporan', hotkey: '' },
            { title: 'Target Bulanan & Lomba Cabang', url: '{{ route('targets.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Pengaturan Struk & WA', url: '{{ route('settings.customization', ['tab' => 'struk']) }}', group: 'Pengaturan', hotkey: '' },
            { title: 'Pengaturan Pajak & Payroll', url: '{{ route('settings.customization', ['tab' => 'pajak']) }}', group: 'Pengaturan', hotkey: '' },
            { title: 'Pengaturan QRIS Dinamis', url: '{{ route('settings.customization', ['tab' => 'qris']) }}', group: 'Pengaturan', hotkey: '' },
            { title: 'Pengaturan AI (Groq, Gemini, OpenAI)', url: '{{ route('settings.customization', ['tab' => 'ai']) }}', group: 'Pengaturan', hotkey: '' },
            { title: 'Hak Akses & Kunci Modal', url: '{{ route('settings.access_control') }}', group: 'Pengaturan', hotkey: '' },
            { title: 'Data Supplier (PBF)', url: '{{ route('suppliers.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Pelanggan & Pasien', url: '{{ route('customers.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Dokter & Tenaga Medis', url: '{{ route('doctors.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Apoteker (SIPA)', url: '{{ route('pharmacists.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Master Shift (Maks. 3 Shift)', url: '{{ route('work_shifts.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Outlet Cabang Apotek', url: '{{ route('branches.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Pengguna & Role', url: '{{ route('users.index') }}', group: 'Pengaturan', hotkey: '' },
            { title: 'Absensi Karyawan', url: '{{ route('hr.attendances') }}', group: 'HR', hotkey: '' },
            { title: 'Cuti & Izin Karyawan', url: '{{ route('hr.leaves') }}', group: 'HR', hotkey: '' },
            { title: 'Penggajian Karyawan (Payroll)', url: '{{ route('hr.payroll') }}', group: 'HR', hotkey: '' },
            { title: 'Data Karyawan', url: '{{ route('hr.employees') }}', group: 'HR', hotkey: '' },
            { title: 'Audit Trail Aktivitas', url: '{{ route('audit.index') }}', group: 'Sistem', hotkey: '' },
            { title: 'Stok Awal (Tanpa Faktur)', url: '{{ route('inventory.opening_stock') }}', group: 'Stok & Gudang', hotkey: '' },
            { title: 'Broadcast Promo WhatsApp', url: '{{ route('marketing.vouchers', ['section' => 'broadcast-wa']) }}', group: 'Marketing', hotkey: '' },
            { title: 'Buku Panduan & SOP Lengkap', url: '{{ route('guide.index') }}', group: 'Bantuan', hotkey: '' }
        ],
        get filteredMenus() {
            if (!this.searchQuery) return this.menus.slice(0, 10);
            return this.menus.filter(m => m.title.toLowerCase().includes(this.searchQuery.toLowerCase()) || m.group.toLowerCase().includes(this.searchQuery.toLowerCase()));
        }
    }"
    @fullscreenchange.window="isFullscreen = !!document.fullscreenElement"
    @keydown.window="
        if ((event.ctrlKey || event.metaKey) && event.key === 'k') {
            event.preventDefault();
            commandPalette = !commandPalette;
            if (commandPalette) $nextTick(() => $refs.searchInput.focus());
        }
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'b') {
            event.preventDefault();
            sidebarCollapsed = !sidebarCollapsed;
        }
        @if(!request()->routeIs('sales.pos'))
        if (event.key === 'F1') {
            event.preventDefault();
            shortcutModal = !shortcutModal;
        }
        if (event.key === 'F2') {
            window.location.href = '{{ route('sales.pos') }}';
        }
        @endif
        if (event.key === 'Escape') {
            commandPalette = false;
            shortcutModal = false;
        }
    ">

    <!-- Root App Layout: Guaranteed Full Height, Static Flex Flow (Zero Overlap) -->
    <div class="flex h-screen w-screen overflow-hidden bg-slate-100 print:block print:h-auto print:w-auto print:overflow-visible print:bg-white">
        
        <!-- Desktop Sidebar (Collapsible) -->
        <aside x-show="!sidebarCollapsed"
               style="width: 288px; min-width: 288px;"
               :style="sidebarCollapsed ? 'display: none !important;' : 'width: 288px; min-width: 288px;'"
               class="hidden md:flex print:hidden w-72 h-screen bg-slate-950 text-slate-300 flex-col flex-shrink-0 border-r border-slate-800/80 select-none z-30">
            
            <div class="w-72 flex flex-col h-full flex-shrink-0">
                <!-- 1. Brand Logo Header -->
                <div class="h-14 px-4 flex items-center justify-between border-b border-slate-800/80 bg-slate-950 flex-shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 group">
                        <span class="w-8 h-8 rounded-lg bg-emerald-600/20 text-emerald-400 border border-emerald-500/40 flex items-center justify-center font-bold text-xs tracking-tight shadow-xs group-hover:bg-emerald-600/30 transition-colors">
                            Rx
                        </span>
                        <div class="flex flex-col">
                            <span class="font-bold text-xs tracking-tight text-white leading-tight">APOTEK HUTAMA</span>
                            <span class="text-[9px] text-slate-400 font-medium">Sistem ERP Farmasi</span>
                        </div>
                    </a>
                    <div class="flex items-center space-x-1.5">
                        <span class="text-[9px] font-mono px-1.5 py-0.5 rounded-full bg-slate-800/80 text-slate-400 border border-slate-700/60 font-semibold">
                            v1.0
                        </span>
                        <button type="button" @click="sidebarCollapsed = true" class="p-1 rounded text-slate-400 hover:text-white hover:bg-slate-800 transition-colors" title="Sembunyikan Sidebar (Ctrl + B)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" /></svg>
                        </button>
                    </div>
                </div>

                <!-- 2. Active Branch Badge -->
                <div class="px-4 py-2.5 bg-slate-900/60 border-b border-slate-800/70 flex-shrink-0">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-slate-400 font-medium">Cabang Aktif:</span>
                        <span class="flex items-center text-emerald-400 font-semibold font-mono text-[10px]">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                            ONLINE
                        </span>
                    </div>
                    <div class="text-xs font-semibold text-white truncate mt-0.5 flex items-center justify-between">
                        <span class="truncate">{{ auth()->user()->currentBranch?->name ?? 'Pusat / Semua Cabang' }}</span>
                        @if(auth()->user()->currentBranch)
                            <span class="text-[10px] font-mono px-1.5 py-0.2 rounded bg-slate-800 text-slate-300 border border-slate-700 font-bold">
                                {{ auth()->user()->currentBranch->code }}
                            </span>
                        @endif
                    </div>
                </div>

                <!-- 3. Prominent POS Button -->
                <div class="p-3 pb-2 flex-shrink-0">
                    <a href="{{ route('sales.pos') }}"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs transition-all shadow-sm group">
                        <div class="flex items-center space-x-2">
                            <svg class="w-4 h-4 text-emerald-100 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            <span>Buka Kasir POS Cepat</span>
                        </div>
                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-emerald-800/90 text-emerald-200 border border-emerald-500/50">F2</span>
                    </a>
                </div>

                <!-- 4. Navigation Menu List with Accordion / Dropdown Submenus -->
                <nav class="flex-1 overflow-y-auto px-3 py-2 space-y-1.5 text-xs sidebar-scroll">
                    <!-- Dashboard (Direct Link) -->
                    <div class="mb-1">
                        <a href="{{ route('dashboard') }}"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition-colors font-medium group {{ request()->routeIs('dashboard*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-900/80' }}">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-emerald-500/10 text-emerald-400 group-hover:bg-emerald-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Dashboard</span>
                            </div>
                        </a>
                    </div>

                    <!-- 1. Dropdown Accordion: Penjualan -->
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('sales')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-emerald-500/10 text-emerald-400 group-hover:bg-emerald-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Penjualan</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.sales ? 'rotate-180 text-emerald-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.sales" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('sales.pos') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.pos*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                POS Kasir
                            </a>
                            <a href="{{ route('prescriptions.create') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('prescriptions.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Penjualan Resep
                            </a>
                            <a href="{{ route('sales.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.index') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Daftar Penjualan
                            </a>
                            <a href="{{ route('sales.returns') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.returns*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Retur Penjualan
                            </a>
                            <a href="{{ route('sales.pharmacy_care') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.pharmacy_care*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pelayanan Kefarmasian
                            </a>
                        </div>
                    </div>

                    @php
                        $aclSvc = \App\Modules\User\Services\AccessControlService::class;
                        $aclCurUser = auth()->user();
                        $aclMenuPref = $aclSvc::getMenuMode($aclCurUser);
                    @endphp

                    <!-- 2. Dropdown Accordion: Laporan -->
                    @if($aclSvc::can($aclCurUser, 'reports.sales') || $aclSvc::can($aclCurUser, 'reports.inventory') || $aclSvc::can($aclCurUser, 'reports.regulatory') || $aclSvc::can($aclCurUser, 'reports.kpi'))
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('reports')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-cyan-500/10 text-cyan-400 group-hover:bg-cyan-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Laporan</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.reports ? 'rotate-180 text-cyan-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.reports" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            @if($aclSvc::can($aclCurUser, 'reports.kpi'))
                            <a href="{{ route('reports.kpi') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.kpi*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Penilaian KPI (Owner)
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'reports.sales'))
                            <a href="{{ route('reports.daily') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.daily*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Laporan Harian &amp; Bulanan
                            </a>
                            <a href="{{ route('reports.sales') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.sales*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Laporan Penjualan
                            </a>
                            <a href="{{ route('reports.product_sales') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.product_sales*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Penjualan per Produk
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'reports.regulatory'))
                            <a href="{{ route('reports.ageing') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.ageing*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Jatuh Tempo Hutang &amp; Piutang
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'reports.inventory'))
                            <a href="{{ route('reports.inventory') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.inventory*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Nilai Stok Persediaan
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- 3. Dropdown Accordion: Akuntansi & Keuangan -->
                    @if($aclSvc::can($aclCurUser, 'accounting.expenses') || $aclSvc::can($aclCurUser, 'accounting.reports') || $aclSvc::can($aclCurUser, 'accounting.cash_flow') || $aclSvc::can($aclCurUser, 'accounting.trial_balance') || $aclSvc::can($aclCurUser, 'accounting.journals') || $aclSvc::can($aclCurUser, 'accounting.coa') || $aclSvc::can($aclCurUser, 'accounting.fixed_assets'))
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('accounting')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-emerald-500/10 text-emerald-400 group-hover:bg-emerald-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Akuntansi</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.accounting ? 'rotate-180 text-emerald-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.accounting" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            @if($aclSvc::can($aclCurUser, 'accounting.reports'))
                            <a href="{{ route('accounting.income_statement') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.income_statement') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Laba Rugi
                            </a>
                            <a href="{{ route('accounting.balance_sheet') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.balance_sheet') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Neraca
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'accounting.cash_flow'))
                            <a href="{{ route('accounting.cash_flow') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.cash_flow') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Arus Kas
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'accounting.trial_balance'))
                            <a href="{{ route('accounting.trial_balance') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.trial_balance') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Neraca Saldo
                            </a>
                            <a href="{{ route('accounting.ledger') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.ledger*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Buku Besar
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'accounting.expenses'))
                            <a href="{{ route('accounting.expenses') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.expenses*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Catatan Biaya
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'accounting.journals'))
                            <a href="{{ route('accounting.journals') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.journals*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Jurnal Umum
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'accounting.coa'))
                            <a href="{{ route('accounting.coa') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.coa*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Bagan Akun
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'accounting.fixed_assets'))
                            <a href="{{ route('accounting.fixed_assets') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.fixed_assets*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Aktiva Tetap
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- 2. Dropdown Accordion: Master Produk -->
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('inventory')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-blue-500/10 text-blue-400 group-hover:bg-blue-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Master Produk</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.inventory ? 'rotate-180 text-blue-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.inventory" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('products.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.index', 'products.create', 'products.edit', 'products.import*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Daftar Produk
                            </a>
                            <a href="{{ route('products.pricing') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.pricing*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Manajemen Harga
                            </a>
                            <a href="{{ route('products.min_max') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.min_max*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Rekom Min/Max
                            </a>
                            <a href="{{ route('products.hpp_correction') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.hpp_correction*', 'products.hpp_history*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Koreksi HPP
                            </a>
                            <a href="{{ route('products.consignment') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.consignment*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Konsinyasi
                            </a>
                            <a href="{{ route('products.units') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.units*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Satuan Produk
                            </a>
                            <a href="{{ route('products.categories') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.categories*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Kategori Produk
                            </a>
                            <a href="{{ route('products.margin_categories') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.margin_categories*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Kategori Margin
                            </a>
                            <a href="{{ route('products.classes') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.classes*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Kelas Produk
                            </a>
                        </div>
                    </div>

                    <!-- Dropdown Accordion: Stok & Gudang -->
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('stock')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-cyan-500/10 text-cyan-400 group-hover:bg-cyan-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Stok &amp; Gudang</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.stock ? 'rotate-180 text-cyan-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.stock" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('inventory.opening_stock') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.opening_stock*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Stok Awal (Tanpa Faktur)
                            </a>
                            <a href="{{ route('inventory.batches') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.batches*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Batch &amp; Expired (FEFO)
                            </a>
                            <a href="{{ route('inventory.stock_card') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.stock_card*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Kartu Stok Mutasi
                            </a>
                            <a href="{{ route('inventory.opname') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.opname*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Stok Opname
                            </a>
                            <a href="{{ route('inventory.adjustments') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.adjustments*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Penyesuaian Stok
                            </a>
                            <a href="{{ route('inventory.transfers') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.transfers*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Mutasi Antar-Cabang
                            </a>
                        </div>
                    </div>

                    <!-- 3. Dropdown Accordion: Pembelian (PBF) -->
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('purchasing')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-purple-500/10 text-purple-400 group-hover:bg-purple-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Pembelian (PBF)</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.purchasing ? 'rotate-180 text-purple-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.purchasing" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('purchasing.defecta') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('purchasing.defecta*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Buku Defecta (Kebutuhan)
                            </a>
                            <a href="{{ route('purchasing.orders') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('purchasing.orders*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Surat Pesanan (PO)
                            </a>
                            <a href="{{ route('purchasing.invoices') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('purchasing.invoices*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Faktur & Penerimaan Barang
                            </a>
                            <a href="{{ route('purchasing.payables') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('purchasing.payables*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Hutang Dagang Supplier (AP)
                            </a>
                            <a href="{{ route('purchasing.returns') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('purchasing.returns*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Retur Pembelian (PBF)
                            </a>
                            <a href="{{ route('purchasing.price_compare') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('purchasing.price_compare') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Cek Supplier Termurah
                            </a>
                        </div>
                    </div>

                    <!-- 5. Dropdown Accordion: Master Bisnis -->
                    @if($aclSvc::can($aclCurUser, 'master.contacts') || $aclSvc::can($aclCurUser, 'master.shifts') || $aclSvc::can($aclCurUser, 'master.branches'))
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('master')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-amber-500/10 text-amber-400 group-hover:bg-amber-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Master Bisnis</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.master ? 'rotate-180 text-amber-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.master" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            @if($aclSvc::can($aclCurUser, 'master.contacts'))
                            <a href="{{ route('customers.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('customers.index', 'customers.create') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pelanggan
                            </a>
                            <a href="{{ route('customers.points') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('customers.points*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Poin Pelanggan
                            </a>
                            <a href="{{ route('suppliers.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('suppliers.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Supplier PBF
                            </a>
                            <a href="{{ route('doctors.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('doctors.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Dokter Penulis Resep
                            </a>
                            <a href="{{ route('pharmacists.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('pharmacists.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Apoteker (SIPA)
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'master.shifts'))
                            <a href="{{ route('work_shifts.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('work_shifts.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Master Shift
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'master.branches'))
                            <a href="{{ route('branches.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('branches.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Cabang Apotek
                            </a>
                            <a href="{{ route('targets.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('targets.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Target Bulanan Cabang
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Dropdown Accordion: HR -->
                    @if($aclSvc::can($aclCurUser, 'hr.attendance') || $aclSvc::can($aclCurUser, 'hr.manage'))
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('hr')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-teal-500/10 text-teal-400 group-hover:bg-teal-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">HR</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.hr ? 'rotate-180 text-teal-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.hr" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            @if($aclSvc::can($aclCurUser, 'hr.attendance'))
                            <a href="{{ route('hr.attendances') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('hr.attendances*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Absensi
                            </a>
                            <a href="{{ route('hr.leaves') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('hr.leaves*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Cuti &amp; Izin
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'hr.manage'))
                            <a href="{{ route('hr.payroll') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('hr.payroll*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Penggajian
                            </a>
                            <a href="{{ route('hr.employees') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('hr.employees*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Karyawan
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Dropdown Accordion: Marketing (Dipindah ke Bawah) -->
                    @if($aclSvc::can($aclCurUser, 'marketing.vouchers'))
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('marketing')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-pink-500/10 text-pink-400 group-hover:bg-pink-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Marketing</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.marketing ? 'rotate-180 text-pink-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.marketing" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('marketing.vouchers', ['section' => 'promo-ed']) }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('marketing.vouchers') && request()->query('section') === 'promo-ed' ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Promo Otomatis (ED)
                            </a>
                            <a href="{{ route('marketing.vouchers', ['section' => 'broadcast-wa']) }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('marketing.vouchers') && request()->query('section') === 'broadcast-wa' ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Broadcast WA
                            </a>
                            <a href="{{ route('marketing.vouchers') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('marketing.vouchers*') && !in_array(request()->query('section'), ['promo-ed', 'broadcast-wa'], true) ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Voucher
                            </a>
                        </div>
                    </div>
                    @endif

                    <!-- 7. Dropdown Accordion: Pengaturan (Toko, Pengguna, Hak Akses) -->
                    @if($aclSvc::can($aclCurUser, 'settings.customization') || $aclSvc::can($aclCurUser, 'settings.payment') || $aclSvc::can($aclCurUser, 'settings.integrations') || $aclSvc::can($aclCurUser, 'settings.access_control') || $aclSvc::can($aclCurUser, 'users.manage'))
                    <div class="space-y-0.5 pb-4">
                        <button type="button" @click="toggleSubmenu('settings')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-indigo-500/15 text-indigo-400 group-hover:bg-indigo-500/25">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </span>
                                <span class="font-semibold text-xs">Pengaturan</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.settings ? 'rotate-180 text-indigo-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.settings" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            @if($aclSvc::can($aclCurUser, 'settings.customization'))
                            <a href="{{ route('settings.customization', ['tab' => 'struk']) }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') && request()->query('tab', 'struk') === 'struk' ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pengaturan Struk &amp; WA
                            </a>
                            <a href="{{ route('settings.customization', ['tab' => 'pajak']) }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') && request()->query('tab') === 'pajak' ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pengaturan Pajak &amp; Payroll
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'settings.payment'))
                            <a href="{{ route('settings.customization', ['tab' => 'qris']) }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') && request()->query('tab') === 'qris' ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pengaturan QRIS
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'settings.integrations'))
                            <a href="{{ route('settings.customization', ['tab' => 'ai']) }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') && request()->query('tab') === 'ai' ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pengaturan AI
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'settings.integrations') || $aclCurUser?->is_super_admin || $aclCurUser?->hasPermissionToAccessAllBranches())
                            <a href="{{ route('settings.customization', ['tab' => 'backup']) }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') && request()->query('tab') === 'backup' ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Backup Otomatis
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'users.manage'))
                            <a href="{{ route('users.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('users.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pengguna &amp; Role
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'settings.access_control'))
                            <a href="{{ route('settings.access_control') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.access_control*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Hak Akses &amp; Kunci Modal
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Direct Link: Buku Panduan & SOP -->
                    <div class="pt-1 pb-4">
                        <a href="{{ route('guide.index') }}"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition-colors font-medium group {{ request()->routeIs('guide.index') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-900/80' }}">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-teal-500/15 text-teal-400 group-hover:bg-teal-500/25">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Buku Panduan &amp; SOP</span>
                            </div>
                        </a>
                    </div>
                </nav>

                <!-- Tampilan Menu Switcher: Sederhana vs Lengkap -->
                <div class="px-3.5 py-2 border-t border-slate-800/80 bg-slate-950/90 flex items-center justify-between text-[11px] flex-shrink-0">
                    <span class="text-slate-400">Menu:</span>
                    <form action="{{ route('settings.menu_mode') }}" method="POST" class="inline-flex rounded border border-slate-700 overflow-hidden">
                        @csrf
                        <button type="submit" name="mode" value="simple"
                            class="px-2 py-0.5 font-semibold {{ $aclMenuPref === 'simple' ? 'bg-emerald-600 text-white' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
                            Sederhana
                        </button>
                        <button type="submit" name="mode" value="full"
                            class="px-2 py-0.5 font-semibold {{ $aclMenuPref === 'full' ? 'bg-emerald-600 text-white' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
                            Lengkap
                        </button>
                    </form>
                </div>

                <!-- 5. User Footer Card (Solid Dark, Generous Padding, Clean Layout) -->
                <div class="p-3.5 border-t border-slate-800/80 bg-slate-950 flex items-center justify-between text-xs flex-shrink-0">
                    <div class="flex items-center space-x-3 min-w-0 flex-1">
                        <div class="w-9 h-9 rounded-lg bg-emerald-600/20 text-emerald-400 border border-emerald-500/40 flex items-center justify-center font-bold text-sm uppercase flex-shrink-0 shadow-inner">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-white text-xs truncate leading-snug">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-slate-400 truncate flex items-center mt-0.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 flex-shrink-0"></span>
                                <span>{{ auth()->user()->is_super_admin ? 'Super Admin' : (auth()->user()->roles->first()?->name ?? 'Kasir') }}</span>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="flex-shrink-0 ml-1">
                        @csrf
                        <button type="submit" title="Keluar dari Sistem" 
                            class="p-2 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-900 transition-colors flex items-center justify-center border border-transparent hover:border-slate-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Mobile Drawer Sidebar (Only on small screens when triggered) -->
        <div x-show="mobileSidebar" x-cloak class="fixed inset-0 z-50 md:hidden flex" @click.away="mobileSidebar = false">
            <div class="fixed inset-0 bg-slate-900/60" @click="mobileSidebar = false"></div>
            <div class="relative w-72 max-w-[85%] h-full bg-slate-950 text-slate-300 flex flex-col z-10 shadow-2xl">
                <!-- Mobile Logo Header -->
                <div class="h-14 px-4 flex items-center justify-between border-b border-slate-800 bg-slate-950">
                    <span class="font-bold text-xs text-white">APOTEK HUTAMA</span>
                    <button type="button" @click="mobileSidebar = false" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>
                <!-- Links -->
                <nav class="flex-1 overflow-y-auto p-3 space-y-2 text-xs sidebar-scroll">
                    <a href="{{ route('dashboard') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Dashboard Utama</a>
                    <a href="{{ route('sales.pos') }}" class="block py-2 px-2.5 rounded-lg font-bold text-emerald-400 bg-slate-900">Kasir POS (F2)</a>
                    <a href="{{ route('sales.index') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Daftar Transaksi</a>
                    <a href="{{ route('prescriptions.create') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Penjualan Resep</a>
                    <a href="{{ route('products.index') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Katalog Obat</a>
                    <a href="{{ route('inventory.batches') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Batch & Expired</a>
                    <a href="{{ route('purchasing.orders') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Surat Pesanan (PO)</a>
                    <a href="{{ route('accounting.expenses') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Pengeluaran Operasional</a>
                    <a href="{{ route('reports.daily') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Laporan Harian &amp; Bulanan</a>
                    <a href="{{ route('reports.sales') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Laporan Penjualan</a>
                </nav>
            </div>
        </div>

        <!-- Main Content Canvas (Strictly right beside desktop sidebar) -->
        <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden bg-slate-50 print:h-auto print:overflow-visible print:bg-white">
            <!-- Topbar Header -->
            <header class="h-14 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between flex-shrink-0 shadow-2xs z-10 print:hidden">
                <!-- Left: Hamburger (Mobile) & Breadcrumbs -->
                <div class="flex items-center space-x-2.5">
                    <!-- Mobile Hamburger -->
                    <button type="button" @click="mobileSidebar = true" class="p-1.5 rounded-md text-slate-500 hover:text-slate-800 hover:bg-slate-100 md:hidden">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>

                    <!-- Desktop Sidebar Toggle Button (Hide / Show) with Clear Label -->
                    <button type="button" @click="sidebarCollapsed = !sidebarCollapsed" 
                        class="hidden md:inline-flex items-center space-x-1.5 px-2.5 py-1.5 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition-colors shadow-2xs cursor-pointer"
                        :title="sidebarCollapsed ? 'Tampilkan Sidebar Menu (Ctrl + B)' : 'Sembunyikan Sidebar Menu (Ctrl + B)'">
                        <svg class="w-4 h-4 text-slate-600 transition-transform duration-200" :class="sidebarCollapsed ? 'rotate-180 text-emerald-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16"></path>
                        </svg>
                        <span class="text-[11px]" x-text="sidebarCollapsed ? 'Buka Menu' : 'Sembunyikan Menu'"></span>
                    </button>

                    <!-- Quick Command Search Trigger -->
                    <button type="button" @click="commandPalette = true; $nextTick(() => $refs.searchInput.focus())"
                        class="hidden lg:flex items-center px-3 py-1.5 rounded-md bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-400 hover:text-slate-600 text-xs transition-colors w-56 justify-between ml-2">
                        <div class="flex items-center">
                            <svg class="w-3.5 h-3.5 mr-2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            <span>Cari menu cepat...</span>
                        </div>
                        <kbd class="font-mono text-[10px] px-1 py-0.2 rounded bg-white border border-slate-200 text-slate-500 shadow-2xs">Ctrl K</kbd>
                    </button>
                </div>

                <!-- Right: Branch Selector, Shift Status & Shortcuts -->
                <div class="flex items-center space-x-2.5 sm:space-x-3">
                    <!-- HR Absensi Quick Link -->
                    <a href="{{ route('hr.attendances') }}" 
                        class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-medium border border-slate-200 hover:border-slate-300 transition-colors bg-slate-50 shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>
                        <span class="text-slate-700 font-semibold">Absensi Karyawan</span>
                    </a>

                    <!-- Branch Switcher Dropdown (If Multi-Branch) -->
                    @if(isset($availableBranches) && $availableBranches->count() > 1)
                        <form action="{{ route('switch.branch') }}" method="POST" class="flex items-center">
                            @csrf
                            <div class="relative">
                                <select id="top_branch_id" name="branch_id" onchange="this.form.submit()" 
                                    class="text-xs bg-white hover:bg-slate-50 border border-slate-300 rounded-md pl-2.5 pr-6 py-1.5 font-semibold text-slate-800 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors cursor-pointer appearance-none shadow-2xs">
                                    @foreach($availableBranches as $b)
                                        <option value="{{ $b->id }}" {{ (auth()->user()->current_branch_id === $b->id) ? 'selected' : '' }}>
                                            📍 {{ $b->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-1.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </div>
                            </div>
                        </form>
                    @endif

                    <!-- Dark / Light Mode Toggle -->
                    <button type="button" @click="toggleDarkMode()" :title="darkMode ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                        class="inline-flex items-center space-x-1.5 px-2.5 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors shadow-2xs cursor-pointer">
                        <template x-if="!darkMode">
                            <div class="flex items-center space-x-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                                <span class="hidden md:inline">Mode Gelap</span>
                            </div>
                        </template>
                        <template x-if="darkMode">
                            <div class="flex items-center space-x-1.5 text-amber-400 font-semibold">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span class="hidden md:inline">Mode Terang</span>
                            </div>
                        </template>
                    </button>

                    <!-- Fullscreen Toggle Button -->
                    <button type="button" @click="toggleFullscreen()" title="Beralih Layar Penuh (Fullscreen)"
                        class="inline-flex items-center space-x-1.5 px-2.5 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors shadow-2xs">
                        <template x-if="!isFullscreen">
                            <div class="flex items-center space-x-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path></svg>
                                <span class="hidden md:inline">Layar Penuh</span>
                            </div>
                        </template>
                        <template x-if="isFullscreen">
                            <div class="flex items-center space-x-1.5 text-emerald-600 font-semibold">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                <span class="hidden md:inline">Keluar Penuh</span>
                            </div>
                        </template>
                    </button>

                    <!-- Tutorial / Panduan Button -->
                    <button type="button" @click="startTutorial()" title="Panduan & Tutorial Interaktif Sistem"
                        class="inline-flex items-center space-x-1.5 px-2.5 py-1.5 rounded-md border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span>Panduan</span>
                    </button>

                    <!-- Shortcuts Help Button -->
                    <button type="button" @click="shortcutModal = true" title="Daftar Shortcut Keyboard (F1)"
                        class="hidden sm:inline-flex items-center px-2.5 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium transition-colors shadow-2xs">
                        <span class="font-mono text-[10px] text-slate-500 bg-slate-100 px-1 py-0.2 rounded border border-slate-200 mr-1.5">F1</span>
                        <span>Shortcut</span>
                    </button>
                </div>
            </header>

            <!-- Dynamic Body Content -->
            <main class="flex-1 min-h-0 {{ request()->routeIs('sales.pos') ? 'flex flex-col overflow-hidden p-2.5' : 'overflow-y-auto p-4 sm:p-6 lg:p-7' }} print:overflow-visible print:p-0">
                <!-- Toast Notifications -->
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                        class="mb-5 p-3.5 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-900 text-xs font-medium flex items-center justify-between shadow-2xs transition-all">
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-2.5 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900 ml-4 font-bold">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)"
                        class="mb-5 p-3.5 rounded-lg border border-rose-300 bg-rose-50 text-rose-900 text-xs font-medium flex items-center justify-between shadow-2xs transition-all">
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-2.5 text-rose-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" @click="show = false" class="text-rose-700 hover:text-rose-900 ml-4 font-bold">&times;</button>
                    </div>
                @endif

                @if($errors->any())
                    <div x-data="{ show: true }" x-show="show"
                        class="mb-5 p-3.5 rounded-lg border border-rose-300 bg-rose-50 text-rose-900 text-xs font-medium flex items-start justify-between shadow-2xs transition-all">
                        <div class="flex items-start">
                            <svg class="w-4 h-4 mr-2.5 mt-0.5 text-rose-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                            <div>
                                <div class="font-bold mb-1">Terdapat kesalahan pengisian formulir:</div>
                                <ul class="list-disc pl-4 space-y-0.5 text-[11px] text-rose-800">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <button type="button" @click="show = false" class="text-rose-700 hover:text-rose-900 ml-4 font-bold">&times;</button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.layout.command-palette')
    @include('partials.layout.shortcut-modal')
    @include('partials.layout.tutorial-modal')

    <script>
        (function () {
            let activeDropdown = null;
            let activeCleanup = null;

            function closeActiveDropdown() {
                if (activeDropdown) {
                    activeDropdown.remove();
                    activeDropdown = null;
                }
                if (activeCleanup) {
                    activeCleanup();
                    activeCleanup = null;
                }
            }

            function shouldEnhance(select) {
                if (!select || select.dataset.ssEnhanced === '1') return false;
                if (select.hasAttribute('data-no-search') || select.multiple) return false;
                if (select.id === 'top_branch_id') return false;
                return select.hasAttribute('data-searchable') || select.options.length > 8;
            }

            function enhanceSelect(select) {
                if (!shouldEnhance(select)) return;
                select.dataset.ssEnhanced = '1';

                const wrap = document.createElement('div');
                wrap.className = 'ss-wrap';

                select.parentNode.insertBefore(wrap, select);
                wrap.appendChild(select);
                select.classList.add('ss-native-hidden');
                select.tabIndex = -1;

                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'ss-trigger';

                const textSpan = document.createElement('span');
                textSpan.className = 'ss-trigger-text';

                const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                chevron.setAttribute('viewBox', '0 0 20 20');
                chevron.setAttribute('fill', 'currentColor');
                chevron.setAttribute('style', 'width:14px;height:14px;flex-shrink:0;color:#64748b;');
                chevron.innerHTML = '<path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />';

                trigger.appendChild(textSpan);
                trigger.appendChild(chevron);
                wrap.appendChild(trigger);

                let cachedOpts = null;
                function getCachedOpts() {
                    if (cachedOpts) return cachedOpts;
                    const arr = [];
                    const raw = select.options;
                    for (let i = 0; i < raw.length; i++) {
                        const o = raw[i];
                        const txt = (o.textContent || '').trim();
                        arr.push({
                            value: o.value,
                            text: txt,
                            lower: txt.toLowerCase(),
                            disabled: o.disabled,
                            priceTier: o.dataset.priceTier || '',
                            priceLabel: o.dataset.priceLabel || ''
                        });
                    }
                    cachedOpts = arr;
                    return arr;
                }

                function syncLabel() {
                    const opt = select.options[select.selectedIndex];
                    if (opt && opt.value !== '') {
                        textSpan.textContent = opt.textContent.trim();
                        textSpan.classList.remove('ss-trigger-placeholder');
                    } else if (opt) {
                        textSpan.textContent = opt.textContent.trim();
                        textSpan.classList.add('ss-trigger-placeholder');
                    } else {
                        textSpan.textContent = '-- Pilih --';
                        textSpan.classList.add('ss-trigger-placeholder');
                    }
                }

                syncLabel();
                select.addEventListener('change', syncLabel);

                // Sync if Alpine/JS updates options or value asynchronously
                const optObserver = new MutationObserver(() => {
                    cachedOpts = null;
                    requestAnimationFrame(syncLabel);
                });
                optObserver.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['value', 'disabled', 'data-price-tier', 'data-price-label'] });

                trigger.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (activeDropdown && activeDropdown.dataset.ownerId === (select.dataset.ssId || '')) {
                        closeActiveDropdown();
                        return;
                    }
                    closeActiveDropdown();

                    const uid = select.dataset.ssId || ('ss_' + Math.random().toString(36).slice(2));
                    select.dataset.ssId = uid;

                    const dropdown = document.createElement('div');
                    dropdown.className = 'ss-dropdown';
                    dropdown.dataset.ownerId = uid;

                    const searchBox = document.createElement('div');
                    searchBox.className = 'ss-search-box';

                    const searchInput = document.createElement('input');
                    searchInput.type = 'text';
                    searchInput.className = 'ss-search-input';
                    searchInput.placeholder = 'Ketik nama produk / kata kunci...';
                    searchBox.appendChild(searchInput);

                    const listEl = document.createElement('div');
                    listEl.className = 'ss-list';

                    dropdown.appendChild(searchBox);
                    dropdown.appendChild(listEl);
                    document.body.appendChild(dropdown);
                    activeDropdown = dropdown;

                    function positionDropdown() {
                        const rect = trigger.getBoundingClientRect();
                        const width = Math.max(rect.width, 280);
                        const spaceBelow = window.innerHeight - rect.bottom;
                        const maxH = 295;
                        dropdown.style.width = Math.min(width, window.innerWidth - 16) + 'px';
                        dropdown.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8)) + 'px';
                        if (spaceBelow < maxH && rect.top > maxH) {
                            dropdown.style.top = 'auto';
                            dropdown.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
                        } else {
                            dropdown.style.bottom = 'auto';
                            dropdown.style.top = (rect.bottom + 4) + 'px';
                        }
                    }

                    positionDropdown();

                    let highlightIdx = -1;
                    let renderedItems = [];

                    function renderList(query) {
                        const tokens = (query || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
                        const opts = getCachedOpts();
                        const matches = [];

                        for (let i = 0; i < opts.length; i++) {
                            const o = opts[i];
                            let ok = true;
                            for (let t = 0; t < tokens.length; t++) {
                                if (!o.lower.includes(tokens[t])) { ok = false; break; }
                            }
                            if (ok) {
                                matches.push({
                                    value: o.value,
                                    text: o.text,
                                    selected: o.value === select.value,
                                    disabled: o.disabled,
                                    priceTier: o.priceTier,
                                    priceLabel: o.priceLabel
                                });
                                if (matches.length >= 60) break;
                            }
                        }

                        listEl.innerHTML = '';
                        renderedItems = [];
                        highlightIdx = -1;

                        if (matches.length === 0) {
                            const empty = document.createElement('div');
                            empty.className = 'ss-empty';
                            empty.textContent = 'Tidak ditemukan hasil untuk "' + query + '"';
                            listEl.appendChild(empty);
                            return;
                        }

                        matches.forEach((m, idx) => {
                            const item = document.createElement('div');
                            item.className = 'ss-item' + (m.selected ? ' is-selected' : '');
                            if (m.priceLabel) {
                                item.style.display = 'flex';
                                item.style.alignItems = 'center';
                                item.style.justifyContent = 'space-between';
                                item.style.gap = '0.5rem';

                                const nameSpan = document.createElement('span');
                                nameSpan.textContent = m.text;
                                item.appendChild(nameSpan);

                                const badge = document.createElement('span');
                                badge.textContent = m.priceLabel;
                                badge.style.fontSize = '10px';
                                badge.style.fontWeight = '700';
                                badge.style.padding = '2px 6px';
                                badge.style.borderRadius = '9999px';
                                badge.style.whiteSpace = 'nowrap';

                                if (m.priceTier === 'cheapest') {
                                    badge.style.background = '#ecfdf5';
                                    badge.style.color = '#047857';
                                    badge.style.border = '1px solid #a7f3d0';
                                    if (!m.selected) {
                                        item.style.background = '#f0fdf4';
                                    }
                                } else if (m.priceTier === 'expensive') {
                                    badge.style.background = '#fff1f2';
                                    badge.style.color = '#be123c';
                                    badge.style.border = '1px solid #fecdd3';
                                    if (!m.selected) {
                                        item.style.background = '#fff1f2';
                                    }
                                } else {
                                    badge.style.background = '#f1f5f9';
                                    badge.style.color = '#475569';
                                    badge.style.border = '1px solid #cbd5e1';
                                }
                                item.appendChild(badge);
                            } else {
                                item.textContent = m.text;
                            }
                            if (!m.disabled) {
                                item.addEventListener('click', function () {
                                    select.value = m.value;
                                    select.dispatchEvent(new Event('input', { bubbles: true }));
                                    select.dispatchEvent(new Event('change', { bubbles: true }));
                                    syncLabel();
                                    closeActiveDropdown();
                                    trigger.focus();
                                });
                            } else {
                                item.style.opacity = '0.5';
                                item.style.cursor = 'not-allowed';
                            }
                            listEl.appendChild(item);
                            renderedItems.push({ el: item, data: m });
                        });
                    }

                    renderList('');
                    searchInput.focus();

                    searchInput.addEventListener('input', function () {
                        renderList(this.value);
                    });

                    searchInput.addEventListener('keydown', function (ev) {
                        if (ev.key === 'Escape') {
                            ev.preventDefault();
                            closeActiveDropdown();
                            trigger.focus();
                        } else if (ev.key === 'ArrowDown') {
                            ev.preventDefault();
                            if (renderedItems.length > 0) {
                                highlightIdx = Math.min(renderedItems.length - 1, highlightIdx + 1);
                                renderedItems.forEach((r, i) => r.el.classList.toggle('is-highlighted', i === highlightIdx));
                                renderedItems[highlightIdx].el.scrollIntoView({ block: 'nearest' });
                            }
                        } else if (ev.key === 'ArrowUp') {
                            ev.preventDefault();
                            if (renderedItems.length > 0) {
                                highlightIdx = Math.max(0, highlightIdx - 1);
                                renderedItems.forEach((r, i) => r.el.classList.toggle('is-highlighted', i === highlightIdx));
                                renderedItems[highlightIdx].el.scrollIntoView({ block: 'nearest' });
                            }
                        } else if (ev.key === 'Enter') {
                            ev.preventDefault();
                            const target = highlightIdx >= 0 ? renderedItems[highlightIdx] : renderedItems[0];
                            if (target && !target.data.disabled) {
                                target.el.click();
                            }
                        }
                    });

                    const onDocClick = (ev) => {
                        if (!dropdown.contains(ev.target) && !trigger.contains(ev.target)) {
                            closeActiveDropdown();
                        }
                    };
                    const onScrollOrResize = (ev) => {
                        if (ev.type === 'scroll' && dropdown.contains(ev.target)) return;
                        positionDropdown();
                    };

                    document.addEventListener('click', onDocClick);
                    window.addEventListener('resize', onScrollOrResize);
                    window.addEventListener('scroll', onScrollOrResize, true);

                    activeCleanup = function () {
                        document.removeEventListener('click', onDocClick);
                        window.removeEventListener('resize', onScrollOrResize);
                        window.removeEventListener('scroll', onScrollOrResize, true);
                    };
                });
            }

            function scanAndEnhance(root) {
                if (!root || !root.querySelectorAll) return;
                root.querySelectorAll('select').forEach(enhanceSelect);
            }

            document.addEventListener('DOMContentLoaded', function () {
                scanAndEnhance(document);
                const observer = new MutationObserver(function (mutations) {
                    for (let i = 0; i < mutations.length; i++) {
                        const m = mutations[i];
                        if (m.type === 'childList') {
                            if (m.target && m.target.tagName === 'SELECT') {
                                enhanceSelect(m.target);
                            }
                            m.addedNodes.forEach(function (node) {
                                if (node.nodeType === 1) {
                                    if (node.tagName === 'SELECT') enhanceSelect(node);
                                    else scanAndEnhance(node);
                                }
                            });
                        }
                    }
                });
                observer.observe(document.body, { childList: true, subtree: true });
            });
        })();
    </script>

    <!-- Global Sleek Confirmation Modal -->
    <div id="apotek-confirm-modal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-slate-950/60 backdrop-blur-[1px]">
        <div id="apotek-confirm-dialog" class="bg-white rounded-2xl max-w-sm w-full border border-slate-200 shadow-2xl overflow-hidden transform transition-all">
            <div class="p-5 flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="apotek-confirm-title" class="text-sm font-bold text-slate-900">Konfirmasi Aksi</h3>
                    <p id="apotek-confirm-message" class="text-xs text-slate-600 mt-1 leading-relaxed"></p>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2 text-xs">
                <button type="button" id="apotek-confirm-cancel"
                    class="px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer transition">
                    Batal
                </button>
                <button type="button" id="apotek-confirm-ok"
                    class="px-4 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer transition shadow-xs">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('apotek-confirm-modal');
            const titleEl = document.getElementById('apotek-confirm-title');
            const msgEl = document.getElementById('apotek-confirm-message');
            const okBtn = document.getElementById('apotek-confirm-ok');
            const cancelBtn = document.getElementById('apotek-confirm-cancel');
            if (!modal || !okBtn || !cancelBtn) return;

            let activeResolve = null;

            function closeConfirm(result) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                if (activeResolve) {
                    const resolve = activeResolve;
                    activeResolve = null;
                    resolve(result);
                }
            }

            window.apotekConfirm = function (message, opts) {
                opts = opts || {};
                const isDelete = /hapus|delete/i.test(String(message || ''));
                titleEl.textContent = opts.title || (isDelete ? 'Konfirmasi Hapus' : 'Konfirmasi Aksi');
                msgEl.textContent = message || 'Apakah Anda yakin ingin melanjutkan?';
                okBtn.textContent = opts.confirmText || (isDelete ? 'Ya, Hapus' : 'Ya, Lanjutkan');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => okBtn.focus(), 20);
                return new Promise((resolve) => { activeResolve = resolve; });
            };

            okBtn.addEventListener('click', () => closeConfirm(true));
            cancelBtn.addEventListener('click', () => closeConfirm(false));
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeConfirm(false);
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeConfirm(false);
                }
            });

            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;
                if (form.dataset.apotekConfirmed === '1') {
                    delete form.dataset.apotekConfirmed;
                    return;
                }

                let confirmMsg = form.getAttribute('data-confirm');
                if (!confirmMsg) {
                    const inlineOnsubmit = form.getAttribute('onsubmit') || '';
                    const match = inlineOnsubmit.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/);
                    if (match) {
                        confirmMsg = match[2];
                    }
                }

                if (!confirmMsg) return;

                e.preventDefault();
                e.stopImmediatePropagation();

                window.apotekConfirm(confirmMsg).then((confirmed) => {
                    if (confirmed) {
                        form.dataset.apotekConfirmed = '1';
                        HTMLFormElement.prototype.submit.call(form);
                    }
                });
            }, true);
        })();
    </script>

</body>
</html>
