@extends('layouts.app')

@section('title', 'Penilaian KPI (Owner)')

@section('content')
@php
    $excelUrl = route('reports.kpi.export', ['start_date' => $startDate, 'end_date' => $endDate, 'branch_id' => $selectedBranchId]);
    $todayStr = now()->toDateString();
    $monthStart = now()->startOfMonth()->toDateString();
    $prevMonthStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
    $prevMonthEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();
    $periodeText = \Carbon\Carbon::parse($startDate)->format('d M Y') . ' - ' . \Carbon\Carbon::parse($endDate)->format('d M Y');
    $topCashier = $cashierSummary->first();
    $avgPerNota = $totalTrx > 0 ? ($overallUnitCost ?? ($totalOmzet / $totalTrx)) : 0;
    $totalCashAll = $cashierSummary->sum('cash_total');
    $totalNonCashAll = $cashierSummary->sum(fn ($c) => $c['qris_total'] + $c['other_total']);
@endphp

<div class="space-y-5" x-data="{ tab: 'kasir', searchDaily: '' }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-lg font-bold text-slate-900">Penilaian KPI Kasir &amp; Cabang</h1>
                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full bg-amber-100 text-amber-800 border border-amber-200">Khusus Owner</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Cakupan: <span class="font-semibold text-slate-700">{{ $selectedBranchName }}</span> &bull;
                Periode <span class="font-semibold text-slate-700">{{ $periodeText }}</span> &bull;
                Data dihitung dari omzet bersih (otomatis dikurangi retur).
            </p>
        </div>
        <a href="{{ $excelUrl }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold shadow-xs transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>Download Excel KPI</span>
        </a>
    </div>

    <!-- Filter Bar Simpel -->
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('reports.kpi') }}" class="flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5">
                    <span class="font-semibold text-slate-600">Cabang:</span>
                    <select name="branch_id" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                        <option value="all" {{ $selectedBranchId === 'all' ? 'selected' : '' }}>Semua Cabang (All)</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="font-semibold text-slate-600">Tanggal:</span>
                    <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-800">
                    <span class="text-slate-400">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-800">
                </div>

                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800 transition">
                    Tampilkan
                </button>
            </div>

            <!-- Tombol Periode Cepat -->
            <div class="flex items-center gap-1.5">
                <a href="{{ route('reports.kpi', ['start_date' => $todayStr, 'end_date' => $todayStr, 'branch_id' => $selectedBranchId]) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium transition {{ $startDate === $todayStr && $endDate === $todayStr ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Hari Ini
                </a>
                <a href="{{ route('reports.kpi', ['start_date' => $monthStart, 'end_date' => $todayStr, 'branch_id' => $selectedBranchId]) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium transition {{ $startDate === $monthStart && $endDate === $todayStr ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Bulan Ini
                </a>
                <a href="{{ route('reports.kpi', ['start_date' => $prevMonthStart, 'end_date' => $prevMonthEnd, 'branch_id' => $selectedBranchId]) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium transition {{ $startDate === $prevMonthStart && $endDate === $prevMonthEnd ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Bulan Lalu
                </a>
            </div>
        </form>
    </div>

    <!-- 4 Kartu Ringkasan Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white p-4 rounded-xl border border-emerald-200/80 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Total Omzet Bersih</div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">
                Tunai Rp {{ number_format($totalCashAll, 0, ',', '.') }} &bull; Non-Tunai Rp {{ number_format($totalNonCashAll, 0, ',', '.') }}
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Total Transaksi (Nota)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">{{ number_format($totalTrx, 0, ',', '.') }} Nota</div>
            <div class="text-[11px] text-slate-500 mt-1">Dari {{ $cashierSummary->count() }} kasir / petugas aktif</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-blue-200/80 bg-blue-50/20 shadow-xs">
            <div class="text-[11px] font-semibold text-blue-700 uppercase tracking-wide">Rata-rata Nilai / Nota</div>
            <div class="text-xl font-extrabold text-blue-900 font-mono mt-1">Rp {{ number_format($avgPerNota, 0, ',', '.') }}</div>
            <div class="text-[11px] text-blue-600/80 mt-1">Rata-rata belanja per pasien</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-amber-200/80 bg-amber-50/20 shadow-xs">
            <div class="text-[11px] font-semibold text-amber-700 uppercase tracking-wide">Peringkat #1 Periode Ini</div>
            @if($topCashier)
                <div class="text-base font-extrabold text-slate-900 truncate mt-1">{{ $topCashier['cashier_name'] }}</div>
                <div class="text-[11px] text-amber-800 font-semibold mt-1">
                    Rp {{ number_format($topCashier['total_omzet'], 0, ',', '.') }} ({{ $topCashier['share_pct'] }}%)
                </div>
            @else
                <div class="text-base font-bold text-slate-400 mt-1">Belum ada data</div>
                <div class="text-[11px] text-slate-400 mt-1">0 transaksi pada periode ini</div>
            @endif
        </div>
    </div>

    <!-- Navigasi Multi-Tab Simpel -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 bg-slate-50/60 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1">
                <button type="button" @click="tab = 'kasir'"
                    :class="tab === 'kasir' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>Performa Kasir / Sales</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono">{{ $cashierSummary->count() }}</span>
                </button>

                <button type="button" @click="tab = 'cabang'"
                    :class="tab === 'cabang' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>Perbandingan Cabang</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono">{{ $branchSummary->count() }}</span>
                </button>

                @if(isset($unitCostDailyRows))
                <button type="button" @click="tab = 'harian'"
                    :class="tab === 'harian' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>Rincian Harian</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono">{{ $unitCostDailyRows->count() }}</span>
                </button>
                @endif
            </div>

            <a href="{{ route('reports.revenue', ['start_date' => $startDate, 'end_date' => $endDate, 'branch_id' => $selectedBranchId]) }}"
                class="text-[11px] font-semibold text-blue-600 hover:underline pb-2">
                Lihat Detail Pendapatan Lengkap &rarr;
            </a>
        </div>

        <!-- TAB 1: PERFORMA KASIR / SALES -->
        <div x-show="tab === 'kasir'" class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 text-center w-14">Rank</th>
                        <th class="py-2.5 px-3">Nama Kasir / Sales</th>
                        <th class="py-2.5 px-3 text-center">Jml Nota</th>
                        <th class="py-2.5 px-3 text-right">Tunai</th>
                        <th class="py-2.5 px-3 text-right">QRIS / Transfer</th>
                        <th class="py-2.5 px-3 text-right">Total Omzet</th>
                        <th class="py-2.5 px-3 text-right">Rata-rata / Nota</th>
                        <th class="py-2.5 px-3 w-40">Porsi Kontribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($cashierSummary as $idx => $cs)
                        @php
                            $rank = $idx + 1;
                            $rankBadge = match($rank) {
                                1 => 'bg-amber-100 text-amber-800 border-amber-300',
                                2 => 'bg-slate-200 text-slate-700 border-slate-300',
                                3 => 'bg-orange-100 text-orange-800 border-orange-300',
                                default => 'bg-slate-50 text-slate-500 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full border text-[11px] font-bold font-mono {{ $rankBadge }}">
                                    {{ $rank }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $cs['cashier_name'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $cs['branch_name'] }}</div>
                            </td>
                            <td class="py-3 px-3 text-center font-mono font-semibold">{{ number_format($cs['trx_count'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono text-slate-600">Rp {{ number_format($cs['cash_total'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono text-slate-600">Rp {{ number_format($cs['qris_total'] + $cs['other_total'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($cs['total_omzet'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono font-semibold text-blue-800">Rp {{ number_format($cs['avg_basket'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-emerald-500 rounded-full" style="width: {{ min(100, $cs['share_pct']) }}%"></div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-800 w-10 text-right">{{ $cs['share_pct'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400 text-xs">Belum ada transaksi kasir pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($cashierSummary->isNotEmpty())
                <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                    <tr>
                        <td colspan="2" class="py-2.5 px-3 text-right">Total Keseluruhan</td>
                        <td class="py-2.5 px-3 text-center font-mono">{{ number_format($totalTrx, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totalCashAll, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totalNonCashAll, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-blue-800">Rp {{ number_format($avgPerNota, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">100%</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <!-- TAB 2: PERBANDINGAN CABANG -->
        <div x-show="tab === 'cabang'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 text-center w-14">Rank</th>
                        <th class="py-2.5 px-3">Nama Cabang</th>
                        <th class="py-2.5 px-3 text-center">Kode</th>
                        <th class="py-2.5 px-3 text-center">Jumlah Nota</th>
                        <th class="py-2.5 px-3 text-right">Total Omzet</th>
                        <th class="py-2.5 px-3 text-right">Rata-rata / Nota</th>
                        <th class="py-2.5 px-3 w-48">Porsi Kontribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($branchSummary as $idx => $bs)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-3 text-center font-mono font-bold text-slate-500">#{{ $idx + 1 }}</td>
                            <td class="py-3 px-3 font-bold text-slate-900">{{ $bs['branch_name'] }}</td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[11px] font-semibold">{{ $bs['branch_code'] }}</span>
                            </td>
                            <td class="py-3 px-3 text-center font-mono font-semibold">{{ number_format($bs['trx_count'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($bs['total_omzet'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono font-semibold text-blue-800">Rp {{ number_format($bs['unit_cost'] ?? 0, 0, ',', '.') }}</td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-blue-500 rounded-full" style="width: {{ min(100, $bs['share_pct']) }}%"></div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-800 w-10 text-right">{{ $bs['share_pct'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400 text-xs">Belum ada data transaksi cabang pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($branchSummary->isNotEmpty())
                <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                    <tr>
                        <td colspan="3" class="py-2.5 px-3 text-right">Total Semua Cabang</td>
                        <td class="py-2.5 px-3 text-center font-mono">{{ number_format($totalTrx, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-blue-800">Rp {{ number_format($avgPerNota, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">100%</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <!-- TAB 3: RINCIAN HARIAN -->
        @if(isset($unitCostDailyRows))
        <div x-show="tab === 'harian'" x-cloak>
            <div class="p-3 border-b border-slate-100 bg-slate-50/40 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs text-slate-500">Breakdown omzet dan rata-rata nilai nota per tanggal &amp; kasir.</span>
                <input type="text" x-model="searchDaily" placeholder="Cari nama kasir atau tanggal..."
                    class="px-3 py-1.5 text-xs rounded-lg border border-slate-300 w-full sm:w-64 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2.5 px-3 text-center w-12">No</th>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">Nama Kasir / Sales</th>
                            <th class="py-2.5 px-3 text-center">Jumlah Nota</th>
                            <th class="py-2.5 px-3 text-right">Total Omzet</th>
                            <th class="py-2.5 px-3 text-right">Rata-rata / Nota</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($unitCostDailyRows as $idx => $uc)
                            @php
                                $dateFormatted = \Carbon\Carbon::parse($uc['date'])->format('d/m/Y');
                                $searchKey = strtolower($uc['sales_name'] . ' ' . $dateFormatted . ' ' . $uc['date']);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors"
                                x-show="!searchDaily || '{{ $searchKey }}'.includes(searchDaily.toLowerCase())">
                                <td class="py-2.5 px-3 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-700">{{ $dateFormatted }}</td>
                                <td class="py-2.5 px-3 font-bold text-slate-900">{{ $uc['sales_name'] }}</td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold">{{ $uc['trx_count'] }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-emerald-700 font-semibold">Rp {{ number_format($uc['total_revenue'], 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-blue-800">Rp {{ number_format($uc['unit_cost'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-400">Belum ada transaksi selesai pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
