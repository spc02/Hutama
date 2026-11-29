@extends('layouts.app')

@section('title', 'Buat Surat Pesanan (PO) dari Defecta')

@section('content')
@php
    $firstSupplierId = $defectas->first(fn($d) => $d->preferred_supplier_id)?->preferred_supplier_id ?? $suppliers->first()?->id ?? '';
    $poItemsInit = $defectas->map(fn($d) => [
        'id' => $d->id,
        'product_id' => $d->product_id,
        'product_name' => $d->product?->name ?? 'Produk',
        'unit_code' => $d->product?->baseUnit?->code ?? 'Pcs',
        'supplier_id' => (string) ($d->preferred_supplier_id ?: $firstSupplierId),
        'quantity' => (float) $d->requested_qty,
        'buy_price' => (float) ($d->product?->buy_price ?? 0),
    ])->values();
@endphp

<div x-data="{
        defaultSupplierId: '{{ $firstSupplierId }}',
        poItems: @js($poItemsInit),
        supplierPriceMap: @js($supplierPriceMap ?? []),
        getSupplierTier(productId, supplierId) {
            const prodMap = this.supplierPriceMap[productId] || {};
            return prodMap[supplierId]?.tier || '';
        },
        getSupplierPriceLabel(productId, supplierId) {
            const prodMap = this.supplierPriceMap[productId] || {};
            const info = prodMap[supplierId];
            if (!info) return '';
            const price = 'Rp ' + this.formatRupiah(info.price);
            if (info.tier === 'cheapest') return 'Termurah • ' + price;
            if (info.tier === 'expensive') return 'Termahal • ' + price;
            return price;
        },
        applyAllSupplier() {
            if (!this.defaultSupplierId) return;
            this.poItems.forEach(item => {
                item.supplier_id = String(this.defaultSupplierId);
            });
        },
        get uniqueSupplierCount() {
            const set = new Set(this.poItems.map(i => String(i.supplier_id || '')).filter(Boolean));
            return set.size;
        },
        formatRupiah(num) {
            return new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
        },
        get poGrandTotal() {
            return this.poItems.reduce((sum, item) => sum + ((parseFloat(item.quantity) || 0) * (parseFloat(item.buy_price) || 0)), 0);
        }
    }" class="max-w-5xl space-y-4">

    <div class="space-y-1">
        <a href="{{ route('purchasing.defecta') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Buku Defecta
        </a>
        <h1 class="text-lg font-bold text-slate-900">Buat Surat Pesanan (PO) dari Defecta</h1>
        <p class="text-xs text-slate-500">Jika item memiliki PT/PBF berbeda, sistem otomatis memecahnya menjadi Surat Pesanan (PO) terpisah per supplier.</p>
    </div>

    <form method="POST" action="{{ route('purchasing.defecta.to_order') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <template x-for="item in poItems" :key="'id-' + item.id">
            <input type="hidden" name="defecta_ids[]" :value="item.id">
        </template>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-50 p-3.5 rounded-lg border border-slate-200">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-slate-700">Samakan Supplier (Opsional)</label>
                    <button type="button" @click="applyAllSupplier()" class="text-[11px] text-blue-600 font-semibold hover:underline cursor-pointer">
                        Terapkan semua
                    </button>
                </div>
                <select name="supplier_id" x-model="defaultSupplierId" class="w-full px-3 py-2 border border-slate-300 rounded-md bg-white">
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}"
                            :data-price-tier="poItems.length === 1 ? getSupplierTier(poItems[0].product_id, '{{ $s->id }}') : ''"
                            :data-price-label="poItems.length === 1 ? getSupplierPriceLabel(poItems[0].product_id, '{{ $s->id }}') : ''">
                            {{ $s->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Pesan <span class="text-rose-500">*</span></label>
                <input type="date" name="order_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border border-slate-300 rounded-md font-mono bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Estimasi Tiba</label>
                <input type="date" name="expected_delivery_date" class="w-full px-3 py-2 border border-slate-300 rounded-md font-mono bg-white">
            </div>
        </div>

        <div class="px-3 py-2 rounded-md border text-[11px] font-semibold"
            :class="uniqueSupplierCount > 1 ? 'bg-indigo-50 border-indigo-200 text-indigo-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800'">
            Akan diterbitkan <span x-text="uniqueSupplierCount || 1"></span> Surat Pesanan (PO) terpisah berdasarkan Supplier / PBF yang dipilih di bawah.
        </div>

        <div class="border border-slate-200 rounded-lg overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-600">
                    <tr>
                        <th class="py-2.5 px-3">Produk Obat</th>
                        <th class="py-2.5 px-3 min-w-[200px]">Supplier / PBF <span class="text-rose-500">*</span></th>
                        <th class="py-2.5 px-3 text-center w-32">Qty Pesan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(item, idx) in poItems" :key="item.id">
                        <tr>
                            <td class="py-2.5 px-3">
                                <input type="hidden" :name="'items[' + idx + '][product_id]'" :value="item.product_id">
                                <div class="font-semibold text-slate-900" x-text="item.product_name"></div>
                                <div class="text-[11px] text-slate-400" x-text="'Satuan: ' + item.unit_code"></div>
                            </td>
                            <td class="py-2.5 px-3">
                                <select :name="'items[' + idx + '][supplier_id]'" x-model="item.supplier_id" required
                                    class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-xs">
                                    <option value="">-- Pilih PBF --</option>
                                    @foreach($suppliers as $s)
                                        <option value="{{ $s->id }}"
                                            :data-price-tier="getSupplierTier(item.product_id, '{{ $s->id }}')"
                                            :data-price-label="getSupplierPriceLabel(item.product_id, '{{ $s->id }}')">
                                            {{ $s->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <input type="number" step="1" min="1" :name="'items[' + idx + '][quantity]'" x-model.number="item.quantity" required class="w-24 px-2 py-1 text-center font-mono border border-slate-300 rounded">
                                <input type="hidden" :name="'items[' + idx + '][buy_price]'" value="0">
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
            <div class="flex-1">
                <input type="text" name="notes" placeholder="Catatan PO (opsional)..." class="w-full px-3 py-2 border border-slate-300 rounded-md">
            </div>
            <div class="text-right text-xs text-slate-500">
                Surat Pesanan (PO) diterbitkan tanpa mencantumkan harga.
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('purchasing.defecta') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-emerald-600 text-white rounded-md font-semibold hover:bg-emerald-700 cursor-pointer">
                Terbitkan Surat Pesanan (PO)
            </button>
        </div>
    </form>
</div>
@endsection
