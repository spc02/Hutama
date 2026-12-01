@extends('layouts.app')
@section('title', 'Master Produk - Koreksi HPP')
@section('content')
<div class="max-w-xl space-y-4">
    <div>
        <h1 class="text-lg font-bold text-slate-900">Koreksi HPP Produk / Batch</h1>
        <p class="text-xs text-slate-500">Sesuaikan Harga Pokok Penjualan (HPP) produk/batch jika ada selisih modal faktur. Perubahan tercatat di Riwayat Koreksi HPP.</p>
    </div>
    @include('modules.product.partials.hpp_tabs')
    <form method="POST" action="{{ route('products.hpp_correction.store') }}" class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-4 text-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Pilih Produk <span class="text-rose-500">*</span></label>
            <select name="product_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-semibold">
                <option value="">-- Pilih Produk --</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} (HPP saat ini: Rp {{ number_format($p->buy_price, 0, ',', '.') }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Batch Spesifik (Opsional)</label>
            <select name="product_batch_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Semua / Master Produk Saja --</option>
                @foreach($batches as $b)
                    <option value="{{ $b->id }}">{{ $b->product->name ?? '-' }} | Batch {{ $b->batch_number }} (Rp {{ number_format($b->buy_price, 0, ',', '.') }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">HPP Baru (Rp) <span class="text-rose-500">*</span></label>
            <input type="number" name="new_hpp" required min="0" placeholder="Masukkan nominal HPP baru" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono font-bold">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Alasan Koreksi <span class="text-rose-500">*</span></label>
            <input type="text" name="reason" required placeholder="Contoh: Penyesuaian diskon faktur PBF" class="w-full px-3 py-2 rounded-lg border border-slate-300">
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <a href="{{ route('products.hpp_history') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-medium">Lihat Riwayat</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">Simpan Koreksi HPP</button>
        </div>
    </form>
</div>
@endsection
