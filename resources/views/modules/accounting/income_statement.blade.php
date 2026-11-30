@extends('layouts.app')

@section('title', 'Akuntansi - Laba Rugi')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Laba Rugi (Income Statement)</h1>
            <p class="text-xs text-slate-500">Ringkasan Pendapatan, HPP Obat, Laba Kotor, Beban Operasional, dan Laba Bersih.</p>
        </div>
        <form method="GET" action="{{ route('accounting.income_statement') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300">
            <span class="text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300">
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Tampilkan</button>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
        <div class="bg-white p-4 rounded-xl border border-emerald-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Pendapatan</div>
            <div class="text-lg font-extrabold text-emerald-700 font-mono mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total HPP Obat</div>
            <div class="text-lg font-extrabold text-slate-800 font-mono mt-1">Rp {{ number_format($totalCogs, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-blue-200 shadow-xs">
            <div class="text-[11px] font-semibold text-blue-700 uppercase">Laba Kotor (Gross Profit)</div>
            <div class="text-lg font-extrabold text-blue-800 font-mono mt-1">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border {{ $netProfit >= 0 ? 'border-emerald-300' : 'border-rose-300' }} shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Laba / Rugi Bersih</div>
            <div class="text-lg font-extrabold font-mono mt-1 {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                Rp {{ number_format($netProfit, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden text-xs">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                <tr>
                    <th class="py-2.5 px-4 w-28">Kode Akun</th>
                    <th class="py-2.5 px-4">Keterangan Akun</th>
                    <th class="py-2.5 px-4 text-right w-48">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                <tr class="bg-emerald-50/50 font-bold text-emerald-900">
                    <td colspan="3" class="py-2 px-4">PENDAPATAN USAHA</td>
                </tr>
                @forelse($revenues as $r)
                    <tr>
                        <td class="py-2 px-4 font-mono text-slate-500">{{ $r['code'] }}</td>
                        <td class="py-2 px-4">{{ $r['name'] }}</td>
                        <td class="py-2 px-4 text-right font-mono font-semibold">Rp {{ number_format($r['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-2 px-4 text-slate-400">Belum ada pendapatan pada periode ini.</td></tr>
                @endforelse
                <tr class="bg-slate-50 font-bold">
                    <td colspan="2" class="py-2 px-4 text-right">Total Pendapatan</td>
                    <td class="py-2 px-4 text-right font-mono text-emerald-700">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                </tr>

                <tr class="bg-slate-100/70 font-bold text-slate-900">
                    <td colspan="3" class="py-2 px-4">HARGA POKOK PENJUALAN (HPP)</td>
                </tr>
                @forelse($cogsItems as $c)
                    <tr>
                        <td class="py-2 px-4 font-mono text-slate-500">{{ $c['code'] }}</td>
                        <td class="py-2 px-4">{{ $c['name'] }}</td>
                        <td class="py-2 px-4 text-right font-mono">Rp {{ number_format($c['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-2 px-4 text-slate-400">Belum ada HPP tercatat pada periode ini.</td></tr>
                @endforelse
                <tr class="bg-blue-50/40 font-bold text-blue-900">
                    <td colspan="2" class="py-2.5 px-4 text-right">LABA KOTOR (GROSS PROFIT)</td>
                    <td class="py-2.5 px-4 text-right font-mono">Rp {{ number_format($grossProfit, 0, ',', '.') }}</td>
                </tr>

                <tr class="bg-rose-50/40 font-bold text-rose-900">
                    <td colspan="3" class="py-2 px-4">BEBAN OPERASIONAL</td>
                </tr>
                @forelse($expenses as $e)
                    <tr>
                        <td class="py-2 px-4 font-mono text-slate-500">{{ $e['code'] }}</td>
                        <td class="py-2 px-4">{{ $e['name'] }}</td>
                        <td class="py-2 px-4 text-right font-mono text-rose-700">Rp {{ number_format($e['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-2 px-4 text-slate-400">Belum ada beban operasional pada periode ini.</td></tr>
                @endforelse
                <tr class="bg-slate-50 font-bold">
                    <td colspan="2" class="py-2 px-4 text-right">Total Beban Operasional</td>
                    <td class="py-2 px-4 text-right font-mono text-rose-700">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</td>
                </tr>
            </tbody>
            <tfoot class="bg-slate-900 text-white font-extrabold">
                <tr>
                    <td colspan="2" class="py-3 px-4 text-right">LABA / (RUGI) BERSIH PERIODE INI</td>
                    <td class="py-3 px-4 text-right font-mono text-sm">Rp {{ number_format($netProfit, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
