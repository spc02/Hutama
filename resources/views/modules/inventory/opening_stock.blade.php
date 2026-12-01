@extends('layouts.app')

@section('title', 'Stok Awal Toko (Tanpa Faktur)')

@section('content')
@php
    $catalogJson = $products->map(fn ($p) => [
        'id' => $p->id,
        'code' => $p->code,
        'name' => $p->name,
        'unit' => $p->baseUnit?->code ?? 'PCS',
        'buy_price' => (float) $p->buy_price,
    ])->values();
@endphp

<div class="space-y-5" x-data="openingStockPage()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Input &amp; Import Stok Awal (Tanpa Faktur)</h1>
            <p class="text-xs text-slate-500">Masukkan stok fisik yang sudah ada di apotek saat mulai pakai sistem. Otomatis menambah Batch + Kartu Stok + Jurnal <strong>Persediaan (1-1004) vs Modal Pemilik (3-1001)</strong> tanpa memotong Kas.</p>
        </div>
        <a href="{{ route('inventory.opening_stock.template') }}"
            class="inline-flex items-center px-3.5 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 shadow-xs">
            Download Template CSV (Semua Produk)
        </a>
    </div>

    <!-- Tab Switcher -->
    <div class="flex flex-wrap gap-1.5 border-b border-slate-200 pb-2 text-xs">
        <button type="button" @click="tab = 'csv'"
            :class="tab === 'csv' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
            class="px-3.5 py-1.5 rounded-lg font-semibold transition cursor-pointer">
            1. Import Massal CSV (Ratusan / Ribuan Obat)
        </button>
        <button type="button" @click="tab = 'manual'"
            :class="tab === 'manual' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
            class="px-3.5 py-1.5 rounded-lg font-semibold transition cursor-pointer">
            2. Input Manual Cepat
        </button>
    </div>

    <!-- Panel 1: Import CSV -->
    <div x-show="tab === 'csv'" class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4 text-xs">
        <div class="p-3.5 rounded-lg bg-blue-50 border border-blue-200 text-blue-900 space-y-1">
            <div class="font-bold">Cara Pakai Import CSV Stok Awal:</div>
            <ol class="list-decimal list-inside space-y-0.5 text-[11px]">
                <li>Klik <strong>Download Template CSV</strong> di kanan atas — file sudah berisi seluruh daftar kode &amp; nama produk Anda.</li>
                <li>Buka di Excel, isi kolom <code>qty_stok_awal</code> (obat dengan qty <code>0</code> otomatis dilewati), sesuaikan <code>no_batch</code>, <code>expired_date</code> (YYYY-MM-DD), dan <code>hpp_modal</code> jika perlu.</li>
                <li>Simpan sebagai <strong>CSV</strong>, lalu unggah di form di bawah ini.</li>
            </ol>
        </div>

        <form method="POST" action="{{ route('inventory.opening_stock.import') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Stok Awal <span class="text-rose-500">*</span></label>
                <input type="date" name="opening_date" value="{{ date('Y-m-d') }}" required
                    class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">File CSV Stok Awal <span class="text-rose-500">*</span></label>
                <input type="file" name="csv_file" accept=".csv,.txt" required
                    class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 cursor-pointer">
                    Import &amp; Jurnal Stok Awal
                </button>
            </div>
            <div class="sm:col-span-3">
                <label class="block font-semibold text-slate-700 mb-1">Catatan (Opsional)</label>
                <input type="text" name="notes" placeholder="Contoh: Stok Awal Buka Sistem 01 Des 2026"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
        </form>
    </div>

    <!-- Panel 2: Manual Multi-baris -->
    <div x-show="tab === 'manual'" x-cloak class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4 text-xs">
        <div x-show="duplicateError" x-cloak class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 font-semibold flex items-center justify-between">
            <span x-text="duplicateError"></span>
            <button type="button" @click="duplicateError = ''" class="text-rose-700 font-bold ml-3 cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="{{ route('inventory.opening_stock.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Stok Awal <span class="text-rose-500">*</span></label>
                    <input type="date" name="opening_date" value="{{ date('Y-m-d') }}" required
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan (Opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Stok awal rak depan"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold text-[11px]">
                        <tr>
                            <th class="py-2 px-3">Produk</th>
                            <th class="py-2 px-3 w-28 text-center">Qty</th>
                            <th class="py-2 px-3 w-36">No. Batch</th>
                            <th class="py-2 px-3 w-36">Expired Date</th>
                            <th class="py-2 px-3 w-36 text-right">HPP / Unit (Rp)</th>
                            <th class="py-2 px-3 w-12"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td class="py-2 px-3">
                                    <select :name="`items[${idx}][product_id]`" x-model="row.product_id" @change="onSelectProduct(row, idx, $event)" required
                                        class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                                        <option value="">-- Pilih Produk --</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" :disabled="isProductSelectedElsewhere('{{ $p->id }}', idx)">{{ $p->code }} - {{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-2 px-3">
                                    <input type="number" step="0.01" min="0.01" :name="`items[${idx}][quantity]`" x-model="row.quantity" required
                                        class="w-full px-2 py-1.5 rounded border border-slate-300 text-center font-mono">
                                </td>
                                <td class="py-2 px-3">
                                    <input type="text" :name="`items[${idx}][batch_number]`" x-model="row.batch_number" placeholder="AWAL-..."
                                        class="w-full px-2 py-1.5 rounded border border-slate-300 font-mono">
                                </td>
                                <td class="py-2 px-3">
                                    <input type="date" :name="`items[${idx}][expired_date]`" x-model="row.expired_date"
                                        class="w-full px-2 py-1.5 rounded border border-slate-300 font-mono">
                                </td>
                                <td class="py-2 px-3">
                                    <input type="number" step="1" min="0" :name="`items[${idx}][buy_price]`" x-model="row.buy_price"
                                        class="w-full px-2 py-1.5 rounded border border-slate-300 text-right font-mono">
                                </td>
                                <td class="py-2 px-3 text-center">
                                    <button type="button" @click="removeRow(idx)" x-show="rows.length > 1"
                                        class="text-rose-600 hover:text-rose-800 font-bold cursor-pointer">&times;</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" @click="addRow()"
                    class="px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold hover:bg-slate-50 cursor-pointer">
                    + Tambah Baris Obat
                </button>
                <button type="submit"
                    class="px-5 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 cursor-pointer">
                    Simpan Stok Awal &amp; Posting Jurnal
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Stok Awal Terbaru -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-800 uppercase">Riwayat Input Stok Awal Terbaru</h2>
            <span class="text-[11px] text-slate-500">30 entri terakhir</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Produk</th>
                        <th class="py-2 px-3">Batch &amp; Exp</th>
                        <th class="py-2 px-3 text-right">Qty</th>
                        <th class="py-2 px-3 text-right">HPP</th>
                        <th class="py-2 px-3 text-right">Total Nilai</th>
                        <th class="py-2 px-3">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($recentMovements as $mv)
                        @php
                            $hpp = (float) ($mv->batch?->buy_price ?? 0);
                            $val = $hpp * (float) $mv->quantity_in;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-3 font-mono text-slate-500">{{ $mv->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="py-2 px-3 font-semibold text-slate-900">{{ $mv->product?->name ?? '-' }}</td>
                            <td class="py-2 px-3 font-mono text-[11px]">{{ $mv->batch?->batch_number ?? '-' }} ({{ $mv->batch?->expired_date?->format('d/m/Y') ?? '-' }})</td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">+{{ number_format($mv->quantity_in, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono">Rp {{ number_format($hpp, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold">Rp {{ number_format($val, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-slate-500">{{ $mv->user?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-400">Belum ada input stok awal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function openingStockPage() {
        const products = @json($catalogJson);
        const defaultExp = '{{ now()->addYears(2)->toDateString() }}';
        const defaultBatch = 'AWAL-{{ now()->format('Ymd') }}';
        return {
            tab: 'csv',
            duplicateError: '',
            rows: [{ product_id: '', quantity: 1, batch_number: defaultBatch, expired_date: defaultExp, buy_price: 0 }],
            addRow() {
                this.rows.push({ product_id: '', quantity: 1, batch_number: defaultBatch, expired_date: defaultExp, buy_price: 0 });
            },
            removeRow(idx) {
                this.rows.splice(idx, 1);
                this.duplicateError = '';
            },
            isProductSelectedElsewhere(productId, currentIdx) {
                if (!productId) return false;
                return this.rows.some((r, i) => i !== currentIdx && String(r.product_id) === String(productId));
            },
            onSelectProduct(row, idx, event) {
                if (row.product_id && this.isProductSelectedElsewhere(row.product_id, idx)) {
                    const dup = products.find(p => String(p.id) === String(row.product_id));
                    this.duplicateError = `Produk "${dup ? dup.name : 'tersebut'}" sudah dipilih di baris lain. Ubah qty di baris yang sudah ada saja.`;
                    row.product_id = '';
                    row.buy_price = 0;
                    if (event && event.target) {
                        event.target.value = '';
                        event.target.dispatchEvent(new Event('change', { bubbles: false }));
                    }
                    return;
                }
                this.duplicateError = '';
                const found = products.find(p => String(p.id) === String(row.product_id));
                if (found) {
                    row.buy_price = found.buy_price;
                }
            }
        };
    }
</script>
@endsection
