@extends('layouts.app')

@section('title', 'Surat Pesanan (PO)')

@section('content')
<div class="space-y-4">
    <!-- Header & Action -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Surat Pesanan Pembelian (Purchase Order)</h1>
            <p class="text-xs text-slate-500">Penerbitan Surat Pesanan (PO) resmi multi-item kepada Pedagang Besar Farmasi (PBF).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <!-- Status Toggle Pills -->
            <div class="inline-flex items-center bg-slate-100 p-1 rounded-lg border border-slate-200 text-xs">
                <a href="{{ route('purchasing.orders', ['status' => 'all']) }}"
                    class="px-2.5 py-1 rounded-md font-semibold transition {{ ($statusFilter ?? 'all') === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua ({{ $statusCounts['all'] ?? $orders->total() }})
                </a>
                <a href="{{ route('purchasing.orders', ['status' => 'baru_dibuat']) }}"
                    class="px-2.5 py-1 rounded-md font-semibold transition {{ ($statusFilter ?? 'all') === 'baru_dibuat' ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Baru Dibuat ({{ $statusCounts['baru_dibuat'] ?? 0 }})
                </a>
                <a href="{{ route('purchasing.orders', ['status' => 'diproses']) }}"
                    class="px-2.5 py-1 rounded-md font-semibold transition {{ ($statusFilter ?? 'all') === 'diproses' ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Diproses ({{ $statusCounts['diproses'] ?? 0 }})
                </a>
                <a href="{{ route('purchasing.orders', ['status' => 'diterima']) }}"
                    class="px-2.5 py-1 rounded-md font-semibold transition {{ ($statusFilter ?? 'all') === 'diterima' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Sudah Diterima ({{ $statusCounts['diterima'] ?? 0 }})
                </a>
            </div>
            <a href="{{ route('purchasing.orders.create') }}" class="inline-block px-3.5 py-2 bg-slate-900 text-white rounded-lg text-xs font-semibold hover:bg-slate-800 transition shadow-xs">
                + Buat Surat Pesanan (PO)
            </a>
        </div>
    </div>

    <!-- PO List Table -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nomor PO</th>
                        <th class="py-2.5 px-3">Tanggal Pesan</th>
                        <th class="py-2.5 px-3">Supplier / PBF</th>
                        <th class="py-2.5 px-3 text-center">Jumlah Item &amp; Qty</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-center">Unduh / Kirim PBF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($orders as $po)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $po->po_number }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ $po->order_date->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">{{ $po->supplier->name }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-semibold text-slate-800">
                                {{ $po->items->count() }} item ({{ number_format((float) $po->items->sum('quantity_ordered'), 0, ',', '.') }} qty)
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($po->status === 'sent')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 uppercase">Menunggu Barang</span>
                                @elseif(in_array($po->status, ['received', 'received_full'], true))
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800 uppercase">Diterima</span>
                                @elseif($po->status === 'received_partial')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-800 uppercase">Diterima Sebagian</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-800 uppercase">{{ $po->status }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                    @if(in_array($po->status, ['sent', 'received_partial'], true))
                                        <a href="{{ route('purchasing.invoices.create', ['po_id' => $po->id]) }}"
                                            class="px-2.5 py-1 rounded bg-slate-900 text-white font-semibold text-[11px] hover:bg-slate-800 transition">
                                            Terima Barang
                                        </a>
                                    @endif
                                    <a href="{{ route('purchasing.orders.pdf', $po) }}" target="_blank"
                                        class="px-2.5 py-1 rounded border border-rose-200 bg-rose-50 text-rose-700 font-semibold text-[11px] hover:bg-rose-100 transition">
                                        PDF
                                    </a>
                                    <a href="{{ route('purchasing.orders.excel', $po) }}"
                                        class="px-2.5 py-1 rounded border border-emerald-200 bg-emerald-50 text-emerald-700 font-semibold text-[11px] hover:bg-emerald-100 transition">
                                        Excel
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada dokumen surat pesanan. Silakan klik tombol "+ Buat Surat Pesanan (PO)".</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
