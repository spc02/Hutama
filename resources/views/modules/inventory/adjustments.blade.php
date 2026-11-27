@extends('layouts.app')

@section('title', 'Penyesuaian Stok')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Riwayat Penyesuaian Stok (Stock Adjustment)</h1>
            <p class="text-xs text-slate-500">Koreksi kuantitas barang rusak, tumpah, atau koreksi audit yang dapat dipertanggungjawabkan.</p>
        </div>
        <a href="{{ route('inventory.adjustments.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Input Penyesuaian Stok
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">No. Penyesuaian</th>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">Petugas</th>
                        <th class="py-2.5 px-3">Alasan Koreksi</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($adjustments as $adj)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $adj->adjustment_number }}</td>
                            <td class="py-2.5 px-3 font-mono">{{ $adj->adjustment_date->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3">{{ $adj->user->name }}</td>
                            <td class="py-2.5 px-3">{{ $adj->reason }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-800 uppercase">{{ $adj->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Belum ada penyesuaian stok yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($adjustments->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $adjustments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
