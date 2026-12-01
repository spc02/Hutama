@extends('layouts.app')
@section('title', 'Master Produk - Riwayat Koreksi HPP')
@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Riwayat Koreksi HPP</h1>
            <p class="text-xs text-slate-500">Jejak audit perubahan Harga Pokok Penjualan (HPP) produk dan batch.</p>
        </div>
        <a href="{{ route('products.hpp_correction') }}" class="px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">+ Koreksi HPP Baru</a>
    </div>
    @include('modules.product.partials.hpp_tabs')
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">Produk / Batch</th>
                        <th class="py-2.5 px-3 text-right">HPP Lama</th>
                        <th class="py-2.5 px-3 text-right">HPP Baru</th>
                        <th class="py-2.5 px-3">Alasan</th>
                        <th class="py-2.5 px-3">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($corrections as $c)
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-3 font-mono">{{ $c->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $c->product->name ?? '-' }}</div>
                                @if($c->batch)<div class="text-[11px] text-slate-500">Batch: {{ $c->batch->batch_number }}</div>@endif
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-slate-500">Rp {{ number_format($c->old_hpp, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($c->new_hpp, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3">{{ $c->reason }}</td>
                            <td class="py-2.5 px-3">{{ $c->user->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada riwayat koreksi HPP.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-slate-100">{{ $corrections->links() }}</div>
    </div>
</div>
@endsection
