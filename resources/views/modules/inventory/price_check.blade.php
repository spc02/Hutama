@extends('layouts.app')

@section('title', 'Cek Harga & Stok Lintas Cabang')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Halaman Cepat Cek Harga &amp; Stok Lintas Cabang</h1>
            <p class="text-xs text-slate-500">Cek harga jual, harga modal HPP, rak, golongan obat, dan ketersediaan stok di seluruh cabang Apotek Hutama seketika.</p>
        </div>
        <a href="{{ route('sales.pos') }}" class="px-3 py-1.5 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
            Buka Kasir POS
        </a>
    </div>

    <div class="bg-white p-4 rounded-lg border border-slate-200">
        <form method="GET" action="{{ route('inventory.price_check') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="search" value="{{ $search }}" autofocus
                placeholder="Ketik nama obat, zat aktif, kode, atau scan barcode..."
                class="flex-1 min-w-[260px] px-3 py-2 rounded border border-slate-300 text-sm font-medium focus:ring-1 focus:ring-slate-900">
            <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">Cek Harga &amp; Stok</button>
            @if($search)
                <a href="{{ route('inventory.price_check') }}" class="px-3 py-2 rounded border border-slate-300 text-slate-600">Reset</a>
            @endif
        </form>
    </div>

    @php
        $acl = \App\Modules\User\Services\AccessControlService::class;
        $u = auth()->user();
        $showRack = $acl::canViewColumn($u, 'price_check', 'rack');
        $showBuy = $acl::canViewColumn($u, 'price_check', 'buy_price');
        $showSell = $acl::canViewColumn($u, 'price_check', 'sell_price');
        $showBranches = $acl::canViewColumn($u, 'price_check', 'branches');
    @endphp
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Nama Obat / Zat Aktif</th>
                        @if($showRack)<th class="px-4 py-2.5">Rak / Golongan</th>@endif
                        @if($showBuy)<th class="px-4 py-2.5 text-right">Harga Beli (HPP)</th>@endif
                        @if($showSell)<th class="px-4 py-2.5 text-right">Harga Jual Kasir</th>@endif
                        @if($showBranches)
                            @foreach($branches as $b)
                                <th class="px-4 py-2.5 text-right">{{ str_replace('Apotek Hutama ', '', $b->name) }}</th>
                            @endforeach
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $p)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">
                                    {{ $p->code }}
                                    @if($p->barcode) • {{ $p->barcode }} @endif
                                    @if($p->generic_name) • {{ $p->generic_name }} @endif
                                </div>
                            </td>
                            @if($showRack)
                                <td class="px-4 py-2.5">
                                    <span class="font-medium text-slate-700">{{ $p->rack_location ?: '-' }}</span>
                                    <span class="block text-[10px] uppercase text-slate-500">{{ str_replace('_', ' ', $p->drug_class ?? 'bebas') }}</span>
                                </td>
                            @endif
                            @if($showBuy)
                                <td class="px-4 py-2.5 text-right font-mono text-slate-500">
                                    Rp {{ number_format($p->buy_price, 0, ',', '.') }}
                                </td>
                            @endif
                            @if($showSell)
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-sm text-emerald-700">
                                    Rp {{ number_format($p->sell_price, 0, ',', '.') }}
                                    <span class="text-[10px] font-normal text-slate-500">/ {{ $p->baseUnit?->code }}</span>
                                </td>
                            @endif
                            @if($showBranches)
                                @foreach($branches as $b)
                                    @php $bStock = $stockMatrix[$p->id][$b->id] ?? 0; @endphp
                                    <td class="px-4 py-2.5 text-right font-mono font-bold {{ $bStock <= 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                        {{ number_format($bStock, 0, ',', '.') }}
                                    </td>
                                @endforeach
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 4 + $branches->count() }}" class="px-4 py-8 text-center text-slate-400">Obat tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
            <div class="p-3 border-t border-slate-200">{{ $products->links() }}</div>
        @endif
    </div>
</div>
@endsection
