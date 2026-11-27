@extends('layouts.app')

@section('title', 'Neraca Saldo (Trial Balance)')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Neraca Saldo (Trial Balance)</h1>
            <p class="text-xs text-slate-500">Verifikasi keseimbangan Debit dan Kredit seluruh akun Chart of Accounts pada periode berjalan.</p>
        </div>
        <form method="GET" action="{{ route('accounting.trial_balance') }}" class="flex items-center gap-2 text-xs">
            <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white">
            <span>s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white">
            <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white font-semibold">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Kode Akun</th>
                        <th class="px-4 py-2.5">Nama Akun</th>
                        <th class="px-4 py-2.5">Kategori</th>
                        <th class="px-4 py-2.5 text-right">Mutasi Debit</th>
                        <th class="px-4 py-2.5 text-right">Mutasi Kredit</th>
                        <th class="px-4 py-2.5 text-right">Saldo Debit</th>
                        <th class="px-4 py-2.5 text-right">Saldo Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $r)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono font-bold">{{ $r['account']->code }}</td>
                            <td class="px-4 py-2 font-semibold">{{ $r['account']->name }}</td>
                            <td class="px-4 py-2 uppercase text-[10px] text-slate-500">{{ $r['account']->category }}</td>
                            <td class="px-4 py-2 text-right font-mono">Rp {{ number_format($r['mut_debit'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right font-mono">Rp {{ number_format($r['mut_credit'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right font-mono font-bold text-slate-900">Rp {{ number_format($r['bal_debit'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right font-mono font-bold text-slate-900">Rp {{ number_format($r['bal_credit'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada jurnal pada rentang tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-slate-100 border-t-2 border-slate-300 font-bold text-xs">
                    <tr>
                        <td colspan="5" class="px-4 py-2.5 text-right uppercase">Total Neraca Saldo:</td>
                        <td class="px-4 py-2.5 text-right font-mono text-emerald-800">Rp {{ number_format($totalDebitCol, 0, ',', '.') }}</td>
                        <td class="px-4 py-2.5 text-right font-mono text-emerald-800">Rp {{ number_format($totalCreditCol, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
