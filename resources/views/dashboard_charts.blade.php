@extends('layouts.app')

@section('title', 'Traffic Penjualan')

@section('content')
@php
    $maxDaily = max(1, (float) $dailyTrend->max('total'));
    $totalOmzet14d = (float) $dailyTrend->sum('total');
    $totalTrx14d = (int) $dailyTrend->sum('count');
    $avgDailyOmzet = $dailyTrend->count() > 0 ? ($totalOmzet14d / $dailyTrend->count()) : 0;
@endphp

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Grafik Traffic Penjualan</h1>
            <p class="text-xs text-slate-500">
                Tren omzet dan jumlah transaksi harian 14 hari terakhir
                (<strong class="text-slate-700">{{ $activeBranch?->name ?? 'Cabang Aktif' }}</strong>).
            </p>
        </div>
        <a href="{{ route('reports.sales') }}" class="inline-block px-3 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold">
            Buka Laporan &amp; Export Excel
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Omzet (14 Hari)</div>
            <div class="text-lg font-bold font-mono text-emerald-600 mt-0.5">Rp {{ number_format($totalOmzet14d, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Traffic Transaksi</div>
            <div class="text-lg font-bold font-mono text-slate-900 mt-0.5">{{ number_format($totalTrx14d, 0, ',', '.') }} transaksi</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Rata-rata Omzet / Hari</div>
            <div class="text-lg font-bold font-mono text-slate-900 mt-0.5">Rp {{ number_format($avgDailyOmzet, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Grafik Traffic Penjualan 14 Hari -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Traffic Penjualan Harian (14 Hari Terakhir)</h2>
                <p class="text-[11px] text-slate-500">Arahkan kursor ke batang grafik untuk melihat detail omzet &amp; jumlah transaksi per tanggal.</p>
            </div>
        </div>

        <div class="h-64 flex items-end gap-2 pt-8 pb-2 border-b border-slate-200">
            @foreach($dailyTrend as $day)
                @php
                    $heightPct = $day['total'] > 0 ? max(6, round(($day['total'] / $maxDaily) * 100)) : 2;
                @endphp
                <div class="flex-1 flex flex-col items-center justify-end h-full group relative">
                    <div class="hidden group-hover:block absolute -top-9 z-10 bg-slate-900 text-white text-[10px] px-2 py-1 rounded whitespace-nowrap shadow-md font-mono">
                        {{ $day['full_date'] }}: Rp {{ number_format($day['total'], 0, ',', '.') }} ({{ $day['count'] }} trx)
                    </div>
                    <div class="w-full max-w-[40px] rounded-t transition-all {{ $day['total'] > 0 ? 'bg-emerald-500 hover:bg-emerald-600' : 'bg-slate-100' }}"
                         style="height: {{ $heightPct }}%;">
                    </div>
                </div>
            @endforeach
        </div>
        <div class="flex items-center gap-2 text-[10px] font-mono text-slate-500">
            @foreach($dailyTrend as $day)
                <div class="flex-1 text-center truncate">
                    <div class="font-semibold text-slate-700">{{ $day['label'] }}</div>
                    <div class="text-[9px] text-slate-400">{{ $day['count'] }} trx</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
