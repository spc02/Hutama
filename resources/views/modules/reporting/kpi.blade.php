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
    $avgPerNota = $totalTrx > 0 ? ($overallUnitCost ?? ($totalOmzet / $totalTrx)) : 0;
    $rankedStaff = $cashierSummary->sortByDesc('op_omzet')->values();
    $qualifiedCount = $rankedStaff->where('op_bonus', '>', 0)->count();
@endphp

<div class="space-y-4" x-data="{ showTierConfig: false }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-lg font-bold text-slate-900">Penilaian KPI &amp; Bonus Obat Prioritas (OP)</h1>
                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full bg-amber-100 text-amber-800 border border-amber-200">Khusus Owner</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Cabang: <span class="font-semibold text-slate-700">{{ $selectedBranchName }}</span> &bull;
                Shift: <span class="font-semibold text-emerald-700">{{ $selectedShiftLabel ?? 'Semua Jam Shift' }}</span> &bull;
                Periode <span class="font-semibold text-slate-700">{{ $periodeText }}</span>
            </p>
        </div>
        <a href="{{ $excelUrl }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold shadow-xs transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>Download Excel KPI</span>
        </a>
    </div>

    <!-- Filter Bar Ringkas -->
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('reports.kpi') }}" class="flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5">
                    <span class="font-semibold text-slate-600">Cabang:</span>
                    <select name="branch_id" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold text-slate-800">
                        <option value="all" {{ $selectedBranchId === 'all' ? 'selected' : '' }}>Semua Cabang</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="font-semibold text-slate-600">Shift:</span>
                    <select name="shift_id" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold text-slate-800">
                        <option value="all" {{ ($selectedShiftId ?? 'all') === 'all' ? 'selected' : '' }}>Semua Shift</option>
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

                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800 cursor-pointer">
                    Tampilkan
                </button>
            </div>

            <div class="flex items-center gap-1.5">
                <a href="{{ route('reports.kpi', ['start_date' => $todayStr, 'end_date' => $todayStr, 'branch_id' => $selectedBranchId, 'shift_id' => $selectedShiftId ?? 'all']) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium {{ $startDate === $todayStr && $endDate === $todayStr ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Hari Ini
                </a>
                <a href="{{ route('reports.kpi', ['start_date' => $monthStart, 'end_date' => $todayStr, 'branch_id' => $selectedBranchId, 'shift_id' => $selectedShiftId ?? 'all']) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium {{ $startDate === $monthStart && $endDate === $todayStr ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Bulan Ini
                </a>
                <a href="{{ route('reports.kpi', ['start_date' => $prevMonthStart, 'end_date' => $prevMonthEnd, 'branch_id' => $selectedBranchId, 'shift_id' => $selectedShiftId ?? 'all']) }}"
                    class="px-2.5 py-1.5 rounded-lg border text-xs font-medium {{ $startDate === $prevMonthStart && $endDate === $prevMonthEnd ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Bulan Lalu
                </a>
            </div>
        </form>
    </div>

    @if(! ($hasOpProducts ?? false))
        <div class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
            Belum ada Kelas Produk berkode <strong>OP</strong> (Obat Prioritas). Buat kode <strong>OP</strong> di
            <a href="{{ route('products.classes') }}" class="underline font-bold">Master Produk &rarr; Kelas Produk</a> lalu pasangkan ke obat bermargin tinggi.
        </div>
    @endif

    <!-- 4 Kartu Ringkasan KPI -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Total Pendapatan (Omzet)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ number_format($totalTrx, 0, ',', '.') }} Nota &bull; Rata-rata Rp {{ number_format($avgPerNota, 0, ',', '.') }}</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-emerald-200 bg-emerald-50/30 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-emerald-800 uppercase tracking-wide">Pendapatan Obat Prioritas (OP)</span>
                <span class="px-2 py-0.5 rounded bg-emerald-600 text-white font-mono text-[10px] font-bold">{{ number_format($overallOpPct ?? 0, 2, ',', '.') }}%</span>
            </div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">Rp {{ number_format($totalOpOmzet ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-emerald-700/80 mt-1">Kontribusi OP terhadap total omzet</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-blue-200 bg-blue-50/20 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-blue-700 uppercase tracking-wide">Margin Obat Prioritas (OP)</span>
                <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 font-mono text-[10px] font-bold">HPP Rp {{ number_format($totalOpHpp ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="text-xl font-extrabold text-blue-900 font-mono mt-1">Rp {{ number_format($totalOpMargin ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-blue-700/80 mt-1">Margin Total Semua Obat: Rp {{ number_format($totalMargin ?? 0, 0, ',', '.') }} ({{ $overallMarginPct ?? 0 }}%)</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-amber-200 bg-amber-50/30 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-amber-800 uppercase tracking-wide">Total Bonus OP (Tier)</span>
                <button type="button" @click="showTierConfig = !showTierConfig"
                    class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-900 text-[10px] font-bold cursor-pointer">
                    Atur Tier
                </button>
            </div>
            <div class="text-xl font-extrabold text-amber-800 font-mono mt-1">
                Rp {{ number_format($totalOpBonus ?? 0, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-amber-700 mt-1">{{ $qualifiedCount }} dari {{ $rankedStaff->count() }} staff capai target</div>
        </div>
    </div>

    <!-- Pengaturan Skema Tier Bonus OP (Collapsible) -->
    <div x-show="showTierConfig" x-cloak class="bg-white p-4 rounded-xl border border-amber-200 shadow-xs space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-2">
            <div>
                <h3 class="font-bold text-slate-900">Pengaturan Tier Bonus OP (% terhadap Omzet/Bulan)</h3>
                <p class="text-[11px] text-slate-500">Kosongkan kolom Maks (%) pada tier tertinggi agar berlaku tak terbatas (&ge; Min %).</p>
            </div>
            <form method="POST" action="{{ route('reports.kpi.bonus_tiers') }}">
                @csrf
                <input type="hidden" name="reset_default" value="1">
                <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-600 font-semibold cursor-pointer">
                    Reset Default
                </button>
            </form>
        </div>

        <form method="POST" action="{{ route('reports.kpi.bonus_tiers') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($opBonusTiers ?? [] as $tIdx => $tier)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                        <div class="font-bold text-slate-800">Tier {{ $tIdx + 1 }}</div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] text-slate-500 mb-0.5">Min (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="tiers[{{ $tIdx }}][min_pct]"
                                    value="{{ $tier['min_pct'] }}" required
                                    class="w-full px-2 py-1 rounded border border-slate-300 bg-white font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-500 mb-0.5">Maks (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="tiers[{{ $tIdx }}][max_pct]"
                                    value="{{ $tier['max_pct'] ?? '' }}" placeholder="&infin;"
                                    class="w-full px-2 py-1 rounded border border-slate-300 bg-white font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-0.5">Nominal Bonus (Rp)</label>
                            <input type="number" step="1000" min="0" name="tiers[{{ $tIdx }}][bonus]"
                                value="{{ (int) $tier['bonus'] }}" required
                                class="w-full px-2 py-1 rounded border border-slate-300 bg-white font-mono font-bold text-amber-800">
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="showTierConfig = false" class="px-3 py-1.5 rounded border border-slate-300 text-slate-600 cursor-pointer">Tutup</button>
                <button type="submit" class="px-4 py-1.5 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">Simpan Tier Bonus</button>
            </div>
        </form>
    </div>

    <!-- Tabel Utama: Rekap KPI & Bonus OP Per Karyawan -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Rekap KPI &amp; Bonus Obat Prioritas (OP) Per Karyawan</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Skema aktif:
                    @foreach($opBonusTiers ?? [] as $tIdx => $tier)
                        <span class="font-mono font-semibold text-slate-700">{{ $tier['label'] }}: Rp {{ number_format($tier['bonus'], 0, ',', '.') }}</span>{{ ! $loop->last ? ' • ' : '' }}
                    @endforeach
                </p>
            </div>
            <span class="px-2.5 py-1 rounded-md bg-white border border-slate-200 font-mono font-semibold text-slate-700">
                {{ $rankedStaff->count() }} Karyawan
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 text-center w-12">Rank</th>
                        <th class="py-2.5 px-3">Nama Staff / Sales</th>
                        <th class="py-2.5 px-3 text-center">Nota</th>
                        <th class="py-2.5 px-3 text-right">Subtotal Pendapatan Total</th>
                        <th class="py-2.5 px-3 text-right">Rata-rata / Nota</th>
                        <th class="py-2.5 px-3 text-right">Subtotal Pendapatan OP</th>
                        <th class="py-2.5 px-3 text-center">Persentase OP</th>
                        <th class="py-2.5 px-3 text-right">HPP OP</th>
                        <th class="py-2.5 px-3 text-right">Margin OP</th>
                        <th class="py-2.5 px-3 text-center">Tier Capaian</th>
                        <th class="py-2.5 px-3 text-right">Nominal Bonus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($rankedStaff as $idx => $cs)
                        @php
                            $rank = $idx + 1;
                            $rankBadge = match($rank) {
                                1 => 'bg-amber-100 text-amber-800 border-amber-300',
                                2 => 'bg-slate-200 text-slate-700 border-slate-300',
                                3 => 'bg-orange-100 text-orange-800 border-orange-300',
                                default => 'bg-slate-50 text-slate-500 border-slate-200',
                            };
                            $opMarginVal = (float) ($cs['op_margin'] ?? 0);
                            $opBonusVal = (float) ($cs['op_bonus'] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full border text-[11px] font-bold font-mono {{ $rankBadge }}">
                                    {{ $rank }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $cs['cashier_name'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $cs['branch_name'] }} &bull; {{ number_format($cs['op_qty'] ?? 0, 0, ',', '.') }} item OP</div>
                            </td>
                            <td class="py-3 px-3 text-center font-mono font-semibold">{{ number_format($cs['trx_count'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($cs['total_omzet'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono text-slate-600">Rp {{ number_format($cs['avg_basket'], 0, ',', '.') }}</td>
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
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $opBonusVal > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $cs['op_bonus_tier'] ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-extrabold {{ $opBonusVal > 0 ? 'text-amber-700' : 'text-slate-400' }}">
                                Rp {{ number_format($opBonusVal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-10 text-center text-slate-400 text-xs">Belum ada transaksi kasir pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rankedStaff->isNotEmpty())
                <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                    <tr>
                        <td colspan="2" class="py-2.5 px-3 text-right">Total Keseluruhan</td>
                        <td class="py-2.5 px-3 text-center font-mono">{{ number_format($totalTrx, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($avgPerNota, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp {{ number_format($totalOpOmzet ?? 0, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-center font-mono text-emerald-800">{{ number_format($overallOpPct ?? 0, 2, ',', '.') }}%</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totalOpHpp ?? 0, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono text-blue-800">Rp {{ number_format($totalOpMargin ?? 0, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-center font-mono text-slate-500">{{ $qualifiedCount }} lolos</td>
                        <td class="py-2.5 px-3 text-right font-mono text-amber-700">Rp {{ number_format($totalOpBonus ?? 0, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
