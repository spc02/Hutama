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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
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
            inventory: {{ request()->routeIs('products.*', 'inventory.*') ? 'true' : 'false' }},
            purchasing: {{ request()->routeIs('purchasing.*') ? 'true' : 'false' }},
            accounting: {{ request()->routeIs('accounting.*') ? 'true' : 'false' }},
            master: {{ request()->routeIs('suppliers.*', 'customers.*', 'doctors.*', 'pharmacists.*', 'branches.*', 'users.*') ? 'true' : 'false' }},
            reports: {{ request()->routeIs('reports.*', 'audit.*') ? 'true' : 'false' }},
            settings: {{ request()->routeIs('settings.*') ? 'true' : 'false' }}
        },
        toggleSubmenu(menu) {
            this.openSubmenu[menu] = !this.openSubmenu[menu];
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
            { title: 'Penjualan Resep Dokter', url: '{{ route('prescriptions.index') }}', group: 'Penjualan', hotkey: '' },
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
            { title: 'Laporan Rekap Penjualan', url: '{{ route('reports.sales') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Regulasi BPOM / SIPNAP', url: '{{ route('reports.regulatory') }}', group: 'Laporan', hotkey: '' },
            { title: 'Jatuh Tempo 30/60/90 Hari', url: '{{ route('reports.ageing') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Persediaan & Nilai Stok', url: '{{ route('reports.inventory') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Laba Rugi & Neraca', url: '{{ route('reports.financial') }}', group: 'Laporan', hotkey: '' },
            { title: 'Laporan Pendapatan & Unit Cost', url: '{{ route('reports.revenue') }}', group: 'Laporan', hotkey: '' },
            { title: 'Target Bulanan & Lomba Cabang', url: '{{ route('targets.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Kustomisasi Struk, QRIS & WA', url: '{{ route('settings.customization') }}', group: 'Master Data', hotkey: '' },
            { title: 'Setting API AI (Groq, Gemini, OpenAI)', url: '{{ route('settings.customization') }}#ai-pool', group: 'Sistem', hotkey: '' },
            { title: 'Pusat Hak Akses & Kunci Modal', url: '{{ route('settings.access_control') }}', group: 'Sistem', hotkey: '' },
            { title: 'Data Supplier (PBF)', url: '{{ route('suppliers.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Pelanggan & Pasien', url: '{{ route('customers.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Dokter & Tenaga Medis', url: '{{ route('doctors.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Apoteker (SIPA)', url: '{{ route('pharmacists.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Outlet Cabang Apotek', url: '{{ route('branches.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Pengguna & Hak Akses', url: '{{ route('users.index') }}', group: 'Master Data', hotkey: '' },
            { title: 'Audit Trail Aktivitas', url: '{{ route('audit.index') }}', group: 'Sistem', hotkey: '' }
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
        if (event.key === 'F1') {
            event.preventDefault();
            shortcutModal = !shortcutModal;
        }
        if (event.key === 'F2') {
            window.location.href = '{{ route('sales.pos') }}';
        }
        if (event.key === 'Escape') {
            commandPalette = false;
            shortcutModal = false;
        }
    ">

    <!-- Root App Layout: Guaranteed Full Height, Static Flex Flow (Zero Overlap) -->
    <div class="flex h-screen w-screen overflow-hidden bg-slate-100">
        
        <!-- Desktop Sidebar (Collapsible) -->
        <aside x-show="!sidebarCollapsed"
               x-cloak
               :style="sidebarCollapsed ? 'display: none !important;' : ''"
               class="hidden md:flex w-72 h-screen bg-slate-950 text-slate-300 flex-col flex-shrink-0 border-r border-slate-800/80 select-none z-30 transition-all duration-200">
            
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
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>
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
                    <!-- Dashboard Dropdown Accordion -->
                    <div class="space-y-0.5 mb-1">
                        <button type="button" @click="toggleSubmenu('dashboard')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition-colors font-medium group {{ request()->routeIs('dashboard*') ? 'bg-emerald-500/10 text-emerald-400 font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-900/80' }}">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-emerald-500/10 text-emerald-400 group-hover:bg-emerald-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Dashboard</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.dashboard ? 'rotate-180 text-emerald-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.dashboard" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('dashboard') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('dashboard') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Dashboard Operasional
                            </a>
                            <a href="{{ route('dashboard.charts') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('dashboard.charts') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Dashboard Grafik
                            </a>
                            <a href="{{ route('dashboard.ai') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('dashboard.ai') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Dashboard AI
                            </a>
                        </div>
                    </div>

                    <!-- 1. Dropdown Accordion: Penjualan & Kasir -->
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('sales')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-emerald-500/10 text-emerald-400 group-hover:bg-emerald-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Penjualan & Kasir</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.sales ? 'rotate-180 text-emerald-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.sales" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('sales.pos') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.pos*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Point of Sale (POS)
                            </a>
                            <a href="{{ route('sales.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.index') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Daftar Transaksi Penjualan
                            </a>
                            <a href="{{ route('prescriptions.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('prescriptions.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Resep & Dispensing Obat
                            </a>
                            <a href="{{ route('shifts.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('shifts.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Shift Kasir & Tutup Buku
                            </a>
                            <a href="{{ route('sales.returns') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.returns*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Retur Penjualan Pasien
                            </a>
                            <a href="{{ route('sales.receivables') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.receivables*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Piutang Pelanggan
                            </a>
                            <a href="{{ route('sales.missed') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('sales.missed*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Catatan Obat Kosong
                            </a>
                            <a href="{{ route('marketing.vouchers') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('marketing.vouchers*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Promo Voucher &amp; WA
                            </a>
                        </div>
                    </div>

                    <!-- 2. Dropdown Accordion: Produk & Persediaan -->
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('inventory')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-blue-500/10 text-blue-400 group-hover:bg-blue-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Produk & Persediaan</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.inventory ? 'rotate-180 text-blue-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.inventory" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('inventory.price_check') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.price_check') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Cek Harga &amp; Stok Cabang
                            </a>
                            <a href="{{ route('products.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.index', 'products.create', 'products.edit') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Katalog Produk Obat
                            </a>
                            <a href="{{ route('products.import') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('products.import*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Upload Ribuan Obat (CSV)
                            </a>
                            <a href="{{ route('inventory.batches') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.batches*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Batch & Expired (FEFO)
                            </a>
                            <a href="{{ route('inventory.stock_card') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.stock_card*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Kartu Stok Mutasi
                            </a>
                            <a href="{{ route('inventory.opname') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('inventory.opname*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Stock Opname Fisik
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
                            <a href="{{ route('purchasing.price_compare') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('purchasing.price_compare') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Cek Supplier Termurah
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
                        </div>
                    </div>

                    <!-- 4. Dropdown Accordion: Keuangan & Akuntansi -->
                    @php
                        $aclSvc = \App\Modules\User\Services\AccessControlService::class;
                        $aclCurUser = auth()->user();
                        $aclMenuPref = $aclSvc::getMenuMode($aclCurUser);
                    @endphp
                    @if($aclSvc::can($aclCurUser, 'accounting.view') && $aclMenuPref === 'full')
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('accounting')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-emerald-500/10 text-emerald-400 group-hover:bg-emerald-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Keuangan & Buku Besar</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.accounting ? 'rotate-180 text-emerald-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.accounting" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            <a href="{{ route('accounting.coa') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.coa*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Bagan Akun (COA)
                            </a>
                            <a href="{{ route('accounting.journals') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.journals*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Jurnal Double-Entry
                            </a>
                            <a href="{{ route('accounting.ledger') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.ledger*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Buku Besar (Ledger)
                            </a>
                            <a href="{{ route('accounting.trial_balance') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.trial_balance') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Neraca Saldo
                            </a>
                            <a href="{{ route('accounting.cash_flow') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.cash_flow') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Laporan Arus Kas
                            </a>
                            <a href="{{ route('accounting.expenses') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.expenses*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Catatan Biaya Operasional
                            </a>
                            <a href="{{ route('accounting.fixed_assets') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('accounting.fixed_assets*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Aktiva Tetap &amp; Penyusutan
                            </a>
                        </div>
                    </div>
                    @endif

                    <!-- 5. Dropdown Accordion: Master Bisnis & Kontak -->
                    @if($aclSvc::can($aclCurUser, 'master.contacts') || $aclSvc::can($aclCurUser, 'master.branches') || $aclSvc::can($aclCurUser, 'users.manage') || $aclSvc::can($aclCurUser, 'settings.customization') || $aclSvc::can($aclCurUser, 'settings.access_control'))
                    <div class="space-y-0.5">
                        <button type="button" @click="toggleSubmenu('master')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-amber-500/10 text-amber-400 group-hover:bg-amber-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Master Bisnis & Kontak</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.master ? 'rotate-180 text-amber-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.master" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            @if($aclSvc::can($aclCurUser, 'master.contacts'))
                            <a href="{{ route('suppliers.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('suppliers.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Supplier PBF
                            </a>
                            <a href="{{ route('customers.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('customers.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pelanggan & Pasien
                            </a>
                            <a href="{{ route('doctors.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('doctors.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Dokter Penulis Resep
                            </a>
                            <a href="{{ route('pharmacists.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('pharmacists.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Apoteker (SIPA)
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'master.branches') && $aclMenuPref === 'full')
                            <a href="{{ route('branches.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('branches.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Cabang Apotek
                            </a>
                            <a href="{{ route('targets.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('targets.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Target Bulanan Cabang
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'users.manage') && $aclMenuPref === 'full')
                            <a href="{{ route('users.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('users.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Pengguna & Role
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'settings.integrations'))
                            <a href="{{ route('settings.customization') }}#ai-pool" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Setting API AI (Multi-Key)
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'settings.customization') && $aclMenuPref === 'full')
                            <a href="{{ route('settings.customization') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Kustomisasi Struk &amp; WA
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

                    <!-- 6. Dropdown Accordion: Laporan & Audit -->
                    @if($aclSvc::can($aclCurUser, 'reports.sales') || $aclSvc::can($aclCurUser, 'reports.kpi') || $aclSvc::can($aclCurUser, 'reports.inventory') || $aclSvc::can($aclCurUser, 'reports.financial') || $aclSvc::can($aclCurUser, 'reports.regulatory') || $aclSvc::can($aclCurUser, 'audit.view'))
                    <div class="space-y-0.5 pb-4">
                        <button type="button" @click="toggleSubmenu('reports')" 
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-900/80 transition-colors font-medium group">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1 rounded-md bg-cyan-500/10 text-cyan-400 group-hover:bg-cyan-500/20">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                </span>
                                <span class="font-semibold text-xs">Laporan & Audit</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="openSubmenu.reports ? 'rotate-180 text-cyan-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openSubmenu.reports" x-cloak class="ml-4 pl-2.5 border-l border-slate-800 space-y-0.5 mt-0.5">
                            @if($aclSvc::can($aclCurUser, 'reports.sales'))
                            <a href="{{ route('reports.sales') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.sales*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Rekap Penjualan
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'reports.kpi') && $aclMenuPref === 'full')
                            <a href="{{ route('reports.kpi') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.kpi*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Penilaian KPI (Owner)
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'reports.inventory') && $aclMenuPref === 'full')
                            <a href="{{ route('reports.inventory') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.inventory*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Nilai Stok Persediaan
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'reports.financial') && $aclMenuPref === 'full')
                            <a href="{{ route('reports.financial') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.financial*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Laba Rugi & Neraca
                            </a>
                            <a href="{{ route('reports.revenue') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.revenue*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Laporan Pendapatan (Unit Cost)
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'reports.regulatory'))
                            <a href="{{ route('reports.regulatory') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.regulatory*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Regulasi BPOM / SIPNAP
                            </a>
                            <a href="{{ route('reports.ageing') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('reports.ageing*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Jatuh Tempo 30/60/90 Hari
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'audit.view') && $aclMenuPref === 'full')
                            <a href="{{ route('audit.index') }}" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('audit.*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Audit Trail & Log
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- 7. Dropdown Accordion: Pengaturan (Setting AI & Setting Struk) -->
                    @if($aclSvc::can($aclCurUser, 'settings.customization') || $aclSvc::can($aclCurUser, 'settings.access_control'))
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
                            @if($aclSvc::can($aclCurUser, 'settings.integrations'))
                            <a href="{{ route('settings.customization') }}#ai-pool" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') ? 'bg-emerald-500/15 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Setting API AI
                            </a>
                            @endif
                            @if($aclSvc::can($aclCurUser, 'settings.customization'))
                            <a href="{{ route('settings.customization') }}#struk" class="flex items-center px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.customization*') ? 'text-slate-300 hover:text-white hover:bg-slate-900/50' : 'text-slate-400 hover:text-white hover:bg-slate-900/50' }}">
                                Setting Struk &amp; WA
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
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 flex-shrink-0 animate-pulse"></span>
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
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="mobileSidebar = false"></div>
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
                    <a href="{{ route('prescriptions.index') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Resep Dokter</a>
                    <a href="{{ route('products.index') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Katalog Obat</a>
                    <a href="{{ route('inventory.batches') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Batch & Expired</a>
                    <a href="{{ route('purchasing.orders') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Surat Pesanan (PO)</a>
                    <a href="{{ route('reports.sales') }}" class="block py-2 px-2.5 rounded-lg hover:bg-slate-900">Laporan Penjualan</a>
                </nav>
            </div>
        </div>

        <!-- Main Content Canvas (Strictly right beside desktop sidebar) -->
        <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden bg-slate-50">
            <!-- Topbar Header -->
            <header class="h-14 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between flex-shrink-0 shadow-2xs z-10">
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

                    <!-- Breadcrumbs -->
                    <div class="hidden sm:flex items-center space-x-2 text-xs text-slate-500 font-medium">
                        <span class="text-slate-400">ERP Apotek</span>
                        <span class="text-slate-300">/</span>
                        <span class="text-slate-800 font-semibold">@yield('title', 'Halaman')</span>
                    </div>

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
                    <!-- Cashier Shift Badge Link -->
                    <a href="{{ route('shifts.index') }}" 
                        class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-medium border border-slate-200 hover:border-slate-300 transition-colors bg-slate-50 shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>
                        <span class="text-slate-700 font-semibold">Shift Kasir Aktif</span>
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
            <main class="flex-1 {{ request()->routeIs('sales.pos') ? 'overflow-hidden p-3 sm:p-3 lg:p-3' : 'overflow-y-auto p-4 sm:p-6 lg:p-7' }}">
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

    <!-- Command Palette Dialog (Ctrl + K) -->
    <div x-show="commandPalette" x-cloak class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-20 bg-slate-900/60 backdrop-blur-xs flex items-start justify-center">
        <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden transform transition-all"
            @click.away="commandPalette = false">
            <div class="relative border-b border-slate-200">
                <svg class="pointer-events-none absolute left-4 top-3.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" x-ref="searchInput" x-model="searchQuery"
                    placeholder="Ketik untuk mencari menu sistem (POS, Resep, Batch, dsb)..."
                    class="h-11 w-full pl-11 pr-4 bg-transparent text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none">
            </div>

            <ul class="max-h-80 overflow-y-auto p-2 text-xs divide-y divide-slate-100">
                <template x-for="item in filteredMenus" :key="item.url">
                    <li>
                        <a :href="item.url" class="flex items-center justify-between p-2.5 rounded-lg hover:bg-slate-100 group transition-colors">
                            <div>
                                <div class="font-semibold text-slate-800 group-hover:text-slate-900" x-text="item.title"></div>
                                <div class="text-[10px] text-slate-400" x-text="item.group"></div>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span x-show="item.hotkey" class="font-mono text-[9px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-700" x-text="item.hotkey"></span>
                                <span class="text-slate-400 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                            </div>
                        </a>
                    </li>
                </template>
                <li x-show="filteredMenus.length === 0" class="p-4 text-center text-slate-400">
                    Tidak ada menu yang sesuai dengan pencarian Anda.
                </li>
            </ul>

            <div class="bg-slate-50 px-4 py-2 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-500">
                <span>Tekan <kbd class="font-mono font-bold">Esc</kbd> untuk menutup</span>
                <span>Pencarian Cepat Navigasi ERP</span>
            </div>
        </div>
    </div>

    <!-- Keyboard Shortcuts Modal (F1) -->
    <div x-show="shortcutModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-20 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden transform transition-all"
            @click.away="shortcutModal = false">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Shortcut Keyboard</h3>
                    <p class="text-[11px] text-slate-500">Operasional kasir & apotek cepat tanpa mouse</p>
                </div>
                <button type="button" @click="shortcutModal = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold">&times;</button>
            </div>

            <div class="p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Buka Kasir Point of Sale (POS)</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">F2</kbd>
                </div> 
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Cari Cepat Semua Menu (Command Palette)</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">Ctrl + K</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Sembunyikan / Buka Sidebar Menu</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">Ctrl + B</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Fokus Input Jumlah Bayar (Di POS)</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">F4</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Selesaikan Transaksi & Cetak Struk (Di POS)</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">F9</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Tutup Modal / Reset Form</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">Esc</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Bantuan Shortcut Ini</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">F1</kbd>
                </div>
            </div>

            <div class="bg-slate-50 px-5 py-3 border-t border-slate-200 text-right">
                <button type="button" @click="shortcutModal = false" class="px-3.5 py-1.5 rounded bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition-colors">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    <!-- Interactive Guided Product Tour Modal (All Modules Step-by-Step) -->
    <div x-show="tutorialModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto p-3 sm:p-6 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center">
        <div @click.stop class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl overflow-hidden transform transition-all flex flex-col max-h-[92vh] my-auto relative">
            
            <!-- Progress Bar Atas -->
            <div class="h-1.5 w-full bg-slate-100 flex-shrink-0">
                <div class="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-600 transition-all duration-300"
                    :style="'width: ' + ((tutorialStep / totalTutorialSteps) * 100) + '%'"></div>
            </div>

            <!-- Header Modal -->
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50 flex-shrink-0">
                <div class="flex items-center space-x-2.5">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Modul <span x-text="tutorialStep" class="mx-1"></span>/<span x-text="totalTutorialSteps" class="ml-0.5"></span>
                    </span>
                    <span class="text-xs font-bold text-slate-800">Panduan Step-by-Step Semua Fitur Apotek Hutama</span>
                </div>
                <button type="button" @click="finishTutorial()" class="text-slate-400 hover:text-slate-600 text-lg font-bold p-1 leading-none" title="Tutup Panduan">&times;</button>
            </div>

            <!-- Quick Module Selector Tabs -->
            <div class="px-5 py-2 bg-slate-100/80 border-b border-slate-200 flex items-center gap-1.5 overflow-x-auto flex-shrink-0 text-[11px]">
                <button type="button" @click="tutorialStep = 1" :class="tutorialStep === 1 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">1. Penjualan & Kasir</button>
                <button type="button" @click="tutorialStep = 2" :class="tutorialStep === 2 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">2. Produk & Persediaan</button>
                <button type="button" @click="tutorialStep = 3" :class="tutorialStep === 3 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">3. Pembelian (PBF)</button>
                <button type="button" @click="tutorialStep = 4" :class="tutorialStep === 4 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">4. Keuangan & Buku Besar</button>
                <button type="button" @click="tutorialStep = 5" :class="tutorialStep === 5 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">5. Master Bisnis</button>
                <button type="button" @click="tutorialStep = 6" :class="tutorialStep === 6 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">6. Laporan & Audit</button>
                <button type="button" @click="tutorialStep = 7" :class="tutorialStep === 7 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">7. Dashboard & Shortcut</button>
            </div>

            <!-- Body Tutorial Carousel Steps -->
            <div class="p-5 sm:p-6 text-xs text-slate-700 overflow-y-auto flex-1 space-y-4">
                
                <!-- MODUL 1: Penjualan & Kasir -->
                <div x-show="tutorialStep === 1" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl flex-shrink-0">🛒</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 1: Penjualan & Kasir (Operasional Harian)</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Panduan langkah demi langkah membuka shift, melayani pembeli di POS, skrining resep dokter, hingga retur penjualan.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.1 Shift Kasir & Tutup Buku</span>
                                <a href="{{ route('shifts.index') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka Menu &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Masuk ke menu <strong>Shift Kasir & Tutup Buku</strong> sebelum mulai berjualan.</li>
                                <li>Pilih nama shift (Pagi/Siang/Malam) dan isi <strong>Modal Awal Kas</strong> di laci, lalu klik <strong>Buka Shift</strong>.</li>
                                <li>Saat pergantian kasir/tutup toko, klik <strong>Tutup Shift</strong> dan hitung uang fisik di laci untuk rekonsiliasi otomatis.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-emerald-950">1.2 Point of Sale (POS Kasir)</span>
                                <a href="{{ route('sales.pos') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka POS (F2) &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-emerald-900">
                                <li>Tekan <strong>F2</strong> untuk mencari nama obat atau scan barcode, lalu tekan <strong>Enter</strong> untuk masuk keranjang.</li>
                                <li>Pilih pelanggan/resep (opsional), tekan <strong>F4</strong> isi uang diterima, lalu tekan <strong>F9</strong> untuk simpan.</li>
                                <li>Modal struk langsung muncul di halaman POS: klik <strong>Cetak Struk (Enter)</strong> lalu <strong>Transaksi Baru (Esc)</strong>.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.3 Resep & Dispensing Obat</span>
                                <a href="{{ route('prescriptions.index') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka Menu &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Klik <strong>+ Input Resep Baru</strong>, pilih Dokter, nama Pasien, obat, dan aturan pakai (Signa).</li>
                                <li>Apoteker (SIPA) melakukan <strong>Validasi / Skrining Resep</strong> sebelum obat diserahkan.</li>
                                <li>Klik <strong>Proses ke Kasir POS</strong> atau <strong>Cetak Etiket Putih/Biru</strong> sesuai jenis obat.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.4 Daftar Transaksi & Retur Pasien</span>
                                <a href="{{ route('sales.returns') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka Retur &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Di <strong>Daftar Transaksi Penjualan</strong>, cari nomor faktur untuk melihat detail atau cetak ulang struk/etiket.</li>
                                <li>Jika pasien mengembalikan barang, buka <strong>Retur Penjualan Pasien</strong>, pilih faktur asal & qty retur.</li>
                                <li>Stok otomatis kembali ke batch dan jurnal pengembalian dana tercatat otomatis.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 2: Produk & Persediaan -->
                <div x-show="tutorialStep === 2" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-xl flex-shrink-0">📦</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 2: Produk & Persediaan (Stok FEFO & Gudang)</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Kelola master data obat, pantau tanggal kedaluwarsa, cek riwayat mutasi, stock opname, hingga transfer antar-cabang.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.1 Katalog Produk Obat</span>
                                <a href="{{ route('products.index') }}" class="text-[10px] font-semibold text-blue-700 hover:underline">Buka Menu &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Klik <strong>+ Tambah Obat Baru</strong> untuk mendaftarkan item baru (Kode/Barcode, Nama, Golongan, Satuan).</li>
                                <li>Atur <strong>Harga Beli (HNA)</strong>, <strong>Harga Jual</strong>, dan batas <strong>Stok Minimum</strong> untuk alarm defekta otomatis.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-blue-950">2.2 Batch & Expired (FEFO)</span>
                                <a href="{{ route('inventory.batches') }}" class="text-[10px] font-semibold text-blue-700 hover:underline">Buka Menu &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-blue-900">
                                <li>Pantau seluruh stok per nomor batch dan tanggal kedaluwarsa di cabang aktif.</li>
                                <li>Batch yang mendekati kedaluwarsa (&lt; 90 hari) ditandai kuning/merah agar diprioritaskan keluar atau diretur ke PBF.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.3 Kartu Stok & Penyesuaian</span>
                                <a href="{{ route('inventory.stock_card') }}" class="text-[10px] font-semibold text-blue-700 hover:underline">Buka Kartu Stok &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li><strong>Kartu Stok Mutasi:</strong> Lacak keluar/masuk setiap item obat beserta petugas dan nomor referensinya.</li>
                                <li><strong>Penyesuaian Stok:</strong> Gunakan jika ada obat rusak, pecah, atau pemakaian internal apotek.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.4 Stock Opname & Mutasi Cabang</span>
                                <a href="{{ route('inventory.opname') }}" class="text-[10px] font-semibold text-blue-700 hover:underline">Buka Opname &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li><strong>Stock Opname Fisik:</strong> Masukkan jumlah fisik obat di rak untuk mencocokkan dengan stok sistem secara otomatis.</li>
                                <li><strong>Mutasi Antar-Cabang:</strong> Kirim stok obat dari satu cabang ke cabang lain dengan status Pengiriman & Penerimaan.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 3: Pembelian (PBF) -->
                <div x-show="tutorialStep === 3" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center text-xl flex-shrink-0">🚚</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 3: Pembelian (PBF) & Pengadaan Obat</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Alur lengkap pengadaan dari pencatatan kebutuhan hingga penerimaan faktur multi-produk dan pelunasan hutang supplier.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.1 Buku Defecta & Surat Pesanan (PO)</span>
                                <a href="{{ route('purchasing.orders') }}" class="text-[10px] font-semibold text-purple-700 hover:underline">Buka PO &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Catat obat yang stoknya menipis di <strong>Buku Defecta</strong> sebagai daftar rencana belanja.</li>
                                <li>Buka <strong>Surat Pesanan (PO)</strong>, pilih PBF, klik <strong>+ Tambah Baris Obat</strong> untuk memesan banyak obat dalam 1 PO.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-purple-50/70 border border-purple-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-purple-950">3.2 Faktur & Penerimaan Barang (Multi-Item)</span>
                                <a href="{{ route('purchasing.invoices') }}" class="text-[10px] font-semibold text-purple-700 hover:underline">Buka Faktur &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-purple-900">
                                <li>Klik <strong>+ Terima Barang / Input Faktur</strong> saat barang dari PBF datang.</li>
                                <li>Isi Supplier, No. Faktur PBF, Tanggal & Tempo, lalu klik <strong>+ Tambah Baris Obat</strong> untuk menginput banyak produk sekaligus (Batch, Exp Date, Qty, Harga Beli).</li>
                                <li>Klik Simpan: stok bertambah per batch & hutang dagang tercatat otomatis.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.3 Hutang Dagang Supplier (AP)</span>
                                <a href="{{ route('purchasing.payables') }}" class="text-[10px] font-semibold text-purple-700 hover:underline">Buka Hutang &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Pantau faktur pembelian kredit yang mendekati atau melewati tanggal jatuh tempo.</li>
                                <li>Klik <strong>Bayar Hutang</strong> untuk melunasi tagihan (penuh/cicil); jurnal pembayaran otomatis tercatat di Buku Besar.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.4 Retur Pembelian (PBF)</span>
                                <a href="{{ route('purchasing.returns') }}" class="text-[10px] font-semibold text-purple-700 hover:underline">Buka Retur PBF &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Gunakan saat mengembalikan obat kedaluwarsa atau rusak kembali ke distributor PBF.</li>
                                <li>Pilih faktur & batch terkait, sistem otomatis mengurangi stok dan memotong saldo hutang supplier.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 4: Keuangan & Buku Besar -->
                <div x-show="tutorialStep === 4" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl flex-shrink-0">💰</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 4: Keuangan & Buku Besar (Akuntansi Otomatis)</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Semua transaksi kasir, pembelian PBF, dan pelunasan hutang otomatis membuat jurnal akuntansi Double-Entry.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">4.1 Bagan Akun (COA)</span>
                                <a href="{{ route('accounting.coa') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Lihat daftar kode akun standar apotek (Kas, Bank, Persediaan Obat, Hutang Dagang, Penjualan, HPP, Beban).</li>
                                <li>Anda dapat menambahkan akun biaya operasional baru (misal: Listrik, Gaji, Sewa) jika diperlukan.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">4.2 Jurnal Double-Entry</span>
                                <a href="{{ route('accounting.journals') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Memuat seluruh jurnal otomatis dari POS dan Pembelian PBF.</li>
                                <li>Klik <strong>+ Input Jurnal Manual</strong> untuk mencatat pengeluaran kas harian (biaya listrik, air, ATK, dll) dengan Debit = Kredit seimbang.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-emerald-950">4.3 Buku Besar (Ledger)</span>
                                <a href="{{ route('accounting.ledger') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-emerald-900">
                                <li>Pilih salah satu akun (misal: <strong>1-1001 Kas Tunai</strong>) dan rentang tanggal.</li>
                                <li>Sistem menampilkan rincian mutasi saldo berjalan secara akurat per transaksi.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 5: Master Bisnis & Kontak -->
                <div x-show="tutorialStep === 5" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl flex-shrink-0">🏢</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 5: Master Bisnis, Relasi Medis & Pengguna</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Kelola data partner PBF, pasien member, dokter, apoteker penanggung jawab (SIPA), cabang outlet, dan hak akses staf.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">5.1 Supplier PBF & Pelanggan</span>
                                <a href="{{ route('suppliers.index') }}" class="text-[10px] font-semibold text-amber-700 hover:underline">Supplier &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li><strong>Supplier PBF:</strong> Simpan nama PBF, nomor izin, kontak, dan termin tempo kredit pembayaran.</li>
                                <li><strong>Pelanggan & Pasien:</strong> Catat data pasien beserta level member (Reguler/Silver/Gold) untuk pelacakan riwayat belanja.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">5.2 Dokter & Apoteker (SIPA)</span>
                                <a href="{{ route('pharmacists.index') }}" class="text-[10px] font-semibold text-amber-700 hover:underline">Apoteker &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li><strong>Dokter Penulis Resep:</strong> Daftarkan nama dokter, SIP, dan klinik agar mudah dipilih saat input resep.</li>
                                <li><strong>Apoteker (SIPA):</strong> Daftarkan APJ beserta nomor SIPA resmi yang akan tercetak otomatis di struk dan etiket obat.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-amber-950">5.3 Cabang & Hak Akses Staf</span>
                                <a href="{{ route('users.index') }}" class="text-[10px] font-semibold text-amber-700 hover:underline">Pengguna &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-amber-900">
                                <li><strong>Outlet Cabang:</strong> Tambah/kelola cabang apotek lengkap dengan nomor SIA untuk header struk cabang.</li>
                                <li><strong>Pengguna & Hak Akses:</strong> Buat akun staf baru dan tentukan perannya (Owner, Apoteker, atau Kasir) serta cabang tugasnya.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 6: Laporan & Audit -->
                <div x-show="tutorialStep === 6" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-xl flex-shrink-0">📈</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 6: Laporan Manajerial & Audit Sistem</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Analisa kinerja omzet, valuasi aset persediaan obat, laporan keuangan resmi, hingga jejak audit aktivitas staf.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.1 Laporan Rekap Penjualan</span>
                                <a href="{{ route('reports.sales') }}" class="text-[10px] font-semibold text-indigo-700 hover:underline">Buka Laporan &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Filter berdasarkan rentang tanggal mulai dan tanggal akhir.</li>
                                <li>Lihat rincian omzet per metode pembayaran (Tunai, QRIS, Debit, Transfer), diskon, dan produk terlaris.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.2 Laporan Persediaan & Nilai Stok</span>
                                <a href="{{ route('reports.inventory') }}" class="text-[10px] font-semibold text-indigo-700 hover:underline">Buka Laporan &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Pantau total valuasi aset obat di gudang berdasarkan harga beli (HPP) maupun potensi harga jual.</li>
                                <li>Identifikasi stok mati atau stok yang hampir kedaluwarsa per cabang.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-indigo-950">6.3 Laporan Laba Rugi & Neraca</span>
                                <a href="{{ route('reports.financial') }}" class="text-[10px] font-semibold text-indigo-700 hover:underline">Buka Laporan &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-indigo-900">
                                <li>Tarik laporan <strong>Laba Rugi (Profit & Loss)</strong> untuk mengetahui margin bersih apotek (Penjualan - HPP - Beban).</li>
                                <li>Periksa posisi <strong>Neraca (Balance Sheet)</strong>: Aset = Kewajiban + Modal secara real-time.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.4 Audit Trail Aktivitas</span>
                                <a href="{{ route('audit.index') }}" class="text-[10px] font-semibold text-indigo-700 hover:underline">Buka Audit &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Semua perubahan data penting (penghapusan, penyesuaian stok, transaksi) tercatat otomatis.</li>
                                <li>Lihat siapa pengguna, waktu kejadian, dan detail perubahan data untuk mencegah kecurangan.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 7: Dashboard & Navigasi Cepat -->
                <div x-show="tutorialStep === 7" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center text-xl flex-shrink-0">🚀</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 7: Dashboard, Navigasi Cepat & Shortcut Keyboard</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Tips agar pekerjaan staf apotek lebih cepat, nyaman, dan bebas hambatan setiap hari.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>1. Cari Menu Kilat (Command Palette)</span>
                                <kbd class="font-mono text-[10px] bg-white border border-slate-300 px-1.5 py-0.5 rounded shadow-2xs">Ctrl + K</kbd>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                Tekan <strong>Ctrl + K</strong> di halaman mana saja, ketik nama menu (misal: <em>Faktur</em>, <em>Opname</em>, <em>Jurnal</em>), lalu tekan Enter untuk berpindah instan.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>2. Sembunyikan Sidebar & Layar Penuh</span>
                                <kbd class="font-mono text-[10px] bg-white border border-slate-300 px-1.5 py-0.5 rounded shadow-2xs">Ctrl + B</kbd>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                Klik tombol <strong>Sembunyikan Menu</strong> (atau <strong>Ctrl + B</strong>) dan <strong>Layar Penuh</strong> di bagian atas agar tampilan kasir atau tabel faktur menjadi lebih lega.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>3. Pindah Cabang Aktif (Multi-Cabang)</span>
                                <span class="font-mono text-[10px] text-slate-600 bg-slate-200 px-1.5 py-0.5 rounded">Header Kanan</span>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                Owner/Admin dapat mengganti outlet apotek (Apotek Hutama Grabag / Apotek Hutama Banyuwangi) langsung dari dropdown lokasi di kanan atas.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                            <div class="font-bold text-emerald-950 flex items-center justify-between">
                                <span>4. Akses Panduan Sesuai Halaman</span>
                                <span class="font-mono text-[10px] text-emerald-800 bg-emerald-200/70 px-1.5 py-0.5 rounded">Tombol Panduan</span>
                            </div>
                            <p class="text-[11px] text-emerald-900 leading-relaxed">
                                Kapan pun Anda membuka suatu menu lalu klik tombol <strong>Panduan</strong> di atas, tutorial otomatis terbuka tepat di langkah modul tersebut!
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer Action Controls (Prev, Dots, Next) -->
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <div>
                    <button type="button" @click="finishTutorial()" class="text-slate-500 hover:text-slate-700 font-medium text-xs transition">
                        Tutup Panduan
                    </button>
                </div>

                <!-- Step Indicator Dots -->
                <div class="flex items-center space-x-1.5">
                    <template x-for="step in totalTutorialSteps" :key="step">
                        <button type="button" @click="tutorialStep = step"
                            class="h-2 rounded-full transition-all duration-200"
                            :class="tutorialStep === step ? 'w-6 bg-emerald-600' : 'w-2 bg-slate-300 hover:bg-slate-400'"
                            :title="'Buka Modul ' + step">
                        </button>
                    </template>
                </div>

                <!-- Navigation Buttons -->
                <div class="flex items-center space-x-2">
                    <button type="button" @click="prevTutorial()" :disabled="tutorialStep === 1"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 font-semibold text-xs hover:bg-white transition disabled:opacity-40 disabled:cursor-not-allowed">
                        &larr; Sebelumnya
                    </button>

                    <button type="button" @click="nextTutorial()"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-xs transition flex items-center">
                        <span x-text="tutorialStep === totalTutorialSteps ? 'Selesai & Mulai ✓' : 'Modul Berikutnya &rarr;'"></span>
                    </button>
                </div>
            </div>

        </div>
    </div>

</body>
</html>
