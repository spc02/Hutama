@extends('layouts.app')

@section('title', 'Laporan Persediaan & Nilai Stok')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Persediaan & Valuasi Aset Stok</h1>
            <p class="text-xs text-slate-500">Valuasi nilai modal persediaan obat dan monitoring barang kritis / kedaluwarsa.</p>
        </div>
        <button onclick="window.print()" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-xs font-semibold shadow-xs">
            Cetak Laporan
        </button>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Total Nilai Valuasi Persediaan (Modal)</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">
                Rp {{ number_format($totalStockValuation, 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white p-5 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Batch Mendekati Expired (&le; 3 Bulan)</div>
            <div class="text-2xl font-extrabold text-amber-700 font-mono mt-1">
                {{ $nearExpiredCount }} Batch
            </div>
        </div>
        <div class="bg-white p-5 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Batch Sudah Expired (Wajib Karantina)</div>
            <div class="text-2xl font-extrabold text-rose-700 font-mono mt-1">
                {{ $expiredCount }} Batch
            </div>
        </div>
    </div>

    <!-- Low Stock Warning Table -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/50 font-bold text-xs text-slate-800">
            Daftar Obat Mencapai / Di Bawah Stok Minimum (Perlu Reorder)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Kode Obat</th>
                        <th class="py-2.5 px-3">Nama Obat</th>
                        <th class="py-2.5 px-3 text-center">Batas Minimum</th>
                        <th class="py-2.5 px-3 text-center">Stok Saat Ini</th>
                        <th class="py-2.5 px-3 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($lowStockProducts as $lp)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-medium">{{ $lp->code }}</td>
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $lp->name }}</td>
                            <td class="py-2.5 px-3 text-center font-mono">{{ $lp->min_stock }} {{ $lp->baseUnit->code }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-rose-600">{{ $lp->total_stock }} {{ $lp->baseUnit->code }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <a href="{{ route('purchasing.defecta') }}" class="text-[11px] text-slate-900 font-semibold hover:underline">Masukkan Defecta &rarr;</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Semua produk obat memiliki stok aman di atas batas minimum.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
