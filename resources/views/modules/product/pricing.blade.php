@extends('layouts.app')
@section('title', 'Master Produk - Manajemen Harga')
@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Manajemen Harga &amp; Margin</h1>
            <p class="text-xs text-slate-500">Ubah harga beli dan harga jual produk secara cepat dan otomatis menghitung persentase margin.</p>
        </div>
        <form method="GET" action="{{ route('products.pricing') }}" class="flex items-center gap-2 text-xs">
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
                        <th class="py-2.5 px-3 text-center">Margin Saat Ini</th>
                        <th class="py-2.5 px-3">Atur Harga Beli &amp; Harga Jual (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @foreach($products as $p)
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $p->code }} &bull; {{ $p->category->name ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-blue-700">{{ number_format($p->margin_percentage, 1) }}%</td>
                            <td class="py-2.5 px-3">
                                <form method="POST" action="{{ route('products.pricing.update', $p) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <span class="text-[11px] text-slate-500">Beli:</span>
                                    <input type="number" name="buy_price" value="{{ (int) $p->buy_price }}" class="w-28 px-2 py-1 rounded border border-slate-300 font-mono text-right">
                                    <span class="text-[11px] text-slate-500">Jual:</span>
                                    <input type="number" name="sell_price" value="{{ (int) $p->sell_price }}" class="w-28 px-2 py-1 rounded border border-emerald-300 font-mono text-right font-bold">
                                    <button type="submit" class="px-3 py-1 rounded bg-emerald-600 text-white text-[11px] font-semibold hover:bg-emerald-700">Simpan</button>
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
