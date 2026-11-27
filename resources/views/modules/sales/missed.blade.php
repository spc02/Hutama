@extends('layouts.app')

@section('title', 'Catat Obat Kosong (Permintaan Pasien)')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Buku Obat Kosong & Permintaan Pasien (Lost Sales)</h1>
            <p class="text-xs text-slate-500">Catat obat yang dicari pasien saat stok kosong agar dapat langsung masuk ke Daftar Defecta / order PBF.</p>
        </div>
        <a href="{{ route('sales.missed.create') }}" class="px-4 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
            + Catat Obat Kosong
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Waktu</th>
                        <th class="px-4 py-2.5">Nama Obat Dicari</th>
                        <th class="px-4 py-2.5 text-right">Qty Diminta</th>
                        <th class="px-4 py-2.5">Kontak Pasien</th>
                        <th class="px-4 py-2.5">Dicatat Oleh</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($missedSales as $ms)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-slate-500">{{ $ms->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-slate-900">{{ $ms->product_name }}</div>
                                @if($ms->notes)
                                    <div class="text-[11px] text-slate-500">{{ $ms->notes }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ number_format($ms->requested_qty, 0) }}</td>
                            <td class="px-4 py-2.5">{{ $ms->customer_contact ?? '-' }}</td>
                            <td class="px-4 py-2.5">{{ $ms->user?->name ?? '-' }}</td>
                            <td class="px-4 py-2.5">
                                @if($ms->status === 'defecta')
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">MASUK DEFECTA</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">TERCATAT</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                @if($ms->status !== 'defecta')
                                    <form action="{{ route('sales.missed.defecta', $ms->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-blue-600 hover:bg-blue-700 text-white font-semibold text-[11px]">
                                            + Defecta
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada catatan obat kosong / permintaan pasien.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($missedSales->hasPages())
            <div class="p-3 border-t border-slate-200">{{ $missedSales->links() }}</div>
        @endif
    </div>
</div>
@endsection
