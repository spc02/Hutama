@extends('layouts.app')

@section('title', 'Laporan Rekap Penjualan')

@section('content')
@php
    $branchName = $branch?->name ?? 'Apotek Hutama';
    $cashTotal = (float) ($paymentBreakdown->get('cash')?->total_amount ?? 0);
    $qrisTotal = (float) ($paymentBreakdown->get('qris')?->total_amount ?? 0);
    $otherTotal = $totalSales - $cashTotal - $qrisTotal;

    $periodeText = $startDate === $endDate
        ? \Carbon\Carbon::parse($startDate)->format('d/m/Y')
        : \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');

    $waLines = [
        "*LAPORAN PENJUALAN HARIAN*",
        "Cabang: *{$branchName}*",
        "Tanggal: {$periodeText}",
        "------------------------",
        "Total Transaksi: {$totalTransactions} transaksi",
        "Tunai (Cash): Rp " . number_format($cashTotal, 0, ',', '.'),
        "QRIS: Rp " . number_format($qrisTotal, 0, ',', '.'),
        "Transfer / Debit: Rp " . number_format(max(0, $otherTotal), 0, ',', '.'),
        "------------------------",
        "*TOTAL OMZET: Rp " . number_format($totalSales, 0, ',', '.') . "*",
        "",
        "_Terlampir file Excel rekap penjualan._",
    ];
    $waUrl = 'https://wa.me/?text=' . rawurlencode(implode("\n", $waLines));
    $excelUrl = route('reports.sales.export', ['start_date' => $startDate, 'end_date' => $endDate]);
@endphp

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Rekapitulasi Penjualan</h1>
            <p class="text-xs text-slate-500">
                Cabang: <span class="font-semibold text-slate-700">{{ $branchName }}</span> &bull;
                Ringkasan transaksi harian, export Excel, dan kirim langsung ke WhatsApp Owner.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $excelUrl }}" class="px-3 py-1.5 rounded bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold shadow-xs transition">
                Export Excel (.xls)
            </a>
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" onclick="window.location.href='{{ $excelUrl }}';" class="px-3 py-1.5 rounded bg-green-600 text-white hover:bg-green-700 text-xs font-semibold shadow-xs transition">
                Download Excel &amp; Kirim WA
            </a>
            <button onclick="window.print()" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-xs font-semibold shadow-xs">
                Cetak
            </button>
        </div>
    </div>

    <!-- Date Range Filter -->
    <div class="bg-white p-3.5 rounded-lg border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('reports.sales') }}" class="flex flex-wrap items-center gap-3 text-xs">
            <div class="flex items-center space-x-2">
                <span class="font-semibold text-slate-700">Periode:</span>
                <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded border border-slate-300">
                <span>s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded border border-slate-300">
            </div>
            <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white font-semibold hover:bg-slate-800">Terapkan Filter</button>
            <a href="{{ route('reports.sales', ['start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d')]) }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                Hari Ini
            </a>
            <a href="{{ route('reports.sales', ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => date('Y-m-d')]) }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                Bulan Ini
            </a>
        </form>
    </div>

    <!-- KPI Summary Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500">Total Omzet ({{ $periodeText }})</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">
                Rp {{ number_format($totalSales, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-400 mt-1">{{ $totalTransactions }} transaksi selesai</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500">Pembayaran Tunai (Cash)</div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">
                Rp {{ number_format($cashTotal, 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500">Pembayaran QRIS</div>
            <div class="text-xl font-extrabold text-blue-700 font-mono mt-1">
                Rp {{ number_format($qrisTotal, 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500">Transfer / Debit</div>
            <div class="text-xl font-extrabold text-purple-700 font-mono mt-1">
                Rp {{ number_format(max(0, $otherTotal), 0, ',', '.') }}
            </div>
        </div>
    </div>

    <!-- Top Selling Products Table -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/50 font-bold text-xs text-slate-800">
            10 Produk Terlaris (Top Movement)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama Produk Obat</th>
                        <th class="py-2.5 px-3 text-center">Kuantitas Terjual</th>
                        <th class="py-2.5 px-3 text-right">Total Pendapatan (Omset)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($topProducts as $tp)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $tp->product?->name ?? 'Produk' }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold">{{ $tp->total_qty }} {{ $tp->product?->baseUnit?->code ?? '' }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($tp->total_revenue, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-slate-400 text-xs">Belum ada data penjualan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sales Transactions Table -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/50 font-bold text-xs text-slate-800">
            Rincian Transaksi Penjualan ({{ $salesList->count() }})
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">No. Struk</th>
                        <th class="py-2.5 px-3">Tanggal &amp; Jam</th>
                        <th class="py-2.5 px-3">Kasir</th>
                        <th class="py-2.5 px-3">Pelanggan</th>
                        <th class="py-2.5 px-3 text-center">Metode</th>
                        <th class="py-2.5 px-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($salesList as $sale)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">
                                <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" class="hover:underline">{{ $sale->invoice_number }}</a>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-3">{{ $sale->cashier?->name ?? '-' }}</td>
                            <td class="py-2.5 px-3">{{ $sale->customer?->name ?? 'Umum / Pasien' }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase bg-slate-100 text-slate-700">{{ $sale->payment_method }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">Tidak ada transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
