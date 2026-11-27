@extends('layouts.app')

@section('title', 'Input Penyesuaian Stok')

@section('content')
<div class="max-w-2xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('inventory.adjustments') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Riwayat Penyesuaian Stok
        </a>
        <h1 class="text-lg font-bold text-slate-900">Input Koreksi / Penyesuaian Stok Barang</h1>
        <p class="text-xs text-slate-500">Koreksi kuantitas barang rusak, tumpah, kedaluwarsa, atau selisih rak.</p>
    </div>

    <form method="POST" action="{{ route('inventory.adjustments.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Pilih Batch Obat Yang Disesuaikan <span class="text-rose-500">*</span></label>
            <select name="product_batch_id" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                <option value="">-- Pilih Batch Obat --</option>
                @foreach($batches as $b)
                    <option value="{{ $b->id }}">{{ $b->product->name }} [Batch: {{ $b->batch_number }}, Exp: {{ $b->expired_date->format('d/m/Y') }}, Sisa: {{ $b->current_stock }} {{ $b->product->baseUnit->code }}]</option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Arah Koreksi <span class="text-rose-500">*</span></label>
                <select name="type" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    <option value="out">Kurang (-) / Kerusakan / Kedaluwarsa</option>
                    <option value="in">Tambah (+) / Ditemukan Selisih Fisik Lebih</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kuantitas Koreksi <span class="text-rose-500">*</span></label>
                <input type="number" step="1" min="1" name="quantity" required placeholder="Misal: 5" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none font-mono font-bold">
            </div>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Alasan Penyesuaian <span class="text-rose-500">*</span></label>
            <select name="reason" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                <option value="Obat Rusak / Kemasan Pecah">Obat Rusak / Kemasan Pecah</option>
                <option value="Obat Kedaluwarsa Dibuang">Obat Kedaluwarsa Dibuang (Musnahkan)</option>
                <option value="Koreksi Salah Hitung Kasir">Koreksi Salah Hitung Kasir</option>
                <option value="Barang Hilang / Selisih Rak">Barang Hilang / Selisih Rak</option>
                <option value="Bonus / Sampel Medis Tambahan">Bonus / Sampel Medis Tambahan</option>
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Keterangan Tambahan / Berita Acara</label>
            <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Nomor BA pemusnahan atau rincian kerusakan..."></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('inventory.adjustments') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Simpan Penyesuaian</button>
        </div>
    </form>
</div>
@endsection
