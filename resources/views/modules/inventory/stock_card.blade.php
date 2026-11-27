@extends('layouts.app')

@section('title', 'Kartu Stok Mutasi Persediaan')

@section('content')
<div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Kartu Stok Mutasi Persediaan</h1>
            <p class="text-xs text-slate-500">Pencatatan mutasi kuantitas masuk, keluar, sisa saldo, nomor batch, dan dokumen referensi.</p>
        </div>
    </div>

    <!-- Filter Produk -->
    <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('inventory.stock_card') }}" class="flex items-center space-x-3 text-xs">
            <label for="prod_select" class="font-semibold text-slate-700">Pilih Obat:</label>
            <select id="prod_select" name="product_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded border border-slate-300 text-xs">
                <option value="">-- Semua Mutasi Produk --</option>
                @foreach($products as $pr)
                    <option value="{{ $pr->id }}" {{ request('product_id') == $pr->id ? 'selected' : '' }}>{{ $pr->name }} ({{ $pr->code }})</option>
                @endforeach
            </select>
        </form>
    </div>

    <!-- Ledger Table -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Tanggal & Waktu</th>
                        <th class="py-2.5 px-3">Produk & Satuan</th>
                        <th class="py-2.5 px-3">Batch</th>
                        <th class="py-2.5 px-3">Jenis Mutasi</th>
                        <th class="py-2.5 px-3 text-right">Masuk (+)</th>
                        <th class="py-2.5 px-3 text-right">Keluar (-)</th>
                        <th class="py-2.5 px-3 text-right">Saldo Akhir</th>
                        <th class="py-2.5 px-3">Keterangan / Referensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($movements as $m)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $m->product->name }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $m->batch?->batch_number ?? '-' }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono uppercase bg-slate-100 text-slate-700">
                                    {{ $m->movement_type }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-emerald-700 font-semibold">
                                {{ $m->quantity_in > 0 ? '+' . $m->quantity_in : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-rose-700 font-semibold">
                                {{ $m->quantity_out > 0 ? '-' . $m->quantity_out : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">{{ $m->after_stock }}</td>
                            <td class="py-2.5 px-3 text-slate-500">{{ $m->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">Belum ada histori pergerakan stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($movements->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $movements->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
