@extends('layouts.app')

@section('title', 'Laporan Laba Rugi & Neraca')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('reports.financial') }}"
                class="px-3.5 py-2 rounded-lg bg-slate-900 text-white font-bold shadow-xs">
                Laba Rugi &amp; Neraca
            </a>
            <a href="{{ route('reports.revenue') }}"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 font-semibold">
                Laporan Pendapatan (Unit Cost)
            </a>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Keuangan & Laba Rugi Apotek</h1>
            <p class="text-xs text-slate-500">Hasil kalkulasi otomatis dari buku besar jurnal akuntansi double-entry.</p>
        </div>
        <button onclick="window.print()" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-xs font-semibold shadow-xs">
            Cetak Laporan
        </button>
    </div>

    <!-- Financial Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Total Pendapatan Usaha (Revenue)</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">
                Rp {{ number_format($totalRevenue, 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white p-5 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Harga Pokok Penjualan (HPP Obat)</div>
            <div class="text-2xl font-extrabold text-slate-700 font-mono mt-1">
                Rp {{ number_format($totalHpp, 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white p-5 rounded-lg border border-slate-200 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Laba Kotor Operasional (Gross Profit)</div>
            <div class="text-2xl font-extrabold text-emerald-700 font-mono mt-1">
                Rp {{ number_format($grossProfit, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <div class="bg-white p-5 rounded-lg border border-slate-200 shadow-xs text-xs space-y-3">
        <div class="font-bold text-slate-900 text-sm">Prinsip Integritas Akuntansi Apotek</div>
        <p class="text-slate-600 leading-relaxed">
            Sistem ERP Apotek mencatat setiap transaksi penjualan, pembelian, retur, dan penyesuaian stok langsung ke akun-akun buku besar dengan aturan double-entry:
            <strong>Total Debit = Total Kredit</strong>. Laba kotor dihasilkan dari selisih antara Pendapatan Penjualan dengan HPP yang dihitung secara real-time berdasarkan batch FEFO yang keluar.
        </p>
    </div>
</div>
@endsection
