@extends('layouts.app')

@section('title', 'Laporan Pendapatan & Unit Cost (ATV)')

@section('content')
<div class="space-y-4">
    <!-- Sub-Navigation Laporan Keuangan -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('reports.financial') }}"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 font-semibold">
                Laba Rugi &amp; Neraca
            </a>
            <a href="{{ route('reports.revenue') }}"
                class="px-3.5 py-2 rounded-lg bg-slate-900 text-white font-bold shadow-xs">
                Laporan Pendapatan (Unit Cost)
            </a>
            @if(\App\Modules\User\Services\AccessControlService::can(auth()->user(), 'reports.kpi'))
                <a href="{{ route('reports.kpi') }}"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 font-semibold">
                    Penilaian KPI (Owner)
                </a>
            @endif
        </div>
        <button onclick="window.print()" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-xs font-semibold">
            Cetak Laporan
        </button>
    </div>

    <div>
        <h1 class="text-lg font-bold text-slate-900">Laporan Pendapatan &amp; Unit Cost (Average Transaction Value)</h1>
        <p class="text-xs text-slate-500">
            Menghitung rata-rata nilai belanja per transaksi (<code>Total Pendapatan &divide; Jumlah Transaksi</code>) dari transaksi selesai bersih (tidak termasuk transaksi batal / refund penuh).
        </p>
    </div>

    <!-- Filter & Pencarian Otomatis -->
    <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
        <form id="formUnitCostFilter" method="GET" action="{{ route('reports.revenue') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs items-end">
            <input type="hidden" name="filter_mode" id="inputFilterMode" value="{{ $filterMode }}">

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Spesifik</label>
                <input type="date" name="date" value="{{ $filterMode === 'date' ? $specificDate : '' }}"
                    onchange="document.getElementById('inputFilterMode').value='date'; this.form.submit();"
                    class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
            </div>

            <div class="lg:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Rentang Tanggal</label>
                <div class="flex items-center gap-1.5">
                    <input type="date" name="start_date" value="{{ $startDate }}"
                        onchange="document.getElementById('inputFilterMode').value='range'; this.form.submit();"
                        class="w-full px-2 py-1.5 rounded border border-slate-300 bg-white font-mono">
                    <span class="text-slate-400">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                        onchange="document.getElementById('inputFilterMode').value='range'; this.form.submit();"
                        class="w-full px-2 py-1.5 rounded border border-slate-300 bg-white font-mono">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Periode Bulanan</label>
                <input type="month" name="month" value="{{ $filterMode === 'month' ? $monthFilter : '' }}"
                    onchange="document.getElementById('inputFilterMode').value='month'; this.form.submit();"
                    class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Sales / Kasir</label>
                <select name="user_id" onchange="this.form.submit()" class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                    <option value="">-- Semua Sales --</option>
                    @foreach($salesEmployees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) $selectedUserId === (string) $emp->id ? 'selected' : '' }}>
                            {{ $emp->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Cari Nama Karyawan</label>
                <div class="flex gap-1.5">
                    <input type="text" name="search" value="{{ $searchEmployee }}" placeholder="Ketik nama..."
                        class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                    <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white font-semibold hover:bg-slate-800">Cari</button>
                </div>
            </div>

            @if($canViewAllBranches)
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Cabang</label>
                    <select name="branch_id" onchange="this.form.submit()" class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                        <option value="all" {{ $selectedBranchId === 'all' ? 'selected' : '' }}>Semua Cabang</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="flex items-center gap-2">
                <a href="{{ route('reports.revenue') }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-600 hover:bg-slate-50 font-medium">
                    Reset Filter
                </a>
            </div>
        </form>
    </div>

    <!-- Rekapitulasi Keseluruhan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Pendapatan</div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">
                Rp {{ number_format($totalRevenue, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Transaksi</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">
                {{ number_format($totalTransactions, 0, ',', '.') }} Transaksi
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Hanya transaksi finish bersih</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-blue-200 bg-blue-50/30 shadow-xs">
            <div class="text-[11px] font-semibold text-blue-700 uppercase">Rata-rata Unit Cost (ATV)</div>
            <div class="text-xl font-extrabold text-blue-900 font-mono mt-1">
                {{ $totalTransactions > 0 ? 'Rp ' . number_format($overallUnitCost, 0, ',', '.') : 'Rp 0' }}
            </div>
            <div class="text-[11px] text-blue-700/80 mt-0.5">Total Pendapatan &divide; Total Transaksi</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Jumlah Sales Aktif</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">
                {{ $activeSalesCount }} Karyawan
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Menyelesaikan transaksi periode ini</div>
        </div>
    </div>

    <!-- Tabel Rincian Harian per Sales -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/75 flex flex-wrap items-center justify-between gap-2">
            <span class="font-bold text-xs text-slate-800">Rincian Pendapatan &amp; Unit Cost per Tanggal dan Nama Sales</span>
            <span class="text-[11px] text-slate-500 font-mono">{{ $rows->count() }} baris rekap harian</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/80 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="py-2.5 px-4 w-12 text-center">No</th>
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-4">Nama Sales</th>
                        <th class="py-2.5 px-4 text-right">Total Pendapatan</th>
                        <th class="py-2.5 px-4 text-center">Jumlah Transaksi</th>
                        <th class="py-2.5 px-4 text-right">Unit Cost</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($rows as $idx => $row)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-2.5 px-4 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-4 font-mono text-slate-800">
                                {{ \Carbon\Carbon::parse($row['date'])->translatedFormat('d M Y') }}
                            </td>
                            <td class="py-2.5 px-4 font-bold text-slate-900">{{ $row['sales_name'] }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-semibold text-emerald-700">
                                Rp {{ number_format($row['total_revenue'], 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-4 text-center font-mono font-bold text-slate-900">
                                {{ number_format($row['trx_count'], 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono font-extrabold text-blue-800">
                                {{ $row['trx_count'] > 0 ? 'Rp ' . number_format($row['unit_cost'], 0, ',', '.') : 'Rp 0' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                Belum ada transaksi selesai pada filter tanggal atau sales yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot class="bg-slate-100 border-t-2 border-slate-300 font-bold text-xs">
                        <tr>
                            <td colspan="3" class="py-2.5 px-4 text-right uppercase text-slate-700">Total &amp; Unit Cost Keseluruhan:</td>
                            <td class="py-2.5 px-4 text-right font-mono text-emerald-800">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-4 text-center font-mono text-slate-900">{{ number_format($totalTransactions, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-4 text-right font-mono text-blue-900">Rp {{ number_format($overallUnitCost, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
