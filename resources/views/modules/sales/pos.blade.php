@extends('layouts.app')

@section('title', 'Point of Sale (POS Kasir)')

@section('content')
<div class="h-full flex flex-col space-y-2.5 overflow-hidden font-sans select-none">
    <!-- Top Action / Info Bar -->
    <div class="bg-white px-4 py-2 rounded-xl border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-3 flex-shrink-0">
        <!-- Left: Brand / Title, Shift & User Avatar -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2">
                <span class="text-base font-extrabold text-slate-900 tracking-tight">POS Kasir</span>
                <span class="text-xs text-slate-400 font-medium">Hataka • {{ auth()->user()->branch->name ?? 'Gudang Utama' }}</span>
            </div>

            <!-- User Badge -->
            <div class="flex items-center gap-2 pl-2 border-l border-slate-200">
                <div class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs uppercase">
                    {{ substr(auth()->user()->name, 0, 1) }}
                </div>
                <div class="leading-tight">
                    <div class="text-xs font-bold text-slate-800">{{ auth()->user()->name }}</div>
                    <div class="text-[10px] text-slate-400 font-mono">{{ auth()->user()->username ?? 'kasir' }}</div>
                </div>
            </div>

            <!-- Navigation Buttons: Pintasan, Kasir Lengkap, Beranda -->
            <div class="flex items-center gap-1.5 ml-2">
                <button type="button" onclick="showShortcutGuide()"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 text-xs font-medium shadow-2xs">
                    Pintasan (F1)
                </button>
                <a href="{{ route('sales.index') }}"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 text-xs font-medium shadow-2xs">
                    Kasir Lengkap
                </a>
                <a href="{{ route('dashboard') }}"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 text-xs font-medium shadow-2xs">
                    Beranda
                </a>
            </div>
        </div>

        <!-- Right: Statuses & Quick Controls -->
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <!-- Sync & Stock Status -->
            <div class="text-slate-400 text-xs flex items-center gap-1">
                <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                </svg>
                <span>{{ $products->count() }} produk - stok per {{ now()->format('d/m, H.i') }} (baru saja)</span>
            </div>

            <!-- Mode Offline Toggle -->
            <button type="button" id="btnToggleOffline" onclick="toggleOfflineMode()"
                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 font-medium text-xs">
                Mode Offline: OFF
            </button>

            <!-- Cetak Struk Switch -->
            <button type="button" id="btnToggleAutoPrint" onclick="toggleAutoPrint()"
                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 font-medium text-xs">
                Cetak struk setelah bayar: <span id="autoPrintStatusText">OFF</span>
            </button>

            <!-- Action buttons: Tarik Data, Antrian, Panduan -->
            <button type="button" onclick="refreshProductList()"
                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-medium text-xs shadow-2xs">
                Tarik Data
            </button>
            <button type="button" onclick="toggleHeldDrawer()"
                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-medium text-xs shadow-2xs">
                Antrian (<span id="heldCartCountBadge">{{ $heldCarts->count() }}</span>)
            </button>
            <button type="button" onclick="showShortcutGuide()"
                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-medium text-xs shadow-2xs">
                Panduan
            </button>

            @if(!$activeShift)
                <a href="{{ route('shifts.open.form') }}"
                    class="px-3 py-1 rounded-lg bg-emerald-600 text-white font-semibold text-xs hover:bg-emerald-700 shadow-2xs">
                    Buka Shift
                </a>
            @else
                <a href="{{ route('shifts.close.form', $activeShift->id) }}"
                    class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-medium text-xs">
                    Tutup Shift
                </a>
            @endif
        </div>
    </div>

    <!-- Hidden sync alert when offline queue exists -->
    <div id="offlineSyncBanner" class="hidden bg-amber-50 border border-amber-200 text-amber-800 px-4 py-2 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center gap-2">
            <span class="font-bold">Mode Offline Terdeteksi:</span>
            <span>Terdapat <span id="offlineQueueCount">0</span> transaksi tersimpan di memori lokal.</span>
        </div>
        <button type="button" onclick="syncOfflineQueue()" class="px-3 py-1 bg-amber-600 text-white rounded-lg font-bold hover:bg-amber-700">
            Sync Sekarang
        </button>
    </div>

    <!-- Antrian / Held Carts Drawer -->
    <div id="heldCartDrawer" class="hidden bg-amber-50/90 border border-amber-200 rounded-xl p-4 text-xs space-y-3">
        <div class="flex items-center justify-between">
            <div class="font-bold text-amber-900 text-sm">Daftar Antrian & Keranjang Ditunda</div>
            <div class="flex items-center gap-2">
                <input type="text" id="heldCustomerLabel" placeholder="Nama Pasien / Keterangan..."
                    class="px-3 py-1 rounded-lg border border-amber-300 bg-white text-xs w-64">
                <button type="button" onclick="holdCurrentCart()"
                    class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-lg">
                    Tunda Keranjang Ini (F6)
                </button>
                <button type="button" onclick="toggleHeldDrawer()"
                    class="px-2.5 py-1 border border-amber-300 text-amber-800 hover:bg-amber-100 rounded-lg">
                    Tutup
                </button>
            </div>
        </div>
        <div id="heldCartList" class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
            @forelse($heldCarts as $hc)
                @php $est = collect($hc->items ?? [])->sum(fn ($i) => ((float) ($i['quantity'] ?? 0)) * ((float) ($i['price'] ?? $i['unit_price'] ?? 0))); @endphp
                <div class="held-cart-card bg-white border border-amber-200 rounded-lg p-2.5 flex items-center justify-between gap-2 shadow-2xs" data-held-id="{{ $hc->id }}">
                    <div class="min-w-0">
                        <div class="font-bold text-slate-900 truncate">{{ $hc->label }}</div>
                        <div class="text-[11px] text-slate-500">
                            {{ count($hc->items ?? []) }} item • Est Rp {{ number_format($est, 0, ',', '.') }} • {{ $hc->created_at->format('H:i') }}
                        </div>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" onclick='loadHeldCart({{ $hc->id }}, @json($hc->items))'
                            class="px-2.5 py-1 rounded bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800">
                            Muat
                        </button>
                        <button type="button" onclick="deleteHeldCart({{ $hc->id }})"
                            class="px-2 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs">
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <div class="text-amber-700/80 italic col-span-full py-2" id="heldEmptyText">Tidak ada transaksi yang sedang ditunda.</div>
            @endforelse
        </div>
    </div>

    <!-- Main Two Column Layout: Left (Catalog/Search) + Right (Cart & Checkout) -->
    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-stretch min-h-0 overflow-hidden">
        <!-- Left: Search + Product Cards Grid (7 Cols) -->
        <div class="lg:col-span-7 flex flex-col min-h-0 space-y-2.5 overflow-hidden">
            <!-- Big Search Input Bar -->
            <div class="bg-white rounded-xl border border-slate-200/90 p-2 shadow-xs flex-shrink-0">
                <input type="text" id="posSearch" placeholder="Ketik nama obat, zat aktif, atau scan barcode..." autofocus
                    class="w-full px-3 py-1.5 text-sm text-slate-800 placeholder-slate-400 bg-transparent focus:outline-none font-medium">
            </div>

            <!-- Filter Tags & Actions -->
            <div class="flex items-center justify-between text-xs px-0.5 flex-shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-medium">Cari:</span>
                    <button type="button" id="tabFilterAll" onclick="setSearchFilter('all')"
                        class="px-3 py-1 rounded-full bg-slate-800 text-white font-semibold text-xs transition">
                        Semua
                    </button>
                    <button type="button" id="tabFilterBarcode" onclick="setSearchFilter('barcode')"
                        class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200 font-medium text-xs transition">
                        Barcode saja
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('sales.missed.create') }}"
                        class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium">
                        + Obat Kosong
                    </a>
                    <button type="button" onclick="openPasteModal()"
                        class="px-3 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-medium text-xs shadow-2xs">
                        Tempel dari Excel
                    </button>
                </div>
            </div>

            <!-- Products Card Grid (Only This Element Scrolls) -->
            <div class="flex-1 overflow-y-auto pr-1 pb-1 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 content-start min-h-0" id="productListGrid">
                @foreach($products as $prod)
                    <div class="product-card bg-white border border-slate-200/90 hover:border-emerald-500 hover:shadow-sm rounded-xl p-3 flex flex-col justify-between cursor-pointer transition select-none group min-h-[110px]"
                        data-id="{{ $prod->id }}"
                        data-name="{{ $prod->name }}"
                        data-code="{{ $prod->code }}"
                        data-barcode="{{ $prod->barcode ?? '' }}"
                        data-generic="{{ $prod->generic_name ?? '' }}"
                        data-price="{{ $prod->sell_price }}"
                        data-unit="{{ $prod->baseUnit->code ?? 'PCS' }}"
                        data-stock="{{ $prod->total_stock }}"
                        onclick="addToCart({{ $prod->id }}, '{{ addslashes($prod->name) }}', {{ $prod->sell_price }}, '{{ $prod->baseUnit->code ?? 'PCS' }}', {{ $prod->total_stock }})">
                        <div>
                            <div class="font-bold text-slate-800 text-xs leading-snug line-clamp-2 group-hover:text-emerald-700">
                                {{ $prod->name }}
                            </div>
                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                {{ $prod->code }}
                            </div>
                        </div>

                        <div class="mt-2 pt-1 border-t border-slate-100 flex flex-col">
                            <div class="text-[11px] font-semibold {{ $prod->total_stock <= 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                Stok: {{ number_format($prod->total_stock, 0, ',', '.') }} {{ $prod->baseUnit->code ?? 'PCS' }}
                            </div>
                            <div class="font-extrabold text-xs text-slate-900 font-mono mt-0.5">
                                Rp{{ number_format($prod->sell_price, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Right: Cart (Keranjang) & Bayar (5 Cols) -->
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs flex flex-col min-h-0 overflow-hidden h-full">
            <!-- Cart Header -->
            <div class="p-3 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
                <span class="font-extrabold text-sm text-slate-800">Keranjang</span>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-700"><span id="cartCountHeader">0</span> item</span>
                    <button type="button" onclick="clearCart()"
                        class="px-2 py-0.5 rounded text-[11px] font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 transition">
                        Kosongkan
                    </button>
                </div>
            </div>

            <!-- Customer / Patient Selector Bar (Klik untuk pilih / tambah pelanggan) -->
            <div class="px-3 py-2 border-b border-slate-100 bg-slate-50/50 flex-shrink-0">
                <div class="border border-slate-200 rounded-xl p-2 bg-white flex items-center justify-between gap-2 shadow-2xs">
                    <div class="flex items-center gap-2 flex-1 min-w-0">
                        <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <select name="customer_id" id="selectCustomer" onchange="onCustomerChange()"
                            class="w-full text-xs font-semibold text-slate-800 bg-transparent border-none focus:ring-0 p-0 cursor-pointer">
                            <option value="">Pelanggan umum (klik untuk pilih pelanggan)</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ (isset($selectedPrescription) && $selectedPrescription->patient_name === $c->name) ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ strtoupper($c->member_level ?? 'Reguler') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-semibold border border-slate-200">
                        F4
                    </span>
                </div>

                <!-- Prescription Dropdown (Optional / Collapse) -->
                <div class="mt-1.5 flex items-center gap-2">
                    <span class="text-[11px] text-slate-500 font-medium">Resep:</span>
                    <select name="prescription_id" id="selectPrescription"
                        class="flex-1 text-xs py-1 px-2 rounded-lg border border-slate-200 bg-white text-slate-700">
                        <option value="">-- Tanpa Resep (OTC) --</option>
                        @foreach($prescriptions as $rx)
                            <option value="{{ $rx->id }}" {{ (isset($selectedPrescription) && $selectedPrescription->id === $rx->id) ? 'selected' : '' }}>
                                {{ $rx->prescription_number }} ({{ $rx->patient_name }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Cart Items Container -->
            <div class="flex-1 overflow-y-auto p-3 space-y-2 [overflow-anchor:none] min-h-0" id="cartContainer">
                <div id="cartEmptyMessage" class="h-full flex flex-col items-center justify-center text-center p-4">
                    <div class="text-slate-500 font-semibold text-sm">Keranjang kosong</div>
                    <div class="text-slate-400 text-xs mt-1">Tap item untuk ubah unit / harga / diskon</div>
                </div>
            </div>

            <!-- Footer: Total & Action Buttons (Tunda Transaksi, Transaksi Tertunda, BAYAR) -->
            <div class="p-3.5 border-t border-slate-100 bg-white space-y-2.5 flex-shrink-0">
                <div class="flex items-baseline justify-between">
                    <span class="text-xs font-bold text-slate-400 tracking-wider uppercase">TOTAL</span>
                    <span class="text-3xl font-black text-slate-900 font-mono tracking-tight" id="displayGrandTotal">
                        Rp0
                    </span>
                </div>

                <!-- Two Small Buttons: Tunda transaksi (F6), Transaksi tertunda 0 (F8) -->
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="holdCurrentCartQuick()"
                        class="py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold flex items-center justify-center gap-1.5 transition">
                        <span>Tunda transaksi</span>
                        <span class="text-[10px] font-mono px-1 rounded bg-white border border-slate-200 text-slate-400">F6</span>
                    </button>
                    <button type="button" onclick="toggleHeldDrawer()"
                        class="py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold flex items-center justify-center gap-1.5 transition">
                        <span>Transaksi tertunda <b id="btnHeldBadgeCount">{{ $heldCarts->count() }}</b></span>
                        <span class="text-[10px] font-mono px-1 rounded bg-white border border-slate-200 text-slate-400">F8</span>
                    </button>
                </div>

                <!-- Big BAYAR Button (F9) -->
                <button type="button" id="btnOpenPaymentModal" onclick="openPaymentModal()" disabled
                    class="w-full py-3 rounded-xl bg-slate-300 text-slate-500 font-black text-sm tracking-wide cursor-not-allowed transition flex items-center justify-center shadow-xs">
                    BAYAR (F9)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL PEMBAYARAN LENGKAP (Checkout Dialog) -->
<!-- ========================================== -->
<div id="modalPayment" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
        <!-- Header -->
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Pembayaran Kasir</h3>
                <p class="text-xs text-slate-500">Pilih metode pembayaran dan masukkan nominal bayar</p>
            </div>
            <button type="button" onclick="closePaymentModal()" class="text-slate-400 hover:text-slate-600 text-2xl font-bold leading-none">&times;</button>
        </div>

        <!-- Body Form -->
        <div class="p-5 overflow-y-auto space-y-4 text-xs">
            <!-- Total Info Header Card -->
            <div class="p-3.5 bg-slate-900 text-white rounded-xl flex items-center justify-between">
                <div>
                    <div class="text-[11px] text-slate-300">Total Tagihan:</div>
                    <div class="text-2xl font-black font-mono" id="modalTagihanLabel">Rp 0</div>
                </div>
                <div class="text-right">
                    <div class="text-[11px] text-slate-300">Jumlah Item:</div>
                    <div class="text-sm font-bold font-mono" id="modalItemCountLabel">0 item</div>
                </div>
            </div>

            <!-- Voucher Code Bar -->
            <div class="space-y-1">
                <label class="font-bold text-slate-700">Voucher / Promo:</label>
                <div class="flex items-center gap-1.5">
                    <input type="text" id="inputVoucherCode" placeholder="Masukkan kode promo..." list="voucherSuggestions"
                        class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-xs uppercase bg-white">
                    <datalist id="voucherSuggestions">
                        @foreach($activeVouchers as $v)
                            <option value="{{ $v->code }}">{{ $v->name }}</option>
                        @endforeach
                    </datalist>
                    <button type="button" onclick="applyVoucherCode()"
                        class="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold">
                        Terapkan
                    </button>
                </div>
                <div id="voucherStatusMsg" class="hidden text-[11px] font-medium pt-1"></div>
            </div>

            <!-- Diskon Manual -->
            <div class="flex items-center justify-between gap-3 pt-1 border-t border-slate-100">
                <span class="font-semibold text-slate-700">Diskon Manual (Rp):</span>
                <input type="number" id="inputDiscount" value="0" min="0" oninput="calculateTotals()"
                    class="w-36 px-3 py-1.5 rounded-lg border border-slate-300 text-right font-mono text-xs font-bold bg-white">
            </div>

            <!-- Metode Bayar Selector -->
            <div class="space-y-1.5 pt-2 border-t border-slate-100">
                <label class="font-bold text-slate-700 block">Metode Pembayaran:</label>
                <div class="grid grid-cols-3 gap-2" id="paymentMethodSelector">
                    <button type="button" onclick="selectPayMethod('cash')" data-method="cash"
                        class="btn-method py-2 px-3 rounded-xl border border-slate-300 font-bold text-xs bg-slate-900 text-white transition">
                        💵 Tunai
                    </button>
                    <button type="button" onclick="selectPayMethod('qris')" data-method="qris"
                        class="btn-method py-2 px-3 rounded-xl border border-slate-200 font-bold text-xs bg-white text-slate-700 hover:bg-slate-50 transition">
                        📱 QRIS
                    </button>
                    <button type="button" onclick="selectPayMethod('debit')" data-method="debit"
                        class="btn-method py-2 px-3 rounded-xl border border-slate-200 font-bold text-xs bg-white text-slate-700 hover:bg-slate-50 transition">
                        💳 Kartu Debit
                    </button>
                    <button type="button" onclick="selectPayMethod('transfer')" data-method="transfer"
                        class="btn-method py-2 px-3 rounded-xl border border-slate-200 font-bold text-xs bg-white text-slate-700 hover:bg-slate-50 transition">
                        🏦 Transfer
                    </button>
                    <button type="button" onclick="selectPayMethod('credit')" data-method="credit"
                        class="btn-method py-2 px-3 rounded-xl border border-slate-200 font-bold text-xs bg-white text-slate-700 hover:bg-slate-50 transition">
                        ⏳ Tempo / Piutang
                    </button>
                    <button type="button" onclick="selectPayMethod('split')" data-method="split"
                        class="btn-method py-2 px-3 rounded-xl border border-slate-200 font-bold text-xs bg-white text-slate-700 hover:bg-slate-50 transition">
                        🔀 Split (2+)
                    </button>
                </div>
                <input type="hidden" id="selectPaymentMethod" value="cash">
            </div>

            <!-- Nominal Uang Diterima -->
            <div id="singleAmountWrapper" class="space-y-1 pt-2">
                <div class="flex items-center justify-between">
                    <label class="font-bold text-slate-700" id="labelAmountPaid">Uang Diterima (Rp):</label>
                    <div class="flex gap-1">
                        <button type="button" onclick="setExactAmount()" class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-600 hover:bg-slate-200">Uang Pas</button>
                        <button type="button" onclick="addQuickCash(10000)" class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600 hover:bg-slate-200">+10rb</button>
                        <button type="button" onclick="addQuickCash(20000)" class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600 hover:bg-slate-200">+20rb</button>
                        <button type="button" onclick="addQuickCash(50000)" class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600 hover:bg-slate-200">+50rb</button>
                        <button type="button" onclick="addQuickCash(100000)" class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600 hover:bg-slate-200">+100rb</button>
                    </div>
                </div>
                <input type="number" id="inputAmountPaid" value="0" min="0" oninput="calculateTotals()"
                    class="w-full px-3 py-2.5 rounded-xl border border-slate-300 font-mono font-black text-lg bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
            </div>

            <!-- QRIS Dinamis Panel -->
            <div id="qrisPanel" class="hidden p-3 rounded-xl bg-blue-50 border border-blue-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-blue-900">QRIS Dinamis Otomatis</span>
                    <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">CRC16 Verified</span>
                </div>
                <div class="flex items-center gap-3">
                    <img id="qrisQrImage" src="" alt="QRIS" class="w-24 h-24 rounded border border-blue-200 bg-white p-1 hidden">
                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="text-[11px] text-blue-800">Nominal terkunci pada QR:</div>
                        <div class="font-mono font-bold text-sm text-blue-950" id="qrisAmountLabel">Rp 0</div>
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
                            class="w-full px-2 py-1.5 rounded-lg border border-amber-300 bg-white text-xs">
                    </div>
                    <div>
                        <span class="block text-[10px] font-semibold text-amber-900 mb-0.5">Sisa Tagihan Tempo:</span>
                        <div class="font-mono font-bold text-amber-950 text-sm mt-1" id="displayBalanceDue">Rp 0</div>
                    </div>
                </div>
            </div>

            <!-- Split Panel -->
            <div id="splitPanel" class="hidden p-3 rounded-xl bg-slate-100 border border-slate-300 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-800">Split Pembayaran</span>
                    <button type="button" onclick="addSplitRow()" class="px-2 py-0.5 rounded bg-slate-800 text-white font-bold text-[10px]">
                        + Tambah Metode
                    </button>
                </div>
                <div id="splitRowsContainer" class="space-y-1.5"></div>
            </div>

            <!-- Kembalian Card -->
            <div class="p-3 rounded-xl bg-slate-100 flex items-center justify-between font-mono">
                <span class="font-sans font-bold text-slate-600">Kembalian:</span>
                <span class="font-black text-lg text-slate-900" id="displayChangeDue">Rp 0</span>
            </div>

            <!-- Alert messages -->
            <div id="posErrorAlert" class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"></div>
            <div id="posSuccessAlert" class="hidden p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold"></div>
        </div>

        <!-- Footer Submit Button -->
        <div class="px-5 py-4 border-t border-slate-200 bg-white flex items-center justify-between gap-3">
            <button type="button" onclick="closePaymentModal()"
                class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-bold hover:bg-slate-50 transition text-xs">
                Kembali
            </button>
            <button type="button" id="btnConfirmPayment" onclick="submitFinalCheckout()"
                class="flex-1 py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-black text-sm tracking-wide transition shadow-sm">
                Konfirmasi & Cetak Struk (Enter)
            </button>
        </div>
    </div>
</div>

<!-- Modal Dialog Struk Berhasil -->
<div id="modalReceiptSuccess" class="fixed inset-0 bg-slate-900/70 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
        <div class="bg-emerald-600 text-white px-5 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold">✓</div>
                <div>
                    <h3 class="font-bold text-sm leading-tight">Transaksi Sukses!</h3>
                    <p class="text-[11px] text-emerald-100 font-mono" id="receiptModalInvoice">INV-...</p>
                </div>
            </div>
            <button type="button" onclick="closeReceiptModal()" class="text-white/80 hover:text-white text-xl font-bold leading-none px-1">&times;</button>
        </div>

        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 grid grid-cols-3 gap-2 text-center text-xs">
            <div>
                <div class="text-[10px] text-slate-500 uppercase font-semibold">Total Tagihan</div>
                <div class="font-mono font-bold text-slate-800" id="receiptModalTotal">Rp 0</div>
            </div>
            <div>
                <div class="text-[10px] text-slate-500 uppercase font-semibold">Dibayar</div>
                <div class="font-mono font-bold text-slate-800" id="receiptModalPaid">Rp 0</div>
            </div>
            <div class="bg-emerald-50 rounded-lg py-0.5 px-1 border border-emerald-200">
                <div class="text-[10px] text-emerald-700 uppercase font-semibold">Kembalian</div>
                <div class="font-mono font-black text-emerald-700" id="receiptModalChange">Rp 0</div>
            </div>
        </div>

        <div class="flex-1 bg-slate-100 p-3 overflow-y-auto flex justify-center min-h-[260px]">
            <iframe id="receiptPrintFrame" src="about:blank" class="w-full max-w-[360px] h-[340px] bg-white rounded-lg border border-slate-200 shadow-xs"></iframe>
        </div>

        <div class="px-5 py-3.5 bg-white border-t border-slate-200 flex items-center justify-between gap-2">
            <div class="flex items-center space-x-2">
                <button type="button" onclick="printReceiptFrame()" id="btnPrintNow"
                    class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-xs">
                    Cetak Struk (Enter)
                </button>
                <a id="btnPrintEtiket" href="#" target="_blank"
                    class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs">
                    Etiket
                </a>
            </div>
            <button type="button" onclick="closeReceiptModal()"
                class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs">
                Transaksi Baru (Esc)
            </button>
        </div>
    </div>
</div>

<!-- Modal Panduan Pintasan (F1) -->
<div id="modalShortcutGuide" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-slate-200 space-y-4 text-xs">
        <div class="flex items-center justify-between border-b pb-2">
            <h4 class="font-extrabold text-sm text-slate-900">Daftar Pintasan Keyboard POS</h4>
            <button type="button" onclick="closeShortcutGuide()" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
        </div>
        <div class="space-y-2">
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Pencarian Obat / Barcode</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F2</kbd>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Pilih Pelanggan</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F4</kbd>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Tunda Transaksi (Hold)</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F6</kbd>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Daftar Antrian Tertunda</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F8</kbd>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Buka Menu Bayar</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F9</kbd>
            </div>
            <div class="flex justify-between items-center py-1">
                <span class="text-slate-600">Batal / Reset / Tutup Modal</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">Esc</kbd>
            </div>
        </div>
        <button type="button" onclick="closeShortcutGuide()" class="w-full py-2 bg-slate-900 text-white font-bold rounded-xl text-xs">
            Tutup
        </button>
    </div>
</div>

<script>
    const CSRF_TOKEN = '{{ csrf_token() }}';
    const QRIS_STATIC_PAYLOAD = @json($qrisStatic ?? '');
    const HOLD_URL = '{{ route('sales.hold') }}';
    const VALIDATE_VOUCHER_URL = '{{ route('sales.voucher.validate') }}';
    const CHECKOUT_URL = '{{ route('sales.checkout') }}';
    const MISSED_CREATE_URL = '{{ route('sales.missed.create') }}';

    let cart = [];
    let appliedVoucherDiscount = 0;
    let appliedVoucherCode = '';
    let currentHeldCartId = null;
    let searchFilterMode = 'all'; // 'all' | 'barcode'

    let splitRows = [
        { method: 'cash', amount: 0 },
        { method: 'qris', amount: 0 }
    ];
    let manualOfflineMode = localStorage.getItem('pos_manual_offline') === '1';

    // Offline & Print settings
    function updateAutoPrintUI() {
        const isAuto = localStorage.getItem('pos_auto_print') === '1';
        const txt = document.getElementById('autoPrintStatusText');
        if (txt) txt.innerText = isAuto ? 'ON' : 'OFF';
    }

    function toggleAutoPrint() {
        const isAuto = localStorage.getItem('pos_auto_print') === '1';
        localStorage.setItem('pos_auto_print', isAuto ? '0' : '1');
        updateAutoPrintUI();
    }

    function updateNetworkUI() {
        const isOffline = manualOfflineMode || !navigator.onLine;
        const btnToggle = document.getElementById('btnToggleOffline');
        if (btnToggle) {
            btnToggle.innerText = manualOfflineMode ? 'Mode Offline: ON' : 'Mode Offline: OFF';
            btnToggle.className = manualOfflineMode
                ? 'px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-100 text-amber-800 font-bold text-xs'
                : 'px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 font-medium text-xs';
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
            btnAll.className = 'px-3 py-1 rounded-full bg-slate-800 text-white font-semibold text-xs transition';
            btnBarcode.className = 'px-3 py-1 rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200 font-medium text-xs transition';
        } else {
            btnBarcode.className = 'px-3 py-1 rounded-full bg-slate-800 text-white font-semibold text-xs transition';
            btnAll.className = 'px-3 py-1 rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200 font-medium text-xs transition';
        }
        filterProducts();
    }

    // Search filter function
    const posSearchInput = document.getElementById('posSearch');
    function filterProducts() {
        const query = posSearchInput.value.toLowerCase().trim();
        const cards = document.querySelectorAll('.product-card');

        cards.forEach(card => {
            const name = (card.dataset.name || '').toLowerCase();
            const code = (card.dataset.code || '').toLowerCase();
            const barcode = (card.dataset.barcode || '').toLowerCase();
            const generic = (card.dataset.generic || '').toLowerCase();

            let match = false;
            if (query === '') {
                match = true;
            } else if (searchFilterMode === 'barcode') {
                match = barcode.includes(query) || code.includes(query);
            } else {
                match = name.includes(query) || code.includes(query) || barcode.includes(query) || generic.includes(query);
            }
            card.style.display = match ? 'flex' : 'none';
        });
    }

    posSearchInput.addEventListener('input', filterProducts);
    posSearchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const visibleCards = Array.from(document.querySelectorAll('.product-card')).filter(c => c.style.display !== 'none');
            if (visibleCards.length > 0) {
                visibleCards[0].click();
                posSearchInput.value = '';
                filterProducts();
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

    function updateQty(id, qty) {
        const item = cart.find(i => i.id === id);
        if (!item) return;
        const val = parseFloat(qty);
        if (val <= 0) {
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
                <div id="cartEmptyMessage" class="h-64 flex flex-col items-center justify-center text-center p-4">
                    <div class="text-slate-500 font-semibold text-sm">Keranjang kosong</div>
                    <div class="text-slate-400 text-xs mt-1">Tap item untuk ubah unit / harga / diskon</div>
                </div>
            `;
            grandTotalLabel.innerText = 'Rp0';
            btnBayar.disabled = true;
            btnBayar.className = 'w-full py-3.5 rounded-xl bg-slate-300 text-slate-500 font-black text-sm tracking-wide cursor-not-allowed transition flex items-center justify-center shadow-xs';
            window.scrollTo({ top: prevScrollY, behavior: 'instant' });
            return;
        }

        btnBayar.disabled = false;
        btnBayar.className = 'w-full py-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-black text-sm tracking-wide cursor-pointer transition flex items-center justify-center shadow-md';

        let html = '';
        cart.forEach(item => {
            const lineTotal = item.quantity * item.price;
            html += `
                <div class="p-2.5 rounded-xl border border-slate-200/90 bg-white hover:border-slate-300 transition flex items-center justify-between text-xs gap-2">
                    <div class="flex-1 min-w-0">
                        <div class="font-bold text-slate-900 truncate">${item.name}</div>
                        <div class="text-[11px] text-slate-500 font-mono">Rp ${item.price.toLocaleString('id-ID')} / ${item.unit}</div>
                    </div>
                    <div class="flex items-center space-x-2 flex-shrink-0">
                        <input type="number" min="0.1" step="0.1" value="${item.quantity}" onchange="updateQty(${item.id}, this.value)"
                            class="w-14 px-1.5 py-1 text-center font-mono font-bold rounded-lg border border-slate-300 text-xs bg-slate-50">
                        <span class="w-20 text-right font-mono font-extrabold text-slate-900">Rp ${lineTotal.toLocaleString('id-ID')}</span>
                        <button type="button" onclick="removeFromCart(${item.id})" class="text-slate-400 hover:text-rose-600 px-1 font-bold text-sm">&times;</button>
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

        // Big Cart Display
        document.getElementById('displayGrandTotal').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');

        // Modal Display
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

        // Visual Active Button
        document.querySelectorAll('#paymentMethodSelector .btn-method').forEach(btn => {
            if (btn.dataset.method === method) {
                btn.className = 'btn-method py-2 px-3 rounded-xl border border-slate-300 font-bold text-xs bg-slate-900 text-white transition';
            } else {
                btn.className = 'btn-method py-2 px-3 rounded-xl border border-slate-200 font-bold text-xs bg-white text-slate-700 hover:bg-slate-50 transition';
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
                    class="w-32 px-2 py-1 rounded-lg border border-slate-300 bg-white text-xs font-semibold">
                    <option value="cash" ${row.method === 'cash' ? 'selected' : ''}>Tunai</option>
                    <option value="qris" ${row.method === 'qris' ? 'selected' : ''}>QRIS</option>
                    <option value="transfer" ${row.method === 'transfer' ? 'selected' : ''}>Transfer</option>
                    <option value="debit" ${row.method === 'debit' ? 'selected' : ''}>Debit</option>
                </select>
                <input type="number" value="${row.amount}" min="0"
                    oninput="splitRows[${idx}].amount = parseFloat(this.value) || 0; calculateTotals();"
                    class="flex-1 px-2.5 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs text-right font-bold">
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
            const card = document.querySelector(`.product-card[data-id="${item.id}"]`);
            if (card) {
                const cur = parseFloat(card.dataset.stock) || 0;
                const next = Math.max(0, cur - item.quantity);
                card.dataset.stock = next;
                const unit = card.dataset.unit || 'PCS';
                const stockLabel = card.querySelector('.mt-2 div:first-child');
                if (stockLabel) {
                    stockLabel.innerText = `Stok: ${next.toLocaleString('id-ID')} ${unit}`;
                    if (next <= 0) stockLabel.className = 'text-[11px] font-semibold text-rose-600';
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
                    <div class="font-bold text-slate-900 truncate">${hc.label}</div>
                    <div class="text-[11px] text-slate-500">${hc.items.length} item • Est Rp ${Number(hc.total_estimate).toLocaleString('id-ID')}</div>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" class="btn-load-held px-2.5 py-1 rounded bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800">Muat</button>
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
            const liveStock = card ? parseFloat(card.dataset.stock) : parseFloat(it.stock || it.quantity);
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
        window.location.reload();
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
