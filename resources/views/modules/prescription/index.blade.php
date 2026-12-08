@extends('layouts.app')

@section('title', 'Penjualan Resep Dokter')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Daftar Penjualan Resep</h1>
            <p class="text-xs text-slate-500">Riwayat transaksi penjualan resep dokter, jasa farmasi, cetak etiket, dan struk kasir.</p>
        </div>
        <a href="{{ route('prescriptions.create') }}" class="inline-block px-3.5 py-2 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700 transition shadow-xs">
            + Penjualan Resep Baru
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nomor Resep</th>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">Pasien</th>
                        <th class="py-2.5 px-3">Dokter Penulis</th>
                        <th class="py-2.5 px-3">Rincian Obat & Aturan Pakai</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($prescriptions as $rx)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $rx->prescription_number }}</td>
                            <td class="py-2.5 px-3 font-mono">{{ $rx->prescription_date->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $rx->patient_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $rx->patient_age }} Thn ({{ $rx->patient_gender }})</div>
                            </td>
                            <td class="py-2.5 px-3 font-medium">{{ $rx->doctor?->name ?? 'Dokter Umum' }}</td>
                            <td class="py-2.5 px-3 space-y-1">
                                @foreach($rx->items as $it)
                                    <div>
                                        <span class="font-bold text-slate-900">{{ $it->product->name }}</span>
                                        <span class="text-slate-500 font-mono">({{ $it->quantity_prescribed }}x)</span>:
                                        <span class="italic text-slate-600 font-medium">{{ $it->dosage_instructions }}</span>
                                    </div>
                                @endforeach
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($rx->status === 'completed')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Sudah Ditebus</span>
                                    @if($rx->sale)
                                        <div class="text-[10px] text-slate-500 font-mono mt-0.5">{{ $rx->sale->invoice_number }}</div>
                                    @endif
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">Draft Resep</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right space-y-1">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <a href="{{ route('prescriptions.etiket', $rx->id) }}" target="_blank"
                                        class="inline-block px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-xs">
                                        Cetak Etiket
                                    </a>
                                    @if($rx->status === 'completed' && $rx->sale)
                                        <a href="{{ route('sales.receipt', $rx->sale->id) }}" target="_blank"
                                            class="inline-block px-2.5 py-1 rounded bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs">
                                            Cetak Struk
                                        </a>
                                    @else
                                        <a href="{{ route('sales.pos') }}?prescription_id={{ $rx->id }}"
                                            class="inline-block px-3 py-1 rounded bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs">
                                            Tebus di POS &rarr;
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">Belum ada resep dokter yang masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($prescriptions->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $prescriptions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
