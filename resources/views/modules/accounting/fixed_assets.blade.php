@extends('layouts.app')

@section('title', 'Aktiva Tetap & Penyusutan')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Manajemen Aktiva Tetap (Fixed Assets)</h1>
            <p class="text-xs text-slate-500">Catat aset peralatan apotek, AC, kulkas vaksin, etalase, serta posting penyusutan bulanan otomatis.</p>
        </div>
        <a href="{{ route('accounting.fixed_assets.create') }}" class="px-4 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
            + Tambah Aktiva Tetap
        </a>
    </div>

    <div class="bg-white p-4 rounded-lg border border-slate-200 max-w-sm">
        <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Nilai Buku Aktiva Tetap</div>
        <div class="text-xl font-mono font-bold text-slate-900 mt-1">Rp {{ number_format($totalAssetBookValue, 0, ',', '.') }}</div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Kode</th>
                        <th class="px-4 py-2.5">Nama Aset &amp; Kategori</th>
                        <th class="px-4 py-2.5">Tgl Perolehan</th>
                        <th class="px-4 py-2.5 text-right">Harga Perolehan</th>
                        <th class="px-4 py-2.5 text-right">Akum. Susut</th>
                        <th class="px-4 py-2.5 text-right">Nilai Buku</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($assets as $a)
                        @php $bookVal = max(0, $a->acquisition_cost - $a->accumulated_depreciation); @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-bold">{{ $a->asset_code }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-slate-900">{{ $a->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $a->category }} • Umur {{ $a->useful_life_months }} bln</div>
                            </td>
                            <td class="px-4 py-2.5 font-mono">{{ $a->purchase_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">Rp {{ number_format($a->acquisition_cost, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-rose-700">Rp {{ number_format($a->accumulated_depreciation, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($bookVal, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right">
                                <form action="{{ route('accounting.fixed_assets.depreciate', $a->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-100 font-semibold text-[11px]">
                                        Susutkan 1 Bulan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada aktiva tetap terdaftar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assets->hasPages())
            <div class="p-3 border-t border-slate-200">{{ $assets->links() }}</div>
        @endif
    </div>
</div>
@endsection
