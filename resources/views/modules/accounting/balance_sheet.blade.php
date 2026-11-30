@extends('layouts.app')

@section('title', 'Akuntansi - Neraca (Balance Sheet)')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Neraca (Balance Sheet)</h1>
            <p class="text-xs text-slate-500">Posisi Aset (Harta), Kewajiban (Hutang), dan Modal (Ekuitas) per tanggal {{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }}.</p>
        </div>
        <form method="GET" action="{{ route('accounting.balance_sheet') }}" class="flex items-center gap-2 text-xs">
            <span class="font-semibold text-slate-600">Per Tanggal:</span>
            <input type="date" name="as_of_date" value="{{ $asOfDate }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300">
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Tampilkan</button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 text-xs">
        <!-- ASET -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-emerald-50/70 font-bold text-emerald-900">
                ASET (HARTA)
            </div>
            <table class="w-full text-left border-collapse">
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($assets as $a)
                        <tr>
                            <td class="py-2.5 px-4 font-mono text-slate-500 w-24">{{ $a['code'] }}</td>
                            <td class="py-2.5 px-4 font-medium">{{ $a['name'] }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-semibold">Rp {{ number_format($a['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-slate-400">Belum ada saldo aset.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-slate-900 text-white font-bold">
                    <tr>
                        <td colspan="2" class="py-3 px-4 text-right">TOTAL ASET</td>
                        <td class="py-3 px-4 text-right font-mono">Rp {{ number_format($totalAssets, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- KEWAJIBAN & MODAL -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-4 py-3 border-b border-slate-200 bg-blue-50/70 font-bold text-blue-900">
                    KEWAJIBAN (HUTANG) &amp; MODAL (EKUITAS)
                </div>
                <table class="w-full text-left border-collapse">
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr class="bg-slate-50 font-bold text-slate-800">
                            <td colspan="3" class="py-2 px-4">Kewajiban / Hutang</td>
                        </tr>
                        @forelse($liabilities as $l)
                            <tr>
                                <td class="py-2 px-4 font-mono text-slate-500 w-24">{{ $l['code'] }}</td>
                                <td class="py-2 px-4">{{ $l['name'] }}</td>
                                <td class="py-2 px-4 text-right font-mono font-semibold">Rp {{ number_format($l['amount'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-2 px-4 text-slate-400">Tidak ada saldo kewajiban.</td></tr>
                        @endforelse
                        <tr class="bg-slate-50 font-bold">
                            <td colspan="2" class="py-2 px-4 text-right">Total Kewajiban</td>
                            <td class="py-2 px-4 text-right font-mono">Rp {{ number_format($totalLiabilities, 0, ',', '.') }}</td>
                        </tr>

                        <tr class="bg-slate-50 font-bold text-slate-800">
                            <td colspan="3" class="py-2 px-4">Modal / Ekuitas</td>
                        </tr>
                        @foreach($equities as $eq)
                            <tr>
                                <td class="py-2 px-4 font-mono text-slate-500 w-24">{{ $eq['code'] }}</td>
                                <td class="py-2 px-4">{{ $eq['name'] }}</td>
                                <td class="py-2 px-4 text-right font-mono font-semibold">Rp {{ number_format($eq['amount'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="py-2 px-4 font-mono text-slate-500">LABA</td>
                            <td class="py-2 px-4 font-semibold text-emerald-700">Laba / (Rugi) Periode Berjalan</td>
                            <td class="py-2 px-4 text-right font-mono font-semibold text-emerald-700">Rp {{ number_format($currentEarnings, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="bg-slate-50 font-bold">
                            <td colspan="2" class="py-2 px-4 text-right">Total Modal</td>
                            <td class="py-2 px-4 text-right font-mono">Rp {{ number_format($totalEquity, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <table class="w-full text-left border-collapse">
                <tfoot class="bg-slate-900 text-white font-bold">
                    <tr>
                        <td colspan="2" class="py-3 px-4 text-right">TOTAL KEWAJIBAN + MODAL</td>
                        <td class="py-3 px-4 text-right font-mono">Rp {{ number_format($totalLiabilitiesAndEquity, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
