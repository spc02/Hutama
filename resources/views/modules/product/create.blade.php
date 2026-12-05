@extends('layouts.app')

@section('title', 'Tambah Produk Obat')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Tambah Produk Obat Baru</h1>
            <p class="text-xs text-slate-500">Lengkapi informasi produk farmasi dan parameter harga jual.</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-xs text-slate-600 hover:text-slate-900">&larr; Kembali</a>
    </div>

    <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-xs">
        <form action="{{ route('products.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Produk *</label>
                    <input type="text" name="code" value="{{ old('code', 'OBAT-' . rand(1000, 9999)) }}" required
                        class="w-full px-3 py-1.5 rounded border border-slate-300 focus:ring-1 focus:ring-slate-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Barcode (EAN / Scanner)</label>
                    <input type="text" name="barcode" value="{{ old('barcode') }}"
                        class="w-full px-3 py-1.5 rounded border border-slate-300 focus:ring-1 focus:ring-slate-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Produk / Merek *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Paracetamol 500mg"
                        class="w-full px-3 py-1.5 rounded border border-slate-300 focus:ring-1 focus:ring-slate-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Zat Aktif / Generik</label>
                    <input type="text" name="generic_name" value="{{ old('generic_name') }}" placeholder="Contoh: Acetaminophen"
                        class="w-full px-3 py-1.5 rounded border border-slate-300 focus:ring-1 focus:ring-slate-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kategori Obat</label>
                    <select name="product_category_id" class="w-full px-3 py-1.5 rounded border border-slate-300">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Golongan Regulasi BPOM</label>
                    <select name="drug_class" class="w-full px-3 py-1.5 rounded border border-slate-300">
                        <option value="bebas">Obat Bebas (Hijau)</option>
                        <option value="bebas_terbatas">Obat Bebas Terbatas (Biru)</option>
                        <option value="keras">Obat Keras (Merah K)</option>
                        <option value="prekursor">Prekursor Farmasi</option>
                        <option value="oot">OOT (Obat-Obat Tertentu)</option>
                        <option value="psikotropika">Psikotropika (SIPNAP)</option>
                        <option value="narkotika">Narkotika (SIPNAP)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Satuan Dasar *</label>
                    <select name="base_unit_id" required class="w-full px-3 py-1.5 rounded border border-slate-300">
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kategori Margin</label>
                    <select name="margin_category_id" id="createMarginCatSelect" onchange="applyCreateMarginMarkup()" class="w-full px-3 py-1.5 rounded border border-slate-300">
                        <option value="" data-markup="0">-- Pilih Kategori Margin (Opsional) --</option>
                        @foreach($marginCategories ?? [] as $mc)
                            <option value="{{ $mc->id }}" data-markup="{{ $mc->markup_main }}" {{ old('margin_category_id') == $mc->id ? 'selected' : '' }}>
                                {{ $mc->name }} (+{{ number_format((float) $mc->markup_main, 1) }}%)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kelas Produk</label>
                    <select name="product_class_id" class="w-full px-3 py-1.5 rounded border border-slate-300">
                        <option value="">-- Pilih Kelas Produk (Opsional) --</option>
                        @foreach($productClasses ?? [] as $pc)
                            <option value="{{ $pc->id }}" {{ old('product_class_id') == $pc->id ? 'selected' : '' }}>
                                {{ $pc->name }}{{ $pc->code ? ' (' . $pc->code . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Harga Beli Terakhir (Rp) *</label>
                    <input type="number" step="0.01" name="buy_price" id="createBuyPrice" value="{{ old('buy_price', 0) }}" required oninput="applyCreateMarginMarkup()"
                        class="w-full px-3 py-1.5 rounded border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Harga Jual Satuan Dasar (Rp) *</label>
                    <input type="number" step="0.01" name="sell_price" id="createSellPrice" value="{{ old('sell_price', 0) }}" required
                        class="w-full px-3 py-1.5 rounded border border-slate-300 font-bold text-slate-900">
                </div>
            </div>
            <script>
                function applyCreateMarginMarkup() {
                    const sel = document.getElementById('createMarginCatSelect');
                    const buy = parseFloat(document.getElementById('createBuyPrice')?.value) || 0;
                    const markup = parseFloat(sel?.options[sel.selectedIndex]?.dataset?.markup) || 0;
                    if (sel && sel.value && buy > 0 && markup > 0) {
                        document.getElementById('createSellPrice').value = Math.round(buy * (1 + markup / 100));
                    }
                }
            </script>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Batas Stok Minimum</label>
                    <input type="number" name="min_stock" value="{{ old('min_stock', 10) }}" required
                        class="w-full px-3 py-1.5 rounded border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Batas Stok Maksimum</label>
                    <input type="number" name="max_stock" value="{{ old('max_stock', 100) }}"
                        class="w-full px-3 py-1.5 rounded border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Lokasi Rak</label>
                    <input type="text" name="rack_location" value="{{ old('rack_location') }}" placeholder="Contoh: Rak A-02"
                        class="w-full px-3 py-1.5 rounded border border-slate-300">
                </div>
            </div>

            <div class="pt-2">
                <label class="inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="requires_prescription" value="1" class="rounded border-slate-300 text-slate-900 focus:ring-slate-500">
                    <span class="ml-2 font-medium text-slate-700">Obat Wajib Resep Dokter (Obat Keras / Psikotropika / Narkotika)</span>
                </label>
            </div>

            <div class="pt-4 border-t border-slate-200 flex justify-end space-x-2">
                <a href="{{ route('products.index') }}" class="px-4 py-1.5 rounded border border-slate-300 text-slate-600 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-4 py-1.5 rounded bg-slate-900 text-white font-semibold hover:bg-slate-800">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>
@endsection
