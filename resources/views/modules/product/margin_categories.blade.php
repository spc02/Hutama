@extends('layouts.app')
@section('title', 'Master Produk - Kategori Margin')
@section('content')
<div class="space-y-4">
    <div>
        <h1 class="text-lg font-bold text-slate-900">Kategori &amp; Analisis Margin Produk</h1>
        <p class="text-xs text-slate-500">Pantau persentase margin produk untuk menjaga profitabilitas penjualan apotek.</p>
    </div>
    @include('modules.product.partials.reference_tabs')
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Produk</th>
                        <th class="py-2.5 px-3">Kategori</th>
                        <th class="py-2.5 px-3 text-right">Harga Beli</th>
                        <th class="py-2.5 px-3 text-right">Harga Jual</th>
                        <th class="py-2.5 px-3 text-center">Margin (%)</th>
                        <th class="py-2.5 px-3 text-center">Tingkat Margin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @foreach($products as $p)
                        @php
                            $m = (float) $p->margin_percentage;
                            $tier = $m >= 30 ? ['Tinggi (≥30%)', 'bg-emerald-100 text-emerald-800'] : ($m >= 15 ? ['Standar (15-29%)', 'bg-blue-100 text-blue-800'] : ['Tipis (<15%)', 'bg-amber-100 text-amber-800']);
                        @endphp
                        <tr>
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $p->name }}</td>
                            <td class="py-2.5 px-3">{{ $p->category->name ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($p->buy_price, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-semibold">Rp {{ number_format($p->sell_price, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold">{{ number_format($m, 1) }}%</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $tier[1] }}">{{ $tier[0] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-slate-100">{{ $products->links() }}</div>
    </div>
</div>
@endsection
