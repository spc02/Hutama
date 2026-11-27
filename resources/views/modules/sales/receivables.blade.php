@extends('layouts.app')

@section('title', 'Piutang Pelanggan & Pelunasan')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Catatan & Pelunasan Piutang Pelanggan</h1>
            <p class="text-xs text-slate-500">Pantau transaksi tempo / kredit dan catat cicilan maupun pelunasan dengan jurnal otomatis.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.ageing') }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                Lihat Ageing 30/60/90 Hari
            </a>
            <a href="{{ route('sales.pos') }}" class="px-3 py-1.5 rounded bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">
                + Transaksi POS Baru
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Sisa Piutang Cabang</div>
            <div class="text-xl font-mono font-bold text-rose-700 mt-1">Rp {{ number_format($totalOutstanding, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-slate-200 col-span-2 flex items-center justify-between">
            <div class="text-xs font-semibold text-slate-700">Filter Status Piutang:</div>
            <div class="flex items-center gap-2 text-xs">
                <a href="{{ route('sales.receivables', ['status' => 'open']) }}"
                    class="px-3 py-1.5 rounded font-semibold {{ $statusFilter === 'open' ? 'bg-slate-900 text-white' : 'border border-slate-300 bg-white text-slate-700' }}">
                    Belum Lunas
                </a>
                <a href="{{ route('sales.receivables', ['status' => 'paid']) }}"
                    class="px-3 py-1.5 rounded font-semibold {{ $statusFilter === 'paid' ? 'bg-slate-900 text-white' : 'border border-slate-300 bg-white text-slate-700' }}">
                    Sudah Lunas
                </a>
                <a href="{{ route('sales.receivables', ['status' => 'all']) }}"
                    class="px-3 py-1.5 rounded font-semibold {{ $statusFilter === 'all' ? 'bg-slate-900 text-white' : 'border border-slate-300 bg-white text-slate-700' }}">
                    Semua
                </a>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">No Faktur</th>
                        <th class="px-4 py-2.5">Pelanggan / Pasien</th>
                        <th class="px-4 py-2.5">Tgl Faktur</th>
                        <th class="px-4 py-2.5">Jatuh Tempo</th>
                        <th class="px-4 py-2.5 text-right">Total Nota</th>
                        <th class="px-4 py-2.5 text-right">Terbayar</th>
                        <th class="px-4 py-2.5 text-right">Sisa Piutang</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receivables as $sale)
                        @php
                            $isOverdue = $sale->balance_due > 0 && $sale->due_date && $sale->due_date->isPast();
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-bold text-slate-900">
                                <a href="{{ route('sales.receipt', $sale->id) }}" class="hover:underline">{{ $sale->invoice_number }}</a>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-900">{{ $sale->customer?->name ?? 'Pasien Umum' }}</div>
                                @if($sale->customer?->phone)
                                    <div class="text-[11px] text-slate-500">{{ $sale->customer->phone }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 font-mono">{{ $sale->sale_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 font-mono {{ $isOverdue ? 'text-rose-600 font-bold' : '' }}">
                                {{ $sale->due_date ? $sale->due_date->format('d/m/Y') : '-' }}
                                @if($isOverdue)
                                    <span class="block text-[10px] text-rose-600">Lewat Tempo</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-emerald-700">Rp {{ number_format($sale->amount_paid, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-rose-700">Rp {{ number_format($sale->balance_due, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5">
                                @if($sale->balance_due <= 0)
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">LUNAS</span>
                                @elseif($sale->payment_status === 'partial')
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">CICILAN</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px]">BELUM LUNAS</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <a href="{{ route('sales.receivables.pay.form', $sale->id) }}"
                                    class="px-2.5 py-1 rounded {{ $sale->balance_due > 0 ? 'bg-slate-900 text-white hover:bg-slate-800' : 'border border-slate-300 text-slate-700 hover:bg-slate-50' }} font-semibold text-[11px]">
                                    {{ $sale->balance_due > 0 ? 'Bayar / Cicil' : 'Riwayat' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-slate-400">Belum ada catatan piutang pelanggan pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($receivables->hasPages())
            <div class="p-3 border-t border-slate-200">{{ $receivables->links() }}</div>
        @endif
    </div>
</div>
@endsection
