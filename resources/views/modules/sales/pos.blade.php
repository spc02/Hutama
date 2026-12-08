@extends('layouts.app')

@section('title', 'Point of Sale (POS Kasir)')

@section('content')
<style>
    /* Palette: Midnight Slate (#0f172a) + Pharmacy Emerald (#059669) + Warm Amber (#d97706) */
    .pos-btn-neutral {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #334155;
    }
    .pos-btn-neutral:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .pos-btn-slate {
        background: #0f172a;
        color: #ffffff;
    }
    .pos-btn-slate:hover {
        background: #1e293b;
    }
    .pos-search-shell {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        box-shadow: 0 2px 8px -4px rgba(15, 23, 42, 0.08);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pos-search-shell:focus-within {
        border-color: #059669;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.14);
    }
    .pos-filter-active {
        background: #0f172a;
        color: #ffffff;
        border: 1px solid #0f172a;
    }
    .pos-filter-idle {
        background: #ffffff;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .pos-filter-idle:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .pos-prod-card {
        position: relative;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 3px solid #059669;
        border-radius: 0.875rem;
        padding: 0.75rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 96px;
        cursor: pointer;
        user-select: none;
        contain: layout style;
        transition: transform 0.12s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .pos-prod-card:hover {
        transform: translateY(-2px);
        border-color: #059669;
        box-shadow: 0 8px 18px -6px rgba(15, 23, 42, 0.12);
    }
    .pos-prod-card.is-low-stock {
        border-top-color: #d97706;
    }
    .pos-prod-card.is-low-stock:hover {
        border-color: #d97706;
    }
    .pos-prod-card.is-empty-stock {
        border-top-color: #cbd5e1;
        background: #f8fafc;
        opacity: 0.72;
    }
    .pos-prod-card.is-empty-stock:hover {
        border-color: #94a3b8;
    }
    .pos-code-chip {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .pos-unit-chip {
        background: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .pos-drug-badge-rx {
        background: #fff1f2;
        color: #be123c;
        border: 1px solid #fecdd3;
    }
    .pos-drug-badge-bt {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .pos-drug-badge-otc {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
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
        background: #f1f5f9;
        color: #64748b;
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
        border: 1px solid #e2e8f0;
        box-shadow: 0 6px 20px -6px rgba(15, 23, 42, 0.08);
    }
    .pos-cart-header {
        background: #0f172a;
        color: #ffffff;
    }
    .pos-select-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
    }
    .pos-cart-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 3px solid #059669;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pos-cart-item:hover {
        border-color: #cbd5e1;
        border-left-color: #047857;
        box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.06);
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
        border-color: #059669;
        color: #047857;
    }
    .pos-total-box {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
    }
    .pos-pay-btn-active {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: #ffffff;
        box-shadow: 0 8px 18px -4px rgba(5, 150, 105, 0.35);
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
    .pos-modal-header {
        background: #0f172a;
        color: #ffffff;
    }
    .pos-modal-backdrop {
        background: rgba(15, 23, 42, 0.68);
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
        background: #d97706;
        border-color: #b45309;
        color: #ffffff;
    }
    .pos-pill-emerald {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857;
    }
    .pos-pill-emerald:hover {
        background: #d1fae5;
    }
    .pos-pill-emerald.is-on {
        background: #059669;
        border-color: #047857;
        color: #ffffff;
    }
    .pos-btn-emerald {
        background: #059669;
        color: #ffffff;
    }
    .pos-btn-emerald:hover {
        background: #047857;
    }
    .pos-btn-amber-solid {
        background: #d97706;
        color: #ffffff;
    }
    .pos-btn-amber-solid:hover {
        background: #b45309;
    }
    .pos-cart-count-pill {
        background: rgba(255, 255, 255, 0.14);
        color: #f8fafc;
        border: 1px solid rgba(255, 255, 255, 0.22);
    }
    .pos-btn-clear-cart {
        background: transparent;
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: #e2e8f0;
    }
    .pos-btn-clear-cart:hover {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }
    .pos-input-pay {
        border: 2px solid #cbd5e1;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pos-input-pay:focus {
        outline: none;
        border-color: #059669;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.14);
    }
    .pos-input-soft {
        border: 1px solid #cbd5e1;
    }
    .pos-input-soft:focus {
        outline: none;
        border-color: #059669;
    }
    .pos-kbd-chip {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .pos-panel-soft {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }
    .pos-change-box {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }
    .pos-close-white {
        color: rgba(255, 255, 255, 0.78);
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
        background: #059669;
        border-color: #047857;
        color: #ffffff;
        box-shadow: 0 4px 10px -2px rgba(5, 150, 105, 0.28);
    }

    /* Dark mode harmony */
    html.dark .pos-btn-neutral {
        background: #0f172a !important;
        border-color: #334155 !important;
        color: #e2e8f0 !important;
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
    html.dark .pos-code-chip,
    html.dark .pos-unit-chip,
    html.dark .pos-kbd-chip {
        background: #0f172a;
        color: #cbd5e1;
        border-color: #334155;
    }
    html.dark .pos-price-text {
        color: #34d399;
    }
    html.dark .pos-select-box,
    html.dark .pos-panel-soft,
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
        contain: layout style;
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
    .pos-root {
        flex: 1 1 0%;
        min-height: 0;
        height: 100%;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        overflow-y: auto;
    }
    .pos-main-grid {
        flex: 1 1 0%;
        min-height: 0;
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.75rem;
    }
    .pos-pay-btn-disabled {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #64748b;
        cursor: not-allowed;
    }
    @media (min-width: 1024px) {
        .pos-root {
            overflow: hidden;
        }
        .pos-main-grid {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            grid-template-rows: minmax(0, 1fr);
            overflow: hidden;
        }
    }
</style>

<div class="pos-root font-sans select-none">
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
    <div class="pos-main-grid">
        <!-- Left: Search + Product Cards Grid (7fr) -->
        <div class="flex flex-col min-h-0 gap-2 overflow-hidden">
            <!-- Big Search Input Bar -->
            <div class="pos-search-shell rounded-2xl px-3.5 py-2 flex items-center gap-2.5 flex-shrink-0">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <input type="text" id="posSearch" placeholder="Ketik nama obat, zat aktif, kode, atau scan barcode lalu tekan Enter..." autofocus
                    class="flex-1 py-1 text-sm text-slate-800 placeholder:text-slate-400 bg-transparent focus:outline-none font-medium">
                <button type="button" id="btnClearPosSearch" onclick="clearPosSearch()"
                    class="hidden pos-btn-neutral px-2 py-0.5 rounded-md text-xs font-bold transition cursor-pointer">
                    &times;
                </button>
                <span class="pos-kbd-chip text-[10px] font-mono px-2 py-0.5 rounded-md font-bold flex-shrink-0">
                    F2
                </span>
            </div>

            <!-- Filter Tags & Actions -->
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs px-1 flex-shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-slate-500 font-semibold">Mode Cari:</span>
                    <button type="button" id="tabFilterAll" onclick="setSearchFilter('all')"
                        class="pos-filter-active px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer">
                        Semua Obat
                    </button>
                    <button type="button" id="tabFilterBarcode" onclick="setSearchFilter('barcode')"
                        class="pos-filter-idle px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer">
                        Barcode / Kode
                    </button>
                    <span class="hidden sm:inline-flex items-center gap-2 ml-2 text-[10px] text-slate-500">
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Aman</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full" style="background:#d97706"></span>Menipis</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-slate-400"></span>Habis</span>
                    </span>
                </div>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('sales.missed.create') }}"
                        class="pos-btn-neutral px-2.5 py-1 rounded-lg text-xs font-semibold transition">
                        + Obat Kosong
                    </a>
                    <button type="button" onclick="openPasteModal()"
                        class="pos-btn-neutral px-3 py-1 rounded-lg font-semibold text-xs transition cursor-pointer">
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
                        <div class="font-bold text-slate-800 text-xs leading-snug pos-prod-title">
                            {{ $prod->name }}
                        </div>

                        <div class="mt-2 pt-2 border-t border-slate-100 space-y-1">
                            <div>
                                <span class="pos-stock-label {{ $stockBadgeClass }} px-1.5 py-0.5 rounded-md text-[10px] font-bold">
                                    {{ $stock <= 0 ? 'Stok Habis' : 'Stok: '.number_format($stock, 0, ',', '.').' '.($prod->baseUnit->code ?? 'PCS') }}
                                </span>
                            </div>
                            <div class="pos-price-text font-extrabold text-sm font-mono tracking-tight">
                                Rp {{ number_format($prod->sell_price, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Right: Cart (Keranjang) & Bayar (5fr) -->
        <div class="pos-cart-panel rounded-2xl flex flex-col min-h-0 overflow-hidden h-full">
            <!-- Cart Header -->
            <div class="pos-cart-header px-4 py-2 flex items-center justify-between flex-shrink-0">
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
            <div class="px-3 py-2 border-b border-slate-100 bg-slate-50 space-y-1.5 flex-shrink-0">
                @php
                    $initCustId = $selectedCustomer?->id ?? '';
                    $initCustLabel = $selectedCustomer ? ($selectedCustomer->name . ' (' . strtoupper($selectedCustomer->member_level ?? 'Reguler') . ')') : '';
                @endphp
                <div class="relative" id="customerPickerWrap">
                    <input type="hidden" name="customer_id" id="selectCustomer" value="{{ $initCustId }}">
                    <div class="pos-select-box rounded-xl px-2.5 py-1.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-1 min-w-0">
                            <svg class="w-4 h-4 text-slate-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            <input type="text" id="customerSearchInput" value="{{ $initCustLabel }}"
                                placeholder="Pelanggan Umum (ketik nama/HP member...)"
                                autocomplete="off"
                                class="pos-select-clean w-full text-xs font-semibold text-slate-800 bg-transparent focus:ring-0 p-0">
                        </div>
                        <button type="button" id="btnClearCustomer" onclick="clearSelectedCustomer()"
                            class="{{ $initCustId ? '' : 'hidden' }} text-slate-400 hover:text-slate-700 text-xs font-bold px-1 cursor-pointer" title="Reset ke Pelanggan Umum">
                            &times;
                        </button>
                        <span class="pos-kbd-chip text-[10px] font-mono px-1.5 py-0.5 rounded font-bold">
                            F4
                        </span>
                    </div>
                    <div id="customerDropdown" class="hidden absolute left-0 right-0 z-50 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto text-xs"></div>
                </div>

                <!-- Prescription Dropdown -->
                <div class="pos-select-box rounded-xl px-2.5 py-1.5 flex items-center gap-2">
                    <span class="text-[11px] text-slate-700 font-bold flex-shrink-0">Resep:</span>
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

                <!-- Staff / Petugas Melayani Selector -->
                @php
                    $staffChoices = collect($branchEmployees ?? collect())->pluck('name')->filter()->unique()->values();
                    if (! empty($defaultStaffName) && ! $staffChoices->contains($defaultStaffName)) {
                        $staffChoices->prepend($defaultStaffName);
                    }
                @endphp
                <div class="pos-select-box rounded-xl px-2.5 py-1.5 flex items-center gap-2">
                    <span class="text-[11px] text-slate-700 font-bold flex-shrink-0">Staff:</span>
                    <select name="staff_name" id="selectStaffName"
                        class="pos-select-clean flex-1 text-xs font-semibold bg-transparent focus:ring-0 p-0 text-slate-800 cursor-pointer">
                        @forelse($staffChoices as $staffChoice)
                            <option value="{{ $staffChoice }}" {{ ($defaultStaffName ?? '') === $staffChoice ? 'selected' : '' }}>
                                {{ $staffChoice }}
                            </option>
                        @empty
                            <option value="{{ $defaultStaffName ?? auth()->user()?->name }}">
                                {{ $defaultStaffName ?? auth()->user()?->name }}
                            </option>
                        @endforelse
                    </select>
                </div>
            </div>

            <!-- Cart Items Container -->
            <div class="flex-1 overflow-y-auto p-2.5 space-y-2 pos-cart-list min-h-0" id="cartContainer">
                <div id="cartEmptyMessage" class="h-full flex flex-col items-center justify-center text-center p-4">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                    </div>
                    <div class="text-slate-700 font-bold text-sm">Keranjang masih kosong</div>
                    <div class="text-slate-400 text-xs mt-1 pos-empty-hint">Klik kartu obat di sebelah kiri atau scan barcode untuk langsung masuk keranjang</div>
                </div>
            </div>

            <!-- Footer: Total & Action Buttons -->
            <div class="p-3 border-t border-slate-200 bg-white space-y-2 flex-shrink-0">
                <div class="pos-total-box rounded-xl px-3 py-2 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-extrabold text-emerald-700 tracking-wider uppercase block">TOTAL TAGIHAN</span>
                        <span class="text-[11px] text-slate-500 font-medium">Siap diproses kasir</span>
                    </div>
                    <span class="text-2xl font-extrabold text-emerald-700 font-mono tracking-tight" id="displayGrandTotal">
                        Rp 0
                    </span>
                </div>

                <!-- Two Quick Buttons: Tunda (F6) & Antrian (F8) -->
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="holdCurrentCartQuick()"
                        class="pos-btn-neutral py-1.5 px-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <span>Tunda Transaksi</span>
                        <span class="pos-kbd-chip text-[10px] font-mono px-1.5 py-0.5 rounded">F6</span>
                    </button>
                    <button type="button" onclick="toggleHeldDrawer()"
                        class="pos-btn-neutral py-1.5 px-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <span>Antrian <b id="btnHeldBadgeCount" class="px-1.5 py-0.5 rounded-full bg-slate-900 text-white text-[10px]">{{ $heldCarts->count() }}</b></span>
                        <span class="pos-kbd-chip text-[10px] font-mono px-1.5 py-0.5 rounded">F8</span>
                    </button>
                </div>

                <!-- Big BAYAR Button (F9) -->
                <button type="button" id="btnOpenPaymentModal" onclick="openPaymentModal()" disabled
                    class="pos-pay-btn-disabled w-full py-2.5 rounded-xl font-extrabold text-sm tracking-wide transition flex items-center justify-center">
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
    <div class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
        <!-- Header -->
        <div class="px-6 py-4 bg-white border-b border-slate-200 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <h3 class="text-lg font-extrabold text-slate-900">Pembayaran</h3>
                <span class="text-[11px] font-bold font-mono text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md" id="modalItemCountLabel">0 item</span>
            </div>
            <div class="text-right">
                <div class="text-[11px] font-medium text-slate-500">Total bayar</div>
                <div class="text-2xl font-extrabold font-mono text-slate-900 tracking-tight leading-none mt-0.5" id="modalTagihanLabel">Rp 0</div>
            </div>
        </div>

        <!-- Body 2-Column -->
        <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-slate-200 overflow-y-auto flex-1 text-xs">
            <!-- Left Column: Pelanggan & Transaksi -->
            <div class="p-6 space-y-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">PELANGGAN &amp; TRANSAKSI</div>

                <!-- Pelanggan -->
                <div class="relative" id="modalCustomerPickerWrap">
                    <label class="block font-semibold text-slate-700 mb-1.5">Pelanggan <span class="font-normal text-slate-500">(untuk tempo/piutang — opsional)</span></label>
                    <div class="relative">
                        <input type="text" id="modalCustomerSearch" autocomplete="off"
                            placeholder="Cari nama / no HP pelanggan..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 text-xs focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        <button type="button" id="btnClearModalCustomer" onclick="clearSelectedCustomer()"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 text-sm font-bold cursor-pointer">&times;</button>
                    </div>
                    <div id="modalCustomerDropdown" class="hidden absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-44 overflow-y-auto text-xs"></div>

                    <button type="button" onclick="openQuickCustomerModal()"
                        class="mt-2 inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:text-emerald-800 cursor-pointer">
                        + Pelanggan baru
                        <kbd class="px-1.5 py-0.5 text-[10px] font-mono bg-slate-100 border border-slate-200 rounded text-slate-500">Alt+N</kbd>
                    </button>

                    <!-- Quick Add Pelanggan Inline -->
                    <div id="modalQuickCustomerBox" class="hidden mt-2 p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="text-[11px] font-bold text-slate-700">Tambah Pelanggan Baru</div>
                        <input type="text" id="quickCustomerName" placeholder="Nama lengkap pelanggan *"
                            class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                        <input type="text" id="quickCustomerPhone" placeholder="No. HP / WhatsApp (opsional)"
                            class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" onclick="closeQuickCustomerModal()" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white text-slate-600 font-semibold cursor-pointer">Batal</button>
                            <button type="button" id="btnSaveQuickCustomer" onclick="saveQuickCustomer()" class="px-3 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold cursor-pointer">Simpan</button>
                        </div>
                    </div>
                </div>

                <!-- Penjualan Resep -->
                <div class="space-y-2">
                    <label class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-slate-300 cursor-pointer transition bg-white">
                        <input type="checkbox" id="modalRxToggle" onchange="toggleModalRx(this.checked)"
                            class="w-4 h-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600 cursor-pointer">
                        <span class="font-bold text-slate-800">Penjualan resep</span>
                        <span class="text-slate-400 font-normal">isi dokter &amp; apoteker</span>
                    </label>
                    <div id="modalRxBox" class="hidden">
                        <select id="modalRxSelect" onchange="syncRxFromModal()"
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-700 focus:border-emerald-600 outline-none">
                            <option value="">-- Pilih Resep Pasien --</option>
                        </select>
                    </div>
                </div>

                <!-- Sales / Pelayan -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Sales/Pelayan <span class="font-normal text-slate-400">— dari Master Sales</span></label>
                    <select id="modalStaffSelect" onchange="syncStaffFromModal()"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 text-xs focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        <option value="">Klik untuk memilih, atau pilih nama sales...</option>
                    </select>
                </div>

                <!-- Diskon Transaksi -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Diskon transaksi (opsional)</label>
                    <div class="grid grid-cols-2 gap-2">
                        <select id="modalDiscountType" onchange="syncDiscountFromModal()"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 text-xs focus:border-emerald-600 outline-none">
                            <option value="none">Tanpa diskon</option>
                            <option value="nominal">Nominal (Rp)</option>
                            <option value="percent">Persen (%)</option>
                        </select>
                        <input type="number" id="modalDiscountValue" value="0" min="0" oninput="syncDiscountFromModal()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 font-mono font-bold text-xs focus:border-emerald-600 outline-none"
                            placeholder="0">
                    </div>
                    <input type="hidden" id="inputDiscount" value="0">
                </div>

                <!-- Voucher / Kode Promo -->
                <div class="pt-1">
                    <div class="flex items-center gap-1.5">
                        <input type="text" id="inputVoucherCode" placeholder="Kode voucher / promo (opsional)..." list="voucherSuggestions"
                            class="flex-1 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs uppercase focus:bg-white focus:border-emerald-600 outline-none">
                        <datalist id="voucherSuggestions">
                            @foreach($activeVouchers as $v)
                                <option value="{{ $v->code }}">{{ $v->name }}</option>
                            @endforeach
                        </datalist>
                        <button type="button" onclick="applyVoucherCode()"
                            class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs transition cursor-pointer">
                            Pakai
                        </button>
                    </div>
                    <div id="voucherStatusMsg" class="hidden text-[11px] font-medium pt-1"></div>
                </div>
            </div>

            <!-- Right Column: Cara Bayar -->
            <div class="p-6 space-y-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">CARA BAYAR</div>

                <!-- Metode Pembayaran -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Metode pembayaran</label>
                    <div id="paymentMethodSelector" class="space-y-2">
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" onclick="selectPayMethod('cash')" data-method="cash"
                                class="btn-method pos-method-btn is-active py-2.5 px-2.5 rounded-xl font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5">
                                <span>Tunai</span>
                                <kbd class="px-1 py-0.5 text-[9px] font-mono bg-white/80 border border-slate-200 rounded text-slate-500">Alt+1</kbd>
                            </button>
                            <button type="button" onclick="selectPayMethod('qris')" data-method="qris"
                                class="btn-method pos-method-btn py-2.5 px-2.5 rounded-xl font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5">
                                <span>QRIS</span>
                                <kbd class="px-1 py-0.5 text-[9px] font-mono bg-slate-100 border border-slate-200 rounded text-slate-500">Alt+2</kbd>
                            </button>
                            <button type="button" onclick="selectPayMethod('transfer')" data-method="transfer"
                                class="btn-method pos-method-btn py-2.5 px-2.5 rounded-xl font-bold text-xs cursor-pointer flex flex-col items-center justify-center leading-tight">
                                <span>Transfer Bank</span>
                                <kbd class="mt-0.5 px-1 py-0.5 text-[9px] font-mono bg-slate-100 border border-slate-200 rounded text-slate-500">Alt+3</kbd>
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="selectPayMethod('debit')" data-method="debit"
                                class="btn-method pos-method-btn py-1.5 px-2.5 rounded-lg font-semibold text-[11px] cursor-pointer flex items-center justify-center gap-1.5">
                                <span>Kartu Debit</span>
                                <kbd class="px-1 py-0.5 text-[9px] font-mono bg-slate-100 border border-slate-200 rounded text-slate-500">Alt+4</kbd>
                            </button>
                            <button type="button" onclick="selectPayMethod('credit')" data-method="credit"
                                class="btn-method pos-method-btn py-1.5 px-2.5 rounded-lg font-semibold text-[11px] cursor-pointer flex items-center justify-center gap-1.5">
                                <span>Tempo / Piutang</span>
                                <kbd class="px-1 py-0.5 text-[9px] font-mono bg-slate-100 border border-slate-200 rounded text-slate-500">Shift+F9</kbd>
                            </button>
                        </div>
                    </div>
                    <input type="hidden" id="selectPaymentMethod" value="cash">
                </div>

                <!-- Uang Dibayar -->
                <div id="singleAmountWrapper" class="space-y-2">
                    <label class="block font-semibold text-slate-700" id="labelAmountPaid">Uang dibayar</label>
                    <input type="number" id="inputAmountPaid" value="0" min="0" oninput="calculateTotals()"
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-white text-slate-900 text-right font-mono font-extrabold text-2xl focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" onclick="setQuickAmount(50000)"
                            class="py-2 px-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center justify-center gap-1.5 cursor-pointer transition">
                            <span>50rb</span>
                            <kbd class="px-1 py-0.5 text-[9px] font-mono bg-slate-100 border border-slate-200 rounded text-slate-500">F7</kbd>
                        </button>
                        <button type="button" onclick="setQuickAmount(100000)"
                            class="py-2 px-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center justify-center gap-1.5 cursor-pointer transition">
                            <span>100rb</span>
                            <kbd class="px-1 py-0.5 text-[9px] font-mono bg-slate-100 border border-slate-200 rounded text-slate-500">F8</kbd>
                        </button>
                        <button type="button" onclick="setExactAmount()"
                            class="py-2 px-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center justify-center gap-1.5 cursor-pointer transition">
                            <span>Uang Pas</span>
                            <kbd class="px-1 py-0.5 text-[9px] font-mono bg-slate-100 border border-slate-200 rounded text-slate-500">F6</kbd>
                        </button>
                    </div>
                </div>

                <!-- QRIS Dinamis Panel -->
                <div id="qrisPanel" class="hidden pos-panel-soft p-3 rounded-xl space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-800">QRIS Dinamis Otomatis</span>
                        <span class="pos-pill-emerald text-[10px] px-2 py-0.5 rounded font-bold">CRC16 Verified</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <img id="qrisQrImage" src="" alt="QRIS" class="pos-qr-img rounded border border-slate-200 bg-white p-1 hidden">
                        <div class="flex-1 min-w-0 space-y-1">
                            <div class="text-[11px] text-slate-500">Nominal terkunci pada QR:</div>
                            <div class="font-mono font-bold text-sm text-slate-900" id="qrisAmountLabel">Rp 0</div>
                            <input type="text" id="qrisDynamicPayload" readonly
                                class="w-full px-2 py-1 rounded border border-slate-200 bg-white font-mono text-[10px] text-slate-600">
                        </div>
                    </div>
                </div>

                <!-- Credit / Tempo Panel -->
                <div id="creditPanel" class="hidden pos-panel-soft p-3 rounded-xl space-y-2">
                    <div class="font-bold text-slate-800">Pengaturan Tempo Pasien</div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">Jatuh Tempo:</label>
                            <input type="date" id="inputDueDate" value="{{ now()->addDays(30)->toDateString() }}"
                                class="w-full px-2 py-1.5 rounded-lg border border-slate-200 bg-white text-xs">
                        </div>
                        <div>
                            <span class="block text-[10px] font-semibold text-slate-600 mb-0.5">Sisa Tagihan Tempo:</span>
                            <div class="font-mono font-bold text-amber-700 text-sm mt-1" id="displayBalanceDue">Rp 0</div>
                        </div>
                    </div>
                </div>

                <!-- Kembalian -->
                <div class="flex items-center justify-between pt-1">
                    <span class="text-base font-extrabold text-slate-900">Kembalian</span>
                    <span class="text-xl font-extrabold font-mono text-emerald-700" id="displayChangeDue">Rp0</span>
                </div>

                <!-- Split Pembayaran Toggle + Panel -->
                <div>
                    <button type="button" id="btnToggleSplit" onclick="toggleSplitMode()"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:text-emerald-800 cursor-pointer">
                        <span id="splitCaret">▶</span>
                        <span>Split pembayaran (bayar campur)</span>
                    </button>
                    <div id="splitPanel" class="hidden mt-2 pos-panel-soft p-3 rounded-xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">Split Pembayaran</span>
                            <button type="button" onclick="addSplitRow()" class="pos-btn-slate px-2.5 py-0.5 rounded font-bold text-[10px] cursor-pointer">
                                + Tambah Metode
                            </button>
                        </div>
                        <div id="splitRowsContainer" class="space-y-1.5"></div>
                    </div>
                </div>

                <!-- Alert messages -->
                <div id="posErrorAlert" class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"></div>
                <div id="posSuccessAlert" class="hidden p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold"></div>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 bg-white border-t border-slate-200 space-y-3">
            <div class="grid grid-cols-2 gap-3">
                <button type="button" onclick="closePaymentModal()"
                    class="py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-sm flex items-center justify-center gap-2 cursor-pointer transition">
                    <span>Batal</span>
                    <kbd class="px-1.5 py-0.5 text-[10px] font-mono bg-white border border-slate-200 rounded text-slate-500">ESC</kbd>
                </button>
                <button type="button" id="btnConfirmPayment" onclick="submitFinalCheckout()"
                    class="py-3 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold text-sm tracking-wide flex items-center justify-center gap-2 cursor-pointer transition shadow-sm">
                    <span>✓ SELESAI &amp; CETAK</span>
                </button>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-[11px] text-slate-500">
                <span><kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">Esc</kbd> Batal</span>
                <span>&middot;</span>
                <span><kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">F9</kbd> / <kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">Enter</kbd> Selesai &amp; Cetak</span>
                <span>&middot;</span>
                <span><kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">Shift</kbd> + <kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">F9</kbd> Simpan Tempo</span>
                <span>&middot;</span>
                <span><kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">F2</kbd> Uang dibayar</span>
                <span>&middot;</span>
                <span><kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">F6</kbd> Uang Pas</span>
                <span>&middot;</span>
                <span><kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">Alt</kbd> + <kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">1</kbd>...<kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">9</kbd> Metode</span>
                <span>&middot;</span>
                <span><kbd class="px-1.5 py-0.5 font-mono bg-slate-50 border border-slate-200 rounded text-slate-700">F1</kbd> semua pintasan</span>
            </div>
        </div>
    </div>
</div>

@include('modules.sales.partials.receipt-modal')
@include('modules.sales.partials.shortcut-modal')

<script>
    const CSRF_TOKEN = '{{ csrf_token() }}';
    const QRIS_STATIC_PAYLOAD = @json($qrisStatic ?? '');
    const SEARCH_PRODUCTS_URL = '{{ route('sales.pos.products') }}';
    const SEARCH_CUSTOMERS_URL = '{{ route('sales.pos.customers') }}';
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
    @php
        $knownStockMap = $products->mapWithKeys(function ($p) {
            return [$p->id => (float) ($p->getAttribute('branch_stock') ?? 0)];
        });
    @endphp
    const knownProductsStock = @json($knownStockMap);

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
                ? 'pos-pill-emerald is-on px-2.5 py-1 rounded-lg font-bold text-xs transition cursor-pointer'
                : 'pos-btn-neutral px-2.5 py-1 rounded-lg font-semibold text-xs transition cursor-pointer';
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
                : 'pos-btn-neutral px-2.5 py-1 rounded-lg font-medium text-xs transition cursor-pointer';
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
            btnAll.className = 'pos-filter-active px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer';
            btnBarcode.className = 'pos-filter-idle px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer';
        } else {
            btnBarcode.className = 'pos-filter-active px-3.5 py-1 rounded-full font-semibold text-xs transition cursor-pointer';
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
                    <div class="font-bold text-slate-800 text-xs leading-snug pos-prod-title">
                        ${escapeHtml(prod.name)}
                    </div>
                    <div class="mt-2 pt-2 border-t border-slate-100 space-y-1">
                        <div>
                            <span class="pos-stock-label ${stockBadgeClass} px-1.5 py-0.5 rounded-md text-[10px] font-bold">
                                ${stockLabel}
                            </span>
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
                <div id="cartEmptyMessage" class="h-full flex flex-col items-center justify-center text-center p-4">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                    </div>
                    <div class="text-slate-700 font-bold text-sm">Keranjang masih kosong</div>
                    <div class="text-slate-400 text-xs mt-1 pos-empty-hint">Klik kartu obat di sebelah kiri atau scan barcode untuk langsung masuk keranjang</div>
                </div>
            `;
            grandTotalLabel.innerText = 'Rp 0';
            btnBayar.disabled = true;
            btnBayar.className = 'pos-pay-btn-disabled w-full py-2.5 rounded-xl font-extrabold text-sm tracking-wide transition flex items-center justify-center';
            btnBayar.innerText = 'BAYAR SEKARANG (F9)';
            window.scrollTo({ top: prevScrollY, behavior: 'instant' });
            return;
        }

        btnBayar.disabled = false;
        btnBayar.className = 'pos-pay-btn-active w-full py-2.5 rounded-xl font-extrabold text-sm tracking-wide transition flex items-center justify-center';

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
        if (modalTagihan) modalTagihan.innerText = 'Rp' + grandTotal.toLocaleString('id-ID');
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
        if (changeEl) changeEl.innerText = 'Rp' + changeDue.toLocaleString('id-ID');

        const ENABLE_DYNAMIC_QRIS = false;
        if (ENABLE_DYNAMIC_QRIS && method === 'qris' && QRIS_STATIC_PAYLOAD) {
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
            btn.classList.toggle('is-active', btn.dataset.method === method);
        });

        const splitCaret = document.getElementById('splitCaret');
        if (splitCaret) splitCaret.innerText = method === 'split' ? '▼' : '▶';

        document.getElementById('qrisPanel').classList.add('hidden');
        document.getElementById('creditPanel').classList.toggle('hidden', method !== 'credit');
        document.getElementById('splitPanel').classList.toggle('hidden', method !== 'split');
        document.getElementById('singleAmountWrapper').classList.toggle('hidden', method === 'split');

        const labelAmount = document.getElementById('labelAmountPaid');
        const inputAmount = document.getElementById('inputAmountPaid');

        if (method === 'credit') {
            labelAmount.innerText = 'Uang Muka / DP (Rp)';
            inputAmount.value = 0;
        } else {
            labelAmount.innerText = 'Uang dibayar';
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

    function toggleSplitMode() {
        const curr = document.getElementById('selectPaymentMethod')?.value;
        if (curr === 'split') {
            selectPayMethod('cash');
        } else {
            selectPayMethod('split');
        }
    }

    function setQuickAmount(val) {
        const input = document.getElementById('inputAmountPaid');
        if (input) {
            input.value = val;
            calculateTotals();
        }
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

    function syncModalFieldsFromCart() {
        const custSearch = document.getElementById('customerSearchInput');
        const modalCustSearch = document.getElementById('modalCustomerSearch');
        const btnClearModal = document.getElementById('btnClearModalCustomer');
        if (modalCustSearch) {
            modalCustSearch.value = custSearch ? custSearch.value : '';
            if (btnClearModal) {
                btnClearModal.classList.toggle('hidden', !(document.getElementById('selectCustomer')?.value));
            }
        }

        const rxMain = document.getElementById('selectPrescription');
        const rxModal = document.getElementById('modalRxSelect');
        const rxToggle = document.getElementById('modalRxToggle');
        const rxBox = document.getElementById('modalRxBox');
        if (rxMain && rxModal) {
            rxModal.innerHTML = rxMain.innerHTML;
            rxModal.value = rxMain.value;
            const hasRx = !!rxMain.value;
            if (rxToggle) rxToggle.checked = hasRx;
            if (rxBox) rxBox.classList.toggle('hidden', !hasRx);
        }

        const staffMain = document.getElementById('selectStaffName');
        const staffModal = document.getElementById('modalStaffSelect');
        if (staffMain && staffModal) {
            staffModal.innerHTML = staffMain.innerHTML;
            staffModal.value = staffMain.value;
        }

        const discMain = parseFloat(document.getElementById('inputDiscount')?.value) || 0;
        const discType = document.getElementById('modalDiscountType');
        const discVal = document.getElementById('modalDiscountValue');
        if (discType && discVal) {
            if (discMain > 0 && discType.value === 'none') {
                discType.value = 'nominal';
                discVal.value = discMain;
            } else if (discMain === 0) {
                discType.value = 'none';
                discVal.value = 0;
            }
        }
    }

    function syncStaffFromModal() {
        const staffMain = document.getElementById('selectStaffName');
        const staffModal = document.getElementById('modalStaffSelect');
        if (staffMain && staffModal) staffMain.value = staffModal.value;
    }

    function toggleModalRx(checked) {
        const rxBox = document.getElementById('modalRxBox');
        const rxMain = document.getElementById('selectPrescription');
        const rxModal = document.getElementById('modalRxSelect');
        if (rxBox) rxBox.classList.toggle('hidden', !checked);
        if (!checked) {
            if (rxMain) rxMain.value = '';
            if (rxModal) rxModal.value = '';
        }
    }

    function syncRxFromModal() {
        const rxMain = document.getElementById('selectPrescription');
        const rxModal = document.getElementById('modalRxSelect');
        if (rxMain && rxModal) {
            rxMain.value = rxModal.value;
            rxMain.dispatchEvent(new Event('change'));
        }
    }

    function syncDiscountFromModal() {
        const discType = document.getElementById('modalDiscountType')?.value || 'none';
        const rawVal = parseFloat(document.getElementById('modalDiscountValue')?.value) || 0;
        const subtotal = getCurrentSubtotal();
        let nominal = 0;
        if (discType === 'nominal') {
            nominal = Math.max(0, Math.min(subtotal, rawVal));
        } else if (discType === 'percent') {
            const pct = Math.max(0, Math.min(100, rawVal));
            nominal = Math.round(subtotal * (pct / 100));
        } else {
            const valInput = document.getElementById('modalDiscountValue');
            if (valInput && rawVal !== 0) valInput.value = 0;
        }
        const hiddenDisc = document.getElementById('inputDiscount');
        if (hiddenDisc) hiddenDisc.value = nominal;
        calculateTotals();
    }

    function openQuickCustomerModal() {
        const box = document.getElementById('modalQuickCustomerBox');
        if (!box) return;
        box.classList.remove('hidden');
        const nameInp = document.getElementById('quickCustomerName');
        if (nameInp) {
            nameInp.focus({ preventScroll: true });
            nameInp.select();
        }
    }

    function closeQuickCustomerModal() {
        const box = document.getElementById('modalQuickCustomerBox');
        if (box) box.classList.add('hidden');
    }

    async function saveQuickCustomer() {
        const nameInp = document.getElementById('quickCustomerName');
        const phoneInp = document.getElementById('quickCustomerPhone');
        const btn = document.getElementById('btnSaveQuickCustomer');
        const errEl = document.getElementById('posErrorAlert');
        const name = (nameInp?.value || '').trim();
        const phone = (phoneInp?.value || '').trim();
        if (!name) {
            if (nameInp) nameInp.focus();
            return;
        }
        if (btn) btn.disabled = true;
        try {
            const res = await fetch("{{ route('customers.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({ name, phone: phone || null, member_level: 'Umum' })
            });
            if (!res.ok) {
                throw new Error('Gagal menyimpan pelanggan baru (cek hak akses master pelanggan).');
            }
            const searchRes = await fetch(`${SEARCH_CUSTOMERS_URL}?q=${encodeURIComponent(name)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (searchRes.ok) {
                const data = await searchRes.json();
                const found = (data.items || []).find(c => c.name.toLowerCase() === name.toLowerCase()) || (data.items || [])[0];
                if (found) {
                    selectCustomerItem(found.id, `${found.name} (${found.member_level})`);
                }
            }
            if (nameInp) nameInp.value = '';
            if (phoneInp) phoneInp.value = '';
            closeQuickCustomerModal();
        } catch (err) {
            if (errEl) {
                errEl.innerText = err.message || 'Gagal menambah pelanggan baru.';
                errEl.classList.remove('hidden');
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    // Open & Close Payment Modal
    function openPaymentModal() {
        if (cart.length === 0) return;
        const modal = document.getElementById('modalPayment');
        modal.classList.remove('hidden');
        closeQuickCustomerModal();
        syncModalFieldsFromCart();
        selectPayMethod('cash');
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
            const selectedStaffName = document.getElementById('selectStaffName')?.value || '';
            const payload = {
                items: cart.map(c => ({ product_id: c.id, quantity: c.quantity, unit_price: c.price })),
                customer_id: customerId,
                prescription_id: rxId,
                staff_name: selectedStaffName,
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
            const selectedStaffName = document.getElementById('selectStaffName')?.value || '';
            const payload = {
                items: cart.map(c => ({ product_id: c.id, quantity: c.quantity, unit_price: c.price })),
                customer_id: customerId,
                prescription_id: rxId,
                staff_name: selectedStaffName,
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
            card.className = 'held-cart-card bg-white border border-slate-200 rounded-lg p-2.5 flex items-center justify-between gap-2 shadow-2xs';
            card.dataset.heldId = hc.id;
            card.innerHTML = `
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">${escapeHtml(hc.label)}</div>
                    <div class="text-[11px] text-slate-500">${hc.items.length} item &bull; Est Rp ${Number(hc.total_estimate).toLocaleString('id-ID')}</div>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" class="btn-load-held pos-btn-slate px-2.5 py-1 rounded font-semibold text-xs transition cursor-pointer">Muat</button>
                    <button type="button" onclick="deleteHeldCart(${hc.id})" class="px-2 py-1 rounded border border-slate-200 text-rose-600 hover:bg-rose-50 text-xs cursor-pointer">Hapus</button>
                </div>
            `;
            card.querySelector('.btn-load-held').addEventListener('click', () => loadHeldCart(hc.id, hc.items));
            list.prepend(card);

            const totalHeld = document.querySelectorAll('.held-cart-card').length;
            const topHeldBadge = document.getElementById('heldCartCountBadge');
            if (topHeldBadge) topHeldBadge.innerText = totalHeld;
            const btnHeldBadge = document.getElementById('btnHeldBadgeCount');
            if (btnHeldBadge) btnHeldBadge.innerText = totalHeld;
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
                const topHeldBadge = document.getElementById('heldCartCountBadge');
                if (topHeldBadge) topHeldBadge.innerText = totalHeld;
                const btnHeldBadge = document.getElementById('btnHeldBadgeCount');
                if (btnHeldBadge) btnHeldBadge.innerText = totalHeld;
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

    const customerIdInput = document.getElementById('selectCustomer');
    const customerSearchInput = document.getElementById('customerSearchInput');
    const customerDropdown = document.getElementById('customerDropdown');
    const btnClearCustomer = document.getElementById('btnClearCustomer');
    const modalCustomerSearch = document.getElementById('modalCustomerSearch');
    const modalCustomerDropdown = document.getElementById('modalCustomerDropdown');
    const btnClearModalCustomer = document.getElementById('btnClearModalCustomer');
    let customerSearchTimer = null;
    let customerSearchAbort = null;

    function clearSelectedCustomer() {
        if (customerIdInput) customerIdInput.value = '';
        if (customerSearchInput) customerSearchInput.value = '';
        if (modalCustomerSearch) modalCustomerSearch.value = '';
        if (btnClearCustomer) btnClearCustomer.classList.add('hidden');
        if (btnClearModalCustomer) btnClearModalCustomer.classList.add('hidden');
        if (customerDropdown) customerDropdown.classList.add('hidden');
        if (modalCustomerDropdown) modalCustomerDropdown.classList.add('hidden');
        onCustomerChange();
    }

    function selectCustomerItem(id, label) {
        if (customerIdInput) customerIdInput.value = String(id);
        if (customerSearchInput) customerSearchInput.value = label;
        if (modalCustomerSearch) modalCustomerSearch.value = label;
        if (btnClearCustomer) btnClearCustomer.classList.remove('hidden');
        if (btnClearModalCustomer) btnClearModalCustomer.classList.remove('hidden');
        if (customerDropdown) customerDropdown.classList.add('hidden');
        if (modalCustomerDropdown) modalCustomerDropdown.classList.add('hidden');
        onCustomerChange();
    }

    async function fetchCustomersRemote(query, dropdownEl = customerDropdown) {
        if (!dropdownEl) return;
        if (customerSearchAbort) customerSearchAbort.abort();
        customerSearchAbort = new AbortController();

        const res = await fetch(`${SEARCH_CUSTOMERS_URL}?q=${encodeURIComponent(query || '')}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: customerSearchAbort.signal
        });
        if (!res.ok) return;
        const data = await res.json();
        const items = Array.isArray(data.items) ? data.items : [];

        let html = `
            <button type="button" data-choose-general="1"
                class="w-full text-left px-3 py-2 hover:bg-slate-50 border-b border-slate-100 text-slate-600 font-semibold cursor-pointer">
                Pelanggan Umum (Non-Member)
            </button>
        `;

        if (items.length === 0) {
            html += `<div class="px-3 py-2 text-slate-400 italic">Member tidak ditemukan.</div>`;
        } else {
            html += items.map(c => {
                const label = `${c.name} (${c.member_level})`;
                const phoneText = c.phone ? ` &bull; ${escapeHtml(c.phone)}` : '';
                return `
                    <button type="button" data-cust-id="${c.id}" data-cust-label="${escapeHtml(label)}"
                        class="pos-cust-opt w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-100 last:border-b-0 flex items-center justify-between gap-2 cursor-pointer">
                        <span class="font-semibold text-slate-800">${escapeHtml(c.name)}${phoneText}</span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold">${escapeHtml(c.member_level)}</span>
                    </button>
                `;
            }).join('');
        }

        dropdownEl.innerHTML = html;
        const btnGeneral = dropdownEl.querySelector('[data-choose-general]');
        if (btnGeneral) {
            btnGeneral.addEventListener('click', clearSelectedCustomer);
        }
        dropdownEl.querySelectorAll('.pos-cust-opt').forEach(btn => {
            btn.addEventListener('click', () => {
                selectCustomerItem(btn.dataset.custId, btn.dataset.custLabel);
            });
        });
        dropdownEl.classList.remove('hidden');
    }

    if (customerSearchInput) {
        customerSearchInput.addEventListener('focus', function() {
            fetchCustomersRemote(customerIdInput?.value ? '' : customerSearchInput.value.trim(), customerDropdown).catch(() => {});
        });
        customerSearchInput.addEventListener('input', function() {
            if (customerIdInput) customerIdInput.value = '';
            if (btnClearCustomer) btnClearCustomer.classList.toggle('hidden', customerSearchInput.value.trim() === '');
            clearTimeout(customerSearchTimer);
            customerSearchTimer = setTimeout(() => {
                fetchCustomersRemote(customerSearchInput.value.trim(), customerDropdown).catch(() => {});
            }, 180);
        });
    }

    if (modalCustomerSearch) {
        modalCustomerSearch.addEventListener('focus', function() {
            fetchCustomersRemote(customerIdInput?.value ? '' : modalCustomerSearch.value.trim(), modalCustomerDropdown).catch(() => {});
        });
        modalCustomerSearch.addEventListener('input', function() {
            if (customerIdInput) customerIdInput.value = '';
            if (btnClearModalCustomer) btnClearModalCustomer.classList.toggle('hidden', modalCustomerSearch.value.trim() === '');
            clearTimeout(customerSearchTimer);
            customerSearchTimer = setTimeout(() => {
                fetchCustomersRemote(modalCustomerSearch.value.trim(), modalCustomerDropdown).catch(() => {});
            }, 180);
        });
    }

    document.addEventListener('click', function(e) {
        const wrap = document.getElementById('customerPickerWrap');
        if (wrap && !wrap.contains(e.target) && customerDropdown) {
            customerDropdown.classList.add('hidden');
        }
        const modalWrap = document.getElementById('modalCustomerPickerWrap');
        if (modalWrap && !modalWrap.contains(e.target) && modalCustomerDropdown) {
            modalCustomerDropdown.classList.add('hidden');
        }
    });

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
            const activeId = document.activeElement?.id || '';
            if (e.key === 'Escape') {
                e.preventDefault();
                closePaymentModal();
            } else if (e.key === 'F1') {
                e.preventDefault();
                showShortcutGuide();
            } else if (e.key === 'F2') {
                e.preventDefault();
                const inp = document.getElementById('inputAmountPaid');
                if (inp) {
                    inp.focus({ preventScroll: true });
                    inp.select();
                }
            } else if (e.key === 'F6') {
                e.preventDefault();
                setExactAmount();
            } else if (e.key === 'F7') {
                e.preventDefault();
                setQuickAmount(50000);
            } else if (e.key === 'F8') {
                e.preventDefault();
                setQuickAmount(100000);
            } else if (e.key === 'F9') {
                e.preventDefault();
                if (e.shiftKey) {
                    selectPayMethod('credit');
                } else {
                    submitFinalCheckout();
                }
            } else if (e.altKey && e.key === '1') {
                e.preventDefault();
                selectPayMethod('cash');
            } else if (e.altKey && e.key === '2') {
                e.preventDefault();
                selectPayMethod('qris');
            } else if (e.altKey && e.key === '3') {
                e.preventDefault();
                selectPayMethod('transfer');
            } else if (e.altKey && e.key === '4') {
                e.preventDefault();
                selectPayMethod('debit');
            } else if (e.altKey && e.key === '5') {
                e.preventDefault();
                selectPayMethod('credit');
            } else if (e.altKey && (e.key === 'n' || e.key === 'N')) {
                e.preventDefault();
                openQuickCustomerModal();
            } else if (e.key === 'Enter') {
                if (activeId === 'inputVoucherCode') {
                    e.preventDefault();
                    applyVoucherCode();
                } else if (activeId === 'quickCustomerName' || activeId === 'quickCustomerPhone') {
                    e.preventDefault();
                    saveQuickCustomer();
                } else {
                    e.preventDefault();
                    submitFinalCheckout();
                }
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
            const cust = document.getElementById('customerSearchInput');
            if (cust) {
                cust.focus();
                cust.select();
            }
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
