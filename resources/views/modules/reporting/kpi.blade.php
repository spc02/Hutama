@extends('layouts.app')

@section('title', 'Penilaian KPI (Owner)')

@section('content')
@php
    $excelUrl = route('reports.kpi.export', ['start_date' => $startDate, 'end_date' => $endDate, 'branch_id' => $selectedBranchId]);
    $prevMonthStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
    $prevMonthEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();
    $periodeText = \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');
@endphp

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Penilaian KPI Pendapatan (Khusus Owner)</h1>
            <p class="text-xs text-slate-500">
                Cakupan: <span class="font-semibold text-slate-700">{{ $selectedBranchName }}</span> &bull;
                Tarik 1 file Excel per kasir/sales atau gabungan semua cabang langsung 1 bulan penuh.
            </p>
        </div>
        <a href="{{ $excelUrl }}" class="inline-block px-3.5 py-2 rounded-md bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold shadow-xs transition">
            Export Excel KPI (.xls)
        </a>
    </div>

    <!-- Filter Cabang & Periode -->
    <div class="bg-white p-3.5 rounded-lg border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('reports.kpi') }}" class="flex flex-wrap items-center gap-3 text-xs">
            <div class="flex items-center space-x-2">
                <span class="font-semibold text-slate-700">Cabang:</span>
                <select name="branch_id" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white font-medium">
                    <option value="all" {{ $selectedBranchId === 'all' ? 'selected' : '' }}>Semua Cabang (All)</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center space-x-2">
                <span class="font-semibold text-slate-700">Periode:</span>
                <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded border border-slate-300">
                <span>s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded border border-slate-300">
            </div>
            <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white font-semibold hover:bg-slate-800">Terapkan Filter</button>
            <a href="{{ route('reports.kpi', ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => date('Y-m-d'), 'branch_id' => $selectedBranchId]) }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                Bulan Ini
            </a>
            <a href="{{ route('reports.kpi', ['start_date' => $prevMonthStart, 'end_date' => $prevMonthEnd, 'branch_id' => $selectedBranchId]) }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                Bulan Lalu
            </a>
        </form>
    </div>

    <!-- Ringkasan Total -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500">Total Omzet ({{ $periodeText }})</div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500">Total Transaksi Selesai</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">{{ $totalTrx }} Transaksi</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-blue-200 bg-blue-50/30 shadow-xs">
            <div class="text-[11px] font-semibold text-blue-700">Rata-rata Unit Cost (ATV)</div>
            <div class="text-xl font-extrabold text-blue-900 font-mono mt-1">
                {{ $totalTrx > 0 ? 'Rp ' . number_format($overallUnitCost ?? ($totalOmzet / $totalTrx), 0, ',', '.') : 'Rp 0' }}
            </div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500">Jumlah Kasir / Sales Aktif</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">{{ $cashierSummary->count() }} Orang</div>
        </div>
    </div>

    <!-- Tabel 1: Pendapatan per Kasir / Sales -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/50 font-bold text-xs text-slate-800">
            Rekap Pendapatan per Kasir / Sales (Sheet 1 di Excel)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama Kasir / Sales</th>
                        <th class="py-2.5 px-3">Cabang</th>
                        <th class="py-2.5 px-3 text-center">Jml Trx</th>
                        <th class="py-2.5 px-3 text-right">Tunai</th>
                        <th class="py-2.5 px-3 text-right">QRIS / Transfer</th>
                        <th class="py-2.5 px-3 text-right">Total Pendapatan</th>
                        <th class="py-2.5 px-3 text-right">Unit Cost (ATV)</th>
                        <th class="py-2.5 px-3 text-center">Kontribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($cashierSummary as $cs)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $cs['cashier_name'] }}</td>
                            <td class="py-2.5 px-3 text-slate-600">{{ $cs['branch_name'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-semibold">{{ $cs['trx_count'] }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($cs['cash_total'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($cs['qris_total'] + $cs['other_total'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($cs['total_omzet'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($cs['avg_basket'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-800">{{ $cs['share_pct'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">Belum ada transaksi kasir pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabel 2: Rekap Per Cabang -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/50 font-bold text-xs text-slate-800">
            Rekap Pendapatan per Cabang (Sheet 2 di Excel)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama Cabang</th>
                        <th class="py-2.5 px-3 text-center">Kode</th>
                        <th class="py-2.5 px-3 text-center">Jumlah Transaksi</th>
                        <th class="py-2.5 px-3 text-right">Total Pendapatan</th>
                        <th class="py-2.5 px-3 text-center">Kontribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($branchSummary as $bs)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $bs['branch_name'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono text-slate-500">{{ $bs['branch_code'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-semibold">{{ $bs['trx_count'] }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($bs['total_omzet'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold">{{ $bs['share_pct'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400 text-xs">Belum ada data transaksi cabang pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabel 3: Rincian Unit Cost Harian per Tanggal & Sales (untuk KPI Harian) -->
    @if(isset($unitCostDailyRows))
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between">
            <span class="font-bold text-xs text-slate-800">Rincian KPI Unit Cost Harian per Tanggal &amp; Sales</span>
            <a href="{{ route('reports.revenue', ['start_date' => $startDate, 'end_date' => $endDate, 'branch_id' => $selectedBranchId]) }}"
                class="text-xs font-semibold text-blue-600 hover:underline">
                Buka Filter Lengkap Laporan Pendapatan &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 text-center w-12">No</th>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">Nama Sales</th>
                        <th class="py-2.5 px-3 text-right">Total Pendapatan</th>
                        <th class="py-2.5 px-3 text-center">Jumlah Transaksi</th>
                        <th class="py-2.5 px-3 text-right">Unit Cost</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($unitCostDailyRows as $idx => $uc)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2 px-3 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                            <td class="py-2 px-3 font-mono">{{ \Carbon\Carbon::parse($uc['date'])->format('d/m/Y') }}</td>
                            <td class="py-2 px-3 font-bold text-slate-900">{{ $uc['sales_name'] }}</td>
                            <td class="py-2 px-3 text-right font-mono text-emerald-700 font-semibold">Rp {{ number_format($uc['total_revenue'], 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-center font-mono font-bold">{{ $uc['trx_count'] }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-blue-800">Rp {{ number_format($uc['unit_cost'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada transaksi selesai pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
