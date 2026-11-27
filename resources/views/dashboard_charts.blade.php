@extends('layouts.app')

@section('title', 'Dashboard Grafik & Analitik')

@section('content')
@php
    $maxDaily = max(1, (float) $dailyTrend->max('total'));
    $totalPayment30d = max(1, (float) $paymentStats->sum('total'));
    $maxProductRev = max(1, (float) $topProducts->max('revenue'));
    $maxBranchOmzet = max(1, (float) $branchComparison->max('omzet'));
    $totalOmzet14d = (float) $dailyTrend->sum('total');
    $totalTrx14d = (int) $dailyTrend->sum('count');
@endphp

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Dashboard Grafik &amp; Analitik</h1>
            <p class="text-xs text-slate-500">
                Visualisasi tren penjualan 14 hari, metode pembayaran, produk terlaris, dan perbandingan cabang
                (<strong class="text-slate-700">{{ $activeBranch?->name ?? 'Cabang Aktif' }}</strong>).
            </p>
        </div>
        <a href="{{ route('reports.sales') }}" class="inline-block px-3 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold">
            Buka Laporan &amp; Export Excel
        </a>
    </div>

    <!-- Grafik 1: Tren Penjualan 14 Hari (Bar & Tooltip) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Grafik Tren Omzet Penjualan (14 Hari Terakhir)</h2>
                <p class="text-[11px] text-slate-500">Total 14 hari: <strong class="font-mono text-slate-800">Rp {{ number_format($totalOmzet14d, 0, ',', '.') }}</strong> ({{ $totalTrx14d }} transaksi)</p>
            </div>
        </div>

        <div class="h-56 flex items-end gap-2 pt-6 pb-2 border-b border-slate-200">
            @foreach($dailyTrend as $day)
                @php
                    $heightPct = $day['total'] > 0 ? max(6, round(($day['total'] / $maxDaily) * 100)) : 2;
                @endphp
                <div class="flex-1 flex flex-col items-center justify-end h-full group relative">
                    <!-- Hover Tooltip -->
                    <div class="hidden group-hover:block absolute -top-9 z-10 bg-slate-900 text-white text-[10px] px-2 py-1 rounded whitespace-nowrap shadow-md font-mono">
                        {{ $day['full_date'] }}: Rp {{ number_format($day['total'], 0, ',', '.') }} ({{ $day['count'] }} trx)
                    </div>
                    <div class="w-full max-w-[36px] rounded-t transition-all {{ $day['total'] > 0 ? 'bg-emerald-500 hover:bg-emerald-600' : 'bg-slate-100' }}"
                         style="height: {{ $heightPct }}%;">
                    </div>
                </div>
            @endforeach
        </div>
        <div class="flex items-center gap-2 text-[10px] font-mono text-slate-500">
            @foreach($dailyTrend as $day)
                <div class="flex-1 text-center truncate">{{ $day['label'] }}</div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Grafik 2: Metode Pembayaran (30 Hari) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Komposisi Metode Pembayaran (30 Hari)</h2>
                <p class="text-[11px] text-slate-500">Proporsi pembayaran Tunai, QRIS, dan Transfer/Debit.</p>
            </div>
            <div class="space-y-3">
                @forelse($paymentStats as $ps)
                    @php
                        $pct = round(((float) $ps->total / $totalPayment30d) * 100, 1);
                        $barColor = match($ps->payment_method) {
                            'cash' => 'bg-emerald-500',
                            'qris' => 'bg-blue-500',
                            default => 'bg-purple-500',
                        };
                    @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold uppercase text-slate-700">{{ $ps->payment_method }} ({{ $ps->trx_count }} trx)</span>
                            <span class="font-mono font-bold text-slate-900">Rp {{ number_format($ps->total, 0, ',', '.') }} ({{ $pct }}%)</span>
                        </div>
                        <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full {{ $barColor }} rounded-full" style="width: {{ $pct }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada transaksi dalam 30 hari terakhir.</p>
                @endforelse
            </div>
        </div>

        <!-- Grafik 3: Perbandingan Omzet Antar Cabang (30 Hari) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Perbandingan Omzet Cabang (30 Hari)</h2>
                <p class="text-[11px] text-slate-500">Kinerja penjualan seluruh cabang aktif Apotek Hutama.</p>
            </div>
            <div class="space-y-3">
                @foreach($branchComparison as $bc)
                    @php
                        $pct = $bc['omzet'] > 0 ? max(5, round(($bc['omzet'] / $maxBranchOmzet) * 100)) : 0;
                    @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-800">{{ $bc['name'] }} <span class="text-[10px] font-mono text-slate-400">({{ $bc['code'] }})</span></span>
                            <span class="font-mono font-bold text-slate-900">Rp {{ number_format($bc['omzet'], 0, ',', '.') }} ({{ $bc['trx'] }} trx)</span>
                        </div>
                        <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-slate-800 rounded-full" style="width: {{ $pct }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Grafik 4: Top Produk Terlaris (Horizontal Bar) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Grafik 7 Produk Kontributor Omzet Tertinggi (30 Hari)</h2>
            <p class="text-[11px] text-slate-500">Produk dengan kontribusi pendapatan terbesar di cabang aktif.</p>
        </div>
        <div class="space-y-2.5">
            @forelse($topProducts as $tp)
                @php
                    $pct = $tp->revenue > 0 ? max(5, round(((float) $tp->revenue / $maxProductRev) * 100)) : 0;
                @endphp
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-slate-800">{{ $tp->product?->name ?? 'Produk' }} <span class="text-[11px] text-slate-400 font-mono">({{ (float) $tp->qty }} {{ $tp->product?->baseUnit?->code ?? '' }})</span></span>
                        <span class="font-mono font-bold text-slate-900">Rp {{ number_format($tp->revenue, 0, ',', '.') }}</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $pct }}%;"></div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 py-6 text-center">Belum ada penjualan produk dalam 30 hari terakhir.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
