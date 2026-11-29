@extends('layouts.app')

@section('title', 'Laporan Harian & Bulanan')

@section('content')
@php
    $branchName = $branch?->name ?? 'Apotek Hutama';
    $periodeText = $startDate === $endDate
        ? \Carbon\Carbon::parse($startDate)->format('d/m/Y')
        : \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');

    $excelUrl = route('reports.daily.export', [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'month' => $month,
    ]);
@endphp

<div x-data="{ tab: 'rekap' }" class="space-y-4">
    <!-- Header Simpel -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Harian &amp; Bulanan</h1>
            <p class="text-xs text-slate-500">
                Cabang: <span class="font-semibold text-slate-700">{{ $branchName }}</span> &bull; Periode: <span class="font-semibold text-slate-700">{{ $periodeText }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ $excelUrl }}" class="px-3.5 py-2 rounded-md bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold">
                Export Excel (.xls)
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-md border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-xs font-semibold cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    <!-- Filter Ringkas -->
    <div class="bg-white p-3.5 rounded-lg border border-slate-200">
        <form method="GET" action="{{ route('reports.daily') }}" class="flex flex-wrap items-center gap-2.5 text-xs">
            <a href="{{ route('reports.daily', ['start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d')]) }}"
                class="px-3 py-1.5 rounded-md border font-semibold {{ $startDate === date('Y-m-d') && $endDate === date('Y-m-d') && $month === '' ? 'bg-slate-900 text-white border-slate-900' : 'border-slate-300 text-slate-700 bg-white hover:bg-slate-50' }}">
                Hari Ini
            </a>
            <a href="{{ route('reports.daily', ['month' => date('Y-m')]) }}"
                class="px-3 py-1.5 rounded-md border font-semibold {{ $month === date('Y-m') ? 'bg-slate-900 text-white border-slate-900' : 'border-slate-300 text-slate-700 bg-white hover:bg-slate-50' }}">
                Bulan Ini
            </a>
            <span class="text-slate-300">|</span>
            <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded-md border border-slate-300 bg-white">
            <span class="text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded-md border border-slate-300 bg-white">
            <button type="submit" class="px-3.5 py-1.5 rounded-md bg-slate-900 text-white font-semibold hover:bg-slate-800 cursor-pointer">
                Tampilkan
            </button>
        </form>
    </div>

    <!-- 4 Kartu Ringkasan Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500">Total Penjualan</div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">Rp {{ number_format($totalSales, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $totalTransactions }} transaksi</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500">Biaya Operasional</div>
            <div class="text-xl font-extrabold text-rose-700 font-mono mt-1">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $expenseLines->count() }} catatan biaya</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500">Pembelian (PBF &amp; Shopee)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">Rp {{ number_format($totalPurchases, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $purchaseList->count() }} faktur masuk</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500">Estimasi Kas Bersih</div>
            <div class="text-xl font-extrabold font-mono mt-1 {{ $netCashFlow >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">Rp {{ number_format($netCashFlow, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Penjualan - Biaya - Beli Tunai</div>
        </div>
    </div>

    <!-- Tab Navigasi Bersih -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center gap-2 text-xs">
            <button type="button" @click="tab = 'rekap'"
                :class="tab === 'rekap' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                class="px-3 py-1.5 rounded-md font-semibold cursor-pointer">
                Rekap Per Hari ({{ count($dailyRows) }})
            </button>
            <button type="button" @click="tab = 'sales'"
                :class="tab === 'sales' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                class="px-3 py-1.5 rounded-md font-semibold cursor-pointer">
                Detail Penjualan ({{ $totalTransactions }})
            </button>
            <button type="button" @click="tab = 'expenses'"
                :class="tab === 'expenses' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                class="px-3 py-1.5 rounded-md font-semibold cursor-pointer">
                Detail Biaya Operasional ({{ $expenseLines->count() }})
            </button>
            <button type="button" @click="tab = 'purchases'"
                :class="tab === 'purchases' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                class="px-3 py-1.5 rounded-md font-semibold cursor-pointer">
                Detail Pembelian PBF/Shopee ({{ $purchaseList->count() }})
            </button>
        </div>

        <!-- TAB 1: REKAP PER HARI -->
        <div x-show="tab === 'rekap'" class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-4 text-center">Trx</th>
                        <th class="py-2.5 px-4 text-right">Penjualan</th>
                        <th class="py-2.5 px-4 text-right">Biaya Operasional</th>
                        <th class="py-2.5 px-4 text-right">Pembelian (PBF/Shopee)</th>
                        <th class="py-2.5 px-4 text-right">Kas Bersih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($dailyRows as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-mono font-semibold">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-4 text-center">{{ $row['sales_count'] }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($row['sales_total'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-700">Rp {{ number_format($row['expense_total'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-4 text-right font-mono text-slate-800">Rp {{ number_format($row['purchase_total'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold {{ $row['net_total'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">Rp {{ number_format($row['net_total'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- TAB 2: DETAIL PENJUALAN -->
        <div x-show="tab === 'sales'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-4">No Faktur</th>
                        <th class="py-2.5 px-4">Pelanggan</th>
                        <th class="py-2.5 px-4">Kasir</th>
                        <th class="py-2.5 px-4 text-center">Metode</th>
                        <th class="py-2.5 px-4 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($salesList as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-mono">{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-4 font-mono font-semibold">{{ $sale->invoice_number }}</td>
                            <td class="py-2.5 px-4">{{ $sale->customer?->name ?? 'Pelanggan Umum' }}</td>
                            <td class="py-2.5 px-4">{{ $sale->cashier?->name ?? '-' }}</td>
                            <td class="py-2.5 px-4 text-center uppercase font-semibold">{{ $sale->payment_method }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- TAB 3: DETAIL BIAYA OPERASIONAL -->
        <div x-show="tab === 'expenses'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-4">No Jurnal</th>
                        <th class="py-2.5 px-4">Akun Biaya</th>
                        <th class="py-2.5 px-4">Keterangan</th>
                        <th class="py-2.5 px-4 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($expenseLines as $line)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-mono">{{ $line->entry?->entry_date?->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-4 font-mono text-slate-500">{{ $line->entry?->entry_number }}</td>
                            <td class="py-2.5 px-4 font-semibold">{{ $line->account?->code }} - {{ $line->account?->name }}</td>
                            <td class="py-2.5 px-4">{{ $line->memo ?: $line->entry?->description }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-700">Rp {{ number_format($line->debit, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada biaya operasional pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- TAB 4: DETAIL PEMBELIAN -->
        <div x-show="tab === 'purchases'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-4">No Faktur</th>
                        <th class="py-2.5 px-4">Supplier / Marketplace</th>
                        <th class="py-2.5 px-4 text-center">Cara Bayar</th>
                        <th class="py-2.5 px-4 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($purchaseList as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-mono">{{ $inv->invoice_date?->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-4 font-mono font-semibold">{{ $inv->invoice_number }}</td>
                            <td class="py-2.5 px-4 font-semibold">{{ $inv->supplier?->name ?? '-' }}</td>
                            <td class="py-2.5 px-4 text-center uppercase">{{ $inv->payment_type }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900">Rp {{ number_format($inv->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada pembelian pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
