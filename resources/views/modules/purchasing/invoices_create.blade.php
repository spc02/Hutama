@extends('layouts.app')

@section('title', 'Input Faktur & Penerimaan Barang')

@section('content')
@php
    $productsPayload = $products->map(function ($p) {
        $units = [
            [
                'id' => (string) $p->base_unit_id,
                'name' => $p->baseUnit?->name ?? 'Pcs',
                'factor' => 1,
            ],
        ];

        foreach ($p->unitConversions as $conv) {
            if ((int) $conv->to_unit_id === (int) $p->base_unit_id && $conv->fromUnit) {
                $units[] = [
                    'id' => (string) $conv->from_unit_id,
                    'name' => $conv->fromUnit->name,
                    'factor' => (float) $conv->conversion_factor,
                ];
            }
        }

        return [
            'id' => (string) $p->id,
            'code' => (string) $p->code,
            'barcode' => (string) ($p->barcode ?? ''),
            'name' => $p->name,
            'buy_price' => (float) $p->buy_price,
            'sell_price' => (float) $p->sell_price,
            'base_unit_id' => (string) $p->base_unit_id,
            'base_unit_name' => $p->baseUnit?->name ?? 'Pcs',
            'units' => $units,
        ];
    })->values();

    $pendingPosPayload = $pendingPOs->map(function ($po) {
        return [
            'id' => (string) $po->id,
            'po_number' => $po->po_number,
            'supplier_id' => (string) $po->supplier_id,
            'supplier_name' => $po->supplier?->name ?? '-',
            'label' => $po->po_number . ' — ' . ($po->supplier?->name ?? '-'),
            'items' => $po->items->map(function ($item) {
                return [
                    'product_id' => (string) $item->product_id,
                    'unit_id' => (string) ($item->unit_id ?: $item->product?->base_unit_id),
                    'quantity' => max(1, (float) $item->quantity_ordered - (float) $item->quantity_received),
                    'buy_price' => (float) $item->buy_price,
                    'discount_percentage' => (float) $item->discount_percentage,
                ];
            })->values(),
        ];
    })->values();

    $defaultExpired = date('Y-m-d', strtotime('+2 years'));

    $oldItems = old('items');
    $initialItemsPayload = is_array($oldItems) && count($oldItems) > 0
        ? collect($oldItems)->values()->map(fn ($item) => [
            'product_id' => (string) ($item['product_id'] ?? ''),
            'unit_id' => (string) ($item['unit_id'] ?? ''),
            'conversion_factor' => (float) ($item['conversion_factor'] ?? 1),
            'batch_number' => (string) ($item['batch_number'] ?? ''),
            'expired_date' => (string) ($item['expired_date'] ?? $defaultExpired),
            'quantity' => (float) ($item['quantity'] ?? 1),
            'buy_price' => (float) ($item['buy_price'] ?? 0),
            'discount_percentage' => (float) ($item['discount_percentage'] ?? 0),
            'tax_percentage' => (float) ($item['tax_percentage'] ?? 0),
            'notes' => (string) ($item['notes'] ?? ''),
        ])->all()
        : $scannedItems;
@endphp

