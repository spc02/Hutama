@extends('layouts.app')

@section('title', 'Catatan Biaya Operasional')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Catatan Biaya &amp; Pengeluaran Operasional</h1>
            <p class="text-xs text-slate-500">Catat biaya listrik, gaji, sewa, kemasan, dan ATK agar laporan laba rugi bersih akurat.</p>
        </div>
        <a href="{{ route('accounting.expenses.create') }}" class="px-4 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
            + Catat Biaya Baru
        </a>
    </div>

    <div class="bg-white p-4 rounded-lg border border-slate-200 max-w-sm">
        <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Biaya Bulan Ini</div>
        <div class="text-xl font-mono font-bold text-rose-700 mt-1">Rp {{ number_format($totalMonthlyExpense, 0, ',', '.') }}</div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">No Jurnal</th>
                        <th class="px-4 py-2.5">Akun Beban</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expenseLines as $line)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono">{{ $line->entry?->entry_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 font-mono">{{ $line->entry?->entry_number }}</td>
                            <td class="px-4 py-2.5 font-semibold">{{ $line->account?->code }} - {{ $line->account?->name }}</td>
                            <td class="px-4 py-2.5">{{ $line->memo ?: $line->entry?->description }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-rose-700">Rp {{ number_format($line->debit, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada biaya operasional tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($expenseLines->hasPages())
            <div class="p-3 border-t border-slate-200">{{ $expenseLines->links() }}</div>
        @endif
    </div>
</div>
@endsection
