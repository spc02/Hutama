@extends('layouts.app')

@section('title', 'Laporan Arus Kas Operasional')

@section('content')
<div class="space-y-4">
    <!-- Header & Quick Date Filter -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Arus Kas Operasional</h1>
            <p class="text-xs text-slate-500">
                Ringkasan seluruh uang masuk &amp; uang keluar (penjualan, piutang, biaya operasional, dan pembayaran PBF) di
                <strong class="text-slate-700">{{ $activeBranch?->name ?? 'Cabang Aktif' }}</strong>.
            </p>
        </div>

        <form method="GET" action="{{ route('reports.cash_flow') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('reports.cash_flow', ['start_date' => now()->toDateString(), 'end_date' => now()->toDateString()]) }}"
                class="px-2.5 py-1.5 rounded border {{ $startDate === now()->toDateString() && $endDate === now()->toDateString() ? 'bg-slate-900 text-white border-slate-900 font-semibold' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                Hari Ini
            </a>
            <a href="{{ route('reports.cash_flow', ['start_date' => now()->subDay()->toDateString(), 'end_date' => now()->subDay()->toDateString()]) }}"
                class="px-2.5 py-1.5 rounded border {{ $startDate === now()->subDay()->toDateString() && $endDate === now()->subDay()->toDateString() ? 'bg-slate-900 text-white border-slate-900 font-semibold' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                Kemarin
            </a>
            <a href="{{ route('reports.cash_flow', ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->toDateString()]) }}"
                class="px-2.5 py-1.5 rounded border {{ $startDate === now()->startOfMonth()->toDateString() && $endDate === now()->toDateString() ? 'bg-slate-900 text-white border-slate-900 font-semibold' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                Bulan Ini
            </a>
            <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
            <span class="text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
            <button type="submit" class="px-3 py-1.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">
                Tampilkan
            </button>
            <a href="{{ route('reports.cash_flow.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}"
                class="px-3 py-1.5 rounded bg-slate-900 hover:bg-slate-800 text-white font-semibold">
                Export Excel
            </a>
        </form>
    </div>

    <!-- 4 Kartu Ringkasan Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-semibold uppercase text-slate-500">Total Uang Masuk</div>
            <div class="text-xl font-bold font-mono text-emerald-600 mt-1">
                + Rp {{ number_format($totalInflow, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">
                Tunai: Rp {{ number_format($totalCashIn, 0, ',', '.') }} &bull; Non-Tunai: Rp {{ number_format($totalNonCashIn, 0, ',', '.') }}
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-semibold uppercase text-slate-500">Belanja &amp; Bayar Hutang PBF</div>
            <div class="text-xl font-bold font-mono text-amber-700 mt-1">
                - Rp {{ number_format($pbfOutTotal, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-400 mt-1">
                Faktur tunai &amp; pelunasan hutang supplier
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-semibold uppercase text-slate-500">Biaya Operasional &amp; Retur</div>
            <div class="text-xl font-bold font-mono text-rose-600 mt-1">
                - Rp {{ number_format($expenseTotal + $cashReturnTotal, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">
                Biaya: Rp {{ number_format($expenseTotal, 0, ',', '.') }}
                @if($cashReturnTotal > 0)
                    &bull; Retur: Rp {{ number_format($cashReturnTotal, 0, ',', '.') }}
                @endif
            </div>
        </div>

        <div class="bg-slate-900 rounded-xl border border-slate-800 p-4 text-white shadow-2xs">
            <div class="text-[11px] font-semibold uppercase text-slate-300">Arus Kas Bersih (Masuk - Keluar)</div>
            <div class="text-xl font-bold font-mono mt-1 {{ $netCashFlow >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                {{ $netCashFlow >= 0 ? '+' : '-' }} Rp {{ number_format(abs($netCashFlow), 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">
                Total Keluar: Rp {{ number_format($totalOutflow, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <!-- Ringkasan Shift Kasir -->
    @if($shifts->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wide">Rekap Shift Kasir</h2>
                <a href="{{ route('shifts.index') }}" class="text-xs font-semibold text-emerald-600 hover:underline">Kelola Shift &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-[11px] uppercase">
                        <tr>
                            <th class="px-4 py-2.5">Shift &amp; Petugas</th>
                            <th class="px-4 py-2.5">Jam Shift</th>
                            <th class="px-4 py-2.5 text-right">Modal Awal</th>
                            <th class="px-4 py-2.5 text-right">Kas Masuk</th>
                            <th class="px-4 py-2.5 text-right">Target Laci</th>
                            <th class="px-4 py-2.5 text-right">Uang Fisik</th>
                            <th class="px-4 py-2.5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($shifts as $sh)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5">
                                    <div class="font-bold text-slate-900">{{ $sh->shift_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $sh->cashier?->name ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600">
                                    {{ $sh->started_at?->format('d/m H:i') ?? '-' }}
                                    &rarr;
                                    {{ $sh->ended_at?->format('H:i') ?? 'Aktif' }}
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono">Rp {{ number_format((float) $sh->starting_cash, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-emerald-700">+Rp {{ number_format((float) $sh->cash_in, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">Rp {{ number_format((float) $sh->expected_cash, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">
                                    @if($sh->status === 'closed')
                                        <div>Rp {{ number_format((float) $sh->actual_cash, 0, ',', '.') }}</div>
                                        @if((float) $sh->difference != 0)
                                            <div class="text-[10px] {{ (float) $sh->difference < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                                Selisih: {{ (float) $sh->difference > 0 ? '+' : '' }}Rp {{ number_format((float) $sh->difference, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    @if($sh->status === 'open')
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">BUKA</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[10px]">TUTUP</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Rincian Aliran Kas Masuk & Keluar -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wide">Rincian Aliran Kas Operasional (Maks. 60 Transaksi Terbaru)</h2>
            <span class="text-[11px] text-slate-500">{{ $cashEntries->count() }} aktivitas</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-[11px] uppercase">
                    <tr>
                        <th class="px-4 py-2.5">Waktu</th>
                        <th class="px-4 py-2.5">Jenis</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                        <th class="px-4 py-2.5">Petugas</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cashEntries as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $row['time'] }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                @if($row['direction'] === 'in')
                                    <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $row['is_cash'] ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
                                        {{ $row['badge'] }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded font-bold text-[10px] bg-rose-100 text-rose-800">
                                        {{ $row['badge'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-slate-800 font-medium">{{ $row['description'] }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $row['staff'] }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold whitespace-nowrap {{ $row['direction'] === 'in' ? ($row['is_cash'] ? 'text-emerald-600' : 'text-sky-600') : 'text-rose-600' }}">
                                {{ $row['direction'] === 'in' ? '+' : '-' }} Rp {{ number_format($row['amount'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                                Belum ada transaksi kas pada tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
