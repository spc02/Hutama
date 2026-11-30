@extends('layouts.app')
@section('title', 'Master Produk - Produk Konsinyasi')
@section('content')
<div class="space-y-4">
    <div>
        <h1 class="text-lg font-bold text-slate-900">Produk Konsinyasi (Titip Jual)</h1>
        <p class="text-xs text-slate-500">Daftar produk konsinyasi/titipan supplier beserta sisa stok aktif di cabang.</p>
    </div>
    <form method="POST" action="{{ route('products.consignment.toggle') }}" class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex flex-wrap items-end gap-3 text-xs">
        @csrf
        <input type="hidden" name="is_consignment" value="1">
        <div class="flex-1 min-w-[220px]">
            <label class="block font-semibold text-slate-600 mb-1">Tandai Produk Sebagai Konsinyasi</label>
            <select name="product_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Produk --</option>
                @foreach($allProducts as $ap)
                    <option value="{{ $ap->id }}">{{ $ap->name }} ({{ $ap->code }})</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">+ Tambah ke Konsinyasi</button>
    </form>
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-left text-xs border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                <tr>
                    <th class="py-2.5 px-3">Produk</th>
                    <th class="py-2.5 px-3 text-center">Stok Aktif</th>
                    <th class="py-2.5 px-3 text-right">Harga Beli</th>
                    <th class="py-2.5 px-3 text-right">Harga Jual</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($consignmentProducts as $cp)
                    <tr>
                        <td class="py-2.5 px-3 font-bold text-slate-900">{{ $cp->name }}</td>
                        <td class="py-2.5 px-3 text-center font-mono font-bold">{{ number_format($cp->total_stock, 0) }} {{ $cp->baseUnit->code ?? '' }}</td>
                        <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($cp->buy_price, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($cp->sell_price, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right">
                            <form method="POST" action="{{ route('products.consignment.toggle') }}" class="inline">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $cp->id }}">
                                <input type="hidden" name="is_consignment" value="0">
                                <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50 text-[11px] font-semibold">Hapus dari Konsinyasi</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada produk konsinyasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
