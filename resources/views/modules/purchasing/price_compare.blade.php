@extends('layouts.app')

@section('title', 'Cek Supplier Termurah per Obat')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Komparasi Harga Supplier PBF (Termurah vs Termahal)</h1>
            <p class="text-xs text-slate-500">Menampilkan seluruh produk beserta perbandingan harga beli termurah dan termahal dari riwayat Faktur &amp; PO.</p>
        </div>
        <a href="{{ route('purchasing.orders.create') }}" class="px-4 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
            + Buat Surat Pesanan (PO)
        </a>
    </div>

    <div class="bg-white p-3.5 rounded-lg border border-slate-200">
        <form method="GET" action="{{ route('purchasing.price_compare') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama obat, kode, atau zat aktif..."
                class="flex-1 min-w-[240px] px-3 py-2 rounded border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded bg-slate-900 text-white font-semibold">Cari Obat</button>
            @if($search)
                <a href="{{ route('purchasing.price_compare') }}" class="px-3 py-2 rounded border border-slate-300 text-slate-600">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Obat / Sediaan</th>
                        <th class="px-4 py-2.5">PBF Termurah</th>
                        <th class="px-4 py-2.5">PBF Termahal</th>
                        <th class="px-4 py-2.5">Perbandingan Semua Penawaran PBF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($comparisons as $row)
                        <tr class="hover:bg-slate-50 align-top">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $row['product']->name }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">
                                    {{ $row['product']->code }} • Satuan: {{ $row['product']->baseUnit?->name ?? $row['product']->baseUnit?->code ?? 'Pcs' }}
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                    Harga Master: Rp {{ number_format((float) $row['product']->buy_price, 0, ',', '.') }}
                                </div>
                            </td>

                            <!-- Termurah -->
                            <td class="px-4 py-3">
                                @if($row['cheapest'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">
                                        {{ $row['cheapest']['supplier_name'] }}
                                    </span>
                                    <div class="font-mono font-bold text-emerald-700 text-sm mt-1">
                                        Rp {{ number_format($row['cheapest']['last_price'], 0, ',', '.') }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Sumber: {{ $row['cheapest']['source'] }} ({{ $row['cheapest']['last_date'] }})
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Belum ada riwayat pembelian</span>
                                @endif
                            </td>

                            <!-- Termahal -->
                            <td class="px-4 py-3">
                                @if($row['most_expensive'] && count($row['offers']) > 1)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold">
                                        {{ $row['most_expensive']['supplier_name'] }}
                                    </span>
                                    <div class="font-mono font-bold text-rose-700 text-sm mt-1">
                                        Rp {{ number_format($row['most_expensive']['last_price'], 0, ',', '.') }}
                                    </div>
                                    <div class="text-[11px] text-rose-600 mt-0.5 font-mono">
                                        Selisih: +Rp {{ number_format($row['price_spread'], 0, ',', '.') }}
                                        @if($row['cheapest']['last_price'] > 0)
                                            ({{ number_format(($row['price_spread'] / $row['cheapest']['last_price']) * 100, 1) }}%)
                                        @endif
                                    </div>
                                @elseif($row['most_expensive'])
                                    <span class="text-[11px] text-slate-400 italic">Baru 1 penawaran PBF</span>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">-</span>
                                @endif
                            </td>

                            <!-- Semua Penawaran -->
                            <td class="px-4 py-3">
                                @if(!empty($row['offers']))
                                    <div class="space-y-1">
                                        @foreach($row['offers'] as $idx => $offer)
                                            @php
                                                $isCheapest = $idx === 0;
                                                $isMostExpensive = count($row['offers']) > 1 && $idx === count($row['offers']) - 1;
                                            @endphp
                                            <div class="flex items-center justify-between gap-4 px-2 py-1 rounded {{ $isCheapest ? 'bg-emerald-50 border border-emerald-200' : ($isMostExpensive ? 'bg-rose-50 border border-rose-200' : 'bg-slate-50') }}">
                                                <span class="font-medium {{ $isCheapest ? 'text-emerald-900 font-bold' : ($isMostExpensive ? 'text-rose-900 font-semibold' : 'text-slate-700') }}">
                                                    {{ $idx + 1 }}. {{ $offer['supplier_name'] }}
                                                    @if($isCheapest)
                                                        <span class="ml-1 text-[10px] uppercase px-1.5 py-0.5 rounded bg-emerald-200 text-emerald-900">Termurah</span>
                                                    @elseif($isMostExpensive)
                                                        <span class="ml-1 text-[10px] uppercase px-1.5 py-0.5 rounded bg-rose-200 text-rose-900">Termahal</span>
                                                    @endif
                                                </span>
                                                <span class="font-mono {{ $isCheapest ? 'text-emerald-700 font-bold' : ($isMostExpensive ? 'text-rose-700 font-bold' : 'text-slate-600') }}">
                                                    Rp {{ number_format($offer['last_price'], 0, ',', '.') }}
                                                    @if($idx > 0 && $row['cheapest']['last_price'] > 0)
                                                        @php $diff = $offer['last_price'] - $row['cheapest']['last_price']; @endphp
                                                        @if($diff > 0)
                                                            <span class="text-[10px] text-rose-600">(+Rp {{ number_format($diff, 0, ',', '.') }})</span>
                                                        @endif
                                                    @endif
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="px-2 py-1.5 rounded bg-slate-50 text-[11px] text-slate-400 italic">
                                        Belum ada penawaran dari Faktur atau PO.
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400">
                                Tidak ada produk ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
