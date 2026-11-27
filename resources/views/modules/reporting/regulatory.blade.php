@extends('layouts.app')

@section('title', 'Pelaporan Regulasi BPOM / Kemenkes (SIPNAP)')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Pelaporan Regulasi BPOM / Kemenkes (SIPNAP, Prekursor, OOT)</h1>
            <p class="text-xs text-slate-500">Rekap stok awal, pemasukan PBF, pengeluaran resep/penjualan, dan stok akhir obat golongan terkendali.</p>
        </div>
        <a href="{{ route('reports.regulatory.export', request()->query()) }}"
            class="px-4 py-2 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
            Export Laporan Excel (.xls)
        </a>
    </div>

    <div class="bg-white p-4 rounded-lg border border-slate-200">
        <form method="GET" action="{{ route('reports.regulatory') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 text-xs items-end">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Golongan Obat</label>
                <select name="drug_class" class="w-full px-2.5 py-2 rounded border border-slate-300 bg-white">
                    <option value="all" {{ $drugClass === 'all' ? 'selected' : '' }}>Semua Terkendali (SIPNAP+OOT+Prekursor)</option>
                    <option value="narkotika" {{ $drugClass === 'narkotika' ? 'selected' : '' }}>Narkotika (SIPNAP)</option>
                    <option value="psikotropika" {{ $drugClass === 'psikotropika' ? 'selected' : '' }}>Psikotropika (SIPNAP)</option>
                    <option value="prekursor" {{ $drugClass === 'prekursor' ? 'selected' : '' }}>Prekursor Farmasi</option>
                    <option value="oot" {{ $drugClass === 'oot' ? 'selected' : '' }}>Obat-Obat Tertentu (OOT)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Cabang</label>
                <select name="branch_id" class="w-full px-2.5 py-2 rounded border border-slate-300 bg-white">
                    <option value="all" {{ $branchId === 'all' ? 'selected' : '' }}>Semua Cabang (Gabungan)</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) $branchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-2.5 py-2 rounded border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-2.5 py-2 rounded border border-slate-300">
            </div>
            <div>
                <button type="submit" class="w-full py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">Tampilkan</button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 font-bold text-xs text-slate-800">
            Rekapitulasi Mutasi Obat Golongan Regulasi ({{ $startDate }} s/d {{ $endDate }})
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Kode</th>
                        <th class="px-4 py-2.5">Nama Obat</th>
                        <th class="px-4 py-2.5">Golongan</th>
                        <th class="px-4 py-2.5">Satuan</th>
                        <th class="px-4 py-2.5 text-right">Stok Awal</th>
                        <th class="px-4 py-2.5 text-right">Pemasukan</th>
                        <th class="px-4 py-2.5 text-right">Pengeluaran</th>
                        <th class="px-4 py-2.5 text-right">Stok Akhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $r)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono">{{ $r['product']->code }}</td>
                            <td class="px-4 py-2.5 font-bold text-slate-900">{{ $r['product']->name }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold uppercase text-[10px]">
                                    {{ $r['product']->drug_class }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5">{{ $r['product']->baseUnit?->code }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ number_format($r['starting_stock'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-emerald-700">+{{ number_format($r['inbound_qty'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-rose-700">-{{ number_format($r['outbound_qty'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold">{{ number_format($r['ending_stock'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">
                                Belum ada produk dengan golongan Narkotika / Psikotropika / Prekursor / OOT. Atur golongan obat di Master Produk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
