@extends('layouts.app')

@section('title', 'Hutang Dagang Supplier (AP)')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Buku Hutang Dagang Supplier (Accounts Payable)</h1>
            <p class="text-xs text-slate-500">Monitoring kewajiban pembayaran faktur tempo kepada distributor dan PBF.</p>
        </div>
        <div class="text-right">
            <span class="text-xs text-slate-500 font-medium">Total Hutang Berjalan:</span>
            <div class="text-lg font-extrabold text-rose-700 font-mono">Rp {{ number_format($totalHutang, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">No. Faktur</th>
                        <th class="py-2.5 px-3">Supplier</th>
                        <th class="py-2.5 px-3">Jatuh Tempo</th>
                        <th class="py-2.5 px-3 text-right">Nilai Faktur</th>
                        <th class="py-2.5 px-3 text-right">Sudah Dibayar</th>
                        <th class="py-2.5 px-3 text-right">Sisa Hutang</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $inv->invoice_number }}</td>
                            <td class="py-2.5 px-3 font-semibold">{{ $inv->supplier->name }}</td>
                            <td class="py-2.5 px-3 font-mono">{{ $inv->due_date->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($inv->grand_total, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp {{ number_format($inv->amount_paid, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-rose-700">Rp {{ number_format($inv->balance_due, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 uppercase">{{ $inv->payment_status }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <a href="{{ route('purchasing.payables.pay.form', $inv) }}"
                                    class="inline-block px-2.5 py-1 bg-slate-900 text-white rounded text-[11px] font-semibold hover:bg-slate-800 transition">
                                    Bayar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">Semua kewajiban hutang supplier telah lunas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($invoices->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
