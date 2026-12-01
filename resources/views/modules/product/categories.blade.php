@extends('layouts.app')
@section('title', 'Master Produk - Kategori Produk')
@section('content')
<div class="space-y-4">
    <div>
        <h1 class="text-lg font-bold text-slate-900">Master Kategori Produk</h1>
        <p class="text-xs text-slate-500">Pengelompokan produk obat, vitamin, alkes, perlengkapan bayi, dll.</p>
    </div>
    @include('modules.product.partials.reference_tabs')
    <form method="POST" action="{{ route('products.categories.store') }}" class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs items-end">
        @csrf
        <div>
            <label class="block font-semibold text-slate-600 mb-1">Kode Kategori (Opsional)</label>
            <input type="text" name="code" placeholder="Otomatis jika kosong" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono uppercase">
        </div>
        <div>
            <label class="block font-semibold text-slate-600 mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
            <input type="text" name="name" required placeholder="Contoh: Susu & Perlengkapan Bayi" class="w-full px-3 py-2 rounded-lg border border-slate-300">
        </div>
        <div>
            <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">+ Tambah Kategori</button>
        </div>
    </form>
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-left text-xs border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                <tr>
                    <th class="py-2.5 px-4 w-32">Kode</th>
                    <th class="py-2.5 px-4">Nama Kategori</th>
                    <th class="py-2.5 px-4 text-center">Jumlah Produk</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @foreach($categories as $cat)
                    <tr>
                        <td class="py-2.5 px-4 font-mono font-bold text-slate-900">{{ $cat->code }}</td>
                        <td class="py-2.5 px-4 font-semibold">{{ $cat->name }}</td>
                        <td class="py-2.5 px-4 text-center font-mono">{{ $cat->products_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
