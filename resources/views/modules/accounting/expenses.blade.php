@extends('layouts.app')

@section('title', 'Catatan Biaya Operasional')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Catatan Biaya &amp; Pengeluaran Operasional</h1>
            <p class="text-xs text-slate-500">Catat biaya listrik, gaji, sewa, kemasan, serta belanja online (Shopee/Tokopedia) dan tarik laporan per hari/bulan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.daily', ['start_date' => $startDate, 'end_date' => $endDate, 'q' => $search]) }}" class="px-3.5 py-2 rounded border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold">
                Lihat Laporan Harian &amp; Bulanan
            </a>
            <a href="{{ route('accounting.expenses.create') }}" class="px-4 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                + Catat Biaya Baru
            </a>
        </div>
    </div>

    <div class="bg-white p-3.5 rounded-lg border border-slate-200">
        <form method="GET" action="{{ route('accounting.expenses') }}" class="flex flex-wrap items-end gap-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Atau Per Bulan</label>
                <input type="month" name="month" value="{{ $month }}" class="px-2.5 py-1.5 rounded border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Filter Sumber / Keterangan</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="Contoh: shopee, listrik..." class="px-2.5 py-1.5 rounded border border-slate-300 w-44">
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="submit" class="px-3.5 py-1.5 rounded bg-slate-900 text-white font-semibold hover:bg-slate-800 cursor-pointer">Filter</button>
                <a href="{{ route('accounting.expenses', ['start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d')]) }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">Hari Ini</a>
                <a href="{{ route('accounting.expenses', ['month' => date('Y-m')]) }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">Bulan Ini</a>
                <a href="{{ route('accounting.expenses', ['month' => date('Y-m'), 'q' => 'shopee']) }}" class="px-3 py-1.5 rounded border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold">Khusus Shopee</a>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Biaya (Sesuai Filter)</div>
            <div class="text-xl font-mono font-bold text-rose-700 mt-1">Rp {{ number_format($totalFilteredExpense, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Belanja Shopee (Periode Filter)</div>
            <div class="text-xl font-mono font-bold text-amber-700 mt-1">Rp {{ number_format($totalShopeeExpense, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Biaya Bulan Ini</div>
            <div class="text-xl font-mono font-bold text-slate-900 mt-1">Rp {{ number_format($totalMonthlyExpense, 0, ',', '.') }}</div>
        </div>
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
