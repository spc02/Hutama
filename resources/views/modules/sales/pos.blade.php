@extends('layouts.app')

@section('title', 'Point of Sale (POS Kasir)')

@section('content')
<style>
    .pos-topbar {
        background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 55%, #eff6ff 100%);
        border: 1px solid #d1fae5;
        box-shadow: 0 2px 10px -3px rgba(15, 23, 42, 0.06);
    }
    .pos-brand-badge {
        background: linear-gradient(135deg, #059669 0%, #0d9488 55%, #0284c7 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px -2px rgba(5, 150, 105, 0.35);
    }
    .pos-branch-pill {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    .pos-user-pill {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
    }
    .pos-user-avatar {
        background: linear-gradient(135deg, #2563eb 0%, #0d9488 100%);
        color: #ffffff;
    }
    .pos-search-shell {
        background: #ffffff;
        border: 2px solid #cbd5e1;
        box-shadow: 0 3px 10px -4px rgba(15, 23, 42, 0.08);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pos-search-shell:focus-within {
        border-color: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.16);
    }
    .pos-filter-all-active {
        background: linear-gradient(135deg, #059669 0%, #0d9488 100%);
        color: #ffffff;
        box-shadow: 0 2px 6px -1px rgba(5, 150, 105, 0.35);
    }
    .pos-filter-barcode-active {
        background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
        color: #ffffff;
        box-shadow: 0 2px 6px -1px rgba(37, 99, 235, 0.35);
    }
    .pos-filter-idle {
        background: #ffffff;
        color: #475569;
        border: 1px solid #cbd5e1;
    }
    .pos-filter-idle:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .pos-prod-card {
        position: relative;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 3px solid #10b981;
        border-radius: 0.875rem;
        padding: 0.75rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 122px;
        cursor: pointer;
        user-select: none;
        transition: transform 0.12s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .pos-prod-card:hover {
        transform: translateY(-2px);
        border-color: #10b981;
        box-shadow: 0 8px 18px -6px rgba(5, 150, 105, 0.22);
    }
    .pos-prod-card.is-low-stock {
        border-top-color: #f59e0b;
    }
    .pos-prod-card.is-low-stock:hover {
        border-color: #f59e0b;
        box-shadow: 0 8px 18px -6px rgba(245, 158, 11, 0.22);
    }
    .pos-prod-card.is-empty-stock {
        border-top-color: #f43f5e;
        background: #fffafb;
        opacity: 0.82;
    }
    .pos-prod-card.is-empty-stock:hover {
        border-color: #f43f5e;
        box-shadow: 0 6px 14px -6px rgba(244, 63, 94, 0.22);
    }
    .pos-code-chip {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .pos-unit-chip {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    .pos-drug-badge-rx {
        background: #ffe4e6;
        color: #be123c;
        border: 1px solid #fecdd3;
    }
    .pos-drug-badge-bt {
        background: #dbeafe;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .pos-drug-badge-otc {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }
    .pos-stock-ok {
        background: #ecfdf5;
        color: #047857;
    }
    .pos-stock-low {
        background: #fef3c7;
        color: #b45309;
    }
    .pos-stock-empty {
        background: #ffe4e6;
        color: #be123c;
    }
    .pos-price-text {
        color: #059669;
    }
    .pos-add-hint {
        background: #ecfdf5;
        color: #059669;
        opacity: 0;
        transition: opacity 0.15s ease;
    }
    .pos-prod-card:hover .pos-add-hint {
        opacity: 1;
    }
    .pos-cart-panel {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 6px 20px -6px rgba(15, 23, 42, 0.1);
    }
    .pos-cart-header {
        background: linear-gradient(135deg, #0f172a 0%, #065f46 100%);
        color: #ffffff;
    }
    .pos-customer-box {
        background: #f0f9ff;
        border: 1px solid #bae6fd;
    }
    .pos-rx-box {
        background: #eef2ff;
        border: 1px solid #c7d2fe;
    }
    .pos-cart-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 3px solid #10b981;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pos-cart-item:hover {
        border-color: #94a3b8;
        border-left-color: #059669;
        box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.08);
    }
    .pos-qty-btn {
        width: 24px;
        height: 24px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.45rem;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-weight: 800;
        font-size: 13px;
        line-height: 1;
        cursor: pointer;
        transition: background 0.12s ease, border-color 0.12s ease;
    }
    .pos-qty-btn:hover {
        background: #ecfdf5;
        border-color: #10b981;
        color: #047857;
    }
    .pos-total-box {
        background: linear-gradient(135deg, #ecfdf5 0%, #f0f9ff 100%);
        border: 1px solid #a7f3d0;
    }
    .pos-pay-btn-active {
        background: linear-gradient(135deg, #059669 0%, #0d9488 50%, #0284c7 100%);
        color: #ffffff;
        box-shadow: 0 8px 18px -4px rgba(5, 150, 105, 0.45);
        cursor: pointer;
    }
    .pos-pay-btn-active:hover {
        filter: brightness(1.06);
        transform: translateY(-1px);
    }
    .pos-pay-btn-disabled {
        background: #e2e8f0;
        color: #94a3b8;
        cursor: not-allowed;
    }
    .pos-btn-hold {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #b45309;
    }
    .pos-btn-hold:hover {
        background: #fef3c7;
    }
    .pos-btn-queue {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
    }
    .pos-btn-queue:hover {
        background: #dbeafe;
    }
    .pos-modal-header {
        background: linear-gradient(135deg, #064e3b 0%, #0f766e 60%, #1d4ed8 100%);
        color: #ffffff;
    }
    .pos-modal-backdrop {
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(4px);
    }
    .pos-pill-indigo {
        background: #eef2ff;
        border: 1px solid #c7d2fe;
        color: #4338ca;
    }
    .pos-pill-indigo:hover {
        background: #e0e7ff;
    }
    .pos-pill-sky {
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        color: #0369a1;
    }
    .pos-pill-sky:hover {
        background: #e0f2fe;
    }
    .pos-pill-sky.is-on {
        background: #0284c7;
        border-color: #0369a1;
        color: #ffffff;
    }
    .pos-pill-teal {
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        color: #115e59;
    }
    .pos-pill-teal:hover {
        background: #ccfbf1;
    }
    .pos-pill-amber {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }
    .pos-pill-amber:hover {
        background: #fef3c7;
    }
    .pos-pill-amber.is-on {
        background: #f59e0b;
        border-color: #d97706;
        color: #ffffff;
    }
    .pos-pill-rose {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        color: #be123c;
    }
    .pos-pill-rose:hover {
        background: #ffe4e6;
    }
    .pos-pill-emerald {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857;
    }
    .pos-pill-emerald:hover {
        background: #d1fae5;
    }
    .pos-btn-emerald {
        background: #059669;
        color: #ffffff;
    }
    .pos-btn-emerald:hover {
        background: #047857;
    }
    .pos-btn-teal {
        background: #0d9488;
        color: #ffffff;
    }
    .pos-btn-teal:hover {
        background: #0f766e;
    }
    .pos-btn-indigo {
        background: #4f46e5;
        color: #ffffff;
    }
    .pos-btn-indigo:hover {
        background: #4338ca;
    }
    .pos-btn-amber-solid {
        background: #d97706;
        color: #ffffff;
    }
    .pos-btn-amber-solid:hover {
        background: #b45309;
    }
    .pos-cart-count-pill {
        background: rgba(255, 255, 255, 0.18);
        color: #ecfdf5;
        border: 1px solid rgba(255, 255, 255, 0.25);
    }
    .pos-btn-clear-cart {
        background: rgba(244, 63, 94, 0.9);
        color: #ffffff;
    }
    .pos-btn-clear-cart:hover {
        background: #e11d48;
    }
    .pos-input-pay {
        border: 2px solid #cbd5e1;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pos-input-pay:focus {
        outline: none;
        border-color: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.16);
    }
    .pos-input-soft {
        border: 1px solid #cbd5e1;
    }
    .pos-input-soft:focus {
        outline: none;
        border-color: #10b981;
    }
    .pos-badge-sky {
        background: #ffffff;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    .pos-badge-amber {
        background: #ffffff;
        color: #b45309;
        border: 1px solid #fcd34d;
    }
    .pos-badge-blue {
        background: #ffffff;
        color: #1d4ed8;
        border: 1px solid #93c5fd;
    }
    .pos-split-box {
        background: #eef2ff;
        border: 1px solid #c7d2fe;
    }
    .pos-change-box {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }
    .pos-close-white {
        color: rgba(255, 255, 255, 0.8);
    }
    .pos-close-white:hover {
        color: #ffffff;
    }
    .pos-method-btn {
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        transition: all 0.15s ease;
    }
    .pos-method-btn:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .pos-method-btn.is-active {
        background: linear-gradient(135deg, #059669 0%, #0d9488 100%);
        border-color: #047857;
        color: #ffffff;
        box-shadow: 0 4px 12px -2px rgba(5, 150, 105, 0.35);
    }

    /* Dark mode harmony */
    html.dark .pos-topbar {
        background: linear-gradient(135deg, #0f172a 0%, #064e3b 55%, #1e293b 100%) !important;
        border-color: #334155 !important;
    }
    html.dark .pos-branch-pill {
        background: #064e3b;
        color: #a7f3d0;
        border-color: #047857;
    }
    html.dark .pos-user-pill {
        background: #1e293b;
        border-color: #334155;
    }
    html.dark .pos-search-shell,
    html.dark .pos-prod-card,
    html.dark .pos-cart-panel,
    html.dark .pos-cart-item,
    html.dark .pos-filter-idle,
    html.dark .pos-method-btn:not(.is-active) {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #e2e8f0 !important;
    }
    html.dark .pos-code-chip {
        background: #0f172a;
        color: #cbd5e1;
        border-color: #334155;
    }
    html.dark .pos-unit-chip {
        background: #0c4a6e;
        color: #7dd3fc;
        border-color: #0369a1;
    }
    html.dark .pos-price-text {
        color: #34d399;
    }
    html.dark .pos-customer-box,
    html.dark .pos-rx-box,
    html.dark .pos-total-box {
        background: #0f172a !important;
        border-color: #334155 !important;
    }
    html.dark .pos-qty-btn {
        background: #0f172a;
        border-color: #475569;
        color: #e2e8f0;
    }
    .pos-code-chip {
        max-width: 95px;
    }
    .pos-prod-grid {
        align-content: start;
    }
    .pos-prod-title {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .pos-cart-list {
        overflow-anchor: none;
    }
    .pos-empty-hint {
        max-width: 230px;
    }
    .pos-disc-input {
        width: 9rem;
    }
    .pos-split-select {
        width: 8rem;
    }
    .pos-qr-img {
        width: 6rem;
        height: 6rem;
    }
    .pos-grid-empty {
        grid-column: 1 / -1;
    }
    .pos-select-clean {
        border: none;
        outline: none;
        box-shadow: none;
    }
</style>

@php
    $branchLabel = $activeBranch?->name ?? auth()->user()->currentBranch?->name ?? 'Cabang Aktif';
    $branchCode = $activeBranch?->code ?? auth()->user()->currentBranch?->code ?? '';
    $userRoleLabel = auth()->user()->roles->first()?->name ?? 'Kasir';
@endphp

<div class="h-full flex flex-col space-y-2.5 overflow-hidden font-sans select-none">
    <!-- Top Action / Info Bar -->
    <div class="pos-topbar px-4 py-2.5 rounded-2xl flex flex-wrap items-center justify-between gap-3 flex-shrink-0">
        <!-- Left: Brand, Branch Pill, User Badge & Navigation -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2.5">
                <div class="pos-brand-badge w-9 h-9 rounded-xl flex items-center justify-center font-extrabold text-sm tracking-tight">
                    Rx
                </div>
                <div class="leading-tight">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-extrabold text-slate-900 tracking-tight">POS Kasir</span>
                        <span class="pos-branch-pill px-2 py-0.5 rounded-full text-[10px] font-bold">
                            {{ $branchLabel }}{{ $branchCode ? " ({$branchCode})" : '' }}
                        </span>
                    </div>
                    <div class="text-[10px] text-slate-500 font-medium">
                        Apotek Hutama &bull; <span id="posClock">{{ now()->format('d M Y, H:i') }}</span>
                    </div>
                </div>
            </div>

            <!-- User Badge -->
            <div class="pos-user-pill flex items-center gap-2 px-2.5 py-1 rounded-xl">
                <div class="pos-user-avatar w-6 h-6 rounded-full flex items-center justify-center font-bold text-[11px] uppercase">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="leading-tight">
                    <div class="text-xs font-bold text-slate-800">{{ auth()->user()->name }}</div>
                    <div class="text-[10px] text-blue-700 font-semibold">{{ $userRoleLabel }}</div>
                </div>
            </div>

            <!-- Navigation Buttons -->
            <div class="flex items-center gap-1.5">
                <button type="button" onclick="showShortcutGuide()"
                    class="pos-pill-indigo px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer">
                    Pintasan (F1)
                </button>
                <a href="{{ route('sales.index') }}"
                    class="pos-pill-sky px-2.5 py-1 rounded-lg text-xs font-semibold transition">
                    Riwayat Transaksi
                </a>
                <a href="{{ route('dashboard') }}"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold transition">
                    Beranda
                </a>
            </div>
        </div>

        <!-- Right: Statuses & Quick Controls -->
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <span class="pos-pill-emerald inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>{{ $products->count() }} item siap</span>
            </span>

            <!-- Mode Offline Toggle -->
            <button type="button" id="btnToggleOffline" onclick="toggleOfflineMode()"
                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 font-medium text-xs transition cursor-pointer">
                Mode Offline: OFF
            </button>

            <!-- Cetak Struk Switch -->
            <button type="button" id="btnToggleAutoPrint" onclick="toggleAutoPrint()"
                class="pos-pill-sky px-2.5 py-1 rounded-lg font-semibold text-xs transition cursor-pointer">
                Auto Cetak Struk: <span id="autoPrintStatusText">OFF</span>
            </button>

            <!-- Action buttons: Refresh, Antrian -->
            <button type="button" onclick="refreshProductList()"
                class="pos-pill-teal px-2.5 py-1 rounded-lg font-semibold text-xs transition cursor-pointer">
                Segarkan
            </button>
            <button type="button" onclick="toggleHeldDrawer()"
                class="pos-pill-amber px-2.5 py-1 rounded-lg font-semibold text-xs transition cursor-pointer">
                Antrian (<span id="heldCartCountBadge">{{ $heldCarts->count() }}</span>)
            </button>

            @if(!$activeShift)
                <a href="{{ route('shifts.open.form') }}"
                    class="pos-btn-emerald px-3 py-1 rounded-lg font-bold text-xs shadow-xs transition">
                    + Buka Shift
                </a>
            @else
                <a href="{{ route('shifts.close.form', $activeShift->id) }}"
                    class="pos-pill-rose px-2.5 py-1 rounded-lg font-semibold text-xs transition">
                    Tutup Shift
                </a>
            @endif
        </div>
    </div>

    <!-- Hidden sync alert when offline queue exists -->
    <div id="offlineSyncBanner" class="hidden pos-pill-amber px-4 py-2 rounded-xl flex items-center justify-between text-xs shadow-xs">
        <div class="flex items-center gap-2">
            <span class="font-bold">Mode Offline Terdeteksi:</span>
            <span>Terdapat <span id="offlineQueueCount" class="font-bold">0</span> transaksi tersimpan di memori lokal.</span>
        </div>
        <button type="button" onclick="syncOfflineQueue()" class="pos-btn-amber-solid px-3 py-1 rounded-lg font-bold transition cursor-pointer">
            Sync Sekarang
        </button>
    </div>

    @include('modules.sales.partials.held-drawer')

    <!-- Main Two Column Layout: Left (Catalog/Search) + Right (Cart & Checkout) -->
    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-3 min-h-0 overflow-hidden">
        <!-- Left: Search + Product Cards Grid (7 Cols) -->
        <div class="lg:col-span-7 flex flex-col min-h-0 space-y-2.5 overflow-hidden">
            <!-- Big Search Input Bar -->
            <div class="pos-search-shell rounded-2xl px-3.5 py-2 flex items-center gap-2.5 flex-shrink-0">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <input type="text" id="posSearch" placeholder="Ketik nama obat, zat aktif, kode, atau scan barcode lalu tekan Enter..." autofocus
                    class="flex-1 py-1 text-sm text-slate-800 placeholder:text-slate-400 bg-transparent focus:outline-none font-medium">
                <button type="button" id="btnClearPosSearch" onclick="clearPosSearch()"
                    class="hidden pos-pill-rose px-2 py-0.5 rounded-md text-xs font-bold transition cursor-pointer">
                    &times;
                </button>
                <span class="pos-pill-emerald text-[10px] font-mono px-2 py-0.5 rounded-md font-bold flex-shrink-0">
                    F2
                </span>
            </div>

            <!-- Filter Tags & Actions -->
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs px-1 flex-shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-slate-500 font-semibold">Mode Cari:</span>
                    <button type="button" id="tabFilterAll" onclick="setSearchFilter('all')"
                        class="pos-filter-all-active px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer">
                        Semua Obat
                    </button>
                    <button type="button" id="tabFilterBarcode" onclick="setSearchFilter('barcode')"
                        class="pos-filter-idle px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer">
                        Barcode / Kode
                    </button>
                    <span class="hidden sm:inline-flex items-center gap-2 ml-2 text-[10px] text-slate-500">
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Aman</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full" style="background:#f59e0b"></span>Menipis</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Habis</span>
                    </span>
                </div>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('sales.missed.create') }}"
                        class="pos-pill-rose px-2.5 py-1 rounded-lg text-xs font-semibold transition">
                        + Obat Kosong
                    </a>
                    <button type="button" onclick="openPasteModal()"
                        class="pos-pill-teal px-3 py-1 rounded-lg font-semibold text-xs transition cursor-pointer">
                        Tempel dari Excel
                    </button>
                </div>
            </div>

            <!-- Products Card Grid (Only This Element Scrolls) -->
            <div class="flex-1 overflow-y-auto pr-2 pb-2 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 pos-prod-grid min-h-0" id="productListGrid">
                @foreach($products as $prod)
                    @php
                        $stock = (float) ($prod->getAttribute('branch_stock') ?? 0);
                        $cardStateClass = $stock <= 0 ? 'is-empty-stock' : ($stock <= 10 ? 'is-low-stock' : '');
                        $stockBadgeClass = $stock <= 0 ? 'pos-stock-empty' : ($stock <= 10 ? 'pos-stock-low' : 'pos-stock-ok');
                        $drugClass = strtolower((string) ($prod->drug_class ?? 'bebas'));
                        $drugLabel = match ($drugClass) {
                            'narkotika' => ['N', 'pos-drug-badge-rx'],
                            'psikotropika' => ['P', 'pos-drug-badge-rx'],
                            'keras', 'oot', 'prekursor' => ['K', 'pos-drug-badge-rx'],
                            'bebas_terbatas' => ['T', 'pos-drug-badge-bt'],
                            default => ['B', 'pos-drug-badge-otc'],
                        };
                    @endphp
                    <div class="product-card pos-prod-card {{ $cardStateClass }}"
                        data-id="{{ $prod->id }}"
                        data-name="{{ $prod->name }}"
                        data-code="{{ $prod->code }}"
                        data-barcode="{{ $prod->barcode ?? '' }}"
                        data-generic="{{ $prod->generic_name ?? '' }}"
                        data-price="{{ $prod->sell_price }}"
                        data-unit="{{ $prod->baseUnit->code ?? 'PCS' }}"
                        data-stock="{{ $stock }}"
                        onclick="addToCart({{ $prod->id }}, @js($prod->name), {{ $prod->sell_price }}, @js($prod->baseUnit->code ?? 'PCS'), {{ $stock }})">
                        <div>
                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                <span class="pos-code-chip px-1.5 py-0.5 rounded text-[9px] font-mono font-bold truncate">
                                    {{ $prod->code }}
                                </span>
                                <div class="flex items-center gap-1 flex-shrink-0">
                                    <span class="{{ $drugLabel[1] }} px-1.5 py-0.5 rounded-full text-[9px] font-extrabold" title="Golongan: {{ ucfirst(str_replace('_', ' ', $drugClass)) }}">
                                        {{ $drugLabel[0] }}
                                    </span>
                                    <span class="pos-unit-chip px-1.5 py-0.5 rounded text-[9px] font-bold uppercase">
                                        {{ $prod->baseUnit->code ?? 'PCS' }}
                                    </span>
                                </div>
                            </div>
                            <div class="font-bold text-slate-800 text-xs leading-snug pos-prod-title">
                                {{ $prod->name }}
                            </div>
                        </div>

                        <div class="mt-2 pt-2 border-t border-slate-100 space-y-1">
                            <div class="flex items-center justify-between gap-1">
                                <span class="pos-stock-label {{ $stockBadgeClass }} px-1.5 py-0.5 rounded-md text-[10px] font-bold">
                                    {{ $stock <= 0 ? 'Stok Habis' : 'Stok: '.number_format($stock, 0, ',', '.').' '.($prod->baseUnit->code ?? 'PCS') }}
                                </span>
                                <span class="pos-add-hint px-1.5 py-0.5 rounded text-[10px] font-bold">+ Pilih</span>
                            </div>
                            <div class="pos-price-text font-extrabold text-sm font-mono tracking-tight">
                                Rp {{ number_format($prod->sell_price, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Right: Cart (Keranjang) & Bayar (5 Cols) -->
        <div class="lg:col-span-5 pos-cart-panel rounded-2xl flex flex-col min-h-0 overflow-hidden h-full">
            <!-- Cart Header -->
            <div class="pos-cart-header px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <span class="font-extrabold text-sm tracking-tight">Keranjang Belanja</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="pos-cart-count-pill px-2.5 py-0.5 rounded-full text-xs font-bold">
                        <span id="cartCountHeader">0</span> item
                    </span>
                    <button type="button" onclick="clearCart()"
                        class="pos-btn-clear-cart px-2.5 py-0.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                        Kosongkan
                    </button>
                </div>
            </div>

            <!-- Customer / Patient Selector Bar -->
            <div class="px-3.5 py-2.5 border-b border-slate-100 bg-slate-50 space-y-2 flex-shrink-0">
                <div class="pos-customer-box rounded-xl px-2.5 py-1.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 flex-1 min-w-0">
                        <svg class="w-4 h-4 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <select name="customer_id" id="selectCustomer" onchange="onCustomerChange()"
                            class="pos-select-clean w-full text-xs font-semibold text-slate-800 bg-transparent focus:ring-0 p-0 cursor-pointer">
                            <option value="">Pelanggan Umum (klik untuk pilih member)</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ (isset($selectedPrescription) && $selectedPrescription->patient_name === $c->name) ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ strtoupper($c->member_level ?? 'Reguler') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <span class="pos-badge-sky text-[10px] font-mono px-1.5 py-0.5 rounded font-bold">
                        F4
                    </span>
                </div>

                <!-- Prescription Dropdown -->
                <div class="pos-rx-box rounded-xl px-2.5 py-1.5 flex items-center gap-2">
                    <span class="text-[11px] text-indigo-700 font-bold flex-shrink-0">Resep:</span>
                    <select name="prescription_id" id="selectPrescription"
                        class="pos-select-clean flex-1 text-xs font-medium bg-transparent focus:ring-0 p-0 text-slate-800 cursor-pointer">
                        <option value="">-- Penjualan Bebas / OTC (Tanpa Resep) --</option>
                        @foreach($prescriptions as $rx)
                            <option value="{{ $rx->id }}" {{ (isset($selectedPrescription) && $selectedPrescription->id === $rx->id) ? 'selected' : '' }}>
                                {{ $rx->prescription_number }} ({{ $rx->patient_name }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Cart Items Container -->
            <div class="flex-1 overflow-y-auto p-3 space-y-2 pos-cart-list min-h-0" id="cartContainer">
                <div id="cartEmptyMessage" class="h-full flex flex-col items-center justify-center text-center p-6">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                    </div>
                    <div class="text-slate-700 font-bold text-sm">Keranjang masih kosong</div>
                    <div class="text-slate-400 text-xs mt-1 pos-empty-hint">Klik kartu obat di sebelah kiri atau scan barcode untuk langsung masuk keranjang</div>
                </div>
            </div>

            <!-- Footer: Total & Action Buttons -->
            <div class="p-3.5 border-t border-slate-200 bg-white space-y-2.5 flex-shrink-0">
                <div class="pos-total-box rounded-xl px-3.5 py-2.5 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-extrabold text-emerald-700 tracking-wider uppercase block">TOTAL TAGIHAN</span>
                        <span class="text-[11px] text-slate-500 font-medium">Siap diproses kasir</span>
                    </div>
                    <span class="text-3xl font-extrabold text-emerald-700 font-mono tracking-tight" id="displayGrandTotal">
                        Rp 0
                    </span>
                </div>

                <!-- Two Quick Buttons: Tunda (F6) & Antrian (F8) -->
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="holdCurrentCartQuick()"
                        class="pos-btn-hold py-2 px-3 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <span>Tunda Transaksi</span>
                        <span class="pos-badge-amber text-[10px] font-mono px-1.5 py-0.5 rounded">F6</span>
                    </button>
                    <button type="button" onclick="toggleHeldDrawer()"
                        class="pos-btn-queue py-2 px-3 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <span>Antrian <b id="btnHeldBadgeCount" class="px-1.5 py-0.5 rounded-full bg-blue-600 text-white text-[10px]">{{ $heldCarts->count() }}</b></span>
                        <span class="pos-badge-blue text-[10px] font-mono px-1.5 py-0.5 rounded">F8</span>
                    </button>
                </div>

                <!-- Big BAYAR Button (F9) -->
                <button type="button" id="btnOpenPaymentModal" onclick="openPaymentModal()" disabled
                    class="pos-pay-btn-disabled w-full py-3 rounded-xl font-extrabold text-sm tracking-wide transition flex items-center justify-center">
                    BAYAR SEKARANG (F9)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL PEMBAYARAN LENGKAP (Checkout Dialog) -->
<!-- ========================================== -->
<div id="modalPayment" class="pos-modal-backdrop fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
        <!-- Header -->
        <div class="pos-modal-header px-5 py-4 flex items-center justify-between">
            <div>
                <h3 class="font-extrabold text-base text-white">Pembayaran Kasir</h3>
                <p class="text-xs text-emerald-100">Pilih metode bayar dan cek nominal kembalian</p>
            </div>
            <button type="button" onclick="closePaymentModal()" class="pos-close-white text-2xl font-bold leading-none cursor-pointer">&times;</button>
        </div>

        <!-- Body Form -->
        <div class="p-5 overflow-y-auto space-y-4 text-xs">
            <!-- Total Info Header Card -->
            <div class="pos-total-box p-3.5 rounded-xl flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-emerald-800 uppercase">Total Tagihan</div>
                    <div class="text-2xl font-extrabold font-mono text-emerald-700" id="modalTagihanLabel">Rp 0</div>
                </div>
                <div class="text-right">
                    <div class="text-[11px] font-semibold text-slate-500">Jumlah Item</div>
                    <div class="text-sm font-extrabold font-mono text-slate-800 bg-white px-2.5 py-1 rounded-lg border border-emerald-200 mt-0.5" id="modalItemCountLabel">0 item</div>
                </div>
            </div>

            <!-- Voucher Code Bar -->
            <div class="space-y-1">
                <label class="font-bold text-slate-700">Voucher / Promo:</label>
                <div class="flex items-center gap-1.5">
                    <input type="text" id="inputVoucherCode" placeholder="Masukkan kode promo..." list="voucherSuggestions"
                        class="pos-input-soft flex-1 px-3 py-2 rounded-lg text-xs uppercase bg-white">
                    <datalist id="voucherSuggestions">
                        @foreach($activeVouchers as $v)
                            <option value="{{ $v->code }}">{{ $v->name }}</option>
                        @endforeach
                    </datalist>
                    <button type="button" onclick="applyVoucherCode()"
                        class="pos-btn-teal px-3.5 py-2 rounded-lg font-bold transition cursor-pointer">
                        Terapkan
                    </button>
                </div>
                <div id="voucherStatusMsg" class="hidden text-[11px] font-medium pt-1"></div>
            </div>

            <!-- Diskon Manual -->
            <div class="flex items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <span class="font-semibold text-slate-700">Diskon Manual (Rp):</span>
                <input type="number" id="inputDiscount" value="0" min="0" oninput="calculateTotals()"
                    class="pos-input-soft pos-disc-input px-3 py-1.5 rounded-lg text-right font-mono text-xs font-bold bg-white">
            </div>

            <!-- Metode Bayar Selector -->
            <div class="space-y-1.5 pt-2 border-t border-slate-100">
                <label class="font-bold text-slate-700 block">Metode Pembayaran:</label>
                <div class="grid grid-cols-3 gap-2" id="paymentMethodSelector">
                    <button type="button" onclick="selectPayMethod('cash')" data-method="cash"
                        class="btn-method pos-method-btn is-active py-2 px-3 rounded-xl font-bold text-xs cursor-pointer">
                        💵 Tunai
                    </button>
                    <button type="button" onclick="selectPayMethod('qris')" data-method="qris"
                        class="btn-method pos-method-btn py-2 px-3 rounded-xl font-bold text-xs cursor-pointer">
                        📱 QRIS
                    </button>
                    <button type="button" onclick="selectPayMethod('debit')" data-method="debit"
                        class="btn-method pos-method-btn py-2 px-3 rounded-xl font-bold text-xs cursor-pointer">
                        💳 Kartu Debit
                    </button>
                    <button type="button" onclick="selectPayMethod('transfer')" data-method="transfer"
                        class="btn-method pos-method-btn py-2 px-3 rounded-xl font-bold text-xs cursor-pointer">
                        🏦 Transfer
                    </button>
                    <button type="button" onclick="selectPayMethod('credit')" data-method="credit"
                        class="btn-method pos-method-btn py-2 px-3 rounded-xl font-bold text-xs cursor-pointer">
                        ⏳ Tempo / Piutang
                    </button>
                    <button type="button" onclick="selectPayMethod('split')" data-method="split"
                        class="btn-method pos-method-btn py-2 px-3 rounded-xl font-bold text-xs cursor-pointer">
                        🔀 Split (2+)
                    </button>
                </div>
                <input type="hidden" id="selectPaymentMethod" value="cash">
            </div>

            <!-- Nominal Uang Diterima -->
            <div id="singleAmountWrapper" class="space-y-1.5 pt-2">
                <div class="flex flex-wrap items-center justify-between gap-1">
                    <label class="font-bold text-slate-700" id="labelAmountPaid">Uang Diterima (Rp):</label>
                    <div class="flex flex-wrap gap-1">
                        <button type="button" onclick="setExactAmount()" class="pos-pill-emerald px-2 py-0.5 rounded-md text-[10px] font-bold transition cursor-pointer">Uang Pas</button>
                        <button type="button" onclick="addQuickCash(10000)" class="pos-pill-sky px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold cursor-pointer">+10rb</button>
                        <button type="button" onclick="addQuickCash(20000)" class="pos-pill-sky px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold cursor-pointer">+20rb</button>
                        <button type="button" onclick="addQuickCash(50000)" class="pos-pill-sky px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold cursor-pointer">+50rb</button>
                        <button type="button" onclick="addQuickCash(100000)" class="pos-pill-sky px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold cursor-pointer">+100rb</button>
                    </div>
                </div>
                <input type="number" id="inputAmountPaid" value="0" min="0" oninput="calculateTotals()"
                    class="pos-input-pay w-full px-3 py-2.5 rounded-xl font-mono font-extrabold text-lg bg-white text-slate-900">
            </div>

            <!-- QRIS Dinamis Panel -->
            <div id="qrisPanel" class="hidden p-3 rounded-xl bg-blue-50 border border-blue-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-blue-900">QRIS Dinamis Otomatis</span>
                    <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">CRC16 Verified</span>
                </div>
                <div class="flex items-center gap-3">
                    <img id="qrisQrImage" src="" alt="QRIS" class="pos-qr-img rounded border border-blue-200 bg-white p-1 hidden">
                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="text-[11px] text-blue-800">Nominal terkunci pada QR:</div>
                        <div class="font-mono font-bold text-sm text-blue-900" id="qrisAmountLabel">Rp 0</div>
                        <input type="text" id="qrisDynamicPayload" readonly
                            class="w-full px-2 py-1 rounded border border-blue-200 bg-white font-mono text-[10px] text-slate-600">
                    </div>
                </div>
            </div>

            <!-- Credit / Tempo Panel -->
            <div id="creditPanel" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 space-y-2">
                <div class="font-bold text-amber-900">Pengaturan Tempo Pasien</div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[10px] font-semibold text-amber-900 mb-0.5">Jatuh Tempo:</label>
                        <input type="date" id="inputDueDate" value="{{ now()->addDays(30)->toDateString() }}"
                            class="w-full px-2 py-1.5 rounded-lg border border-amber-200 bg-white text-xs">
                    </div>
                    <div>
                        <span class="block text-[10px] font-semibold text-amber-900 mb-0.5">Sisa Tagihan Tempo:</span>
                        <div class="font-mono font-bold text-amber-900 text-sm mt-1" id="displayBalanceDue">Rp 0</div>
                    </div>
                </div>
            </div>

            <!-- Split Panel -->
            <div id="splitPanel" class="hidden pos-split-box p-3 rounded-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-indigo-700">Split Pembayaran</span>
                    <button type="button" onclick="addSplitRow()" class="pos-btn-indigo px-2.5 py-0.5 rounded font-bold text-[10px] cursor-pointer">
                        + Tambah Metode
                    </button>
                </div>
                <div id="splitRowsContainer" class="space-y-1.5"></div>
            </div>

            <!-- Kembalian Card -->
            <div class="pos-change-box p-3 rounded-xl flex items-center justify-between font-mono">
                <span class="font-sans font-bold text-amber-900">Kembalian:</span>
                <span class="font-extrabold text-lg text-amber-700" id="displayChangeDue">Rp 0</span>
            </div>

            <!-- Alert messages -->
            <div id="posErrorAlert" class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"></div>
            <div id="posSuccessAlert" class="hidden p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold"></div>
        </div>

        <!-- Footer Submit Button -->
        <div class="px-5 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between gap-3">
            <button type="button" onclick="closePaymentModal()"
                class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold hover:bg-slate-100 transition text-xs cursor-pointer">
                Kembali
            </button>
            <button type="button" id="btnConfirmPayment" onclick="submitFinalCheckout()"
                class="pos-pay-btn-active flex-1 py-2.5 px-4 rounded-xl font-extrabold text-sm tracking-wide transition">
                Konfirmasi & Cetak Struk (Enter)
            </button>
        </div>
    </div>
</div>

@include('modules.sales.partials.receipt-modal')
@include('modules.sales.partials.shortcut-modal')

<script>
    const CSRF_TOKEN = '{{ csrf_token() }}';
    const QRIS_STATIC_PAYLOAD = @json($qrisStatic ?? '');
    const SEARCH_PRODUCTS_URL = '{{ route('sales.pos.products') }}';
    const HOLD_URL = '{{ route('sales.hold') }}';
    const VALIDATE_VOUCHER_URL = '{{ route('sales.voucher.validate') }}';
    const CHECKOUT_URL = '{{ route('sales.checkout') }}';
    const MISSED_CREATE_URL = '{{ route('sales.missed.create') }}';

    let cart = [];
    let appliedVoucherDiscount = 0;
    let appliedVoucherCode = '';
    let currentHeldCartId = null;
    let searchFilterMode = 'all'; // 'all' | 'barcode'
    let searchAbortController = null;
    let searchDebounceTimer = null;
    const knownProductsStock = @json($products->mapWithKeys(fn ($p) => [$p->id => (float) ($p->getAttribute('branch_stock') ?? 0)]));

    let splitRows = [
        { method: 'cash', amount: 0 },
        { method: 'qris', amount: 0 }
    ];
    let manualOfflineMode = localStorage.getItem('pos_manual_offline') === '1';

    // Offline & Print settings
    function updateAutoPrintUI() {
        const isAuto = localStorage.getItem('pos_auto_print') === '1';
        const txt = document.getElementById('autoPrintStatusText');
        const btn = document.getElementById('btnToggleAutoPrint');
        if (txt) txt.innerText = isAuto ? 'ON' : 'OFF';
        if (btn) {
            btn.className = isAuto
                ? 'pos-pill-sky is-on px-2.5 py-1 rounded-lg font-bold text-xs transition cursor-pointer'
                : 'pos-pill-sky px-2.5 py-1 rounded-lg font-semibold text-xs transition cursor-pointer';
        }
    }

    function toggleAutoPrint() {
        const isAuto = localStorage.getItem('pos_auto_print') === '1';
        localStorage.setItem('pos_auto_print', isAuto ? '0' : '1');
        updateAutoPrintUI();
    }

    function updateNetworkUI() {
        const btnToggle = document.getElementById('btnToggleOffline');
        if (btnToggle) {
            btnToggle.innerText = manualOfflineMode ? 'Mode Offline: ON' : 'Mode Offline: OFF';
            btnToggle.className = manualOfflineMode
                ? 'pos-pill-amber is-on px-2.5 py-1 rounded-lg font-bold text-xs transition cursor-pointer'
                : 'px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 font-medium text-xs transition cursor-pointer';
        }
        refreshOfflineQueueBadge();
    }

    function toggleOfflineMode() {
        manualOfflineMode = !manualOfflineMode;
        localStorage.setItem('pos_manual_offline', manualOfflineMode ? '1' : '0');
        updateNetworkUI();
    }

    function getOfflineQueue() {
        try {
            return JSON.parse(localStorage.getItem('pos_offline_queue') || '[]');
        } catch (e) {
            return [];
        }
    }

    function refreshOfflineQueueBadge() {
        const queue = getOfflineQueue();
        const banner = document.getElementById('offlineSyncBanner');
        const countEl = document.getElementById('offlineQueueCount');
        if (countEl) countEl.innerText = queue.length;
        if (banner) {
            if (queue.length > 0) banner.classList.remove('hidden');
            else banner.classList.add('hidden');
        }
    }

    async function syncOfflineQueue() {
        if (!navigator.onLine || manualOfflineMode) {
            alert('Matikan Mode Offline & pastikan ada koneksi internet untuk sinkronisasi.');
            return;
        }
        const queue = getOfflineQueue();
        if (queue.length === 0) return;

        const remaining = [];
        let syncedCount = 0;

        for (const payload of queue) {
            try {
                const res = await fetch(CHECKOUT_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (res.ok && json.success) syncedCount++;
                else remaining.push(payload);
            } catch (e) {
                remaining.push(payload);
            }
        }

        localStorage.setItem('pos_offline_queue', JSON.stringify(remaining));
        refreshOfflineQueueBadge();
        alert(`Sinkronisasi selesai: ${syncedCount} transaksi masuk server, ${remaining.length} tertunda.`);
        if (syncedCount > 0) window.location.reload();
    }

    // Filter Tag: Semua vs Barcode
    function setSearchFilter(mode) {
        searchFilterMode = mode;
        const btnAll = document.getElementById('tabFilterAll');
        const btnBarcode = document.getElementById('tabFilterBarcode');
        if (mode === 'all') {
            btnAll.className = 'pos-filter-all-active px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer';
            btnBarcode.className = 'pos-filter-idle px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer';
        } else {
            btnBarcode.className = 'pos-filter-barcode-active px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer';
            btnAll.className = 'pos-filter-idle px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer';
        }
        filterProducts();
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function getDrugBadgeMeta(drugClass) {
        const cls = String(drugClass || 'bebas').toLowerCase();
        if (cls === 'narkotika') return { code: 'N', cls: 'pos-drug-badge-rx', title: 'Narkotika' };
        if (cls === 'psikotropika') return { code: 'P', cls: 'pos-drug-badge-rx', title: 'Psikotropika' };
        if (cls === 'keras' || cls === 'oot' || cls === 'prekursor') return { code: 'K', cls: 'pos-drug-badge-rx', title: 'Obat Keras / Tertentu' };
        if (cls === 'bebas_terbatas') return { code: 'T', cls: 'pos-drug-badge-bt', title: 'Bebas Terbatas' };
        return { code: 'B', cls: 'pos-drug-badge-otc', title: 'Obat Bebas' };
    }

    function renderProductCards(items) {
        const grid = document.getElementById('productListGrid');
        if (!grid) return;

        if (!items || items.length === 0) {
            grid.innerHTML = `<div class="pos-grid-empty py-12 text-center text-slate-400 text-xs">Tidak ada produk yang cocok dengan pencarian.</div>`;
            return;
        }

        grid.innerHTML = items.map(prod => {
            const stockNum = parseFloat(prod.stock || 0);
            knownProductsStock[prod.id] = stockNum;
            const cardStateClass = stockNum <= 0 ? 'is-empty-stock' : (stockNum <= 10 ? 'is-low-stock' : '');
            const stockBadgeClass = stockNum <= 0 ? 'pos-stock-empty' : (stockNum <= 10 ? 'pos-stock-low' : 'pos-stock-ok');
            const stockLabel = stockNum <= 0
                ? 'Stok Habis'
                : `Stok: ${Number(stockNum).toLocaleString('id-ID', { maximumFractionDigits: 0 })} ${escapeHtml(prod.unit_code || 'PCS')}`;
            const priceText = Number(prod.sell_price || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
            const badge = getDrugBadgeMeta(prod.drug_class);

            return `
                <div class="product-card pos-prod-card ${cardStateClass}"
                    data-id="${prod.id}"
                    data-name="${escapeHtml(prod.name)}"
                    data-code="${escapeHtml(prod.code)}"
                    data-barcode="${escapeHtml(prod.barcode)}"
                    data-generic="${escapeHtml(prod.generic_name)}"
                    data-price="${prod.sell_price}"
                    data-unit="${escapeHtml(prod.unit_code || 'PCS')}"
                    data-stock="${stockNum}">
                    <div>
                        <div class="flex items-center justify-between gap-1 mb-1.5">
                            <span class="pos-code-chip px-1.5 py-0.5 rounded text-[9px] font-mono font-bold truncate">
                                ${escapeHtml(prod.code)}
                            </span>
                            <div class="flex items-center gap-1 flex-shrink-0">
                                <span class="${badge.cls} px-1.5 py-0.5 rounded-full text-[9px] font-extrabold" title="Golongan: ${badge.title}">
                                    ${badge.code}
                                </span>
                                <span class="pos-unit-chip px-1.5 py-0.5 rounded text-[9px] font-bold uppercase">
                                    ${escapeHtml(prod.unit_code || 'PCS')}
                                </span>
                            </div>
                        </div>
                        <div class="font-bold text-slate-800 text-xs leading-snug pos-prod-title">
                            ${escapeHtml(prod.name)}
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-t border-slate-100 space-y-1">
                        <div class="flex items-center justify-between gap-1">
                            <span class="pos-stock-label ${stockBadgeClass} px-1.5 py-0.5 rounded-md text-[10px] font-bold">
                                ${stockLabel}
                            </span>
                            <span class="pos-add-hint px-1.5 py-0.5 rounded text-[10px] font-bold">+ Pilih</span>
                        </div>
                        <div class="pos-price-text font-extrabold text-sm font-mono tracking-tight">
                            Rp ${priceText}
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        grid.querySelectorAll('.product-card').forEach((card, idx) => {
            const prod = items[idx];
            card.addEventListener('click', () => addToCart(
                prod.id,
                prod.name,
                parseFloat(prod.sell_price || 0),
                prod.unit_code || 'PCS',
                parseFloat(prod.stock || 0)
            ));
        });
    }

    async function fetchProducts(query, mode) {
        if (searchAbortController) {
            searchAbortController.abort();
        }
        searchAbortController = new AbortController();

        const params = new URLSearchParams({
            q: query || '',
            mode: mode || 'all'
        });

        const res = await fetch(`${SEARCH_PRODUCTS_URL}?${params.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: searchAbortController.signal
        });

        if (!res.ok) return [];
        const data = await res.json();
        const items = Array.isArray(data.items) ? data.items : [];
        renderProductCards(items);
        return items;
    }

    const posSearchInput = document.getElementById('posSearch');
    const clearSearchBtn = document.getElementById('btnClearPosSearch');

    function syncClearButton() {
        if (!clearSearchBtn) return;
        clearSearchBtn.classList.toggle('hidden', posSearchInput.value.trim() === '');
    }

    function clearPosSearch() {
        posSearchInput.value = '';
        syncClearButton();
        fetchProducts('', searchFilterMode).catch(() => {});
        posSearchInput.focus({ preventScroll: true });
    }

    function filterProducts() {
        syncClearButton();
        const query = posSearchInput.value.trim();
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            fetchProducts(query, searchFilterMode).catch(() => {});
        }, 180);
    }

    posSearchInput.addEventListener('input', filterProducts);
    posSearchInput.addEventListener('keydown', async function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(searchDebounceTimer);
            const query = posSearchInput.value.trim();
            if (query === '') return;

            try {
                const items = await fetchProducts(query, searchFilterMode);
                if (items.length > 0) {
                    const first = items[0];
                    addToCart(first.id, first.name, parseFloat(first.sell_price || 0), first.unit_code || 'PCS', parseFloat(first.stock || 0));
                    posSearchInput.value = '';
                    syncClearButton();
                    fetchProducts('', searchFilterMode).catch(() => {});
                }
            } catch (err) {
                // ignore aborted requests
            }
        }
    });

    // Cart Actions
    function addToCart(id, name, price, unit, stock) {
        if (stock <= 0) {
            alert('Stok obat habis! Catat di menu "+ Obat Kosong".');
            return;
        }
        const existing = cart.find(item => item.id === id);
        if (existing) {
            if (existing.quantity + 1 > stock) {
                alert('Kuantitas melebihi sisa stok di cabang ini!');
                return;
            }
            existing.quantity += 1;
        } else {
            cart.push({ id, name, price, unit, quantity: 1, stock });
        }
        renderCart();
    }

    function stepCartQty(id, delta) {
        const item = cart.find(i => i.id === id);
        if (!item) return;
        updateQty(id, item.quantity + delta);
    }

    function updateQty(id, qty) {
        const item = cart.find(i => i.id === id);
        if (!item) return;
        const val = parseFloat(qty);
        if (isNaN(val) || val <= 0) {
            removeFromCart(id);
        } else if (val > item.stock) {
            alert('Kuantitas melebihi sisa stok!');
            item.quantity = item.stock;
            renderCart();
        } else {
            item.quantity = val;
            renderCart();
        }
    }

    function removeFromCart(id) {
        cart = cart.filter(i => i.id !== id);
        renderCart();
    }

    function clearCart() {
        cart = [];
        appliedVoucherDiscount = 0;
        appliedVoucherCode = '';
        currentHeldCartId = null;
        renderCart();
    }

    function renderCart() {
        const container = document.getElementById('cartContainer');
        const countHeader = document.getElementById('cartCountHeader');
        const btnBayar = document.getElementById('btnOpenPaymentModal');
        const grandTotalLabel = document.getElementById('displayGrandTotal');

        const prevScrollY = window.scrollY;
        const prevContainerScroll = container.scrollTop;

        countHeader.innerText = cart.length;

        if (cart.length === 0) {
            container.innerHTML = `
                <div id="cartEmptyMessage" class="h-full flex flex-col items-center justify-center text-center p-6">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                    </div>
                    <div class="text-slate-700 font-bold text-sm">Keranjang masih kosong</div>
                    <div class="text-slate-400 text-xs mt-1 pos-empty-hint">Klik kartu obat di sebelah kiri atau scan barcode untuk langsung masuk keranjang</div>
                </div>
            `;
            grandTotalLabel.innerText = 'Rp 0';
            btnBayar.disabled = true;
            btnBayar.className = 'pos-pay-btn-disabled w-full py-3 rounded-xl font-extrabold text-sm tracking-wide transition flex items-center justify-center';
            btnBayar.innerText = 'BAYAR SEKARANG (F9)';
            window.scrollTo({ top: prevScrollY, behavior: 'instant' });
            return;
        }

        btnBayar.disabled = false;
        btnBayar.className = 'pos-pay-btn-active w-full py-3 rounded-xl font-extrabold text-sm tracking-wide transition flex items-center justify-center';

        let html = '';
        cart.forEach(item => {
            const lineTotal = item.quantity * item.price;
            html += `
                <div class="pos-cart-item p-2.5 rounded-xl flex items-center justify-between text-xs gap-2">
                    <div class="flex-1 min-w-0">
                        <div class="font-bold text-slate-900 truncate">${escapeHtml(item.name)}</div>
                        <div class="text-[11px] text-slate-500 font-mono">Rp ${item.price.toLocaleString('id-ID')} / ${escapeHtml(item.unit)}</div>
                    </div>
                    <div class="flex items-center space-x-1.5 flex-shrink-0">
                        <button type="button" onclick="stepCartQty(${item.id}, -1)" class="pos-qty-btn" title="Kurangi">&minus;</button>
                        <input type="number" min="0.1" step="0.1" value="${item.quantity}" onchange="updateQty(${item.id}, this.value)"
                            class="w-12 px-1 py-1 text-center font-mono font-bold rounded-lg border border-slate-300 text-xs bg-slate-50">
                        <button type="button" onclick="stepCartQty(${item.id}, 1)" class="pos-qty-btn" title="Tambah">+</button>
                        <span class="w-20 text-right font-mono font-extrabold text-emerald-700">Rp ${lineTotal.toLocaleString('id-ID')}</span>
                        <button type="button" onclick="removeFromCart(${item.id})" class="text-slate-400 hover:text-rose-600 px-1 font-bold text-base leading-none cursor-pointer" title="Hapus">&times;</button>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
        calculateTotals();

        window.scrollTo({ top: prevScrollY, behavior: 'instant' });
        container.scrollTop = prevContainerScroll;
    }

    function getCurrentSubtotal() {
        return cart.reduce((acc, item) => acc + (item.quantity * item.price), 0);
    }

    function getCurrentGrandTotal() {
        const subtotal = getCurrentSubtotal();
        const manualDisc = parseFloat(document.getElementById('inputDiscount')?.value) || 0;
        const totalDisc = Math.min(subtotal, manualDisc + appliedVoucherDiscount);
        return Math.max(0, subtotal - totalDisc);
    }

    function calculateTotals() {
        const subtotal = getCurrentSubtotal();
        const grandTotal = getCurrentGrandTotal();
        const method = document.getElementById('selectPaymentMethod').value;

        document.getElementById('displayGrandTotal').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');

        const btnBayar = document.getElementById('btnOpenPaymentModal');
        if (btnBayar && !btnBayar.disabled) {
            btnBayar.innerText = `BAYAR SEKARANG — Rp ${grandTotal.toLocaleString('id-ID')} (F9)`;
        }

        const modalTagihan = document.getElementById('modalTagihanLabel');
        if (modalTagihan) modalTagihan.innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
        const modalItemCount = document.getElementById('modalItemCountLabel');
        if (modalItemCount) modalItemCount.innerText = cart.length + ' item';

        const amountPaidInput = document.getElementById('inputAmountPaid');
        let amountPaid = 0;

        if (method === 'split') {
            amountPaid = splitRows.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0);
            if (amountPaidInput) amountPaidInput.value = amountPaid;
        } else if (method === 'credit') {
            amountPaid = parseFloat(amountPaidInput?.value) || 0;
            const balanceDue = Math.max(0, grandTotal - amountPaid);
            const balEl = document.getElementById('displayBalanceDue');
            if (balEl) balEl.innerText = 'Rp ' + balanceDue.toLocaleString('id-ID');
        } else {
            if (amountPaidInput && (parseFloat(amountPaidInput.value) === 0 || amountPaidInput.value === '')) {
                amountPaidInput.value = grandTotal;
            }
            amountPaid = parseFloat(amountPaidInput?.value) || 0;
        }

        const changeDue = method === 'credit' ? 0 : Math.max(0, amountPaid - grandTotal);
        const changeEl = document.getElementById('displayChangeDue');
        if (changeEl) changeEl.innerText = 'Rp ' + changeDue.toLocaleString('id-ID');

        if (method === 'qris' && QRIS_STATIC_PAYLOAD) {
            const dyn = buildDynamicQris(QRIS_STATIC_PAYLOAD, grandTotal);
            const payloadInput = document.getElementById('qrisDynamicPayload');
            const amtLbl = document.getElementById('qrisAmountLabel');
            const qrImg = document.getElementById('qrisQrImage');
            if (payloadInput) payloadInput.value = dyn;
            if (amtLbl) amtLbl.innerText = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');
            if (qrImg && dyn && navigator.onLine && !manualOfflineMode) {
                qrImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(dyn);
                qrImg.classList.remove('hidden');
            }
        }
    }

    // Payment Method Switching inside Modal
    function selectPayMethod(method) {
        document.getElementById('selectPaymentMethod').value = method;

        document.querySelectorAll('#paymentMethodSelector .btn-method').forEach(btn => {
            if (btn.dataset.method === method) {
                btn.className = 'btn-method pos-method-btn is-active py-2 px-3 rounded-xl font-bold text-xs cursor-pointer';
            } else {
                btn.className = 'btn-method pos-method-btn py-2 px-3 rounded-xl font-bold text-xs cursor-pointer';
            }
        });

        document.getElementById('qrisPanel').classList.toggle('hidden', method !== 'qris');
        document.getElementById('creditPanel').classList.toggle('hidden', method !== 'credit');
        document.getElementById('splitPanel').classList.toggle('hidden', method !== 'split');
        document.getElementById('singleAmountWrapper').classList.toggle('hidden', method === 'split');

        const labelAmount = document.getElementById('labelAmountPaid');
        const inputAmount = document.getElementById('inputAmountPaid');

        if (method === 'credit') {
            labelAmount.innerText = 'Uang Muka / DP (Rp):';
            inputAmount.value = 0;
        } else {
            labelAmount.innerText = 'Uang Diterima (Rp):';
        }

        if (method === 'split') {
            const grandTotal = getCurrentGrandTotal();
            if (splitRows.reduce((s, r) => s + r.amount, 0) === 0 && grandTotal > 0) {
                splitRows[0].amount = Math.floor(grandTotal / 2);
                splitRows[1].amount = grandTotal - splitRows[0].amount;
            }
            renderSplitRows();
        }
        calculateTotals();
    }

    function setExactAmount() {
        const grandTotal = getCurrentGrandTotal();
        document.getElementById('inputAmountPaid').value = grandTotal;
        calculateTotals();
    }

    function addQuickCash(val) {
        const input = document.getElementById('inputAmountPaid');
        const curr = parseFloat(input.value) || 0;
        input.value = curr + val;
        calculateTotals();
    }

    // Open & Close Payment Modal
    function openPaymentModal() {
        if (cart.length === 0) return;
        const modal = document.getElementById('modalPayment');
        modal.classList.remove('hidden');
        setExactAmount();
        calculateTotals();
        setTimeout(() => {
            const inp = document.getElementById('inputAmountPaid');
            if (inp) {
                inp.focus({ preventScroll: true });
                inp.select();
            }
        }, 100);
    }

    function closePaymentModal() {
        document.getElementById('modalPayment').classList.add('hidden');
        posSearchInput.focus({ preventScroll: true });
    }

    // Split rows renderer
    function renderSplitRows() {
        const container = document.getElementById('splitRowsContainer');
        container.innerHTML = splitRows.map((row, idx) => `
            <div class="flex items-center gap-2">
                <select onchange="splitRows[${idx}].method = this.value"
                    class="pos-split-select px-2 py-1 rounded-lg pos-input-soft bg-white text-xs font-semibold">
                    <option value="cash" ${row.method === 'cash' ? 'selected' : ''}>Tunai</option>
                    <option value="qris" ${row.method === 'qris' ? 'selected' : ''}>QRIS</option>
                    <option value="transfer" ${row.method === 'transfer' ? 'selected' : ''}>Transfer</option>
                    <option value="debit" ${row.method === 'debit' ? 'selected' : ''}>Debit</option>
                </select>
                <input type="number" value="${row.amount}" min="0"
                    oninput="splitRows[${idx}].amount = parseFloat(this.value) || 0; calculateTotals();"
                    class="flex-1 px-2.5 py-1 rounded-lg pos-input-soft bg-white font-mono text-xs text-right font-bold">
                ${splitRows.length > 1 ? `<button type="button" onclick="removeSplitRow(${idx})" class="px-2 py-1 text-rose-600 font-bold">&times;</button>` : ''}
            </div>
        `).join('');
    }

    function addSplitRow() {
        splitRows.push({ method: 'transfer', amount: 0 });
        renderSplitRows();
        calculateTotals();
    }

    function removeSplitRow(idx) {
        splitRows.splice(idx, 1);
        renderSplitRows();
        calculateTotals();
    }

    // Dynamic QRIS CRC16
    function crc16Ccitt(str) {
        let crc = 0xFFFF;
        for (let i = 0; i < str.length; i++) {
            crc ^= (str.charCodeAt(i) << 8);
            for (let j = 0; j < 8; j++) {
                crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) : (crc << 1);
                crc &= 0xFFFF;
            }
        }
        return crc.toString(16).toUpperCase().padStart(4, '0');
    }

    function buildDynamicQris(staticPayload, amount) {
        if (!staticPayload || amount <= 0) return '';
        let base = staticPayload.trim();
        const crcIdx = base.indexOf('6304');
        if (crcIdx !== -1) base = base.substring(0, crcIdx);
        base = base.replace('010211', '010212');
        const amtStr = String(Math.round(amount));
        const tag54 = '54' + String(amtStr.length).padStart(2, '0') + amtStr;
        const countryIdx = base.indexOf('5802ID');
        const withAmount = countryIdx !== -1
            ? base.slice(0, countryIdx) + tag54 + base.slice(countryIdx)
            : base + tag54;
        const rawForCrc = withAmount + '6304';
        return rawForCrc + crc16Ccitt(rawForCrc);
    }

    // Submit Checkout
    async function submitFinalCheckout() {
        const btn = document.getElementById('btnConfirmPayment');
        const errorAlert = document.getElementById('posErrorAlert');
        const method = document.getElementById('selectPaymentMethod').value;
        const customerId = document.getElementById('selectCustomer').value || null;
        const rxId = document.getElementById('selectPrescription').value || null;
        const discountAmount = parseFloat(document.getElementById('inputDiscount').value) || 0;
        const amountPaid = parseFloat(document.getElementById('inputAmountPaid').value) || 0;

        errorAlert.classList.add('hidden');

        if (cart.length === 0) {
            alert('Keranjang masih kosong!');
            return;
        }

        if (method === 'credit' && !customerId) {
            errorAlert.innerText = 'Transaksi Tempo / Piutang wajib memilih Pelanggan / Pasien terlebih dahulu.';
            errorAlert.classList.remove('hidden');
            return;
        }

        // Offline Mode Support
        if (manualOfflineMode || !navigator.onLine) {
            const queue = getOfflineQueue();
            const offlineInvoice = 'OFFLINE-' + Date.now().toString().slice(-6);
            const payload = {
                items: cart.map(c => ({ product_id: c.id, quantity: c.quantity, unit_price: c.price })),
                customer_id: customerId,
                prescription_id: rxId,
                discount_amount: discountAmount,
                voucher_code: appliedVoucherCode,
                payment_method: method,
                amount_paid: amountPaid,
                due_date: document.getElementById('inputDueDate')?.value || null,
                payment_details: method === 'split' ? splitRows : [],
                notes: 'Transaksi Mode Offline (' + offlineInvoice + ')'
            };
            queue.push(payload);
            localStorage.setItem('pos_offline_queue', JSON.stringify(queue));
            updateDomStocks(cart);
            refreshOfflineQueueBadge();
            closePaymentModal();
            clearCart();
            alert(`Transaksi berhasil disimpan ke antrian offline (${offlineInvoice}).`);
            return;
        }

        const originalText = btn.innerText;
        btn.disabled = true;
        btn.innerText = 'Menyimpan...';

        try {
            const payload = {
                items: cart.map(c => ({ product_id: c.id, quantity: c.quantity, unit_price: c.price })),
                customer_id: customerId,
                prescription_id: rxId,
                discount_amount: discountAmount,
                voucher_code: appliedVoucherCode,
                payment_method: method,
                amount_paid: amountPaid,
                due_date: document.getElementById('inputDueDate')?.value || null,
                payment_details: method === 'split' ? splitRows : [],
                held_cart_id: currentHeldCartId
            };

            const response = await fetch(CHECKOUT_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Gagal memproses transaksi.');
            }

            updateDomStocks(cart);
            closePaymentModal();
            clearCart();
            showReceiptModal(data);
        } catch (err) {
            errorAlert.innerText = err.message;
            errorAlert.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.innerText = originalText;
        }
    }

    function updateDomStocks(soldCart) {
        soldCart.forEach(item => {
            const nextKnown = Math.max(0, (parseFloat(knownProductsStock[item.id] ?? item.stock) || 0) - item.quantity);
            knownProductsStock[item.id] = nextKnown;

            const card = document.querySelector(`.product-card[data-id="${item.id}"]`);
            if (card) {
                card.dataset.stock = nextKnown;
                card.classList.remove('is-empty-stock', 'is-low-stock');
                if (nextKnown <= 0) card.classList.add('is-empty-stock');
                else if (nextKnown <= 10) card.classList.add('is-low-stock');

                const unit = card.dataset.unit || 'PCS';
                const stockLabel = card.querySelector('.pos-stock-label');
                if (stockLabel) {
                    stockLabel.innerText = nextKnown <= 0
                        ? 'Stok Habis'
                        : `Stok: ${nextKnown.toLocaleString('id-ID', { maximumFractionDigits: 0 })} ${unit}`;
                    stockLabel.className = 'pos-stock-label px-1.5 py-0.5 rounded-md text-[10px] font-bold ' +
                        (nextKnown <= 0 ? 'pos-stock-empty' : (nextKnown <= 10 ? 'pos-stock-low' : 'pos-stock-ok'));
                }
            }
        });
    }

    // Receipts & Modals
    function showReceiptModal(data) {
        document.getElementById('receiptModalInvoice').innerText = data.invoice_number;
        document.getElementById('receiptModalTotal').innerText = 'Rp ' + Number(data.grand_total).toLocaleString('id-ID');
        document.getElementById('receiptModalPaid').innerText = 'Rp ' + Number(data.amount_paid).toLocaleString('id-ID');
        document.getElementById('receiptModalChange').innerText = 'Rp ' + Number(data.change_due).toLocaleString('id-ID');
        document.getElementById('btnPrintEtiket').href = data.etiket_url;

        const iframe = document.getElementById('receiptPrintFrame');
        iframe.onload = function() {
            if (localStorage.getItem('pos_auto_print') === '1') printReceiptFrame();
        };
        iframe.src = data.receipt_url + '?embed=1';
        document.getElementById('modalReceiptSuccess').classList.remove('hidden');
    }

    function printReceiptFrame() {
        const iframe = document.getElementById('receiptPrintFrame');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }

    function closeReceiptModal() {
        document.getElementById('modalReceiptSuccess').classList.add('hidden');
        document.getElementById('receiptPrintFrame').src = 'about:blank';
        posSearchInput.value = '';
        syncClearButton();
        posSearchInput.focus({ preventScroll: true });
    }

    // Voucher application
    async function applyVoucherCode() {
        const code = document.getElementById('inputVoucherCode').value.trim();
        const msg = document.getElementById('voucherStatusMsg');
        if (!code) {
            appliedVoucherDiscount = 0;
            appliedVoucherCode = '';
            msg.classList.add('hidden');
            calculateTotals();
            return;
        }

        try {
            const res = await fetch(VALIDATE_VOUCHER_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ code, subtotal: getCurrentSubtotal() })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Voucher tidak valid.');
            appliedVoucherDiscount = parseFloat(data.discount) || 0;
            appliedVoucherCode = data.code;
            msg.innerText = `${data.message} (-Rp ${appliedVoucherDiscount.toLocaleString('id-ID')})`;
            msg.className = 'text-[11px] font-medium text-emerald-700 pt-1';
            msg.classList.remove('hidden');
            calculateTotals();
        } catch (err) {
            appliedVoucherDiscount = 0;
            appliedVoucherCode = '';
            msg.innerText = err.message;
            msg.className = 'text-[11px] font-medium text-rose-600 pt-1';
            msg.classList.remove('hidden');
            calculateTotals();
        }
    }

    // Held carts (Tunda)
    function toggleHeldDrawer() {
        document.getElementById('heldCartDrawer').classList.toggle('hidden');
    }

    function holdCurrentCartQuick() {
        if (cart.length === 0) {
            alert('Keranjang kosong, tidak ada yang dapat ditunda.');
            return;
        }
        document.getElementById('heldCartDrawer').classList.remove('hidden');
        document.getElementById('heldCustomerLabel').focus();
    }

    async function holdCurrentCart() {
        if (cart.length === 0) return;
        const label = document.getElementById('heldCustomerLabel').value.trim();
        try {
            const res = await fetch(HOLD_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ customer_label: label, items: cart })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menyimpan.');

            const hc = data.held_cart;
            const list = document.getElementById('heldCartList');
            const emptyText = document.getElementById('heldEmptyText');
            if (emptyText) emptyText.remove();

            const card = document.createElement('div');
            card.className = 'held-cart-card bg-white border border-amber-200 rounded-lg p-2.5 flex items-center justify-between gap-2 shadow-2xs';
            card.dataset.heldId = hc.id;
            card.innerHTML = `
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">${escapeHtml(hc.label)}</div>
                    <div class="text-[11px] text-slate-500">${hc.items.length} item &bull; Est Rp ${Number(hc.total_estimate).toLocaleString('id-ID')}</div>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" class="btn-load-held pos-btn-emerald px-2.5 py-1 rounded font-semibold text-xs transition cursor-pointer">Muat</button>
                    <button type="button" onclick="deleteHeldCart(${hc.id})" class="px-2 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs">Hapus</button>
                </div>
            `;
            card.querySelector('.btn-load-held').addEventListener('click', () => loadHeldCart(hc.id, hc.items));
            list.prepend(card);

            const totalHeld = document.querySelectorAll('.held-cart-card').length;
            document.getElementById('heldCartCountBadge').innerText = totalHeld;
            document.getElementById('btnHeldBadgeCount').innerText = totalHeld;
            document.getElementById('heldCustomerLabel').value = '';
            clearCart();
        } catch (e) {
            alert(e.message);
        }
    }

    function loadHeldCart(id, items) {
        cart = items.map(it => {
            const card = document.querySelector(`.product-card[data-id="${it.id}"]`);
            const knownStock = Object.prototype.hasOwnProperty.call(knownProductsStock, it.id) ? knownProductsStock[it.id] : null;
            const liveStock = card ? parseFloat(card.dataset.stock) : (knownStock !== null ? knownStock : parseFloat(it.stock || it.quantity));
            return {
                id: parseInt(it.id),
                name: it.name,
                price: parseFloat(it.price),
                unit: it.unit || 'PCS',
                quantity: Math.min(parseFloat(it.quantity), liveStock),
                stock: liveStock
            };
        });
        currentHeldCartId = id;
        renderCart();
        document.getElementById('heldCartDrawer').classList.add('hidden');
    }

    async function deleteHeldCart(id) {
        try {
            const res = await fetch(`{{ url('/sales/hold') }}/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN }
            });
            if (res.ok) {
                const card = document.querySelector(`.held-cart-card[data-held-id="${id}"]`);
                if (card) card.remove();
                const totalHeld = document.querySelectorAll('.held-cart-card').length;
                document.getElementById('heldCartCountBadge').innerText = totalHeld;
                document.getElementById('btnHeldBadgeCount').innerText = totalHeld;
            }
        } catch (e) {
            alert('Gagal menghapus keranjang tertunda.');
        }
    }

    function refreshProductList() {
        fetchProducts(posSearchInput.value.trim(), searchFilterMode).catch(() => {});
    }

    function showShortcutGuide() {
        document.getElementById('modalShortcutGuide').classList.remove('hidden');
    }

    function closeShortcutGuide() {
        document.getElementById('modalShortcutGuide').classList.add('hidden');
    }

    function openPasteModal() {
        alert('Fitur Tempel dari Excel: Salin baris kode/barcode obat dari Excel lalu tempel di kolom pencarian.');
        posSearchInput.focus();
    }

    function onCustomerChange() {
        // Reserved for customer price level adjustment if needed
    }

    // Keyboard Shortcuts
    window.addEventListener('keydown', function(e) {
        const receiptOpen = !document.getElementById('modalReceiptSuccess').classList.contains('hidden');
        const paymentOpen = !document.getElementById('modalPayment').classList.contains('hidden');

        if (receiptOpen) {
            if (e.key === 'Enter') {
                e.preventDefault();
                printReceiptFrame();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeReceiptModal();
            }
            return;
        }

        if (paymentOpen) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitFinalCheckout();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closePaymentModal();
            }
            return;
        }

        if (e.key === 'F1') {
            e.preventDefault();
            showShortcutGuide();
        } else if (e.key === 'F2') {
            e.preventDefault();
            posSearchInput.focus({ preventScroll: true });
            posSearchInput.select();
        } else if (e.key === 'F4') {
            e.preventDefault();
            const cust = document.getElementById('selectCustomer');
            if (cust) cust.focus();
        } else if (e.key === 'F6') {
            e.preventDefault();
            holdCurrentCartQuick();
        } else if (e.key === 'F8') {
            e.preventDefault();
            toggleHeldDrawer();
        } else if (e.key === 'F9') {
            e.preventDefault();
            if (cart.length > 0) openPaymentModal();
        } else if (e.key === 'Escape') {
            closeShortcutGuide();
            posSearchInput.value = '';
            filterProducts();
            posSearchInput.focus({ preventScroll: true });
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        updateAutoPrintUI();
        updateNetworkUI();

        @if(isset($selectedPrescription) && $selectedPrescription)
            @foreach($selectedPrescription->items as $rxItem)
                @if($rxItem->product)
                    addToCart(
                        {{ $rxItem->product->id }},
                        "{{ addslashes($rxItem->product->name) }}",
                        {{ $rxItem->product->sell_price }},
                        "{{ $rxItem->product->baseUnit->code ?? 'PCS' }}",
                        {{ $rxItem->product->total_stock }}
                    );
                    updateQty({{ $rxItem->product->id }}, {{ $rxItem->quantity_prescribed }});
                @endif
            @endforeach
        @endif
    });
</script>
@endsection
