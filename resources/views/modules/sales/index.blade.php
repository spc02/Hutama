@extends('layouts.app')

@section('title', 'Daftar Transaksi Penjualan')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Riwayat Transaksi Penjualan</h1>
            <p class="text-xs text-slate-500">Histori faktur penjualan kasir, penjualan resep, pembayaran tunai/non-tunai, dan retur.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('prescriptions.create') }}" class="px-3 py-1.5 rounded-lg border border-emerald-600 text-emerald-700 bg-white hover:bg-emerald-50 font-semibold text-xs">
                + Penjualan Resep
            </a>
            <a href="{{ route('sales.pos') }}" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800">
                Buka Kasir POS
            </a>
        </div>
    </div>

    <!-- Filter Bar (Gaya Farmalite) -->
    <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-xs">
        <form method="GET" action="{{ route('sales.index') }}" class="space-y-2.5 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative flex-1 min-w-[220px]">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"></path>
                    </svg>
                    <input type="text" name="search" value="{{ $search ?? '' }}"
                        placeholder="Cari invoice, pelanggan, atau produk"
                        class="w-full pl-8 pr-3 py-2 rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-1 focus:ring-emerald-600">
                </div>

                <select name="payment_status" class="px-3 py-2 rounded-lg border border-slate-300 bg-white min-w-[140px]">
                    <option value="">Semua status</option>
                    <option value="paid" @selected(($paymentStatus ?? '') === 'paid')>Lunas</option>
                    <option value="partial" @selected(($paymentStatus ?? '') === 'partial')>Sebagian (Cicilan)</option>
                    <option value="unpaid" @selected(($paymentStatus ?? '') === 'unpaid')>Belum Lunas</option>
                </select>

                <select name="sale_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white min-w-[175px]">
                    <option value="">Semua jenis</option>
                    <option value="prescription" @selected(($saleType ?? '') === 'prescription')>Penjualan Resep</option>
                    <option value="regular" @selected(($saleType ?? '') === 'regular')>Non-Resep (Reguler)</option>
                </select>

                <div class="flex items-center gap-1.5">
                    <span class="text-slate-500 font-medium">Dari</span>
                    <input type="date" name="start_date" value="{{ $startDate ?? '' }}"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono">
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="text-slate-500 font-medium">Sampai</span>
                    <input type="date" name="end_date" value="{{ $endDate ?? '' }}"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer select-none">
                    <input type="checkbox" name="only_returns" value="1" @checked(request()->boolean('only_returns'))
                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Hanya yang ada retur</span>
                </label>

                <button type="submit" class="px-4 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 font-bold cursor-pointer transition">
                    Filter
                </button>

                @if(($search ?? '') !== '' || ($paymentStatus ?? '') !== '' || ($saleType ?? '') !== '' || ($startDate ?? '') !== '' || ($endDate ?? '') !== '' || request()->boolean('only_returns'))
                    <a href="{{ route('sales.index') }}" class="text-slate-500 hover:text-slate-800 underline font-medium">
                        Reset
                    </a>
                @endif
            </div>
        </form>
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
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">
                                <div>{{ $s->invoice_number }}</div>
                                @if(($s->returns_count ?? 0) > 0)
                                    <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[9px] font-sans font-bold bg-rose-100 text-rose-700">Ada Retur</span>
                                @endif
                            </td>
                            @if($showDate)
                                <td class="py-2.5 px-3 font-mono text-slate-500">{{ $s->sale_date->format('d/m/Y H:i') }}</td>
                                <td class="py-2.5 px-3 font-medium">{{ $s->cashier?->name ?? '-' }}</td>
                            @endif
                            @if($showCust)
                                <td class="py-2.5 px-3">
                                    {{ $s->customer?->name ?? ($s->prescription?->patient_name ?: 'Pelanggan Umum (Walk-in)') }}
                                </td>
                            @endif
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
