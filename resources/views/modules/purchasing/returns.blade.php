@extends('layouts.app')

@section('title', 'Retur Pembelian Supplier (PBF)')

@section('content')
<div class="space-y-4">
    <!-- Header Page Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Retur Pembelian ke Supplier / PBF</h1>
            <p class="text-xs text-slate-500">Pengembalian obat rusak, mendekati expired, atau cacat kemasan ke distributor serta penyesuaian hutang dagang.</p>
        </div>
        <div>
            <a href="{{ route('purchasing.returns.create') }}"
                class="inline-block px-3 py-1.5 rounded bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition-colors">
                + Input Retur Pembelian
            </a>
        </div>
    </div>

    <!-- Table of Purchase Returns -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="py-2.5 px-3">No. Retur</th>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">Supplier / PBF</th>
                        <th class="py-2.5 px-3">No. Faktur Asli</th>
                        <th class="py-2.5 px-3">Item Obat yang Diretur</th>
                        <th class="py-2.5 px-3">Alasan Retur</th>
                        <th class="py-2.5 px-3 text-right">Nilai Retur</th>
                        <th class="py-2.5 px-3">Bentuk Kompensasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($returns as $r)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-2 px-3 font-mono font-bold text-slate-900">{{ $r->return_number }}</td>
                            <td class="py-2 px-3 font-mono text-slate-600">{{ $r->return_date->format('d/m/Y') }}</td>
                            <td class="py-2 px-3 font-semibold text-slate-800">{{ $r->supplier->name }}</td>
                            <td class="py-2 px-3 font-mono text-slate-700">{{ $r->invoice->invoice_number }}</td>
                            <td class="py-2 px-3">
                                <div class="space-y-0.5">
                                    @foreach($r->items as $item)
                                        <div class="text-[11px] text-slate-700">
                                            • <span class="font-medium">{{ $item->product->name }}</span>: 
                                            <span class="font-mono font-bold">{{ $item->quantity }}</span>
                                            <span class="text-slate-500">(@ Rp {{ number_format($item->buy_price, 0, ',', '.') }})</span>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-2 px-3 text-slate-600 italic">{{ $r->reason }}</td>
                            <td class="py-2 px-3 font-mono font-bold text-slate-900 text-right">
                                Rp {{ number_format($r->total_return_amount, 0, ',', '.') }}
                            </td>
                            <td class="py-2 px-3">
                                @if(($r->compensation_type ?? 'money') === 'goods')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        TUKAR BARANG
                                    </span>
                                    @if(!empty($r->replacement_items))
                                        <div class="mt-1 space-y-0.5 text-[10px] text-slate-700">
                                            @foreach($r->replacement_items as $rep)
                                                <div>&rarr; {{ $rep['product_name'] ?? '-' }} ({{ $rep['quantity'] ?? 0 }} {{ $rep['unit'] ?? '' }})</div>
                                            @endforeach
                                        </div>
                                        @if((float) ($r->price_difference ?? 0) != 0)
                                            <div class="text-[10px] font-mono font-bold {{ $r->price_difference > 0 ? 'text-amber-700' : 'text-rose-700' }}">
                                                Selisih AP: {{ $r->price_difference > 0 ? '+' : '-' }}Rp {{ number_format(abs((float) $r->price_difference), 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @endif
                                    @if($r->exchange_notes)
                                        <div class="text-[10px] text-slate-500 mt-0.5 italic">{{ $r->exchange_notes }}</div>
                                    @endif
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        POTONG HUTANG &check;
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">Belum ada data retur pembelian ke supplier.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-slate-200 bg-slate-50">
            {{ $returns->links() }}
        </div>
    </div>
</div>
@endsection
