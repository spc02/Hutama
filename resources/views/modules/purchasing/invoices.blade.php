@extends('layouts.app')

@section('title', 'Faktur & Penerimaan Barang')

@section('content')
<div class="space-y-4">

    <!-- Header & Action -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Faktur Pembelian &amp; Penerimaan Barang (PBF)</h1>
            <p class="text-xs text-slate-500">Penerimaan fisik multi-obat dari distributor PBF, pencatatan batch &amp; tanggal kedaluwarsa (FEFO).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('purchasing.invoices.create') }}" class="inline-block px-3.5 py-2 bg-slate-900 text-white rounded-lg text-xs font-semibold hover:bg-slate-800 transition shadow-xs">
                + Terima Barang / Input Faktur
            </a>
        </div>
    </div>

    <!-- Table Dokumen Faktur -->
    @php
        $acl = \App\Modules\User\Services\AccessControlService::class;
        $u = auth()->user();
        $showSup = $acl::canViewColumn($u, 'purchasing_invoices', 'supplier');
        $showDates = $acl::canViewColumn($u, 'purchasing_invoices', 'dates');
        $showTotal = $acl::canViewColumn($u, 'purchasing_invoices', 'total');
        $showStatus = $acl::canViewColumn($u, 'purchasing_invoices', 'status');
    @endphp
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">No. Faktur Sistem</th>
                        <th class="py-2.5 px-3">No. Faktur PBF</th>
                        @if($showSup)<th class="py-2.5 px-3">Supplier / PBF</th>@endif
                        @if($showDates)<th class="py-2.5 px-3">Tgl Faktur</th><th class="py-2.5 px-3">Jatuh Tempo</th>@endif
                        @if($showTotal)<th class="py-2.5 px-3 text-right">Total Faktur</th><th class="py-2.5 px-3 text-right">Sisa Hutang</th>@endif
                        @if($showStatus)<th class="py-2.5 px-3 text-center">Status Bayar</th>@endif
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">
                                <a href="{{ route('purchasing.invoices.show', $inv) }}" class="text-emerald-700 hover:underline">
                                    {{ $inv->invoice_number }}
                                </a>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $inv->supplier_invoice_number ?? '-' }}</td>
                            @if($showSup)<td class="py-2.5 px-3 font-semibold">{{ $inv->supplier->name }}</td>@endif
                            @if($showDates)
                                <td class="py-2.5 px-3 font-mono text-slate-500">{{ $inv->invoice_date->format('d/m/Y') }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-500">{{ $inv->due_date->format('d/m/Y') }}</td>
                            @endif
                            @if($showTotal)
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($inv->grand_total, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold {{ $inv->balance_due > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                    Rp {{ number_format($inv->balance_due, 0, ',', '.') }}
                                </td>
                            @endif
                            @if($showStatus)
                                <td class="py-2.5 px-3 text-center">
                                    @if($inv->payment_status === 'paid')
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800 uppercase">Lunas</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-800 uppercase">Hutang Tempo</span>
                                    @endif
                                </td>
                            @endif
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                <a href="{{ route('purchasing.invoices.show', $inv) }}"
                                    class="inline-flex items-center px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 transition">
                                    Detail &amp; Harga
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400 text-xs">Belum ada faktur pembelian tercatat. Silakan klik tombol "+ Terima Barang / Input Faktur".</td>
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