<div x-data="invoiceForm({
        products: {{ Js::from($productsPayload) }},
        allUnits: {{ Js::from($allUnits->map(fn($u) => ['id' => (string)$u->id, 'name' => $u->name])->values()) }},
        pendingPOs: {{ Js::from($pendingPosPayload) }},
        scannedItems: {{ Js::from($initialItemsPayload) }},
        initialSupplierId: '{{ old('supplier_id', $scannedSupplierId ?? '') }}',
        initialSalesName: '{{ old('sales_name', '') }}',
        initialSupplierInvoiceNumber: '{{ old('supplier_invoice_number', $scannedInvoiceNumber ?? '') }}',
        initialPoId: '{{ old('purchase_order_id', $selectedPoId ?? '') }}',
        initialInvoiceDate: '{{ old('invoice_date', date('Y-m-d')) }}',
        initialDueDate: '{{ old('due_date', date('Y-m-d', strtotime('+7 days'))) }}',
        initialPaymentType: '{{ old('payment_type', 'kredit') }}',
        initialTermDays: {{ (int) old('payment_term_days', 7) }},
        initialDiscountType: '{{ old('discount_type', 'percent') }}',
        initialDiscountPercent: {{ (float) old('discount_percent', 0) }},
        initialDisc1: {{ (float) old('discount_1', 0) }},
        initialDisc2: {{ (float) old('discount_2', 0) }},
        initialDisc3: {{ (float) old('discount_3', 0) }},
        initialDiscountReducesHpp: {{ old('discount_reduces_hpp', '1') ? 'true' : 'false' }},
        initialDefaultPpn: {{ (float) old('default_ppn_percent', 0) }},
        initialCashback: {{ (float) old('cashback_amount', 0) }},
        initialOtherCost: {{ (float) old('other_cost_amount', 0) }},
        defaultExpired: '{{ $defaultExpired }}',
        parseUrl: '{{ route('purchasing.invoices.parse_text') }}',
        searchProductsUrl: '{{ route('purchasing.invoices.products') }}',
        historyUrlTemplate: '{{ route('purchasing.products.history', ['product' => '__PRODUCT__']) }}',
        csrfToken: '{{ csrf_token() }}'
    })" class="max-w-7xl mx-auto space-y-5">

    <!-- Top Header & Live Summary Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1">
            <a href="{{ route('purchasing.invoices') }}" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900 transition">
                &larr; Kembali ke Daftar Faktur Pembelian
            </a>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Input Faktur Pembelian &amp; Penerimaan Barang</h1>
            <p class="text-xs text-slate-500">Dukungan SP/Non-SP, multi-satuan, diskon bertingkat, HPP perolehan otomatis, dan ekstraksi Groq AI.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="px-3.5 py-2 rounded-lg bg-slate-50 border border-slate-200 text-right">
                <div class="text-[10px] uppercase tracking-wider font-semibold text-slate-500">
                    Total (<span x-text="items.length"></span> Item)
                </div>
                <div class="text-base font-bold font-mono text-emerald-600">
                    Rp <span x-text="formatRupiah(grandTotal)"></span>
                </div>
            </div>

            <button type="button" @click="showPasteModal = true"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span>Scan / Isi Otomatis (Groq AI)</span>
            </button>
        </div>
    </div>

    <form method="POST" action="{{ route('purchasing.invoices.store') }}"
        @keydown.enter="if ($event.target.tagName === 'INPUT' && $event.target.type !== 'submit') { $event.preventDefault(); }"
        class="space-y-5 text-xs">
        @csrf

        <!-- Step 1: Informasi Faktur & Supplier -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-visible">
            <div class="px-5 py-3 border-b border-slate-200 bg-slate-50 rounded-t-xl flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-[11px] font-bold flex items-center justify-center">1</span>
                    <h2 class="font-bold text-slate-800 text-sm">Informasi Faktur &amp; Supplier</h2>
                </div>
                <span class="text-[11px] text-slate-500">Cabang aktif: <strong class="text-slate-800">{{ $activeBranch?->name ?? 'Apotek Hutama' }}</strong></span>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- No. Pesanan (SP) -->
                <div class="sm:col-span-2 relative" @click.away="poDropdownOpen = false">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="font-semibold text-slate-700">No. Pesanan (SP)</label>
                        <button type="button" @click="clearPo()"
                            class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full border transition cursor-pointer"
                            :class="!purchaseOrderId ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'">
                            Tanpa pesanan
                        </button>
                    </div>
                    <input type="hidden" name="purchase_order_id" :value="purchaseOrderId">
                    <input type="text" x-model="poSearch" @focus="poDropdownOpen = true" @input="poDropdownOpen = true"
                        placeholder="Tanpa pesanan — ketik no. SP / supplier"
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                    <div x-show="poDropdownOpen" x-cloak
                        class="absolute z-40 mt-1 w-full bg-white border border-slate-200 rounded-lg shadow-xl max-h-52 overflow-y-auto">
                        <button type="button" @click="clearPo(); poDropdownOpen = false"
                            class="w-full text-left px-3 py-2 hover:bg-slate-50 text-slate-600 border-b border-slate-100 font-medium">
                            Tanpa pesanan (Pembelian Langsung)
                        </button>
                        <template x-for="po in filteredPOs" :key="po.id">
                            <button type="button" @click="selectPo(po)"
                                class="w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-100 flex items-center justify-between">
                                <span class="font-semibold text-slate-800" x-text="po.po_number"></span>
                                <span class="text-slate-500 text-[11px]" x-text="po.supplier_name"></span>
                            </button>
                        </template>
                        <div x-show="filteredPOs.length === 0" class="px-3 py-2.5 text-slate-400 italic">
                            Tidak ada SP pending yang cocok.
                        </div>
                    </div>
                </div>

                <!-- Supplier * -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Supplier <span class="text-rose-500">*</span></label>
                    <select name="supplier_id" x-model="supplierId" required
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                        <option value="">Pilih supplier</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sales -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Sales (Opsional)</label>
                    <input type="text" name="sales_name" x-model="salesName"
                        placeholder="Ketik nama sales supplier"
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg">
                </div>

                <!-- No. Faktur * -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">No. Faktur Supplier <span class="text-rose-500">*</span></label>
                    <input type="text" name="supplier_invoice_number" x-model="supplierInvoiceNumber" required
                        placeholder="Nomor faktur supplier"
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg font-mono">
                </div>

                <!-- Tanggal Faktur * -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Faktur <span class="text-rose-500">*</span></label>
                    <input type="date" name="invoice_date" x-model="invoiceDate" @change="recalcDueDate()" required
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg font-mono">
                </div>

                <!-- Tanggal Penerimaan -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Penerimaan</label>
                    <div class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-slate-500 italic">
                        Otomatis saat disimpan
                    </div>
                </div>

                <!-- Gudang/Pelayanan Penerima * -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Gudang / Pelayanan Penerima <span class="text-rose-500">*</span></label>
                    <select name="receiving_location" required class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg">
                        @foreach(['Pelayanan', 'Gudang Utama', 'Gudang Farmasi'] as $loc)
                            <option value="{{ $loc }}" {{ old('receiving_location', 'Pelayanan') === $loc ? 'selected' : '' }}>{{ $loc }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Jenis Pembayaran -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Jenis Pembayaran <span class="text-rose-500">*</span></label>
                    <select name="payment_type" x-model="paymentType" @change="onPaymentTypeChange()"
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg">
                        <option value="kredit">Kredit (Tempo)</option>
                        <option value="tunai">Tunai (Langsung Lunas)</option>
                    </select>
                </div>

                <!-- Tempo Pembayaran -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="font-semibold text-slate-700">Tempo Pembayaran</label>
                        <div x-show="paymentType !== 'tunai'" class="flex items-center gap-1">
                            @foreach([7, 14, 30, 45] as $days)
                                <button type="button" @click="paymentTermDays = {{ $days }}; recalcDueDate()"
                                    class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold border transition cursor-pointer"
                                    :class="Number(paymentTermDays) === {{ $days }} ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                                    {{ $days }}h
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex items-center">
                        <input type="number" min="0" name="payment_term_days" x-model.number="paymentTermDays"
                            @input="recalcDueDate()" :readonly="paymentType === 'tunai'"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-l-lg font-mono"
                            :class="paymentType === 'tunai' ? 'bg-slate-100 text-slate-400' : ''">
                        <span class="px-3 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-600 font-semibold">hari</span>
                    </div>
                </div>

                <!-- Jatuh Tempo -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Jatuh Tempo <span class="text-rose-500">*</span></label>
                    <input type="date" name="due_date" x-model="dueDate" @change="recalcTermDays()" required
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg font-mono">
                </div>

                <!-- PPN Default quick control -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="font-semibold text-slate-700">PPN Default (%)</label>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="defaultPpnPercent = 0; applyDefaultPpnToAll()"
                                class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold border transition cursor-pointer"
                                :class="Number(defaultPpnPercent) === 0 ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                                0%
                            </button>
                            <button type="button" @click="defaultPpnPercent = 11; applyDefaultPpnToAll()"
                                class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold border transition cursor-pointer"
                                :class="Number(defaultPpnPercent) === 11 ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                                11%
                            </button>
                            <button type="button" @click="applyDefaultPpnToAll()" class="text-[11px] text-blue-600 hover:underline font-semibold ml-1 cursor-pointer">
                                Terapkan
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <input type="number" step="0.01" min="0" max="100" name="default_ppn_percent" x-model.number="defaultPpnPercent"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-l-lg font-mono text-right">
                        <span class="px-3 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg font-semibold">%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 2: Produk Diterima (Clean 2-Tier Card Rows, Zero Horizontal Cramping) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-visible">
            <div class="bg-slate-50 px-5 py-3 border-b border-slate-200 rounded-t-xl flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-[11px] font-bold flex items-center justify-center">2</span>
                    <h2 class="font-bold text-slate-800 text-sm">Daftar Produk Diterima</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-200 text-slate-700"
                        x-text="selectedPoLabel || 'Tanpa pesanan'"></span>
                    <button type="button" @click="showPriceInfo = !showPriceInfo"
                        class="text-[11px] text-blue-600 hover:underline font-semibold ml-1 cursor-pointer">
                        Info HPP
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="showPasteModal = true"
                        class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 text-[11px] font-semibold hover:bg-indigo-100 transition cursor-pointer">
                        Isi Otomatis (AI / Teks)
                    </button>
                    <button type="button" @click="addItem()"
                        class="px-3.5 py-1.5 bg-emerald-600 text-white rounded-lg text-[11px] font-bold hover:bg-emerald-700 transition cursor-pointer">
                        + Tambah Produk
                    </button>
                </div>
            </div>

            <div x-show="showPriceInfo" x-cloak class="px-5 py-2.5 bg-blue-50 border-b border-blue-100 text-[11px] text-blue-800">
                <strong>Info Harga Beli:</strong> <em>HPP / Sat. Terkecil</em> adalah harga beli neto setelah diskon item dibagi faktor konversi satuan.
                <em>HPP Perolehan</em> adalah HPP akhir per satuan terkecil setelah pajak (PPN) dan diskon faktur proporsional (jika opsi pengurang HPP aktif).
            </div>

            <div class="overflow-x-auto pb-48 -mb-48">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-[11px] uppercase tracking-wide">
                        <tr>
                            <th class="py-2.5 px-2 text-center w-8">No</th>
                            <th class="py-2.5 px-2 min-w-[230px]">Produk <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-2 w-28">Expired Date <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-2 w-24">No. Batch <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-2 w-16 text-right">Qty <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-2 w-32">Satuan</th>
                            <th class="py-2.5 px-2 w-28 text-right">Harga Beli <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-2 w-14 text-right">Disc %</th>
                            <th class="py-2.5 px-2 w-14 text-right">PPN %</th>
                            <th class="py-2.5 px-2 w-24 text-right whitespace-nowrap">HPP / Sat</th>
                            <th class="py-2.5 px-2 w-24 text-right whitespace-nowrap">Sub Total</th>
                            <th class="py-2.5 px-1.5 text-center w-9"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <template x-for="(item, index) in items" :key="item.uid">
                            <tr class="hover:bg-slate-50/80 align-top" :class="!item.product_id ? 'bg-amber-50/60' : ''">
                                <td class="py-2.5 px-2 text-center font-mono text-slate-500 pt-3" x-text="index + 1"></td>

                                <td class="py-2.5 px-2 relative">
                                    <input type="hidden" :name="'items[' + index + '][product_id]'" :value="item.product_id" required>
                                    <div class="relative" @click.away="item.dropdownOpen = false">
                                        <input type="text"
                                            :id="'inv-prod-search-' + item.uid"
                                            x-model="item.search"
                                            @focus="item.dropdownOpen = true"
                                            @input="onProductSearchInput(index)"
                                            @keydown.enter.prevent="selectFirstProduct(index)"
                                            placeholder="Ketik nama / SKU / scan barcode + Enter..."
                                            class="w-full px-2.5 py-1.5 bg-white border rounded-md text-xs font-medium focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                            :class="!item.product_id ? 'border-amber-400' : 'border-slate-300'">
                                        <div x-show="!item.product_id" x-cloak class="mt-0.5 text-[10px] font-semibold text-amber-700">
                                            Pilih produk dari daftar
                                        </div>
                                        <div x-show="item.dropdownOpen" x-cloak
                                            class="absolute left-0 z-50 mt-1 w-80 bg-white border border-slate-200 rounded-lg shadow-xl ring-1 ring-black/5 max-h-56 overflow-y-auto">
                                            <template x-for="p in filterProducts(item.search)" :key="p.id">
                                                <button type="button" @click="selectProduct(index, p)"
                                                    class="w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-100 last:border-b-0 flex items-center justify-between gap-2">
                                                    <div>
                                                        <div class="font-semibold text-slate-800" x-text="p.name"></div>
                                                        <div class="text-[10px] text-slate-500 font-mono"
                                                            x-text="p.code + (p.barcode ? ' | ' + p.barcode : '')"></div>
                                                    </div>
                                                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold" x-text="p.base_unit_name"></span>
                                                </button>
                                            </template>
                                            <div x-show="filterProducts(item.search).length === 0" class="px-3 py-2 text-slate-400 italic text-center">
                                                Produk tidak ditemukan.
                                            </div>
                                        </div>
                                    </div>
                                    <input type="hidden" :name="'items[' + index + '][notes]'" :value="item.notes">
                                </td>

                                <td class="py-2.5 px-2">
                                    <input type="date" :name="'items[' + index + '][expired_date]'" x-model="item.expired_date" required
                                        class="w-full px-1.5 py-1.5 bg-white border border-slate-300 rounded-md text-xs font-mono">
                                </td>

                                <td class="py-2.5 px-2">
                                    <input type="text" :id="'inv-batch-' + item.uid" :name="'items[' + index + '][batch_number]'" x-model="item.batch_number" required
                                        placeholder="No. Batch"
                                        class="w-full px-2 py-1.5 bg-white border border-slate-300 rounded-md font-mono uppercase text-xs">
                                </td>

                                <td class="py-2.5 px-2">
                                    <input type="number" step="0.01" min="0.01" :name="'items[' + index + '][quantity]'"
                                        x-model.number="item.quantity" required
                                        class="w-full px-1.5 py-1.5 bg-white border border-slate-300 rounded-md font-mono text-xs text-right">
                                </td>

                                <td class="py-2 px-2">
                                    <select :name="'items[' + index + '][unit_id]'" x-model="item.unit_id"
                                        @change="onUnitChange(index)"
                                        class="w-full px-1.5 py-1.5 bg-white border border-slate-300 rounded-md text-xs">
                                        <template x-for="u in getUnitsForProduct(item.product_id)" :key="u.id">
                                            <option :value="u.id" x-text="u.name + (u.factor > 1 ? ' (x' + u.factor + ')' : '')"></option>
                                        </template>
                                    </select>
                                    <template x-if="item.unit_id && item.unit_id !== getBaseUnitId(item.product_id)">
                                        <div class="mt-1">
                                            <div class="flex items-center gap-1 whitespace-nowrap">
                                                <span class="text-[10px]" :class="needsConversionCheck(item) ? 'text-amber-700 font-semibold' : 'text-slate-500'">Isi:</span>
                                                <input type="number" step="1" min="1"
                                                    :name="'items[' + index + '][conversion_factor]'"
                                                    x-model.number="item.conversion_factor"
                                                    :class="needsConversionCheck(item) ? 'border-amber-500' : 'border-slate-300'"
                                                    class="w-12 px-1.5 py-0.5 bg-white border rounded text-[11px] font-mono text-right">
                                                <span class="text-[10px] text-slate-500 truncate max-w-[46px]" x-text="getBaseUnitName(item.product_id)"></span>
                                            </div>
                                            <div x-show="needsConversionCheck(item)"
                                                title="Belum ada konversi di master — cek isi fisik box"
                                                class="mt-0.5 text-[10px] font-semibold text-amber-700 whitespace-nowrap">
                                                &#9888; Cek isi fisik
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="!item.unit_id || item.unit_id === getBaseUnitId(item.product_id)">
                                        <input type="hidden" :name="'items[' + index + '][conversion_factor]'" value="1">
                                    </template>
                                </td>

                                <td class="py-2 px-2">
                                    <input type="hidden" :name="'items[' + index + '][buy_price]'" :value="Math.round(Number(item.buy_price) || 0)">
                                    <div class="flex items-center">
                                        <span class="px-1.5 py-1.5 bg-slate-100 border border-r-0 border-slate-300 rounded-l-md text-[11px] font-semibold text-slate-500">Rp</span>
                                        <input type="text" inputmode="numeric" required
                                            :value="formatRupiahInput(item.buy_price)"
                                            @input="item.buy_price = parseRupiahInput($event.target.value); $event.target.value = formatRupiahInput(item.buy_price)"
                                            class="w-full px-1.5 py-1.5 bg-white border border-slate-300 rounded-r-md font-mono text-xs text-right">
                                    </div>
                                </td>

                                <td class="py-2 px-2">
                                    <input type="number" step="0.01" min="0" max="100"
                                        :name="'items[' + index + '][discount_percentage]'"
                                        x-model.number="item.discount_percentage"
                                        class="w-full px-1.5 py-1.5 bg-white border border-slate-300 rounded-md font-mono text-xs text-right">
                                </td>

                                <td class="py-2 px-2">
                                    <input type="number" step="0.01" min="0" max="100"
                                        :name="'items[' + index + '][tax_percentage]'"
                                        x-model.number="item.tax_percentage"
                                        @keydown.enter.prevent="if (index === items.length - 1) addItem()"
                                        class="w-full px-1.5 py-1.5 bg-white border border-slate-300 rounded-md font-mono text-xs text-right">
                                </td>

                                <td class="py-2 px-2 text-right font-mono pt-2 whitespace-nowrap transition-colors"
                                    :style="hppTrendStyle(item)">
                                    <div class="font-bold text-emerald-800 underline decoration-dotted underline-offset-4">Rp <span x-text="formatRupiah(lineHppAcquisition(item))"></span></div>
                                    <template x-if="hppTrend(item) === 'down'">
                                        <div class="text-[10px] font-sans text-slate-800 mt-0.5">
                                            &#9660; turun Rp <span x-text="formatRupiah(Math.abs(lineHppAcquisition(item) - getPrevBuyPrice(item.product_id)))"></span>
                                            &middot; beli sblm Rp <span x-text="formatRupiah(getPrevBuyPrice(item.product_id))"></span>
                                        </div>
                                    </template>
                                    <template x-if="hppTrend(item) === 'up'">
                                        <div class="text-[10px] font-sans text-slate-800 mt-0.5">
                                            &#9650; naik Rp <span x-text="formatRupiah(Math.abs(lineHppAcquisition(item) - getPrevBuyPrice(item.product_id)))"></span>
                                            &middot; beli sblm Rp <span x-text="formatRupiah(getPrevBuyPrice(item.product_id))"></span>
                                        </div>
                                    </template>
                                    <div class="text-[10px] text-slate-500" x-text="'/ ' + getBaseUnitName(item.product_id)"></div>
                                    <div x-show="item.product_id" class="text-[10px] mt-0.5"
                                        :class="lineHppAcquisition(item) >= getSellPrice(item.product_id) ? 'font-bold text-rose-600' : 'text-slate-600'">
                                        Jual: Rp <span x-text="formatRupiah(getSellPrice(item.product_id))"></span><span x-show="lineHppAcquisition(item) >= getSellPrice(item.product_id)"> (Cek!)</span>
                                    </div>
                                </td>

                                <td class="py-2 px-2 text-right font-mono font-bold text-slate-900 pt-2.5 whitespace-nowrap">
                                    Rp <span x-text="formatRupiah(lineSubtotal(item))"></span>
                                </td>

                                <td class="py-2.5 px-1.5 text-center pt-2.5">
                                    <button type="button" @click="removeItem(index)"
                                        class="px-2 py-1 rounded text-rose-600 hover:bg-rose-50 font-bold cursor-pointer" title="Hapus baris">&times;</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 rounded-b-xl flex items-center justify-between">
                <button type="button" @click="addItem()"
                    class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition cursor-pointer">
                    + Tambah Baris Produk
                </button>
                <div class="text-slate-600 font-medium">
                    Total Item: <span class="font-bold text-slate-900" x-text="items.length"></span>
                </div>
            </div>
        </div>

        <!-- Step 3: Diskon Faktur, Biaya & Ringkasan Pembayaran -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50 flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-[11px] font-bold flex items-center justify-center">3</span>
                    <h2 class="font-bold text-slate-800 text-sm">Diskon Faktur, Cashback &amp; Biaya Lainnya</h2>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Diskon Faktur -->
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="font-bold text-slate-800">Diskon Faktur</label>
                            <div class="inline-flex rounded-lg border border-slate-300 overflow-hidden">
                                <button type="button" @click="discountType = 'percent'"
                                    class="px-3 py-1 text-[11px] font-semibold cursor-pointer"
                                    :class="discountType === 'percent' ? 'bg-slate-800 text-white' : 'bg-white text-slate-600'">
                                    % Tunggal
                                </button>
                                <button type="button" @click="discountType = 'tiered'"
                                    class="px-3 py-1 text-[11px] font-semibold border-l border-slate-300 cursor-pointer"
                                    :class="discountType === 'tiered' ? 'bg-slate-800 text-white' : 'bg-white text-slate-600'">
                                    Disc 1 / Disc 2 / Disc 3
                                </button>
                            </div>
                        </div>
                        <input type="hidden" name="discount_type" :value="discountType">

                        <div x-show="discountType === 'percent'" class="max-w-xs">
                            <div class="flex items-center">
                                <input type="number" step="0.01" min="0" max="100" name="discount_percent" x-model.number="discountPercent"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-l-lg font-mono text-right">
                                <span class="px-3 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg font-semibold">%</span>
                            </div>
                        </div>

                        <div x-show="discountType === 'tiered'" class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] text-slate-600 mb-1">Disc 1 (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="discount_1" x-model.number="discount1"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg font-mono text-right">
                            </div>
                            <div>
                                <label class="block text-[11px] text-slate-600 mb-1">Disc 2 (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="discount_2" x-model.number="discount2"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg font-mono text-right">
                            </div>
                            <div>
                                <label class="block text-[11px] text-slate-600 mb-1">Disc 3 (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="discount_3" x-model.number="discount3"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg font-mono text-right">
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-500">
                            Total diskon faktur <strong class="text-slate-800">Rp <span x-text="formatRupiah(invoiceDiscountAmount)"></span></strong>.
                            Disc bertingkat dihitung dari sisa nilai faktur setelah diskon sebelumnya.
                        </p>

                        <label class="inline-flex items-center gap-2 pt-1 cursor-pointer">
                            <input type="hidden" name="discount_reduces_hpp" value="0">
                            <input type="checkbox" name="discount_reduces_hpp" value="1" x-model="discountReducesHpp"
                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="font-semibold text-slate-700">Diskon akhir mengurangi HPP barang</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5">Cashback</label>
                            <input type="hidden" name="cashback_amount" :value="Math.round(Number(cashbackAmount) || 0)">
                            <div class="flex items-center">
                                <span class="px-3 py-2 bg-slate-100 border border-r-0 border-slate-300 rounded-l-lg font-semibold text-slate-600">Rp</span>
                                <input type="text" inputmode="numeric"
                                    :value="formatRupiahInput(cashbackAmount)"
                                    @input="cashbackAmount = parseRupiahInput($event.target.value); $event.target.value = formatRupiahInput(cashbackAmount)"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-r-lg font-mono text-right">
                            </div>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5">Biaya Lainnya (Ongkir / Materai)</label>
                            <input type="hidden" name="other_cost_amount" :value="Math.round(Number(otherCostAmount) || 0)">
                            <div class="flex items-center">
                                <span class="px-3 py-2 bg-slate-100 border border-r-0 border-slate-300 rounded-l-lg font-semibold text-slate-600">Rp</span>
                                <input type="text" inputmode="numeric"
                                    :value="formatRupiahInput(otherCostAmount)"
                                    @input="otherCostAmount = parseRupiahInput($event.target.value); $event.target.value = formatRupiahInput(otherCostAmount)"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-r-lg font-mono text-right">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Catatan Faktur</label>
                        <textarea name="notes" rows="2" placeholder="Catatan tambahan faktur (opsional)..."
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Total -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs flex flex-col justify-between space-y-5">
                <div class="space-y-3 text-xs">
                    <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-2.5">Ringkasan Nilai Faktur</h3>
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal (setelah diskon item)</span>
                        <span class="font-mono font-semibold text-slate-800">Rp <span x-text="formatRupiah(itemsNetTotal)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Diskon Faktur</span>
                        <span class="font-mono text-rose-600">- Rp <span x-text="formatRupiah(invoiceDiscountAmount)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Total Pajak (PPN)</span>
                        <span class="font-mono text-slate-800">+ Rp <span x-text="formatRupiah(totalTaxAmount)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Cashback</span>
                        <span class="font-mono text-rose-600">- Rp <span x-text="formatRupiah(cashbackAmount)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Biaya Lainnya</span>
                        <span class="font-mono text-slate-800">+ Rp <span x-text="formatRupiah(otherCostAmount)"></span></span>
                    </div>
                    <div class="border-t border-slate-200 pt-3 flex justify-between items-center">
                        <span class="font-bold text-slate-900 text-sm">Grand Total</span>
                        <span class="font-mono font-bold text-emerald-600 text-xl">Rp <span x-text="formatRupiah(grandTotal)"></span></span>
                    </div>
                </div>

                <div class="flex flex-col gap-2 pt-2">
                    <button type="submit"
                        class="w-full py-3 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition cursor-pointer shadow-xs">
                        Simpan Faktur &amp; Terima Stok
                    </button>
                    <a href="{{ route('purchasing.invoices') }}"
                        class="w-full py-2.5 px-4 rounded-lg border border-slate-300 text-center text-slate-700 font-semibold hover:bg-slate-50 transition">
                        Batal
                    </a>
                </div>
            </div>
        </div>
    </form>

    @include('modules.purchasing.partials.paste-faktur-modal')
    @include('modules.purchasing.partials.price-history-modal')
</div>

<script>
function invoiceForm(config) {
    let uidCounter = 1;
    const makeRow = (overrides = {}) => {
        const hasExplicitProductId = overrides.product_id !== undefined;
        const defaultProduct = hasExplicitProductId ? null : (config.products[0] || null);
        const prodId = hasExplicitProductId
            ? String(overrides.product_id || '')
            : String(defaultProduct ? defaultProduct.id : '');
        const prod = prodId ? (config.products.find(p => p.id === prodId) || null) : null;
        const defaultUnitId = String(overrides.unit_id || (prod ? prod.base_unit_id : ''));
        return {
            uid: uidCounter++,
            product_id: prod ? prod.id : '',
            search: overrides.search !== undefined ? overrides.search : (prod ? prod.name : ''),
            dropdownOpen: false,
            unit_id: defaultUnitId,
            conversion_factor: Number(overrides.conversion_factor || 1),
            batch_number: overrides.batch_number || '',
            expired_date: overrides.expired_date || config.defaultExpired,
            quantity: Number(overrides.quantity || 1),
            buy_price: overrides.buy_price !== undefined ? Number(overrides.buy_price) : (prod ? prod.buy_price : 0),
            discount_percentage: Number(overrides.discount_percentage || 0),
            tax_percentage: overrides.tax_percentage !== undefined ? Number(overrides.tax_percentage) : Number(config.initialDefaultPpn || 0),
            notes: overrides.notes || '',
        };
    };

    const initialItems = (config.scannedItems && config.scannedItems.length > 0)
        ? config.scannedItems.map(i => makeRow(i))
        : [makeRow()];

    return {
        products: config.products,
        pendingPOs: config.pendingPOs,
        supplierId: config.initialSupplierId,
        salesName: config.initialSalesName,
        supplierInvoiceNumber: config.initialSupplierInvoiceNumber,
        purchaseOrderId: config.initialPoId,
        poSearch: '',
        poDropdownOpen: false,
        invoiceDate: config.initialInvoiceDate,
        dueDate: config.initialDueDate,
        paymentType: config.initialPaymentType,
        paymentTermDays: config.initialTermDays,
        discountType: config.initialDiscountType,
        discountPercent: config.initialDiscountPercent,
        discount1: config.initialDisc1,
        discount2: config.initialDisc2,
        discount3: config.initialDisc3,
        discountReducesHpp: config.initialDiscountReducesHpp,
        defaultPpnPercent: config.initialDefaultPpn,
        cashbackAmount: config.initialCashback,
        otherCostAmount: config.initialOtherCost,
        items: initialItems,
        showPriceInfo: false,
        showPasteModal: false,
        pasteText: '',
        fakturImageFiles: [],
        imagePreviews: [],
        useAi: {{ $aiStatus['configured'] ? 'true' : 'false' }},
        isParsing: false,
        parseProgressText: '',
        parseFeedback: '',
        parseError: false,
        parseSuccess: false,
        showHistoryModal: false,
        historyLoading: false,
        historyProductName: '',
        historyRows: [],
        productSearchTimer: null,
        productSearchAbort: null,

        init() {
            if (this.purchaseOrderId && (!config.scannedItems || config.scannedItems.length === 0)) {
                const matchedPo = this.pendingPOs.find(p => p.id === String(this.purchaseOrderId));
                if (matchedPo) {
                    this.selectPo(matchedPo);
                }
            }
        },

        get selectedPoLabel() {
            const po = this.pendingPOs.find(p => p.id === String(this.purchaseOrderId));
            return po ? po.po_number : '';
        },
        get filteredPOs() {
            const q = (this.poSearch || '').toLowerCase().trim();
            if (!q) return this.pendingPOs;
            return this.pendingPOs.filter(po =>
                po.po_number.toLowerCase().includes(q) || po.supplier_name.toLowerCase().includes(q)
            );
        },
        selectPo(po) {
            this.purchaseOrderId = po.id;
            this.poSearch = po.label;
            this.poDropdownOpen = false;
            this.supplierId = po.supplier_id;
            if (po.items && po.items.length > 0) {
                this.items = po.items.map(i => makeRow(i));
            }
        },
        clearPo() {
            this.purchaseOrderId = '';
            this.poSearch = '';
        },
        onPaymentTypeChange() {
            if (this.paymentType === 'tunai') {
                this.paymentTermDays = 0;
                this.dueDate = this.invoiceDate;
            } else if (this.paymentTermDays === 0) {
                this.paymentTermDays = 7;
                this.recalcDueDate();
            }
        },
        recalcDueDate() {
            if (!this.invoiceDate) return;
            const d = new Date(this.invoiceDate + 'T00:00:00');
            d.setDate(d.getDate() + (Number(this.paymentTermDays) || 0));
            this.dueDate = d.toISOString().slice(0, 10);
        },
        recalcTermDays() {
            if (!this.invoiceDate || !this.dueDate) return;
            const start = new Date(this.invoiceDate + 'T00:00:00');
            const end = new Date(this.dueDate + 'T00:00:00');
            const diff = Math.round((end - start) / (1000 * 60 * 60 * 24));
            this.paymentTermDays = Math.max(0, diff);
        },
        mergeProducts(newItems) {
            if (!Array.isArray(newItems) || newItems.length === 0) return;
            const existingIds = new Set(this.products.map(p => String(p.id)));
            newItems.forEach(p => {
                if (!existingIds.has(String(p.id))) {
                    this.products.push(p);
                    existingIds.add(String(p.id));
                }
            });
        },
        async fetchProductsRemote(query) {
            if (this.productSearchAbort) {
                this.productSearchAbort.abort();
            }
            this.productSearchAbort = new AbortController();
            const url = `${config.searchProductsUrl}?q=${encodeURIComponent(query || '')}`;
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: this.productSearchAbort.signal
            });
            if (!res.ok) return [];
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            this.mergeProducts(items);
            return items;
        },
        async hydrateProductsByIds(ids) {
            const missing = [...new Set((ids || []).map(id => String(id || '')).filter(Boolean))]
                .filter(id => !this.products.some(p => String(p.id) === id));
            if (missing.length === 0) return;
            const url = `${config.searchProductsUrl}?ids=${encodeURIComponent(missing.join(','))}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) return;
            const data = await res.json();
            this.mergeProducts(data.items || []);
        },
        onProductSearchInput(index) {
            const item = this.items[index];
            item.dropdownOpen = true;
            const q = (item.search || '').trim();
            clearTimeout(this.productSearchTimer);
            this.productSearchTimer = setTimeout(() => {
                this.fetchProductsRemote(q).catch(() => {});
            }, 180);
        },
        filterProducts(query) {
            const q = (query || '').toLowerCase().trim();
            if (!q) return this.products.slice(0, 25);
            return this.products.filter(p =>
                p.name.toLowerCase().includes(q) ||
                p.code.toLowerCase().includes(q) ||
                p.barcode.toLowerCase().includes(q)
            ).slice(0, 25);
        },
        selectProduct(index, product) {
            const item = this.items[index];
            item.product_id = product.id;
            item.search = product.name;
            item.unit_id = product.base_unit_id;
            item.conversion_factor = 1;
            item.buy_price = product.buy_price;
            item.dropdownOpen = false;
            this.$nextTick(() => {
                const batchEl = document.getElementById('inv-batch-' + item.uid);
                if (batchEl) batchEl.focus();
            });
        },
        async selectFirstProduct(index) {
            const item = this.items[index];
            clearTimeout(this.productSearchTimer);
            let matches = this.filterProducts(item.search);
            if (matches.length === 0 && (item.search || '').trim() !== '') {
                try {
                    matches = await this.fetchProductsRemote(item.search.trim());
                } catch (e) {
                    matches = [];
                }
            }
            if (matches.length > 0) {
                this.selectProduct(index, matches[0]);
            }
        },
        getBaseUnitId(productId) {
            const p = this.products.find(x => x.id === String(productId));
            return p ? String(p.base_unit_id) : '';
        },
        getBaseUnitName(productId) {
            const p = this.products.find(x => x.id === String(productId));
            return p ? p.base_unit_name : 'Pcs';
        },
        getSellPrice(productId) {
            const p = this.products.find(x => x.id === String(productId));
            return p ? Number(p.sell_price || 0) : 0;
        },
        getPrevBuyPrice(productId) {
            const p = this.products.find(x => x.id === String(productId));
            return p ? Number(p.buy_price || 0) : 0;
        },
        hppTrend(item) {
            if (!item.product_id) return 'none';
            const prev = this.getPrevBuyPrice(item.product_id);
            const curr = this.lineHppAcquisition(item);
            if (prev <= 0 || curr <= 0) return 'none';
            const diff = curr - prev;
            if (diff < -0.5) return 'down';
            if (diff > 0.5) return 'up';
            return 'same';
        },
        hppTrendStyle(item) {
            const t = this.hppTrend(item);
            if (t === 'down') return 'background-color: #c8f3dc;';
            if (t === 'up') return 'background-color: #fceeb5;';
            return '';
        },
        needsConversionCheck(item) {
            if (!item.product_id || !item.unit_id) return false;
            if (String(item.unit_id) === this.getBaseUnitId(item.product_id)) return false;
            const units = this.getUnitsForProduct(item.product_id);
            const selected = units.find(u => u.id === String(item.unit_id));
            return Boolean(selected && selected.is_generic);
        },
        getUnitsForProduct(productId) {
            const p = this.products.find(x => x.id === String(productId));
            const baseUnits = p ? [...p.units] : [];
            const seen = new Set(baseUnits.map(u => String(u.id)));
            (config.allUnits || []).forEach(u => {
                if (!seen.has(String(u.id))) {
                    const lower = u.name.toLowerCase();
                    baseUnits.push({
                        id: String(u.id),
                        name: u.name,
                        factor: (lower === 'box' || lower === 'dos') ? 10 : 1,
                        is_generic: true
                    });
                }
            });
            return baseUnits;
        },
        onUnitChange(index) {
            const item = this.items[index];
            const units = this.getUnitsForProduct(item.product_id);
            const selected = units.find(u => u.id === String(item.unit_id));
            const oldFactor = Number(item.conversion_factor || 1);
            const newFactor = selected ? Number(selected.factor || 1) : 1;
            if (!selected?.is_generic && oldFactor > 0 && newFactor !== oldFactor) {
                item.buy_price = Math.round((Number(item.buy_price || 0) / oldFactor) * newFactor);
            }
            item.conversion_factor = newFactor;
        },
        addItem() {
            const row = makeRow({
                product_id: '',
                search: '',
                buy_price: 0,
                tax_percentage: this.defaultPpnPercent,
            });
            this.items.push(row);
            this.$nextTick(() => {
                const inputEl = document.getElementById('inv-prod-search-' + row.uid);
                if (inputEl) {
                    inputEl.focus();
                    row.dropdownOpen = true;
                }
            });
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            } else {
                alert('Minimal harus ada 1 item obat dalam faktur.');
            }
        },
        applyDefaultPpnToAll() {
            const ppn = Number(this.defaultPpnPercent || 0);
            this.items.forEach(item => { item.tax_percentage = ppn; });
        },
        lineAfterItemDiscount(item) {
            const gross = (Number(item.quantity) || 0) * (Number(item.buy_price) || 0);
            const disc = Math.min(100, Math.max(0, Number(item.discount_percentage) || 0));
            return gross * (1 - disc / 100);
        },
        lineTaxAmount(item) {
            const taxPct = Math.min(100, Math.max(0, Number(item.tax_percentage) || 0));
            return this.lineAfterItemDiscount(item) * (taxPct / 100);
        },
        lineSubtotal(item) {
            return this.lineAfterItemDiscount(item) + this.lineTaxAmount(item);
        },
        lineBaseQty(item) {
            return (Number(item.quantity) || 0) * (Number(item.conversion_factor) || 1);
        },
        lineHppBase(item) {
            const baseQty = this.lineBaseQty(item);
            return baseQty > 0 ? (this.lineAfterItemDiscount(item) / baseQty) : 0;
        },
        get itemsNetTotal() {
            return this.items.reduce((sum, item) => sum + this.lineAfterItemDiscount(item), 0);
        },
        get totalTaxAmount() {
            return this.items.reduce((sum, item) => sum + this.lineTaxAmount(item), 0);
        },
        get invoiceDiscountAmount() {
            const base = this.itemsNetTotal;
            if (base <= 0) return 0;
            if (this.discountType === 'tiered') {
                let rem = base;
                rem *= (1 - Math.min(100, Math.max(0, Number(this.discount1) || 0)) / 100);
                rem *= (1 - Math.min(100, Math.max(0, Number(this.discount2) || 0)) / 100);
                rem *= (1 - Math.min(100, Math.max(0, Number(this.discount3) || 0)) / 100);
                return Math.max(0, base - rem);
            }
            return base * (Math.min(100, Math.max(0, Number(this.discountPercent) || 0)) / 100);
        },
        get invoiceDiscountRatio() {
            if (!this.discountReducesHpp || this.itemsNetTotal <= 0) return 1;
            return Math.max(0, (this.itemsNetTotal - this.invoiceDiscountAmount) / this.itemsNetTotal);
        },
        lineHppAcquisition(item) {
            const baseQty = this.lineBaseQty(item);
            if (baseQty <= 0) return 0;
            const netForHpp = (this.lineAfterItemDiscount(item) * this.invoiceDiscountRatio) + this.lineTaxAmount(item);
            return netForHpp / baseQty;
        },
        get grandTotal() {
            return Math.max(
                0,
                this.itemsNetTotal - this.invoiceDiscountAmount + this.totalTaxAmount - (Number(this.cashbackAmount) || 0) + (Number(this.otherCostAmount) || 0)
            );
        },
        formatRupiah(num) {
            return new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
        },
        formatRupiahInput(num) {
            return new Intl.NumberFormat('id-ID').format(Math.round(Number(num) || 0));
        },
        parseRupiahInput(str) {
            const digits = String(str || '').replace(/[^\d]/g, '');
            return digits === '' ? 0 : parseInt(digits, 10);
        },
        onImageSelected(event) {
            const files = Array.from(event.target.files || []).slice(0, 10);
            if (files.length === 0) return;
            this.imagePreviews.forEach(p => URL.revokeObjectURL(p.url));
            this.fakturImageFiles = files;
            this.imagePreviews = files.map(f => ({ name: f.name, url: URL.createObjectURL(f) }));
            this.useAi = true;
            this.parseFeedback = '';
            this.parseError = false;
            this.parseSuccess = false;
            this.runTextParser();
        },
        removeImageAt(index) {
            if (this.imagePreviews[index]?.url) {
                URL.revokeObjectURL(this.imagePreviews[index].url);
            }
            this.fakturImageFiles.splice(index, 1);
            this.imagePreviews.splice(index, 1);
        },
        clearImage() {
            this.imagePreviews.forEach(p => URL.revokeObjectURL(p.url));
            this.fakturImageFiles = [];
            this.imagePreviews = [];
            if (this.$refs.fakturImageInput) {
                this.$refs.fakturImageInput.value = '';
            }
        },
        closePasteModal() {
            this.showPasteModal = false;
            if (this.parseSuccess) {
                this.pasteText = '';
                this.clearImage();
                this.parseFeedback = '';
                this.parseProgressText = '';
                this.parseSuccess = false;
            }
        },
        applyParsedHeader(header) {
            if (!header) return;
            if (header.supplier_id && !this.supplierId) this.supplierId = String(header.supplier_id);
            if (header.sales_name && !this.salesName) this.salesName = header.sales_name;
            if (header.supplier_invoice_number && !this.supplierInvoiceNumber) this.supplierInvoiceNumber = header.supplier_invoice_number;
            if (header.invoice_date) this.invoiceDate = header.invoice_date;
            if (header.payment_type) this.paymentType = header.payment_type;
            if (header.payment_term_days !== undefined) this.paymentTermDays = Number(header.payment_term_days);
            this.recalcDueDate();
            if (header.discount_percent && !this.discountPercent) this.discountPercent = Number(header.discount_percent);
            if (header.default_ppn_percent && !this.defaultPpnPercent) this.defaultPpnPercent = Number(header.default_ppn_percent);
            if (header.cashback_amount && !this.cashbackAmount) this.cashbackAmount = Number(header.cashback_amount);
            if (header.other_cost_amount && !this.otherCostAmount) this.otherCostAmount = Number(header.other_cost_amount);
        },
        async runTextParser() {
            if (this.fakturImageFiles.length === 0 && !this.pasteText.trim()) {
                this.parseError = true;
                this.parseSuccess = false;
                this.parseFeedback = 'Unggah minimal 1 foto faktur atau tempelkan teks faktur terlebih dahulu.';
                return;
            }
            this.isParsing = true;
            this.parseFeedback = '';
            this.parseProgressText = '';
            this.parseError = false;
            this.parseSuccess = false;

            try {
                const jobs = this.fakturImageFiles.length > 0
                    ? this.fakturImageFiles.map((file, i) => ({ file, text: i === 0 ? this.pasteText : '' }))
                    : [{ file: null, text: this.pasteText }];

                let totalParsed = 0;
                const allUnmatched = [];
                const pageErrors = [];
                const modes = [];

                for (let i = 0; i < jobs.length; i++) {
                    if (jobs.length > 1) {
                        this.parseProgressText = `Sedang membaca lembar ${i + 1} dari ${jobs.length} dengan AI, mohon tunggu...`;
                    } else {
                        this.parseProgressText = 'Sedang memproses & membaca faktur dengan AI, mohon tunggu...';
                    }

                    const formData = new FormData();
                    formData.append('faktur_text', jobs[i].text);
                    formData.append('use_ai', this.useAi ? '1' : '0');
                    formData.append('default_ppn_percent', this.defaultPpnPercent || 0);
                    if (jobs[i].file) {
                        formData.append('faktur_image', jobs[i].file);
                    }

                    const res = await fetch(config.parseUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': config.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: formData
                    });
                    const data = await res.json();
                    if (!res.ok || data.error) {
                        pageErrors.push(jobs.length > 1 ? `Lembar ${i + 1}: ${data.error || 'Gagal membaca'}` : (data.error || 'Gagal memproses faktur.'));
                        continue;
                    }

                    if (data.header) {
                        this.applyParsedHeader(data.header);
                    }
                    if (data.parser_mode) {
                        modes.push(data.parser_mode);
                    }
                    if (data.items && data.items.length > 0) {
                        await this.hydrateProductsByIds(data.items.map(it => it.product_id));
                        const parsedRows = data.items.map(it => makeRow(it));
                        const isSingleEmpty = this.items.length === 1 && !this.items[0].product_id && !this.items[0].batch_number;
                        this.items = isSingleEmpty ? parsedRows : [...this.items, ...parsedRows];
                        totalParsed += parsedRows.length;
                    }
                    if (Array.isArray(data.unmatched_lines) && data.unmatched_lines.length > 0) {
                        allUnmatched.push(...data.unmatched_lines);
                    }
                }

                if (totalParsed > 0) {
                    const modeLabel = [...new Set(modes)].join(', ') || 'AI';
                    this.parseSuccess = true;
                    this.parseError = false;
                    this.parseFeedback = `${totalParsed} item obat dari ${jobs.length} lembar berhasil diekstrak (${modeLabel}) dan dimasukkan ke tabel.`
                        + (allUnmatched.length > 0 ? ` ${allUnmatched.length} item tidak cocok dengan master produk: ${allUnmatched.join(', ')}.` : '')
                        + (pageErrors.length > 0 ? ` Catatan: ${pageErrors.join(' | ')}.` : ' Klik Oke untuk melanjutkan.');
                } else {
                    this.parseError = true;
                    this.parseSuccess = false;
                    this.parseFeedback = pageErrors.length > 0
                        ? pageErrors.join(' | ')
                        : ('Tidak ada baris produk yang cocok dengan master produk.'
                            + (allUnmatched.length > 0 ? ` Terbaca oleh AI: ${allUnmatched.join(', ')}` : ''));
                }
            } catch (e) {
                this.parseError = true;
                this.parseSuccess = false;
                this.parseFeedback = 'Gagal terhubung ke server saat memproses faktur.';
            } finally {
                this.isParsing = false;
                this.parseProgressText = '';
            }
        },
        async openHistory(productId) {
            if (!productId) return;
            this.showHistoryModal = true;
            this.historyLoading = true;
            this.historyRows = [];
            this.historyProductName = '';
            try {
                const url = config.historyUrlTemplate.replace('__PRODUCT__', productId);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.historyProductName = data.product ? `${data.product.name} (${data.product.code})` : '';
                this.historyRows = data.history || [];
            } catch (e) {
                this.historyRows = [];
            } finally {
                this.historyLoading = false;
            }
        }
    };
}
</script>
@endsection
