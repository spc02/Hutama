@extends('layouts.app')

@section('title', 'Daftar Transaksi Penjualan')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Riwayat Transaksi Penjualan</h1>
            <p class="text-xs text-slate-500">Histori faktur penjualan kasir, pembayaran tunai/non-tunai, dan pencatatan akuntansi otomatis.</p>
        </div>
        <a href="{{ route('sales.pos') }}" class="px-3 py-1.5 rounded bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800">
            Buka Kasir POS
        </a>
    </div>

    @php
        $acl = \App\Modules\User\Services\AccessControlService::class;
        $u = auth()->user();
        $showDate = $acl::canViewColumn($u, 'sales_index', 'date');
        $showCust = $acl::canViewColumn($u, 'sales_index', 'customer');
        $showMethod = $acl::canViewColumn($u, 'sales_index', 'method');
        $showTotal = $acl::canViewColumn($u, 'sales_index', 'total');
    @endphp
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nomor Faktur</th>
                        @if($showDate)<th class="py-2.5 px-3">Waktu Transaksi</th><th class="py-2.5 px-3">Kasir</th>@endif
                        @if($showCust)<th class="py-2.5 px-3">Pelanggan / Pasien</th>@endif
                        @if($showMethod)<th class="py-2.5 px-3">Metode Bayar</th>@endif
                        @if($showTotal)<th class="py-2.5 px-3 text-right">Total Transaksi</th>@endif
                        <th class="py-2.5 px-3 text-center">Tipe</th>
                        <th class="py-2.5 px-3 text-center">Cetak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($sales as $s)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $s->invoice_number }}</td>
                            @if($showDate)
                                <td class="py-2.5 px-3 font-mono text-slate-500">{{ $s->sale_date->format('d/m/Y H:i') }}</td>
                                <td class="py-2.5 px-3 font-medium">{{ $s->cashier->name }}</td>
                            @endif
                            @if($showCust)<td class="py-2.5 px-3">{{ $s->customer?->name ?? 'Pelanggan Umum (Walk-in)' }}</td>@endif
                            @if($showMethod)
                                <td class="py-2.5 px-3">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono uppercase bg-slate-100 font-semibold">{{ $s->payment_method }}</span>
                                </td>
                            @endif
                            @if($showTotal)
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">
                                    Rp {{ number_format($s->grand_total, 0, ',', '.') }}
                                </td>
                            @endif
                            <td class="py-2.5 px-3 text-center">
                                @if($s->sale_type === 'prescription')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-800 border border-rose-200">Resep Dokter</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700">Obat Bebas</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center space-x-1 whitespace-nowrap">
                                <a href="{{ route('sales.receipt', $s->id) }}" target="_blank" class="px-2 py-1 bg-slate-100 border border-slate-300 text-slate-700 rounded text-[11px] font-semibold hover:bg-slate-200">
                                    Struk
                                </a>
                                <a href="{{ route('sales.etiket', $s->id) }}" target="_blank" class="px-2 py-1 bg-blue-50 border border-blue-200 text-blue-700 rounded text-[11px] font-semibold hover:bg-blue-100">
                                    Etiket
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">Belum ada transaksi penjualan yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sales->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
