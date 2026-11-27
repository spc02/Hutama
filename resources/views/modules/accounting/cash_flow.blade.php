@extends('layouts.app')

@section('title', 'Laporan Arus Kas (Cash Flow)')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Arus Kas (Kas &amp; Bank)</h1>
            <p class="text-xs text-slate-500">Mutasi uang tunai &amp; rekening bank (Akun 1-1001 &amp; 1-1002) selama periode dipilih.</p>
        </div>
        <form method="GET" action="{{ route('accounting.cash_flow') }}" class="flex items-center gap-2 text-xs">
            <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white">
            <span>s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white">
            <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white font-semibold">Filter</button>
        </form>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
        <div class="bg-white p-3.5 rounded-lg border border-slate-200">
            <div class="text-slate-500 text-[11px]">Saldo Awal Kas</div>
            <div class="font-mono font-bold text-base">Rp {{ number_format($openingCash, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-3.5 rounded-lg border border-emerald-200">
            <div class="text-emerald-700 text-[11px] font-semibold">Kas Masuk (Inflow)</div>
            <div class="font-mono font-bold text-base text-emerald-700">+Rp {{ number_format($totalInflow, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-3.5 rounded-lg border border-rose-200">
            <div class="text-rose-700 text-[11px] font-semibold">Kas Keluar (Outflow)</div>
            <div class="font-mono font-bold text-base text-rose-700">-Rp {{ number_format($totalOutflow, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-3.5 rounded-lg border border-slate-200">
            <div class="text-slate-500 text-[11px]">Arus Kas Bersih</div>
            <div class="font-mono font-bold text-base {{ $netCashFlow >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">Rp {{ number_format($netCashFlow, 0, ',', '.') }}</div>
        </div>
        <div class="bg-slate-900 text-white p-3.5 rounded-lg">
            <div class="text-slate-300 text-[11px]">Saldo Akhir Kas &amp; Bank</div>
            <div class="font-mono font-bold text-base">Rp {{ number_format($endingCash, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 font-bold text-xs text-slate-800">Rincian Transaksi Kas &amp; Bank</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2">Tanggal</th>
                        <th class="px-4 py-2">No Jurnal</th>
                        <th class="px-4 py-2">Akun Kas</th>
                        <th class="px-4 py-2">Keterangan</th>
                        <th class="px-4 py-2 text-right">Masuk (Debit)</th>
                        <th class="px-4 py-2 text-right">Keluar (Kredit)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($periodLines as $line)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono">{{ $line->entry?->entry_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2 font-mono">{{ $line->entry?->entry_number }}</td>
                            <td class="px-4 py-2">{{ $line->account?->code }} - {{ $line->account?->name }}</td>
                            <td class="px-4 py-2">{{ $line->entry?->description }}</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-700">{{ $line->debit > 0 ? 'Rp ' . number_format($line->debit, 0, ',', '.') : '-' }}</td>
                            <td class="px-4 py-2 text-right font-mono text-rose-700">{{ $line->credit > 0 ? 'Rp ' . number_format($line->credit, 0, ',', '.') : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada mutasi kas pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
