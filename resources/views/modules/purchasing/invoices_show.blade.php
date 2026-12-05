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
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Rincian Item Obat ({{ $invoice->items->count() }} item)</h2>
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
                            <th class="py-2.5 px-3 w-36">No. Batch</th>
                            <th class="py-2.5 px-3 w-36">Expired Date</th>
                            <th class="py-2.5 px-3 text-center">Qty</th>
                            <th class="py-2.5 px-3 text-right">Harga Beli</th>
                            <th class="py-2.5 px-3 text-center">Disk / PPN</th>
                            <th class="py-2.5 px-3 text-right">HPP / Unit</th>
                            <th class="py-2.5 px-3 text-right">Subtotal</th>
                            <th class="py-2.5 px-3 text-right print:hidden">Harga Jual Saat Ini</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($invoice->items as $idx => $item)
                            <tr class="hover:bg-slate-50/70">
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
                                    Rp {{ number_format((float) $item->buy_price, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono text-[11px] text-slate-500">
                                    {{ number_format((float) $item->discount_percentage, 1) }}% / {{ number_format((float) $item->tax_percentage, 1) }}%
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700 whitespace-nowrap">
                                    Rp {{ number_format((float) $item->hpp_per_base_unit, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap print:hidden">
                                    @if($item->product)
                                        <div class="font-mono font-bold text-emerald-700">Rp {{ number_format((float) $item->product->sell_price, 0, ',', '.') }}</div>
                                        @if(auth()->user()?->hasPermission('products.manage'))
                                            <a href="{{ route('products.edit', $item->product) }}" class="text-[10px] font-semibold text-blue-600 hover:underline">
                                                Ubah Harga Jual
                                            </a>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between print:hidden">
                <span class="text-[11px] text-slate-500">Perubahan No. Batch &amp; Expired Date otomatis disinkronkan ke stok batch FEFO.</span>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer transition">
                    Simpan Perubahan Faktur
                </button>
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
@endsection
