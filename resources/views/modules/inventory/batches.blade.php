@extends('layouts.app')

@section('title', 'Batch & Tanggal Kedaluwarsa (FEFO)')

@section('content')
<div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Monitoring Batch & Expired Date (FEFO)</h1>
            <p class="text-xs text-slate-500">Prinsip FEFO (First Expired First Out) memastikan obat yang mendekati kedaluwarsa dikeluarkan lebih dahulu.</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-2 text-xs">
        <form method="GET" action="{{ route('inventory.batches') }}" class="flex items-center space-x-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari batch / nama obat..."
                class="px-3 py-1.5 rounded border border-slate-300 text-xs focus:outline-none">
            <button type="submit" class="px-3 py-1.5 rounded bg-slate-100 text-slate-700 font-medium">Cari</button>
        </form>

        <div class="flex items-center space-x-1.5">
            <a href="{{ route('inventory.batches') }}" class="px-2.5 py-1 rounded border {{ !request('filter') ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-600' }}">Semua</a>
            <a href="{{ route('inventory.batches', ['filter' => 'near_expired']) }}" class="px-2.5 py-1 rounded border {{ request('filter') === 'near_expired' ? 'bg-amber-800 text-white' : 'bg-amber-50 text-amber-800 border-amber-200' }}">Mendekati Expired (&le; 3 Bln)</a>
            <a href="{{ route('inventory.batches', ['filter' => 'expired']) }}" class="px-2.5 py-1 rounded border {{ request('filter') === 'expired' ? 'bg-rose-800 text-white' : 'bg-rose-50 text-rose-800 border-rose-200' }}">Sudah Expired</a>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nomor Batch</th>
                        <th class="py-2.5 px-3">Produk Obat</th>
                        <th class="py-2.5 px-3">Tanggal Expired</th>
                        <th class="py-2.5 px-3 text-right">Harga Beli</th>
                        <th class="py-2.5 px-3 text-center">Stok Sisa</th>
                        <th class="py-2.5 px-3 text-center">Status Kelayakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($batches as $b)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $b->batch_number }}</td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $b->product->name }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">{{ $b->product->code }}</div>
                            </td>
                            <td class="py-2.5 px-3 font-mono">
                                {{ $b->expired_date ? $b->expired_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($b->buy_price, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold">{{ $b->current_stock }} {{ $b->product->baseUnit->code }}</td>
                            <td class="py-2.5 px-3 text-center">
                                @if($b->isExpired())
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">Kedaluwarsa (Blokir)</span>
                                @elseif($b->isNearExpired())
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">Mendekati Expired</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-emerald-100 text-emerald-800">Aman / Layak</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada batch persediaan di cabang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($batches->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $batches->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
