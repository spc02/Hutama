@extends('layouts.app')

@section('title', 'Ajukan Kebutuhan Obat ke Buku Defecta')

@section('content')
@php
    $productsPayload = $products->map(fn ($p) => [
        'id' => (string) $p->id,
        'code' => (string) $p->code,
        'name' => $p->name,
        'stock' => (float) $p->total_stock,
        'unit' => $p->baseUnit?->code ?? $p->baseUnit?->name ?? 'Pcs',
        'min_stock' => (float) $p->min_stock,
    ])->values();
@endphp

<div x-data="{
    products: {{ Js::from($productsPayload) }},
    uidCounter: 1,
    defaultSupplierId: '',
    defaultNotes: '',
    items: [
        { uid: 1, product_id: '', search: '', dropdownOpen: false, requested_qty: 10, preferred_supplier_id: '', notes: '' }
    ],
    addRow() {
        this.uidCounter++;
        this.items.push({
            uid: this.uidCounter,
            product_id: '',
            search: '',
            dropdownOpen: false,
            requested_qty: 10,
            preferred_supplier_id: this.defaultSupplierId,
            notes: ''
        });
    },
    removeRow(index) {
        if (this.items.length > 1) {
            this.items.splice(index, 1);
        } else {
            alert('Minimal harus ada 1 item obat.');
        }
    },
    filterProducts(q) {
        const needle = (q || '').toLowerCase().trim();
        if (!needle) return this.products.slice(0, 30);
        return this.products.filter(p =>
            p.name.toLowerCase().includes(needle) || p.code.toLowerCase().includes(needle)
        ).slice(0, 30);
    },
    selectProduct(index, p) {
        this.items[index].product_id = p.id;
        this.items[index].search = p.name + ' (Stok: ' + p.stock + ' ' + p.unit + ')';
        this.items[index].dropdownOpen = false;
    },
    applyDefaultSupplier() {
        this.items.forEach(item => {
            item.preferred_supplier_id = this.defaultSupplierId;
        });
    }
}" class="max-w-6xl mx-auto space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1">
            <a href="{{ route('purchasing.defecta') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
                &larr; Kembali ke Buku Defecta
            </a>
            <h1 class="text-lg font-bold text-slate-900">Ajukan Kebutuhan Obat ke Buku Defecta (Multi-Item)</h1>
            <p class="text-xs text-slate-500">Tambahkan satu atau banyak item obat sekaligus dalam satu pengajuan defecta.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('purchasing.defecta.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-5 text-xs shadow-xs">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-lg border border-slate-200">
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="font-semibold text-slate-700">Supplier PBF Default (Opsional)</label>
                    <button type="button" @click="applyDefaultSupplier()" class="text-[11px] text-blue-600 font-semibold hover:underline cursor-pointer">
                        Terapkan ke semua baris
                    </button>
                </div>
                <select x-model="defaultSupplierId" class="w-full px-3 py-2 border border-slate-300 rounded-md bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                    <option value="">-- Bebas / Pilih per Baris --</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Catatan Umum (Opsional)</label>
                <input type="text" name="default_notes" x-model="defaultNotes"
                    placeholder="Misal: Persiapan permintaan resep poli anak..."
                    class="w-full px-3 py-2 border border-slate-300 rounded-md bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
            </div>
        </div>

        <div class="border border-slate-200 rounded-lg overflow-visible">
            <div class="bg-slate-100 px-4 py-2.5 border-b border-slate-200 rounded-t-lg flex items-center justify-between">
                <span class="font-bold text-slate-800">Daftar Obat yang Diajukan (<span x-text="items.length"></span> item)</span>
                <button type="button" @click="addRow()" class="px-3 py-1.5 bg-emerald-600 text-white rounded-md text-[11px] font-semibold hover:bg-emerald-700 transition cursor-pointer">
                    + Tambah Baris Obat
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-600">
                        <tr>
                            <th class="py-2.5 px-3 text-center w-10">#</th>
                            <th class="py-2.5 px-3" style="min-width: 280px;">Produk Obat <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-3 text-right w-28">Qty Diajukan <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-3" style="min-width: 200px;">Rekomendasi PBF</th>
                            <th class="py-2.5 px-3" style="min-width: 150px;">Catatan Baris</th>
                            <th class="py-2.5 px-2 text-center w-12">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <template x-for="(item, index) in items" :key="item.uid">
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-3 text-center font-mono text-slate-400 font-semibold" x-text="index + 1"></td>

                                <!-- Produk -->
                                <td class="py-2.5 px-3 relative" @click.away="item.dropdownOpen = false">
                                    <input type="hidden" :name="'items[' + index + '][product_id]'" :value="item.product_id" required>
                                    <input type="text" x-model="item.search"
                                        @focus="item.dropdownOpen = true"
                                        @input="item.dropdownOpen = true"
                                        placeholder="Ketik nama atau kode obat..."
                                        required
                                        class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-md text-xs">
                                    <div x-show="item.dropdownOpen" x-cloak
                                        class="absolute left-3 right-3 z-50 mt-1 bg-white border border-slate-200 rounded-lg shadow-xl max-h-60 overflow-y-auto">
                                        <template x-for="p in filterProducts(item.search)" :key="p.id">
                                            <button type="button" @click="selectProduct(index, p)"
                                                class="w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-100 flex items-center justify-between gap-2">
                                                <div>
                                                    <div class="font-semibold text-slate-800" x-text="p.name"></div>
                                                    <div class="text-[11px] text-slate-500 font-mono" x-text="p.code"></div>
                                                </div>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold"
                                                    :class="p.stock <= p.min_stock ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700'"
                                                    x-text="'Stok: ' + p.stock + ' ' + p.unit"></span>
                                            </button>
                                        </template>
                                        <div x-show="filterProducts(item.search).length === 0" class="px-3 py-3 text-slate-400 italic text-center">
                                            Obat tidak ditemukan.
                                        </div>
                                    </div>
                                </td>

                                <!-- Qty -->
                                <td class="py-2.5 px-3">
                                    <input type="number" step="1" min="1" :name="'items[' + index + '][requested_qty]'"
                                        x-model.number="item.requested_qty" required
                                        class="w-full px-2.5 py-1.5 border border-slate-300 rounded-md font-mono text-right">
                                </td>

                                <!-- Supplier -->
                                <td class="py-2.5 px-3">
                                    <select :name="'items[' + index + '][preferred_supplier_id]'" x-model="item.preferred_supplier_id"
                                        class="w-full px-2.5 py-1.5 border border-slate-300 rounded-md bg-white">
                                        <option value="">-- Bebas / Otomatis --</option>
                                        @foreach($suppliers as $s)
                                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                </td>

                                <!-- Catatan -->
                                <td class="py-2.5 px-3">
                                    <input type="text" :name="'items[' + index + '][notes]'" x-model="item.notes"
                                        placeholder="Opsional"
                                        class="w-full px-2.5 py-1.5 border border-slate-300 rounded-md">
                                </td>

                                <!-- Aksi -->
                                <td class="py-2.5 px-2 text-center">
                                    <button type="button" @click="removeRow(index)"
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-md text-rose-600 hover:bg-rose-50 hover:text-rose-800 font-bold transition cursor-pointer"
                                        title="Hapus baris">&times;</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-wrap justify-between items-center gap-3 pt-3 border-t border-slate-200">
            <button type="button" @click="addRow()" class="px-3.5 py-2 border border-emerald-200 bg-emerald-50 text-emerald-700 rounded-md font-semibold hover:bg-emerald-100 transition cursor-pointer">
                + Tambah Item Lagi
            </button>
            <div class="flex gap-2">
                <a href="{{ route('purchasing.defecta') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
                <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800 cursor-pointer">
                    Simpan ke Buku Defecta
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
