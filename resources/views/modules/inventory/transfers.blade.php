@extends('layouts.app')

@section('title', 'Mutasi Stok Antar-Cabang')

@section('content')
<div class="space-y-4">
    <!-- Header Page Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Mutasi &amp; Transfer Stok Antar-Cabang</h1>
            <p class="text-xs text-slate-500">Kelola pengiriman dan penerimaan stok obat antar cabang.</p>
        </div>
        <div>
            <a href="{{ route('inventory.transfers.create') }}"
                class="inline-block px-3 py-1.5 rounded bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition-colors">
                + Buat Transfer Stok Baru
            </a>
        </div>
    </div>

    <!-- Table of Transfers -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="py-2.5 px-3">No. Transfer</th>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">Cabang Pengirim</th>
                        <th class="py-2.5 px-3">Cabang Tujuan</th>
                        <th class="py-2.5 px-3">Item Obat</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transfers as $t)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-2 px-3 font-mono font-bold text-slate-900">{{ $t->transfer_number }}</td>
                            <td class="py-2 px-3 font-mono text-slate-600">{{ $t->transfer_date->format('d/m/Y') }}</td>
                            <td class="py-2 px-3">
                                <span class="font-semibold text-slate-800">{{ $t->fromBranch->name }}</span>
                                @if($t->from_branch_id === $branchId)
                                    <span class="text-[10px] bg-slate-100 text-slate-600 px-1 rounded ml-1">Cabang Ini</span>
                                @endif
                            </td>
                            <td class="py-2 px-3">
                                <span class="font-semibold text-slate-800">{{ $t->toBranch->name }}</span>
                                @if($t->to_branch_id === $branchId)
                                    <span class="text-[10px] bg-emerald-100 text-emerald-800 px-1 rounded ml-1">Tujuan Kita</span>
                                @endif
                            </td>
                            <td class="py-2 px-3">
                                <div class="space-y-0.5">
                                    @foreach($t->items as $item)
                                        <div class="text-[11px] text-slate-700">
                                            • <span class="font-medium">{{ $item->product->name }}</span>:
                                            <span class="font-mono font-bold">{{ $item->quantity }}</span> {{ $item->product->baseUnit->code }}
                                            <span class="text-slate-400 font-mono">(Batch: {{ $item->batch->batch_number }})</span>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-2 px-3">
                                @if($t->status === 'received')
                                    <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        Diterima
                                    </span>
                                @elseif($t->status === 'in_transit')
                                    <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        Dalam Perjalanan
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold bg-slate-100 text-slate-600">
                                        {{ ucfirst($t->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('inventory.transfers.surat_jalan', $t->id) }}" target="_blank"
                                    class="px-2 py-1 rounded border border-slate-300 hover:bg-slate-50 text-[11px] font-medium text-slate-700">
                                    Surat Jalan
                                </a>

                                @if($t->status === 'in_transit' && $t->to_branch_id === $branchId)
                                    <form action="{{ route('inventory.transfers.receive', $t->id) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Konfirmasi penerimaan barang transfer ini ke cabang Anda? Stok akan otomatis masuk.')">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded bg-emerald-700 hover:bg-emerald-800 text-[11px] font-semibold text-white">
                                            Terima Barang &check;
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">Belum ada riwayat mutasi transfer stok antar cabang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-slate-200 bg-slate-50">
            {{ $transfers->links() }}
        </div>
    </div>
</div>
@endsection
