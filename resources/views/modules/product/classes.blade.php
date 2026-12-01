@extends('layouts.app')
@section('title', 'Master Produk - Kelas Produk')
@section('content')
@php
    $classLabels = [
        'obat_bebas' => 'Obat Bebas (Hijau)',
        'obat_bebas_terbatas' => 'Obat Bebas Terbatas (Biru)',
        'obat_keras' => 'Obat Keras / Resep (Merah K)',
        'prekursor' => 'Prekursor',
        'psikotropika' => 'Psikotropika',
        'narkotika' => 'Narkotika',
        'alkes' => 'Alkes & Non-Obat',
    ];
@endphp
<div class="space-y-4">
    <div>
        <h1 class="text-lg font-bold text-slate-900">Kelas / Golongan Produk</h1>
        <p class="text-xs text-slate-500">Penggolongan obat sesuai regulasi BPOM &amp; Farmasi.</p>
    </div>
    @include('modules.product.partials.reference_tabs')
    <div>
        <h1 class="text-lg font-bold text-slate-900">Kelas / Golongan Produk</h1>
        <p class="text-xs text-slate-500">Klasifikasi golongan obat sesuai regulasi kefarmasian (Bebas, Keras, Narkotika, Psikotropika, Prekursor).</p>
    </div>
    <div class="flex flex-wrap gap-2 text-xs">
        <a href="{{ route('products.classes') }}" class="px-3 py-1.5 rounded-lg border font-semibold {{ $selectedClass === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white border-slate-300 text-slate-700' }}">
            Semua ({{ $classCounts->sum() }})
        </a>
        @foreach($classLabels as $key => $label)
            <a href="{{ route('products.classes', ['drug_class' => $key]) }}" class="px-3 py-1.5 rounded-lg border font-semibold {{ $selectedClass === $key ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white border-slate-300 text-slate-700' }}">
                {{ $label }} ({{ $classCounts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-left text-xs border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                <tr>
                    <th class="py-2.5 px-3">Produk</th>
                    <th class="py-2.5 px-3">Kategori</th>
                    <th class="py-2.5 px-3">Kelas / Golongan</th>
                    <th class="py-2.5 px-3 text-center">Wajib Resep</th>
                    <th class="py-2.5 px-3 text-right">Harga Jual</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @foreach($products as $p)
                    <tr>
                        <td class="py-2.5 px-3 font-bold text-slate-900">{{ $p->name }}</td>
                        <td class="py-2.5 px-3">{{ $p->category->name ?? '-' }}</td>
                        <td class="py-2.5 px-3 font-semibold">{{ $classLabels[$p->drug_class] ?? strtoupper((string) $p->drug_class) }}</td>
                        <td class="py-2.5 px-3 text-center">{{ $p->requires_prescription ? 'Ya' : 'Tidak' }}</td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($p->sell_price, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-3 border-t border-slate-100">{{ $products->links() }}</div>
    </div>
</div>
@endsection
