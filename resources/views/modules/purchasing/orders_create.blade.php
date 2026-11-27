@extends('layouts.app')

@section('title', 'Buat Surat Pesanan (PO)')

@section('content')
<div x-data="{
    productsList: {{ Js::from($products->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'buy_price' => (float)$p->buy_price, 'unit' => $p->baseUnit?->name ?? 'Pcs'])) }},
    items: [
        {
            product_id: '{{ $products->first()?->id ?? 1 }}',
            quantity: 10,
            buy_price: {{ (float)($products->first()?->buy_price ?? 10000) }}
        }
    ],
    addItem() {
        const first = this.productsList[0] || {};
        this.items.push({
            product_id: first.id || '',
            quantity: 10,
            buy_price: first.buy_price || 0
        });
    },
    removeItem(idx) {
        if (this.items.length > 1) {
            this.items.splice(idx, 1);
        } else {
            alert('Minimal harus ada 1 item pesanan.');
        }
    },
    onProductChange(idx) {
        const pId = this.items[idx].product_id;
        const found = this.productsList.find(p => p.id == pId);
        if (found) {
            this.items[idx].buy_price = found.buy_price;
        }
    },
    formatRupiah(num) {
        return new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
    },
    get grandTotal() {
        return this.items.reduce((sum, item) => sum + ((parseFloat(item.quantity) || 0) * (parseFloat(item.buy_price) || 0)), 0);
    }
}" class="max-w-5xl space-y-4">

    <div class="space-y-1">
        <a href="{{ route('purchasing.orders') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Surat Pesanan (PO)
        </a>
        <h1 class="text-lg font-bold text-slate-900">Terbitkan Surat Pesanan (PO) Baru</h1>
        <p class="text-xs text-slate-500">Penerbitan Surat Pesanan (PO) resmi multi-item kepada Pedagang Besar Farmasi (PBF).</p>
    </div>

    <form method="POST" action="{{ route('purchasing.orders.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 p-3.5 rounded-lg border border-slate-200">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Supplier Tujuan (PBF) <span class="text-rose-500">*</span></label>
                <select name="supplier_id" required class="w-full px-3 py-2 bg-white border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    <option value="">-- Pilih Distributor PBF --</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Pesan <span class="text-rose-500">*</span></label>
                <input type="date" name="order_date" value="{{ old('order_date', date('Y-m-d')) }}" required class="w-full px-3 py-2 bg-white border border-slate-300 rounded-md font-mono focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>
        </div>

        <div class="border border-slate-200 rounded-lg overflow-hidden">
            <div class="bg-slate-100 px-3 py-2 border-b border-slate-200 flex items-center justify-between">
                <span class="font-bold text-slate-800">Item Obat Yang Dipesan</span>
                <button type="button" @click="addItem()" class="px-2.5 py-1 bg-emerald-600 text-white rounded text-[11px] font-semibold hover:bg-emerald-700 transition">
                    + Tambah Baris Obat
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-[11px]">
                        <tr>
                            <th class="py-2 px-2.5 w-8 text-center">#</th>
                            <th class="py-2 px-2.5">Obat <span class="text-rose-500">*</span></th>
                            <th class="py-2 px-2.5 w-28">Kuantitas <span class="text-rose-500">*</span></th>
                            <th class="py-2 px-2.5 w-36">Harga Beli Est. (Rp) <span class="text-rose-500">*</span></th>
                            <th class="py-2 px-2.5 w-36 text-right">Subtotal</th>
                            <th class="py-2 px-2 text-center w-12">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <template x-for="(item, index) in items" :key="index">
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-2 px-2.5 text-center font-mono text-slate-400" x-text="index + 1"></td>
                                <td class="py-2 px-2.5">
                                    <select :name="'items[' + index + '][product_id]'" x-model="item.product_id" @change="onProductChange(index)" required class="w-full px-2 py-1.5 bg-white border border-slate-300 rounded text-xs">
                                        <template x-for="p in productsList" :key="p.id">
                                            <option :value="p.id" x-text="p.name + ' (' + p.unit + ')'"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="py-2 px-2.5">
                                    <input type="number" step="1" min="1" :name="'items[' + index + '][quantity]'" x-model.number="item.quantity" required class="w-full px-2 py-1.5 bg-white border border-slate-300 rounded font-mono text-xs">
                                </td>
                                <td class="py-2 px-2.5">
                                    <input type="number" step="100" min="0" :name="'items[' + index + '][buy_price]'" x-model.number="item.buy_price" required class="w-full px-2 py-1.5 bg-white border border-slate-300 rounded font-mono text-xs">
                                </td>
                                <td class="py-2 px-2.5 text-right font-mono font-bold text-slate-800">
                                    Rp <span x-text="formatRupiah((item.quantity || 0) * (item.buy_price || 0))"></span>
                                </td>
                                <td class="py-2 px-2 text-center">
                                    <button type="button" @click="removeItem(index)" class="text-rose-600 hover:text-rose-800 font-bold">&times;</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="bg-slate-50 px-4 py-2 border-t border-slate-200 flex items-center justify-between">
                <span class="text-xs text-slate-500">Total Item: <strong class="text-slate-800" x-text="items.length"></strong> jenis obat</span>
                <div class="text-right">
                    <span class="text-xs text-slate-500 mr-2">Estimasi Total PO:</span>
                    <span class="font-mono text-sm font-bold text-slate-900">Rp <span x-text="formatRupiah(grandTotal)"></span></span>
                </div>
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Catatan Tambahan SP</label>
            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Catatan pengiriman darurat / reguler..." class="w-full px-3 py-2 bg-white border border-slate-300 rounded-md">
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('purchasing.orders') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Terbitkan PO</button>
        </div>
    </form>
</div>
@endsection
