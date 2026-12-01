@extends('layouts.app')

@section('title', 'Buku Defecta')

@section('content')
@php
    $pendingDefectas = $defestas->getCollection()->where('status', 'pending')->values();
    $allPendingIds = $pendingDefectas->pluck('id')->values();
@endphp

<div x-data="{
        selectedIds: [],
        allPendingIds: @js($allPendingIds),
        toggleAll(checked) {
            this.selectedIds = checked ? [...this.allPendingIds] : [];
        },
        goCreatePo() {
            if (!this.selectedIds.length) return;
            window.location.href = '{{ route('purchasing.defecta.to_order.create') }}?ids=' + this.selectedIds.join(',');
        }
    }" class="space-y-4">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Buku Defecta (Daftar Kebutuhan Obat)</h1>
            <p class="text-xs text-slate-500">Catat kebutuhan obat lalu ubah langsung menjadi Surat Pesanan (PO) tanpa input ulang.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded border border-slate-200 bg-white p-0.5 text-xs font-semibold">
                <a href="{{ route('purchasing.defecta', ['status' => 'pending']) }}"
                    class="px-2.5 py-1 rounded {{ ($status ?? 'pending') === 'pending' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Perlu PO
                </a>
                <a href="{{ route('purchasing.defecta', ['status' => 'ordered']) }}"
                    class="px-2.5 py-1 rounded {{ ($status ?? 'pending') === 'ordered' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Riwayat Sudah PO
                </a>
            </div>
            <button
                type="button"
                x-show="selectedIds.length > 0"
                @click="goCreatePo()"
                style="display: none;"
                class="px-3 py-1.5 bg-emerald-600 text-white rounded text-xs font-semibold hover:bg-emerald-700 transition"
            >
                Buat PO Terpilih (<span x-text="selectedIds.length"></span>)
            </button>
            <a href="{{ route('purchasing.defecta.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
                + Ajukan Defecta Manual
            </a>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 w-8 text-center">
                            @if($pendingDefectas->isNotEmpty())
                                <input type="checkbox" @change="toggleAll($event.target.checked)" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900" title="Pilih semua pending">
                            @endif
                        </th>
                        <th class="py-2.5 px-3">Produk Obat</th>
                        <th class="py-2.5 px-3 text-center">Stok Sisa</th>
                        <th class="py-2.5 px-3 text-center">Saran Pesan</th>
                        <th class="py-2.5 px-3 text-center">Jumlah Diajukan</th>
                        <th class="py-2.5 px-3">Supplier Rekomendasi (PBF)</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($defestas as $def)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 text-center">
                                @if($def->status === 'pending')
                                    <input type="checkbox" value="{{ $def->id }}" x-model.number="selectedIds" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-bold text-slate-900">
                                <div>{{ $def->product->name }}</div>
                                @if($def->notes)
                                    <div class="text-[11px] font-normal text-slate-400">{{ $def->notes }}</div>
                                @endif
                            </td>
                            @php
                                $curStock = (float) ($branchStocks[$def->product_id] ?? $def->product->total_stock);
                                $isLow = $curStock <= (float) $def->product->min_stock;
                            @endphp
                            <td class="py-2.5 px-3 text-center font-mono font-bold {{ $isLow ? 'text-rose-600' : 'text-emerald-700' }}">{{ rtrim(rtrim(number_format($curStock, 2, '.', ''), '0'), '.') }} {{ $def->product->baseUnit->code }}</td>
                            <td class="py-2.5 px-3 text-center font-mono">{{ $def->suggested_qty }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-900">{{ $def->requested_qty }}</td>
                            <td class="py-2.5 px-3">{{ $def->preferredSupplier?->name ?? 'Bebas / Pilih saat PO' }}</td>
                            <td class="py-2.5 px-3 text-center">
                                @if($def->status === 'ordered')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 uppercase">Sudah PO</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 uppercase">{{ $def->status }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($def->status === 'pending')
                                    <a href="{{ route('purchasing.defecta.to_order.create', ['ids' => $def->id]) }}" class="inline-block px-2.5 py-1 bg-emerald-600 text-white rounded text-[11px] font-semibold hover:bg-emerald-700 transition">
                                        Buat PO
                                    </a>
                                @else
                                    <a href="{{ route('purchasing.orders') }}" class="text-[11px] font-semibold text-slate-500 hover:text-slate-900 underline">
                                        Lihat PO
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">Semua stok obat dalam kondisi aman di atas batas minimum.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($defestas->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $defestas->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
