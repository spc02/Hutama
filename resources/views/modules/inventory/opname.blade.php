@extends('layouts.app')

@section('title', 'Stock Opname Fisik Persediaan')

@section('content')
<div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Sesi Stock Opname Fisik</h1>
            <p class="text-xs text-slate-500">Pencocokan saldo stok sistem dengan perhitungan fisik di rak apotek.</p>
        </div>
        <a href="{{ route('inventory.opname.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Buka Sesi Opname Baru
        </a>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">No. Dokumen</th>
                        <th class="py-2.5 px-3">Tanggal Opname</th>
                        <th class="py-2.5 px-3">Petugas Pelaksana</th>
                        <th class="py-2.5 px-3">Supervisor Approval</th>
                        <th class="py-2.5 px-3 text-center">Status Sesi</th>
                        <th class="py-2.5 px-3">Catatan</th>
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($opnames as $op)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $op->opname_number }}</td>
                            <td class="py-2.5 px-3 font-mono">{{ $op->opname_date->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3">{{ $op->user->name }}</td>
                            <td class="py-2.5 px-3">{{ $op->approver?->name ?? 'Menunggu Persetujuan' }}</td>
                            <td class="py-2.5 px-3 text-center">
                                @if($op->status === 'approved')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800 uppercase">
                                        Disetujui
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 uppercase">
                                        Draft
                                    </span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-slate-500">{{ $op->notes ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-center">
                                @if($op->status === 'draft')
                                    <a href="{{ route('inventory.opname.show', $op) }}" class="inline-block px-2.5 py-1 bg-slate-900 text-white rounded text-[11px] font-semibold hover:bg-slate-800 transition">
                                        Input Fisik
                                    </a>
                                @else
                                    <a href="{{ route('inventory.opname.show', $op) }}" class="inline-block px-2.5 py-1 border border-slate-300 text-slate-700 rounded text-[11px] font-semibold hover:bg-slate-50 transition">
                                        Detail
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">Belum ada sesi stock opname yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($opnames->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $opnames->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
