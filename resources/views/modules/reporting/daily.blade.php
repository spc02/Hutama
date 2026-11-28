@extends('layouts.app')

@section('title', 'Laporan Harian & Bulanan')

@section('content')
@php
    $branchName = $branch?->name ?? 'Apotek Hutama';
    $periodeText = $startDate === $endDate
        ? \Carbon\Carbon::parse($startDate)->format('d/m/Y')
        : \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');

    $waLines = [
        "*LAPORAN HARIAN / BULANAN APOTEK*",
        "Cabang: *{$branchName}*",
        "Periode: {$periodeText}",
        "------------------------",
        "Penjualan ({$totalTransactions} trx): Rp " . number_format($totalSales, 0, ',', '.'),
        " - Tunai: Rp " . number_format($cashSales, 0, ',', '.'),
        " - QRIS: Rp " . number_format($qrisSales, 0, ',', '.'),
        " - Transfer/Debit: Rp " . number_format($otherSales, 0, ',', '.'),
        "Pengeluaran & Belanja Online: Rp " . number_format($totalExpenses, 0, ',', '.'),
        " - Khusus Shopee: Rp " . number_format($totalShopeeExpenses, 0, ',', '.'),
        "Pembelian Faktur (PBF/Stok): Rp " . number_format($totalPurchases, 0, ',', '.'),
        "------------------------",
        "*Estimasi Arus Kas Bersih: Rp " . number_format($netCashFlow, 0, ',', '.') . "*",
    ];
    $waUrl = 'https://wa.me/?text=' . rawurlencode(implode("\n", $waLines));
    $excelUrl = route('reports.daily.export', [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'month' => $month,
        'channel' => $channel,
        'q' => $keyword,
    ]);
