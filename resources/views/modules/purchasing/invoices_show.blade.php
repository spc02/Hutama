@extends('layouts.app')

@section('title', 'Detail Faktur ' . $invoice->invoice_number)

@section('content')
<div class="max-w-6xl mx-auto space-y-4">
    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold space-y-1">
            @foreach($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1">
            <a href="{{ route('purchasing.invoices') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 print:hidden">
                &larr; Kembali ke Daftar Faktur Pembelian
            </a>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg font-bold text-slate-900 font-mono">{{ $invoice->invoice_number }}</h1>
                @if($invoice->payment_status === 'paid')
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase">Lunas</span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 uppercase">Hutang Tempo</span>
                @endif
            </div>
            <p class="text-xs text-slate-500">
                Supplier: <strong class="text-slate-800">{{ $invoice->supplier->name ?? '-' }}</strong>
                @if($invoice->purchaseOrder)
                    &bull; Ref PO: <span class="font-mono font-semibold">{{ $invoice->purchaseOrder->po_number }}</span>
                @endif
                &bull; Diinput oleh: {{ $invoice->user->name ?? '-' }}
            </p>
        </div>

        <div class="flex items-center gap-2 print:hidden">
            @if($invoice->balance_due > 0 && auth()->user()?->hasPermission('purchasing.payables'))
                <a href="{{ route('purchasing.payables.pay.form', $invoice) }}"
                    class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                    Bayar Hutang
                </a>
            @endif
            <button type="button" onclick="window.print()"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer">
                Cetak Faktur
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-500">Subtotal Item</div>
            <div class="text-base font-extrabold font-mono text-slate-900 mt-0.5">Rp {{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-500">Total Faktur</div>
            <div class="text-base font-extrabold font-mono text-slate-900 mt-0.5">Rp {{ number_format((float) $invoice->grand_total, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-500">Sudah Dibayar</div>
            <div class="text-base font-extrabold font-mono text-emerald-700 mt-0.5">Rp {{ number_format((float) $invoice->amount_paid, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-500">Sisa Hutang</div>
            <div class="text-base font-extrabold font-mono {{ (float) $invoice->balance_due > 0 ? 'text-rose-600' : 'text-slate-400' }} mt-0.5">
                Rp {{ number_format((float) $invoice->balance_due, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <!-- Form Edit Metadata Faktur & Batch/ED -->
    <form method="POST" action="{{ route('purchasing.invoices.update', $invoice) }}" class="space-y-4 text-xs">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold text-slate-900">Informasi Faktur PBF</h2>
                <span class="text-[11px] text-slate-400">No. faktur PBF, tanggal, jatuh tempo, lokasi &amp; batch/ED dapat diperbarui</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No. Faktur PBF</label>
                    <input type="text" name="supplier_invoice_number" value="{{ old('supplier_invoice_number', $invoice->supplier_invoice_number) }}"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Faktur <span class="text-rose-500">*</span></label>
                    <input type="date" name="invoice_date" value="{{ old('invoice_date', $invoice->invoice_date?->toDateString()) }}" required
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jatuh Tempo <span class="text-rose-500">*</span></label>
                    <input type="date" name="due_date" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}" required
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Lokasi Penerimaan</label>
                    <select name="receiving_location" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="Gudang Utama" {{ old('receiving_location', $invoice->receiving_location) === 'Gudang Utama' ? 'selected' : '' }}>Gudang Utama</option>
                        <option value="Pelayanan" {{ old('receiving_location', $invoice->receiving_location) === 'Pelayanan' ? 'selected' : '' }}>Pelayanan</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Catatan Faktur</label>
                <input type="text" name="notes" value="{{ old('notes', $invoice->notes) }}" placeholder="Catatan penerimaan faktur..."
                    class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
            </div>
        </div>

        <!-- Tabel Rincian Obat -->
        @php
            $canEditInvoiceBuyPrice = $invoice->payment_status === 'unpaid' && (float) $invoice->amount_paid <= 0;
        @endphp
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Rincian Item Obat ({{ $invoice->items->count() }} item)</h2>
                    <p class="text-[11px] text-slate-500">Anda bisa cek riwayat harga beli PBF dan langsung menaikkan/mengubah Harga Beli &amp; Harga Jual produk di sini.</p>
                </div>
                @if(auth()->user()?->hasPermission('products.view'))
                    <a href="{{ route('products.pricing') }}" class="text-xs font-bold text-emerald-700 hover:underline print:hidden">
                        Buka Pengaturan Harga &amp; Margin &rarr;
                    </a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                        <tr>
                            <th class="py-2.5 px-3">Obat / Produk</th>
                            <th class="py-2.5 px-3 w-32">No. Batch</th>
                            <th class="py-2.5 px-3 w-32">Expired Date</th>
                            <th class="py-2.5 px-3 text-center">Qty</th>
                            <th class="py-2.5 px-3 text-right w-32">Harga Beli Faktur</th>
                            <th class="py-2.5 px-3 text-left min-w-[190px]">HPP Perolehan</th>
                            <th class="py-2.5 px-3 text-right">Subtotal</th>
                            <th class="py-2.5 px-3 text-right w-32 print:hidden">Harga Beli Master</th>
                            <th class="py-2.5 px-3 text-right w-32 print:hidden">Harga Jual Master</th>
                            <th class="py-2.5 px-3 text-center w-24 print:hidden">Margin (%)</th>
                            <th class="py-2.5 px-3 text-center print:hidden">Riwayat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($invoice->items as $idx => $item)
                            @php
                                $cmp = $hppComparisonByItem[$item->id] ?? ['current_hpp' => (float) ($item->hpp_per_base_unit ?: $item->buy_price), 'prev_hpp' => null, 'diff' => null, 'trend' => 'new', 'current_markup' => 0, 'recommended_sell' => (float) ($item->product?->sell_price ?? 0)];
                                $hppCellClass = match ($cmp['trend']) {
                                    'down' => 'bg-emerald-50 text-emerald-900',
                                    'up' => 'bg-amber-50 text-amber-900',
                                    default => '',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70" data-item-idx="{{ $idx }}">
                                <td class="py-2.5 px-3">
                                    <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}">
                                    <div class="font-bold text-slate-900">{{ $item->product->name ?? '-' }}</div>
                                    <div class="text-[11px] font-mono text-slate-400">{{ $item->product->code ?? '' }}</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <input type="text" name="items[{{ $idx }}][batch_number]" value="{{ old("items.{$idx}.batch_number", $item->batch_number) }}" required
                                        class="w-full px-2 py-1 rounded border border-slate-300 font-mono text-xs bg-white">
                                </td>
                                <td class="py-2.5 px-3">
                                    <input type="date" name="items[{{ $idx }}][expired_date]" value="{{ old("items.{$idx}.expired_date", $item->expired_date?->toDateString()) }}" required
                                        class="w-full px-2 py-1 rounded border border-slate-300 font-mono text-xs bg-white">
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono whitespace-nowrap">
                                    <span class="font-bold text-slate-900">{{ number_format((float) $item->quantity, 0, ',', '.') }}</span>
                                    <span class="text-slate-500">{{ $item->unit->code ?? ($item->product->baseUnit->code ?? 'PCS') }}</span>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">
                                    @if($canEditInvoiceBuyPrice)
                                        <input type="number" step="1" min="0" name="items[{{ $idx }}][buy_price]" value="{{ old("items.{$idx}.buy_price", (float) $item->buy_price) }}"
                                            class="w-28 px-2 py-1 rounded border border-slate-300 font-mono text-right text-xs bg-white">
                                    @else
                                        <div>Rp {{ number_format((float) $item->buy_price, 0, ',', '.') }}</div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 font-mono whitespace-nowrap {{ $hppCellClass }}">
                                    <div class="font-bold text-slate-900 underline decoration-dotted underline-offset-4">
                                        Rp {{ number_format($cmp['current_hpp'], 0, ',', '.') }}
                                    </div>
                                    @if($cmp['trend'] === 'down')
                                        <div class="text-[10px] font-sans text-emerald-800 mt-0.5">
                                            &#9660; turun Rp {{ number_format(abs($cmp['diff']), 0, ',', '.') }} &middot; beli sebelumnya Rp {{ number_format($cmp['prev_hpp'], 0, ',', '.') }}
                                        </div>
                                    @elseif($cmp['trend'] === 'up')
                                        <div class="text-[10px] font-sans text-amber-800 mt-0.5">
                                            &#9650; naik Rp {{ number_format(abs($cmp['diff']), 0, ',', '.') }} &middot; beli sebelumnya Rp {{ number_format($cmp['prev_hpp'], 0, ',', '.') }}
                                        </div>
                                    @elseif($cmp['trend'] === 'same')
                                        <div class="text-[10px] font-sans text-slate-500 mt-0.5">
                                            = sama dengan beli sebelumnya
                                        </div>
                                    @else
                                        <div class="text-[10px] font-sans text-slate-400 mt-0.5">
                                            Pembelian pertama
                                        </div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-right print:hidden">
                                    @if($item->product)
                                        <input type="number" step="1" min="0" name="items[{{ $idx }}][product_buy_price]"
                                            value="{{ old("items.{$idx}.product_buy_price", (float) $item->product->buy_price) }}"
                                            oninput="recalcRowMargin(this)"
                                            class="inv-buy-input w-28 px-2 py-1 rounded border border-slate-300 font-mono text-right text-xs bg-white">
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right print:hidden">
                                    @if($item->product)
                                        <input type="number" step="1" min="0" name="items[{{ $idx }}][product_sell_price]"
                                            value="{{ old("items.{$idx}.product_sell_price", (float) $item->product->sell_price) }}"
                                            oninput="recalcRowMargin(this)"
                                            class="inv-sell-input w-28 px-2 py-1 rounded border border-emerald-300 font-mono font-bold text-emerald-700 text-right text-xs bg-white">
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center print:hidden">
                                    @if($item->product)
                                        @php
                                            $pBuy = (float) $item->product->buy_price;
                                            $pSell = (float) $item->product->sell_price;
                                            $pMargin = $pBuy > 0 ? round((($pSell - $pBuy) / $pBuy) * 100, 1) : 0;
                                        @endphp
                                        <div class="inline-flex items-center gap-0.5">
                                            <input type="number" step="0.1" value="{{ $pMargin }}"
                                                oninput="recalcRowSellFromMargin(this)"
                                                class="inv-margin-input w-16 px-1.5 py-1 rounded border border-slate-300 font-mono font-bold text-center text-xs bg-white {{ $pMargin >= 20 ? 'text-emerald-700' : ($pMargin >= 10 ? 'text-blue-700' : 'text-rose-600') }}">
                                            <span class="text-[11px] text-slate-400 font-mono">%</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap print:hidden">
                                    @if($item->product)
                                        <button type="button" onclick="openPurchaseHistoryModal({{ $item->product_id }})"
                                            class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                            Riwayat Beli
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 print:hidden">
                <span class="text-[11px] text-slate-500">
                    Perubahan No. Batch, ED, Harga Beli &amp; Harga Jual Master akan langsung tersimpan.
                    @if(!$canEditInvoiceBuyPrice)
                        (Harga beli faktur dikunci karena faktur sudah ada pembayaran.)
                    @endif
                </span>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer transition">
                    Simpan Perubahan Faktur &amp; Harga
                </button>
            </div>
        </div>

        <!-- Sesuaikan Harga Jual (berdasarkan HPP baru dari faktur ini) -->
        <div x-data="{ openAdjust: true }" class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden print:hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Sesuaikan Harga Jual
                        <span class="text-xs font-normal text-slate-500">(berdasarkan HPP baru dari faktur ini)</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Harga lama tidak berubah sendiri &mdash; centang sesuaikan atau klik harga untuk mengubah.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnApplyRecommendedPrices" onclick="applySelectedRecommendations()"
                        class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">
                        &#10003; Terapkan rekomendasi (<span id="adjSelectedCount">0</span>)
                    </button>
                    <button type="button" @click="openAdjust = !openAdjust"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer">
                        <span x-text="openAdjust ? '▲ Tutup' : '▼ Buka'"></span>
                    </button>
                </div>
            </div>

            <div x-show="openAdjust" class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                        <tr>
                            <th class="py-2.5 px-3 w-10 text-center">
                                <input type="checkbox" id="chkAllAdjust" onchange="toggleAllAdjustCheckboxes(this)" class="rounded border-slate-300">
                            </th>
                            <th class="py-2.5 px-3 min-w-[200px]">Produk</th>
                            <th class="py-2.5 px-3 min-w-[200px]">Harga Beli / HPP</th>
                            <th class="py-2.5 px-3 w-28">Markup</th>
                            <th class="py-2.5 px-3 min-w-[180px]">Harga Utama</th>
                            <th class="py-2.5 px-3 min-w-[210px]">Harga Per Kemasan</th>
                            <th class="py-2.5 px-3 min-w-[170px]">Harga Alternatif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($invoice->items as $idx => $item)
                            @if($item->product)
                                @php
                                    $prod = $item->product;
                                    $cmp = $hppComparisonByItem[$item->id] ?? ['current_hpp' => (float) $prod->buy_price, 'prev_hpp' => null, 'diff' => null, 'trend' => 'new', 'current_markup' => 0, 'recommended_sell' => (float) $prod->sell_price];
                                    $hppBg = match ($cmp['trend']) {
                                        'down' => 'bg-emerald-50 text-emerald-900',
                                        'up' => 'bg-amber-50 text-amber-900',
                                        default => '',
                                    };
                                    $oldSell = (float) $prod->sell_price;
                                    $rxMarkup = (float) ($prod->marginCategory?->markup_prescription ?? 0);
                                    $rxEst = $rxMarkup > 0 && $cmp['current_hpp'] > 0
                                        ? round($cmp['current_hpp'] * (1 + ($rxMarkup / 100)))
                                        : $oldSell;
                                @endphp
                                <tr class="adj-row hover:bg-slate-50/70"
                                    data-idx="{{ $idx }}"
                                    data-new-hpp="{{ $cmp['current_hpp'] }}"
                                    data-rec-sell="{{ $cmp['recommended_sell'] }}"
                                    data-old-sell="{{ $oldSell }}">
                                    <td class="py-2.5 px-3 text-center">
                                        <input type="checkbox" class="adj-check rounded border-slate-300" onchange="updateAdjustCount()"
                                            @checked(in_array($cmp['trend'], ['up', 'down'], true))>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="font-bold text-slate-900">{{ $prod->name }}</div>
                                        <div class="text-[11px] font-mono text-slate-400">
                                            {{ $prod->code }} &middot; /{{ $prod->baseUnit->name ?? ($prod->baseUnit->code ?? 'PCS') }}
                                        </div>
                                        <div class="mt-1.5 flex items-center gap-1.5">
                                            <button type="button" onclick="openPurchaseHistoryModal({{ $prod->id }})"
                                                class="px-2 py-0.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[10px] font-semibold text-slate-700 cursor-pointer">
                                                riwayat beli
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono {{ $hppBg }}">
                                        <div class="font-bold text-slate-900">Rp {{ number_format($cmp['current_hpp'], 0, ',', '.') }}</div>
                                        @if($cmp['trend'] === 'down')
                                            <div class="text-[10px] font-sans text-emerald-800 mt-0.5">
                                                &#9660; turun Rp {{ number_format(abs($cmp['diff']), 0, ',', '.') }} &middot; beli sebelumnya Rp {{ number_format($cmp['prev_hpp'], 0, ',', '.') }}
                                            </div>
                                        @elseif($cmp['trend'] === 'up')
                                            <div class="text-[10px] font-sans text-amber-800 mt-0.5">
                                                &#9650; naik Rp {{ number_format(abs($cmp['diff']), 0, ',', '.') }} &middot; beli sebelumnya Rp {{ number_format($cmp['prev_hpp'], 0, ',', '.') }}
                                            </div>
                                        @elseif($cmp['trend'] === 'same')
                                            <div class="text-[10px] font-sans text-slate-500 mt-0.5">= sama dengan beli sebelumnya</div>
                                        @else
                                            <div class="text-[10px] font-sans text-slate-400 mt-0.5">Pembelian pertama</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="inline-flex items-center gap-1">
                                            <input type="number" step="0.1" value="{{ $cmp['current_markup'] }}"
                                                oninput="syncMainFromAdjMarkup(this)"
                                                class="adj-markup-input w-16 px-2 py-1 rounded border border-slate-300 font-mono font-bold text-emerald-700 text-right bg-white">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-semibold text-slate-600">Mk%</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="flex items-center gap-1.5">
                                            <input type="number" step="1" min="0" value="{{ $oldSell }}"
                                                oninput="syncMainFromAdjSell(this)"
                                                class="adj-sell-input w-28 px-2.5 py-1 rounded border border-emerald-400 font-mono font-bold text-emerald-800 text-right bg-emerald-50/40">
                                            <span class="text-[11px] text-slate-400 whitespace-nowrap">lama {{ number_format($oldSell, 0, ',', '.') }}</span>
                                        </div>
                                        @if(abs($cmp['recommended_sell'] - $oldSell) >= 1)
                                            <div class="text-[10px] text-indigo-600 font-semibold mt-0.5">
                                                Rekomendasi: Rp {{ number_format($cmp['recommended_sell'], 0, ',', '.') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 space-y-1.5">
                                        @forelse($prod->unitConversions as $ucIdx => $uc)
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-[11px] text-slate-500 whitespace-nowrap">
                                                    {{ $uc->fromUnit?->name ?? 'Kemasan' }} (isi {{ (float) $uc->conversion_factor }}):
                                                </span>
                                                <input type="hidden" name="items[{{ $idx }}][unit_conversions][{{ $ucIdx }}][id]" value="{{ $uc->id }}">
                                                <input type="number" step="1" min="0"
                                                    name="items[{{ $idx }}][unit_conversions][{{ $ucIdx }}][sell_price]"
                                                    value="{{ old("items.{$idx}.unit_conversions.{$ucIdx}.sell_price", (float) $uc->sell_price) }}"
                                                    class="w-24 px-2 py-1 rounded border border-slate-300 font-mono text-right bg-white">
                                            </div>
                                        @empty
                                            <span class="text-slate-400">&mdash;</span>
                                        @endforelse
                                    </td>
                                    <td class="py-2.5 px-3 space-y-1 text-[11px]">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500">Resep ({{ number_format($rxMarkup, 1) }}%):</span>
                                            <span class="font-mono font-bold text-emerald-700">Rp {{ number_format($rxEst, 0, ',', '.') }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    @if($invoice->payments->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden text-xs">
            <div class="px-4 py-2.5 border-b border-slate-200 font-bold text-slate-900">Riwayat Pembayaran ke Supplier</div>
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold">
                    <tr>
                        <th class="py-2 px-3">No. Pembayaran</th>
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Metode</th>
                        <th class="py-2 px-3">Referensi</th>
                        <th class="py-2 px-3 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($invoice->payments as $pay)
                        <tr>
                            <td class="py-2 px-3 font-mono font-semibold">{{ $pay->payment_number }}</td>
                            <td class="py-2 px-3 font-mono">{{ $pay->payment_date?->format('d/m/Y') }}</td>
                            <td class="py-2 px-3 uppercase">{{ $pay->payment_method }}</td>
                            <td class="py-2 px-3 font-mono text-slate-500">{{ $pay->reference_number ?? '-' }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Modal Riwayat Harga Beli Produk -->
<div id="modalPurchaseHistory" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/50 print:hidden">
    <div class="bg-white rounded-xl max-w-2xl w-full border border-slate-200 shadow-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Riwayat Harga Beli PBF</h3>
                <p id="historyProdTitle" class="text-xs text-slate-500">-</p>
            </div>
            <button type="button" onclick="closePurchaseHistoryModal()" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
        </div>
        <div class="p-4 max-h-96 overflow-y-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold">
                    <tr>
                        <th class="py-2 px-2.5">Tanggal</th>
                        <th class="py-2 px-2.5">No. Faktur</th>
                        <th class="py-2 px-2.5">Supplier / PBF</th>
                        <th class="py-2 px-2.5 text-center">Qty</th>
                        <th class="py-2 px-2.5 text-right">Harga Beli</th>
                        <th class="py-2 px-2.5 text-right">HPP / Unit</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody" class="divide-y divide-slate-100 text-slate-700">
                    <tr><td colspan="6" class="py-6 text-center text-slate-400">Memuat riwayat...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function applyMarginColor(el, margin) {
        el.classList.remove('text-emerald-700', 'text-blue-700', 'text-rose-600');
        if (margin >= 20) el.classList.add('text-emerald-700');
        else if (margin >= 10) el.classList.add('text-blue-700');
        else el.classList.add('text-rose-600');
    }

    function recalcRowMargin(input) {
        const row = input.closest('tr');
        const buy = parseFloat(row.querySelector('.inv-buy-input')?.value) || 0;
        const sell = parseFloat(row.querySelector('.inv-sell-input')?.value) || 0;
        const marginInp = row.querySelector('.inv-margin-input');
        if (!marginInp) return;
        const margin = buy > 0 ? Math.round(((sell - buy) / buy) * 1000) / 10 : 0;
        marginInp.value = margin;
        applyMarginColor(marginInp, margin);
    }

    function recalcRowSellFromMargin(marginInp) {
        const row = marginInp.closest('tr');
        const buy = parseFloat(row.querySelector('.inv-buy-input')?.value) || 0;
        const sellInp = row.querySelector('.inv-sell-input');
        const margin = parseFloat(marginInp.value) || 0;
        if (sellInp && buy > 0) {
            sellInp.value = Math.round(buy * (1 + (margin / 100)));
        }
        applyMarginColor(marginInp, margin);
    }

    function closePurchaseHistoryModal() {
        document.getElementById('modalPurchaseHistory').classList.add('hidden');
    }

    async function openPurchaseHistoryModal(productId) {
        const modal = document.getElementById('modalPurchaseHistory');
        const tbody = document.getElementById('historyTableBody');
        const title = document.getElementById('historyProdTitle');
        modal.classList.remove('hidden');
        tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-400">Memuat riwayat...</td></tr>';

        try {
            const url = @json(route('purchasing.products.history', ['product' => '__PID__'])).replace('__PID__', productId);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            title.innerText = (data.product?.name || '-') + ' (' + (data.product?.code || '') + ')';

            const rows = data.history || [];
            if (rows.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada riwayat pembelian.</td></tr>';
                return;
            }
            tbody.innerHTML = rows.map(r => `
                <tr class="hover:bg-slate-50">
                    <td class="py-2 px-2.5 font-mono">${r.invoice_date}</td>
                    <td class="py-2 px-2.5 font-mono font-semibold">${r.invoice_number}</td>
                    <td class="py-2 px-2.5">${r.supplier_name}</td>
                    <td class="py-2 px-2.5 text-center font-mono">${r.quantity} ${r.unit_name}</td>
                    <td class="py-2 px-2.5 text-right font-mono">Rp ${Math.round(r.buy_price).toLocaleString('id-ID')}</td>
                    <td class="py-2 px-2.5 text-right font-mono font-bold text-emerald-700">Rp ${Math.round(r.hpp_acquisition).toLocaleString('id-ID')}</td>
                </tr>
            `).join('');
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-rose-500">Gagal memuat riwayat harga beli.</td></tr>';
        }
    }

    function updateAdjustCount() {
        const count = document.querySelectorAll('.adj-check:checked').length;
        const badge = document.getElementById('adjSelectedCount');
        if (badge) badge.innerText = count;
    }

    function toggleAllAdjustCheckboxes(master) {
        document.querySelectorAll('.adj-check').forEach(cb => { cb.checked = master.checked; });
        updateAdjustCount();
    }

    function syncMainFromAdjSell(adjSellInp) {
        const adjRow = adjSellInp.closest('.adj-row');
        const idx = adjRow.dataset.idx;
        const hpp = parseFloat(adjRow.dataset.newHpp) || 0;
        const sell = parseFloat(adjSellInp.value) || 0;
        const markupInp = adjRow.querySelector('.adj-markup-input');
        if (markupInp && hpp > 0) {
            markupInp.value = Math.round(((sell - hpp) / hpp) * 1000) / 10;
        }
        const mainRow = document.querySelector(`tr[data-item-idx="${idx}"]`);
        if (mainRow) {
            const mainSell = mainRow.querySelector('.inv-sell-input');
            if (mainSell) {
                mainSell.value = sell;
                recalcRowMargin(mainSell);
            }
        }
    }

    function syncMainFromAdjMarkup(adjMarkupInp) {
        const adjRow = adjMarkupInp.closest('.adj-row');
        const hpp = parseFloat(adjRow.dataset.newHpp) || 0;
        const mk = parseFloat(adjMarkupInp.value) || 0;
        const adjSellInp = adjRow.querySelector('.adj-sell-input');
        if (adjSellInp && hpp > 0) {
            adjSellInp.value = Math.round(hpp * (1 + (mk / 100)));
            syncMainFromAdjSell(adjSellInp);
        }
    }

    function applySelectedRecommendations() {
        document.querySelectorAll('.adj-row').forEach(adjRow => {
            const cb = adjRow.querySelector('.adj-check');
            if (!cb || !cb.checked) return;

            const idx = adjRow.dataset.idx;
            const newHpp = Math.round(parseFloat(adjRow.dataset.newHpp) || 0);
            const recSell = Math.round(parseFloat(adjRow.dataset.recSell) || 0);

            const adjSellInp = adjRow.querySelector('.adj-sell-input');
            if (adjSellInp && recSell > 0) {
                adjSellInp.value = recSell;
            }

            const mainRow = document.querySelector(`tr[data-item-idx="${idx}"]`);
            if (mainRow) {
                const mainBuy = mainRow.querySelector('.inv-buy-input');
                const mainSell = mainRow.querySelector('.inv-sell-input');
                if (mainBuy && newHpp > 0) mainBuy.value = newHpp;
                if (mainSell && recSell > 0) mainSell.value = recSell;
                if (mainSell) recalcRowMargin(mainSell);
            }
        });

        const form = document.querySelector('form[action*="purchasing/invoices"]');
        if (form) form.requestSubmit();
    }

    document.addEventListener('DOMContentLoaded', updateAdjustCount);
</script>
@endsection
