@extends('layouts.app')

@section('title', 'Laporan Jatuh Tempo 30 / 60 / 90 Hari')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Analisis Kelompok Jatuh Tempo (Ageing 30 / 60 / 90 Hari)</h1>
            <p class="text-xs text-slate-500">Pemetaan umur Piutang Pelanggan &amp; Hutang Supplier PBF berdasarkan tanggal jatuh tempo.</p>
        </div>
        <form method="GET" action="{{ route('reports.ageing') }}" class="flex items-center gap-2 text-xs">
            <label class="font-semibold text-slate-600">Per Tanggal:</label>
            <input type="date" name="as_of" value="{{ $asOfStr }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white font-mono">
            <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white font-semibold">Hitung</button>
        </form>
    </div>

    <!-- Summary Ageing Piutang -->
    <div class="bg-white rounded-lg border border-slate-200 p-4 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">1. Kelompok Jatuh Tempo Piutang Pelanggan (Receivables)</h2>
            <a href="{{ route('sales.receivables') }}" class="text-xs text-blue-600 font-semibold hover:underline">Kelola Pelunasan Piutang &rarr;</a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-6 gap-2 text-xs">
            <div class="p-2.5 rounded bg-slate-50 border border-slate-200">
                <div class="text-slate-500 text-[10px]">Belum JT</div>
                <div class="font-mono font-bold text-slate-900">Rp {{ number_format($receivableSummary['current'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-blue-50 border border-blue-200">
                <div class="text-blue-700 text-[10px] font-semibold">1 - 30 Hari</div>
                <div class="font-mono font-bold text-blue-900">Rp {{ number_format($receivableSummary['d1_30'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-amber-50 border border-amber-200">
                <div class="text-amber-700 text-[10px] font-semibold">31 - 60 Hari</div>
                <div class="font-mono font-bold text-amber-900">Rp {{ number_format($receivableSummary['d31_60'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-orange-50 border border-orange-200">
                <div class="text-orange-700 text-[10px] font-semibold">61 - 90 Hari</div>
                <div class="font-mono font-bold text-orange-900">Rp {{ number_format($receivableSummary['d61_90'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-rose-50 border border-rose-200">
                <div class="text-rose-700 text-[10px] font-semibold">&gt; 90 Hari</div>
                <div class="font-mono font-bold text-rose-900">Rp {{ number_format($receivableSummary['d90_plus'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-slate-900 text-white">
                <div class="text-slate-300 text-[10px]">Total Piutang</div>
                <div class="font-mono font-bold">Rp {{ number_format($receivableSummary['total'], 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2">No Faktur</th>
                        <th class="px-3 py-2">Pelanggan</th>
                        <th class="px-3 py-2">Jatuh Tempo</th>
                        <th class="px-3 py-2 text-right">Lewat (Hari)</th>
                        <th class="px-3 py-2">Kelompok</th>
                        <th class="px-3 py-2 text-right">Sisa Piutang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receivables as $r)
                        <tr>
                            <td class="px-3 py-2 font-mono font-bold">{{ $r->invoice_number }}</td>
                            <td class="px-3 py-2">{{ $r->customer?->name ?? 'Umum' }}</td>
                            <td class="px-3 py-2 font-mono">{{ $r->due_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ $r->overdue_days }} hr</td>
                            <td class="px-3 py-2 font-semibold uppercase text-[10px]">{{ str_replace('_', '-', $r->age_bucket) }}</td>
                            <td class="px-3 py-2 text-right font-mono font-bold text-rose-700">Rp {{ number_format($r->balance_due, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-4 text-center text-slate-400">Tidak ada piutang terbuka.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Summary Ageing Hutang PBF -->
    <div class="bg-white rounded-lg border border-slate-200 p-4 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">2. Kelompok Jatuh Tempo Hutang PBF / Supplier (Payables)</h2>
            <a href="{{ route('purchasing.payables') }}" class="text-xs text-blue-600 font-semibold hover:underline">Kelola Pelunasan PBF &rarr;</a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-6 gap-2 text-xs">
            <div class="p-2.5 rounded bg-slate-50 border border-slate-200">
                <div class="text-slate-500 text-[10px]">Belum JT</div>
                <div class="font-mono font-bold text-slate-900">Rp {{ number_format($payableSummary['current'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-blue-50 border border-blue-200">
                <div class="text-blue-700 text-[10px] font-semibold">1 - 30 Hari</div>
                <div class="font-mono font-bold text-blue-900">Rp {{ number_format($payableSummary['d1_30'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-amber-50 border border-amber-200">
                <div class="text-amber-700 text-[10px] font-semibold">31 - 60 Hari</div>
                <div class="font-mono font-bold text-amber-900">Rp {{ number_format($payableSummary['d31_60'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-orange-50 border border-orange-200">
                <div class="text-orange-700 text-[10px] font-semibold">61 - 90 Hari</div>
                <div class="font-mono font-bold text-orange-900">Rp {{ number_format($payableSummary['d61_90'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-rose-50 border border-rose-200">
                <div class="text-rose-700 text-[10px] font-semibold">&gt; 90 Hari</div>
                <div class="font-mono font-bold text-rose-900">Rp {{ number_format($payableSummary['d90_plus'], 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded bg-slate-900 text-white">
                <div class="text-slate-300 text-[10px]">Total Hutang PBF</div>
                <div class="font-mono font-bold">Rp {{ number_format($payableSummary['total'], 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2">No Faktur PBF</th>
                        <th class="px-3 py-2">Supplier</th>
                        <th class="px-3 py-2">Jatuh Tempo</th>
                        <th class="px-3 py-2 text-right">Lewat (Hari)</th>
                        <th class="px-3 py-2">Kelompok</th>
                        <th class="px-3 py-2 text-right">Sisa Hutang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payables as $p)
                        <tr>
                            <td class="px-3 py-2 font-mono font-bold">{{ $p->invoice_number }}</td>
                            <td class="px-3 py-2">{{ $p->supplier?->name ?? '-' }}</td>
                            <td class="px-3 py-2 font-mono">{{ $p->due_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ $p->overdue_days }} hr</td>
                            <td class="px-3 py-2 font-semibold uppercase text-[10px]">{{ str_replace('_', '-', $p->age_bucket) }}</td>
                            <td class="px-3 py-2 text-right font-mono font-bold text-rose-700">Rp {{ number_format($p->balance_due, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-4 text-center text-slate-400">Tidak ada hutang PBF terbuka.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