@endphp

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Harian &amp; Bulanan (Penjualan, Pengeluaran &amp; Belanja Online)</h1>
            <p class="text-xs text-slate-500">
                Cabang: <span class="font-semibold text-slate-700">{{ $branchName }}</span> &bull;
                Tarik data per hari atau per bulan untuk penjualan, pengeluaran operasional, serta pembelian online (Shopee/Tokopedia/PBF).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounting.expenses.create') }}" class="px-3 py-1.5 rounded bg-slate-900 text-white hover:bg-slate-800 text-xs font-semibold transition">
                + Catat Pengeluaran / Shopee
            </a>
            <a href="{{ $excelUrl }}" class="px-3 py-1.5 rounded bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold transition">
                Export Excel (.xls)
            </a>
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded bg-green-600 text-white hover:bg-green-700 text-xs font-semibold transition">
                Kirim WA Owner
            </a>
            <button type="button" onclick="window.print()" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-xs font-semibold">
                Cetak
            </button>
        </div>
    </div>

    <!-- Filter Per Hari / Per Bulan / Channel -->
    <div class="bg-white p-3.5 rounded-lg border border-slate-200">
        <form method="GET" action="{{ route('reports.daily') }}" class="flex flex-wrap items-end gap-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Atau Tarik Per Bulan</label>
                <input type="month" name="month" value="{{ $month }}" class="px-2.5 py-1.5 rounded border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Filter Sumber / Online</label>
                <select name="channel" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                    <option value="all" {{ $channel === 'all' ? 'selected' : '' }}>Semua Sumber</option>
                    <option value="shopee" {{ $channel === 'shopee' ? 'selected' : '' }}>Khusus Shopee</option>
                    <option value="tokopedia" {{ $channel === 'tokopedia' ? 'selected' : '' }}>Tokopedia</option>
                    <option value="online" {{ $channel === 'online' ? 'selected' : '' }}>Online Shop</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Cari Keterangan</label>
                <input type="text" name="q" value="{{ $keyword }}" placeholder="Contoh: shopee, listrik, plastik..." class="px-2.5 py-1.5 rounded border border-slate-300 w-44">
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="submit" class="px-3.5 py-1.5 rounded bg-slate-900 text-white font-semibold hover:bg-slate-800 cursor-pointer">Tampilkan</button>
                <a href="{{ route('reports.daily', ['start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d')]) }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                    Hari Ini
                </a>
                <a href="{{ route('reports.daily', ['month' => date('Y-m')]) }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                    Bulan Ini
                </a>
                <a href="{{ route('reports.daily', ['month' => date('Y-m'), 'channel' => 'shopee']) }}" class="px-3 py-1.5 rounded border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold">
                    Shopee Bulan Ini
                </a>
            </div>
        </form>
    </div>

    <!-- KPI Summary Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Penjualan ({{ $periodeText }})</div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">
                Rp {{ number_format($totalSales, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $totalTransactions }} transaksi &bull; Tunai Rp {{ number_format($cashSales, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Pengeluaran &amp; Belanja Online</div>
            <div class="text-xl font-extrabold text-rose-700 font-mono mt-1">
                Rp {{ number_format($totalExpenses, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-amber-700 font-semibold mt-1">Khusus Shopee: Rp {{ number_format($totalShopeeExpenses, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Pembelian Faktur (PBF / Stok)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">
                Rp {{ number_format($totalPurchases, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Tunai: Rp {{ number_format($totalCashPurchases, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Estimasi Arus Kas Bersih</div>
            <div class="text-xl font-extrabold font-mono mt-1 {{ $netCashFlow >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                Rp {{ number_format($netCashFlow, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Penjualan - Pengeluaran - Beli Tunai</div>
        </div>
    </div>

    <!-- Rekap Per Hari -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <span class="font-bold text-xs text-slate-800">Rekapitulasi Per Hari ({{ $periodeText }})</span>
            <span class="text-[11px] text-slate-500">{{ count($dailyRows) }} hari tercatat</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3 text-center">Jml Trx</th>
                        <th class="py-2.5 px-3 text-right">Penjualan</th>
                        <th class="py-2.5 px-3 text-right">Pengeluaran Total</th>
                        <th class="py-2.5 px-3 text-right">Belanja Shopee</th>
                        <th class="py-2.5 px-3 text-right">Pembelian Faktur</th>
                        <th class="py-2.5 px-3 text-right">Selisih Kas Bersih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($dailyRows as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-3 font-mono font-semibold">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                            <td class="py-2 px-3 text-center">{{ $row['sales_count'] }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($row['sales_total'], 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-rose-700">Rp {{ number_format($row['expense_total'], 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono font-semibold text-amber-700">Rp {{ number_format($row['shopee_total'], 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono text-slate-700">Rp {{ number_format($row['purchase_total'], 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold {{ $row['net_total'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                Rp {{ number_format($row['net_total'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-400">Belum ada transaksi penjualan, pengeluaran, atau pembelian pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Detail Pengeluaran & Belanja Online (Shopee dll.) -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <span class="font-bold text-xs text-slate-800">Rincian Pengeluaran &amp; Pembelian Online (Shopee / Operasional)</span>
            <span class="text-[11px] font-semibold text-rose-700">{{ $expenseLines->count() }} item &bull; Rp {{ number_format($totalExpenses, 0, ',', '.') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">No Jurnal</th>
                        <th class="py-2.5 px-3">Akun Beban</th>
                        <th class="py-2.5 px-3">Keterangan / Sumber</th>
                        <th class="py-2.5 px-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($expenseLines as $line)
                        @php
                            $desc = $line->memo ?: ($line->entry?->description ?? '-');
                            $isShopee = str_contains(strtolower($desc.' '.($line->entry?->description ?? '')), 'shopee');
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-3 font-mono">{{ $line->entry?->entry_date?->format('d/m/Y') }}</td>
                            <td class="py-2 px-3 font-mono text-slate-500">{{ $line->entry?->entry_number }}</td>
                            <td class="py-2 px-3 font-semibold">{{ $line->account?->code }} - {{ $line->account?->name }}</td>
                            <td class="py-2 px-3">
                                @if($isShopee)
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px] mr-1">Shopee</span>
                                @endif
                                <span>{{ $desc }}</span>
                            </td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-rose-700">Rp {{ number_format($line->debit, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400">Tidak ada data pengeluaran atau belanja online pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Detail Penjualan Periode Ini -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <span class="font-bold text-xs text-slate-800">Rincian Transaksi Penjualan</span>
            <span class="text-[11px] font-semibold text-emerald-700">{{ $totalTransactions }} transaksi &bull; Rp {{ number_format($totalSales, 0, ',', '.') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Tanggal &amp; Jam</th>
                        <th class="py-2.5 px-3">No Faktur</th>
                        <th class="py-2.5 px-3">Pelanggan</th>
                        <th class="py-2.5 px-3">Kasir</th>
                        <th class="py-2.5 px-3 text-center">Metode</th>
                        <th class="py-2.5 px-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($salesList->take(50) as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-3 font-mono">{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</td>
                            <td class="py-2 px-3 font-mono font-semibold">{{ $sale->invoice_number }}</td>
                            <td class="py-2 px-3">{{ $sale->customer?->name ?? 'Pelanggan Umum' }}</td>
                            <td class="py-2 px-3">{{ $sale->cashier?->name ?? '-' }}</td>
                            <td class="py-2 px-3 text-center uppercase font-semibold">{{ $sale->payment_method }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400">Belum ada transaksi penjualan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
