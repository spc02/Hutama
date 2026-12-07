@extends('layouts.app')

@section('title', 'Penilaian KPI (Owner)')

@section('content')
@php
    $excelUrl = route('reports.kpi.export', [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'branch_id' => $selectedBranchId,
        'shift_id' => $selectedShiftId ?? 'all',
        'start_time' => $startTime ?? '',
        'end_time' => $endTime ?? '',
    ]);
    $todayStr = now()->toDateString();
    $monthStart = now()->startOfMonth()->toDateString();
    $prevMonthStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
    $prevMonthEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();
    $periodeText = \Carbon\Carbon::parse($startDate)->format('d M Y') . ' - ' . \Carbon\Carbon::parse($endDate)->format('d M Y');
    $topCashier = $cashierSummary->first();
    $avgPerNota = $totalTrx > 0 ? ($overallUnitCost ?? ($totalOmzet / $totalTrx)) : 0;
    $totalCashAll = $cashierSummary->sum('cash_total');
    $totalNonCashAll = $cashierSummary->sum(fn ($c) => $c['qris_total'] + $c['other_total']);
    $memberCount = isset($dailySaleDetails) ? $dailySaleDetails->where('is_member', true)->count() : 0;
@endphp

<div class="space-y-5" x-data="{ tab: 'kasir', searchDaily: '', searchDetail: '', onlyMember: false, opBonusPct: 5 }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-lg font-bold text-slate-900">Penilaian KPI Pendapatan, HPP &amp; Margin</h1>
                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full bg-amber-100 text-amber-800 border border-amber-200">Khusus Owner</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Cakupan: <span class="font-semibold text-slate-700">{{ $selectedBranchName }}</span> &bull;
                Shift: <span class="font-semibold text-emerald-700">{{ $selectedShiftLabel ?? 'Semua Jam Shift' }}</span> &bull;
                Periode <span class="font-semibold text-slate-700">{{ $periodeText }}</span>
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
                    <span class="font-semibold text-slate-600">Jam Shift:</span>
                    <select name="shift_id" x-data="{ s: '{{ $selectedShiftId ?? 'all' }}' }" x-model="s"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                        <option value="all" {{ ($selectedShiftId ?? 'all') === 'all' ? 'selected' : '' }}>Semua Jam (Seharian)</option>
                        @foreach($workShifts ?? [] as $ws)
                            <option value="{{ $ws->id }}" {{ (string) ($selectedShiftId ?? 'all') === (string) $ws->id ? 'selected' : '' }}>{{ $ws->label }}</option>
                        @endforeach
                        <option value="custom" {{ ($selectedShiftId ?? 'all') === 'custom' ? 'selected' : '' }}>Pilih Jam Sendiri</option>
                    </select>
                </div>

                @if(($selectedShiftId ?? 'all') === 'custom')
                <div class="flex items-center gap-1">
                    <input type="time" name="start_time" value="{{ $startTime ?? '07:00' }}" class="px-2 py-1.5 rounded-lg border border-slate-300 font-mono">
                    <span class="text-slate-400">-</span>
                    <input type="time" name="end_time" value="{{ $endTime ?? '14:00' }}" class="px-2 py-1.5 rounded-lg border border-slate-300 font-mono">
                </div>
                @endif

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
                <a href="{{ route('reports.kpi', ['start_date' => $todayStr, 'end_date' => $todayStr, 'branch_id' => $selectedBranchId, 'shift_id' => $selectedShiftId ?? 'all']) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium transition {{ $startDate === $todayStr && $endDate === $todayStr ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Hari Ini
                </a>
                <a href="{{ route('reports.kpi', ['start_date' => $monthStart, 'end_date' => $todayStr, 'branch_id' => $selectedBranchId, 'shift_id' => $selectedShiftId ?? 'all']) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium transition {{ $startDate === $monthStart && $endDate === $todayStr ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Bulan Ini (1 Bulan)
                </a>
                <a href="{{ route('reports.kpi', ['start_date' => $prevMonthStart, 'end_date' => $prevMonthEnd, 'branch_id' => $selectedBranchId, 'shift_id' => $selectedShiftId ?? 'all']) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium transition {{ $startDate === $prevMonthStart && $endDate === $prevMonthEnd ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Bulan Lalu
                </a>
            </div>
        </form>
    </div>

    <!-- 4 Kartu Ringkasan Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white p-4 rounded-xl border border-emerald-200/80 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Total Pendapatan (Omzet)</div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">
                Tunai Rp {{ number_format($totalCashAll, 0, ',', '.') }} &bull; Non-Tunai Rp {{ number_format($totalNonCashAll, 0, ',', '.') }}
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Total HPP Obat (Modal)</div>
            <div class="text-xl font-extrabold text-slate-800 font-mono mt-1">Rp {{ number_format($totalHpp ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Modal harga pokok obat terjual</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-blue-200/80 bg-blue-50/20 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-blue-700 uppercase tracking-wide">Total Margin (Laba)</span>
                <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 font-mono text-[10px] font-bold">{{ $overallMarginPct ?? 0 }}%</span>
            </div>
            <div class="text-xl font-extrabold text-blue-900 font-mono mt-1">Rp {{ number_format($totalMargin ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-blue-600/80 mt-1">Rata-rata / Nota: Rp {{ number_format($avgPerNota, 0, ',', '.') }}</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-amber-200/80 bg-amber-50/20 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-amber-700 uppercase tracking-wide">Peringkat #1 Staff</span>
                <span class="text-[11px] font-mono font-bold text-slate-600">{{ number_format($totalTrx, 0, ',', '.') }} Nota</span>
            </div>
            @if($topCashier)
                <div class="text-base font-extrabold text-slate-900 truncate mt-1">{{ $topCashier['cashier_name'] }}</div>
                <div class="text-[11px] text-amber-800 font-semibold mt-1">
                    Omzet Rp {{ number_format($topCashier['total_omzet'], 0, ',', '.') }} ({{ $topCashier['share_pct'] }}%)
                </div>
            @else
                <div class="text-base font-bold text-slate-400 mt-1">Belum ada data</div>
                <div class="text-[11px] text-slate-400 mt-1">0 transaksi pada periode ini</div>
            @endif
        </div>
    </div>

    <!-- Ringkasan Obat Prioritas (OP) -->
    <div class="bg-emerald-50/70 p-3.5 rounded-xl border border-emerald-200 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5">
            <div>
                <span class="font-bold text-emerald-900 text-sm">Rekap Obat Prioritas (OP)</span>
                @if(! ($hasOpProducts ?? false))
                    <span class="ml-2 text-[11px] text-amber-800 bg-amber-100 px-2 py-0.5 rounded">
                        Belum ada Kelas Produk berkode <strong>OP</strong> — buat di <a href="{{ route('products.classes') }}" class="underline font-semibold">Master Produk &rarr; Kelas Produk</a>
                    </span>
                @endif
            </div>
            <div>
                <span class="text-slate-600">Pendapatan OP:</span>
                <span class="font-mono font-bold text-emerald-800 ml-1">Rp {{ number_format($totalOpOmzet ?? 0, 0, ',', '.') }}</span>
            </div>
            <div>
                <span class="text-slate-600">Margin OP:</span>
                <span class="font-mono font-bold text-blue-800 ml-1">Rp {{ number_format($totalOpMargin ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-emerald-800 font-semibold">Persentase OP Keseluruhan:</span>
            <span class="px-2.5 py-1 rounded-md bg-emerald-600 text-white font-mono font-bold">{{ number_format($overallOpPct ?? 0, 2, ',', '.') }}%</span>
        </div>
    </div>

    <!-- Navigasi Multi-Tab Simpel -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 bg-slate-50/60 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1">
                <button type="button" @click="tab = 'kasir'"
                    :class="tab === 'kasir' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>KPI Staff / Sales</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono">{{ $cashierSummary->count() }}</span>
                </button>

                <button type="button" @click="tab = 'op'"
                    :class="tab === 'op' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>Obat Prioritas (OP) &amp; Bonus</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-100 text-emerald-800 font-mono font-bold">{{ number_format($overallOpPct ?? 0, 1, ',', '.') }}%</span>
                </button>

                @if(isset($unitCostDailyRows))
                <button type="button" @click="tab = 'harian'"
                    :class="tab === 'harian' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>Pendapatan Harian Anak</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono">{{ $unitCostDailyRows->count() }}</span>
                </button>
                @endif

                @if(isset($dailySaleDetails))
                <button type="button" @click="tab = 'detail'"
                    :class="tab === 'detail' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>Rincian Nota (Jam &amp; Member)</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono">{{ $dailySaleDetails->count() }}</span>
                </button>
                @endif

                @if(isset($shiftSummary))
                <button type="button" @click="tab = 'shift'"
                    :class="tab === 'shift' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>Per Jam Shift</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono">{{ $shiftSummary->count() }}</span>
                </button>
                @endif

                <button type="button" @click="tab = 'cabang'"
                    :class="tab === 'cabang' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition flex items-center gap-1.5">
                    <span>Perbandingan Cabang</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700 font-mono">{{ $branchSummary->count() }}</span>
                </button>
            </div>

            <a href="{{ route('reports.revenue', ['start_date' => $startDate, 'end_date' => $endDate, 'branch_id' => $selectedBranchId]) }}"
                class="text-[11px] font-semibold text-blue-600 hover:underline pb-2">
                Buka Laporan Pendapatan Lengkap &rarr;
            </a>
        </div>

        <!-- TAB 1: KPI PER STAFF / SALES (1 BULAN / PERIODE) -->
        <div x-show="tab === 'kasir'" class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 text-center w-12">Rank</th>
                        <th class="py-2.5 px-3">Nama Staff / Sales</th>
                        <th class="py-2.5 px-3 text-center">Nota</th>
                        <th class="py-2.5 px-3 text-right">Total Pendapatan</th>
                        <th class="py-2.5 px-3 text-right">Omzet OP (% OP)</th>
                        <th class="py-2.5 px-3 text-right">HPP Obat</th>
                        <th class="py-2.5 px-3 text-right">Margin (Laba)</th>
                        <th class="py-2.5 px-3 text-right">Rata-rata / Nota</th>
                        <th class="py-2.5 px-3 w-36">Kontribusi</th>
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
                                <div class="text-[11px] text-slate-500">{{ $cs['branch_name'] }} &bull; Tunai Rp {{ number_format($cs['cash_total'], 0, ',', '.') }}</div>
                            </td>
                            <td class="py-3 px-3 text-center font-mono font-semibold">{{ number_format($cs['trx_count'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($cs['total_omzet'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">
                                <div class="font-mono font-bold text-amber-700">Rp {{ number_format($cs['op_omzet'] ?? 0, 0, ',', '.') }}</div>
                                <div class="text-[10px] font-mono text-emerald-700 font-semibold">{{ number_format($cs['op_pct'] ?? 0, 2, ',', '.') }}%</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-600">Rp {{ number_format($cs['total_hpp'] ?? 0, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">
                                <div class="font-mono font-bold text-blue-800">Rp {{ number_format($cs['total_margin'] ?? 0, 0, ',', '.') }}</div>
                                <div class="text-[10px] font-mono text-blue-600">Margin {{ $cs['margin_pct'] ?? 0 }}%</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-700">Rp {{ number_format($cs['avg_basket'], 0, ',', '.') }}</td>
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
                            <td colspan="9" class="py-10 text-center text-slate-400 text-xs">Belum ada transaksi kasir pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($cashierSummary->isNotEmpty())
                <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                    <tr>
                        <td colspan="2" class="py-2.5 px-3 text-right">Total Keseluruhan</td>
                        <td class="py-2.5 px-3 text-center font-mono">{{ number_format($totalTrx, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-amber-700">Rp {{ number_format($totalOpOmzet ?? 0, 0, ',', '.') }} ({{ number_format($overallOpPct ?? 0, 2, ',', '.') }}%)</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totalHpp ?? 0, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-blue-800">Rp {{ number_format($totalMargin ?? 0, 0, ',', '.') }} ({{ $overallMarginPct ?? 0 }}%)</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($avgPerNota, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">100%</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <!-- TAB 1B: OBAT PRIORITAS (OP) & BONUS KARYAWAN -->
        <div x-show="tab === 'op'" x-cloak>
            <div class="p-3 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="text-slate-600">
                    Rumus: <span class="font-mono font-semibold text-slate-800">Persentase OP = (Subtotal Pendapatan OP &divide; Subtotal Pendapatan Total) &times; 100%</span>
                </div>
                <div class="flex items-center gap-2">
                    <label for="op-bonus-pct" class="font-semibold text-slate-700">Tarif Bonus (% dari Margin OP):</label>
                    <input id="op-bonus-pct" type="number" min="0" max="100" step="0.5" x-model.number="opBonusPct"
                        class="w-20 px-2.5 py-1 rounded-md border border-slate-300 bg-white text-right font-mono font-bold text-emerald-700">
                    <span class="font-mono font-bold text-slate-600">%</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2.5 px-3 text-center w-12">Rank</th>
                            <th class="py-2.5 px-3">Nama Staff / Sales</th>
                            <th class="py-2.5 px-3 text-right">Subtotal Pendapatan Total</th>
                            <th class="py-2.5 px-3 text-right">Subtotal Pendapatan OP</th>
                            <th class="py-2.5 px-3 text-center">Persentase OP</th>
                            <th class="py-2.5 px-3 text-right">HPP OP</th>
                            <th class="py-2.5 px-3 text-right">Margin OP</th>
                            <th class="py-2.5 px-3 text-right">Estimasi Bonus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($cashierSummary->sortByDesc('op_omzet')->values() as $opIdx => $cs)
                            @php
                                $opMarginVal = (float) ($cs['op_margin'] ?? 0);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-3 text-center font-mono font-bold text-slate-500">{{ $opIdx + 1 }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900">{{ $cs['cashier_name'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $cs['branch_name'] }} &bull; {{ number_format($cs['op_qty'] ?? 0, 0, ',', '.') }} item OP</div>
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-slate-700">Rp {{ number_format($cs['total_omzet'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($cs['op_omzet'] ?? 0, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 font-mono font-bold">
                                        {{ number_format($cs['op_pct'] ?? 0, 2, ',', '.') }}%
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-slate-600">Rp {{ number_format($cs['op_hpp'] ?? 0, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right">
                                    <div class="font-mono font-bold text-blue-800">Rp {{ number_format($opMarginVal, 0, ',', '.') }}</div>
                                    <div class="text-[10px] font-mono text-blue-600">{{ $cs['op_margin_pct'] ?? 0 }}%</div>
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-extrabold text-emerald-700"
                                    x-text="'Rp ' + Math.round({{ max(0, $opMarginVal) }} * ((Number(opBonusPct) || 0) / 100)).toLocaleString('id-ID')">
                                    Rp {{ number_format(max(0, $opMarginVal) * 0.05, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 text-center text-slate-400 text-xs">Belum ada data penjualan Obat Prioritas (OP) pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($cashierSummary->isNotEmpty())
                    <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                        <tr>
                            <td colspan="2" class="py-2.5 px-3 text-right">Total Keseluruhan</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp {{ number_format($totalOpOmzet ?? 0, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-center font-mono text-emerald-800">{{ number_format($overallOpPct ?? 0, 2, ',', '.') }}%</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totalOpHpp ?? 0, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-blue-800">Rp {{ number_format($totalOpMargin ?? 0, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-emerald-700"
                                x-text="'Rp ' + Math.round({{ max(0, (float) ($totalOpMargin ?? 0)) }} * ((Number(opBonusPct) || 0) / 100)).toLocaleString('id-ID')">
                                Rp {{ number_format(max(0, (float) ($totalOpMargin ?? 0)) * 0.05, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- TAB 2: PENDAPATAN HARIAN ANAK-ANAK (PER TANGGAL & STAFF) -->
        @if(isset($unitCostDailyRows))
        <div x-show="tab === 'harian'" x-cloak>
            <div class="p-3 border-b border-slate-100 bg-slate-50/40 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs text-slate-500">Hitungan pendapatan harian masing-masing staff/kasir beserta HPP dan margin per hari.</span>
                <input type="text" x-model="searchDaily" placeholder="Cari nama staff atau tanggal..."
                    class="px-3 py-1.5 text-xs rounded-lg border border-slate-300 w-full sm:w-64 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2.5 px-3 text-center w-12">No</th>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">Nama Staff / Anak</th>
                            <th class="py-2.5 px-3 text-center">Jml Nota</th>
                            <th class="py-2.5 px-3 text-right">Pendapatan Harian</th>
                            <th class="py-2.5 px-3 text-right">HPP Obat</th>
                            <th class="py-2.5 px-3 text-right">Margin Harian</th>
                            <th class="py-2.5 px-3 text-right">Rata-rata / Nota</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($unitCostDailyRows as $idx => $uc)
                            @php
                                $dateFormatted = \Carbon\Carbon::parse($uc['date'])->format('d/m/Y');
                                $searchKey = strtolower($uc['sales_name'] . ' ' . ($uc['branch_name'] ?? '') . ' ' . $dateFormatted . ' ' . $uc['date']);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors"
                                x-show="!searchDaily || @js($searchKey).includes(searchDaily.toLowerCase())">
                                <td class="py-2.5 px-3 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-700">{{ $dateFormatted }}</td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-slate-900">{{ $uc['sales_name'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $uc['branch_name'] ?? '-' }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold">{{ $uc['trx_count'] }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-emerald-700 font-bold">Rp {{ number_format($uc['total_revenue'], 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-600">Rp {{ number_format($uc['total_hpp'] ?? 0, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right">
                                    <div class="font-mono font-bold text-blue-800">Rp {{ number_format($uc['total_margin'] ?? 0, 0, ',', '.') }}</div>
                                    <div class="text-[10px] font-mono text-blue-600">{{ $uc['margin_pct'] ?? 0 }}%</div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700">Rp {{ number_format($uc['unit_cost'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-10 text-center text-slate-400">Belum ada transaksi selesai pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- TAB 3: RINCIAN NOTA HARIAN (JAM, KETERANGAN OBAT & MEMBER) -->
        @if(isset($dailySaleDetails))
        <div x-show="tab === 'detail'" x-cloak>
            <div class="p-3 border-b border-slate-100 bg-slate-50/40 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500">Detail jam transaksi, keterangan obat, pembeli &amp; status member ({{ $memberCount }} transaksi member).</span>
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer select-none">
                        <input type="checkbox" x-model="onlyMember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Hanya Member</span>
                    </label>
                </div>
                <input type="text" x-model="searchDetail" placeholder="Cari pembeli, member, staff, atau nota..."
                    class="px-3 py-1.5 text-xs rounded-lg border border-slate-300 w-full sm:w-72 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2.5 px-3">Tanggal &amp; Jam</th>
                            <th class="py-2.5 px-3">No. Nota &amp; Keterangan Obat</th>
                            <th class="py-2.5 px-3">Pembeli / Member</th>
                            <th class="py-2.5 px-3">Staff / Kasir</th>
                            <th class="py-2.5 px-3 text-right">Pendapatan</th>
                            <th class="py-2.5 px-3 text-right">HPP Obat</th>
                            <th class="py-2.5 px-3 text-right">Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($dailySaleDetails as $sd)
                            @php
                                $detailSearchKey = strtolower(
                                    $sd['date_formatted'] . ' ' . $sd['time_str'] . ' ' . $sd['invoice_number'] . ' ' .
                                    $sd['customer_name'] . ' ' . $sd['cashier_name'] . ' ' . $sd['items_summary'] . ' ' . ($sd['member_code'] ?? '')
                                );
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors"
                                x-show="(!onlyMember || {{ $sd['is_member'] ? 'true' : 'false' }}) && (!searchDetail || @js($detailSearchKey).includes(searchDetail.toLowerCase()))">
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <div class="font-mono font-bold text-slate-800">{{ $sd['time_str'] }} WIB</div>
                                    <div class="text-[11px] font-mono text-slate-500">{{ $sd['date_formatted'] }}</div>
                                </td>
                                <td class="py-2.5 px-3 max-w-xs">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono font-bold text-slate-900">{{ $sd['invoice_number'] }}</span>
                                        <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-mono text-[10px] font-semibold">{{ $sd['payment_method'] }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-600 truncate mt-0.5" title="{{ $sd['items_summary'] }}">{{ $sd['items_summary'] }}</div>
                                    @if(!empty($sd['notes']))
                                        <div class="text-[10px] text-amber-700 italic truncate">Ket: {{ $sd['notes'] }}</div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($sd['is_member'])
                                        <div class="font-bold text-emerald-800">{{ $sd['customer_name'] }}</div>
                                        <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">
                                            MEMBER{{ $sd['member_level'] ? ' - ' . strtoupper($sd['member_level']) : '' }}
                                        </span>
                                    @else
                                        <span class="text-slate-500 font-medium">Pelanggan Umum</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold text-slate-800">{{ $sd['cashier_name'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $sd['branch_name'] }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($sd['revenue'], 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-600">Rp {{ number_format($sd['hpp'], 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right">
                                    <div class="font-mono font-bold text-blue-800">Rp {{ number_format($sd['margin'], 0, ',', '.') }}</div>
                                    <div class="text-[10px] font-mono text-blue-600">{{ $sd['margin_pct'] }}%</div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-10 text-center text-slate-400">Belum ada transaksi selesai pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- TAB: PER JAM SHIFT -->
        @if(isset($shiftSummary))
        <div x-show="tab === 'shift'" x-cloak class="overflow-x-auto">
            <div class="px-4 py-2.5 bg-slate-50/40 border-b border-slate-100 text-[11px] text-slate-500">
                Perbandingan otomatis berdasarkan jam transaksi sesuai jadwal di <strong>Master Data &rarr; Master Shift</strong>.
            </div>
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 text-center w-12">No</th>
                        <th class="py-2.5 px-3">Jadwal Shift</th>
                        <th class="py-2.5 px-3 text-center">Jml Nota</th>
                        <th class="py-2.5 px-3 text-right">Total Pendapatan</th>
                        <th class="py-2.5 px-3 text-right">Omzet OP (% OP)</th>
                        <th class="py-2.5 px-3 text-right">HPP Obat</th>
                        <th class="py-2.5 px-3 text-right">Margin (Laba)</th>
                        <th class="py-2.5 px-3 text-right">Rata-rata / Nota</th>
                        <th class="py-2.5 px-3 w-40">Kontribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($shiftSummary as $idx => $ss)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-3 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                            <td class="py-3 px-3 font-bold text-slate-900">{{ $ss['shift_label'] }}</td>
                            <td class="py-3 px-3 text-center font-mono font-semibold">{{ number_format($ss['trx_count'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($ss['total_omzet'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono text-slate-600">Rp {{ number_format($ss['total_hpp'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">
                                <div class="font-mono font-bold text-blue-800">Rp {{ number_format($ss['total_margin'], 0, ',', '.') }}</div>
                                <div class="text-[10px] font-mono text-blue-600">Margin {{ $ss['margin_pct'] }}%</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-700">Rp {{ number_format($ss['unit_cost'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-teal-500 rounded-full" style="width: {{ min(100, $ss['share_pct']) }}%"></div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-800 w-10 text-right">{{ $ss['share_pct'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-400">Belum ada transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endif

        <!-- TAB 4: PERBANDINGAN CABANG -->
        <div x-show="tab === 'cabang'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 text-center w-12">Rank</th>
                        <th class="py-2.5 px-3">Nama Cabang</th>
                        <th class="py-2.5 px-3 text-center">Kode</th>
                        <th class="py-2.5 px-3 text-center">Nota</th>
                        <th class="py-2.5 px-3 text-right">Total Pendapatan</th>
                        <th class="py-2.5 px-3 text-right">Omzet OP (% OP)</th>
                        <th class="py-2.5 px-3 text-right">HPP Obat</th>
                        <th class="py-2.5 px-3 text-right">Margin (Laba)</th>
                        <th class="py-2.5 px-3 text-right">Rata-rata / Nota</th>
                        <th class="py-2.5 px-3 w-40">Kontribusi</th>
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
                            <td class="py-3 px-3 text-right font-mono text-slate-600">Rp {{ number_format($bs['total_hpp'] ?? 0, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">
                                <div class="font-mono font-bold text-blue-800">Rp {{ number_format($bs['total_margin'] ?? 0, 0, ',', '.') }}</div>
                                <div class="text-[10px] font-mono text-blue-600">{{ $bs['margin_pct'] ?? 0 }}%</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-700">Rp {{ number_format($bs['unit_cost'] ?? 0, 0, ',', '.') }}</td>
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
                            <td colspan="9" class="py-10 text-center text-slate-400 text-xs">Belum ada data transaksi cabang pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($branchSummary->isNotEmpty())
                <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                    <tr>
                        <td colspan="3" class="py-2.5 px-3 text-right">Total Semua Cabang</td>
                        <td class="py-2.5 px-3 text-center font-mono">{{ number_format($totalTrx, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totalHpp ?? 0, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-blue-800">Rp {{ number_format($totalMargin ?? 0, 0, ',', '.') }} ({{ $overallMarginPct ?? 0 }}%)</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($avgPerNota, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">100%</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
