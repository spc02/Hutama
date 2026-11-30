@extends('layouts.app')
@section('title', 'Master Produk - Rekom Min/Max Stok')
@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Rekomendasi Min / Max Stok</h1>
            <p class="text-xs text-slate-500">Atur batas stok minimum &amp; maksimum tiap produk untuk kebutuhan pengadaan (Defecta).</p>
        </div>
        <form method="GET" action="{{ route('products.min_max') }}" class="flex items-center gap-2 text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama obat..." class="px-3 py-1.5 rounded-lg border border-slate-300">
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-semibold">Cari</button>
        </form>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Produk</th>
                        <th class="py-2.5 px-3 text-center">Stok Sekarang</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3">Atur Min / Max Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @foreach($products as $p)
                        @php
                            $stok = $p->total_stock;
                            $isLow = $stok <= $p->min_stock;
                        @endphp
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $p->code }} &bull; {{ $p->baseUnit->code ?? 'PCS' }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold {{ $isLow ? 'text-rose-600' : 'text-emerald-700' }}">{{ number_format($stok, 0) }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isLow ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $isLow ? 'Perlu Order' : 'Aman' }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3">
                                <form method="POST" action="{{ route('products.min_max.update', $p) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="number" name="min_stock" value="{{ (int) $p->min_stock }}" class="w-20 px-2 py-1 rounded border border-slate-300 font-mono text-center" title="Min Stok">
                                    <span class="text-slate-400">/</span>
                                    <input type="number" name="max_stock" value="{{ (int) $p->max_stock }}" class="w-20 px-2 py-1 rounded border border-slate-300 font-mono text-center" title="Max Stok">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-slate-900 text-white text-[11px] font-semibold">Simpan</button>
                                </form>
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
