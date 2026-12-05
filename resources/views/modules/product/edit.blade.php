@extends('layouts.app')

@section('title', 'Edit Data Produk Obat')

@section('content')
<div class="max-w-2xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Edit Data Obat: {{ $product->name }}</h1>
            <p class="text-xs text-slate-500">Perbarui harga beli, harga jual, margin, atau batas stok.</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-xs text-slate-600 hover:text-slate-900">&larr; Kembali</a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-5">
        <form action="{{ route('products.update', $product->id) }}" method="POST" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kode Obat</label>
                    <input type="text" value="{{ $product->code }}" disabled class="w-full px-2.5 py-1.5 border border-slate-200 bg-slate-50 rounded font-mono text-slate-500">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Barcode Scanner</label>
                    <input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
                </div>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Nama Produk Obat <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded focus:ring-1 focus:ring-slate-900">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Nama Generik / Zat Aktif</label>
                    <input type="text" name="generic_name" value="{{ old('generic_name', $product->generic_name) }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kategori</label>
                    <select name="product_category_id" class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ $product->product_category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Golongan BPOM</label>
                    <select name="drug_class" class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                        @foreach(['bebas' => 'Obat Bebas', 'bebas_terbatas' => 'Bebas Terbatas', 'keras' => 'Obat Keras', 'prekursor' => 'Prekursor', 'oot' => 'OOT', 'psikotropika' => 'Psikotropika', 'narkotika' => 'Narkotika'] as $dcKey => $dcLbl)
                            <option value="{{ $dcKey }}" {{ ($product->drug_class ?? 'bebas') === $dcKey ? 'selected' : '' }}>{{ $dcLbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kategori Margin</label>
                    <select name="margin_category_id" class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                        <option value="">-- Pilih Kategori Margin --</option>
                        @foreach($marginCategories ?? [] as $mc)
                            <option value="{{ $mc->id }}" {{ old('margin_category_id', $product->margin_category_id) == $mc->id ? 'selected' : '' }}>
                                {{ $mc->name }} (+{{ number_format((float) $mc->markup_main, 1) }}%)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kelas Produk</label>
                    <select name="product_class_id" class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                        <option value="">-- Pilih Kelas Produk --</option>
                        @foreach($productClasses ?? [] as $pc)
                            <option value="{{ $pc->id }}" {{ old('product_class_id', $product->product_class_id) == $pc->id ? 'selected' : '' }}>
                                {{ $pc->name }}{{ $pc->code ? ' (' . $pc->code . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Satuan Dasar <span class="text-rose-500">*</span></label>
                    <select name="base_unit_id" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                        @foreach($units as $u)
                            <option value="{{ $u->id }}" {{ $product->base_unit_id == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Harga Beli HPP (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" step="1" min="0" name="buy_price" value="{{ old('buy_price', $product->buy_price) }}" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono font-bold">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Harga Jual POS (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" step="1" min="0" name="sell_price" value="{{ old('sell_price', $product->sell_price) }}" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono font-bold">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Stok Minimum (Defecta)</label>
                    <input type="number" step="1" min="0" name="min_stock" value="{{ old('min_stock', $product->min_stock) }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Stok Maksimum</label>
                    <input type="number" step="1" min="0" name="max_stock" value="{{ old('max_stock', $product->max_stock) }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Lokasi Rak / Lemari</label>
                    <input type="text" name="rack_location" value="{{ old('rack_location', $product->rack_location) }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                </div>
            </div>

            <div class="pt-2">
                <label class="inline-flex items-center space-x-2">
                    <input type="checkbox" name="requires_prescription" value="1" {{ $product->requires_prescription ? 'checked' : '' }} class="rounded border-slate-300 text-slate-900 focus:ring-0">
                    <span class="text-slate-700 font-medium">Obat Keras / Wajib Resep Dokter (Lingkaran Merah K)</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-slate-200">
                <a href="{{ route('products.index') }}" class="px-3.5 py-2 border border-slate-300 rounded text-slate-700 hover:bg-slate-50 font-medium">Batal</a>
                <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded font-semibold hover:bg-slate-800">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
