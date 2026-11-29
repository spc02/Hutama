@extends('layouts.app')

@section('title', 'Input Retur Penjualan Pasien')

@section('content')
<div class="max-w-4xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('sales.returns') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Retur Penjualan
        </a>
        <h1 class="text-lg font-bold text-slate-900">Form Retur Penjualan Obat Pasien</h1>
        <p class="text-xs text-slate-500">Pilih transaksi struk asli, tentukan jumlah retur, dan metode pengembalian dana.</p>
    </div>

    <form action="{{ route('sales.returns.store') }}" method="POST" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 shadow-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Pilih Transaksi Faktur Asli <span class="text-rose-500">*</span></label>
                <select id="selectSaleInvoice" name="sale_id" required onchange="loadSaleItems(this)"
                    class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    <option value="">-- Pilih Faktur Penjualan --</option>
                    @foreach($sales as $s)
                        <option value="{{ $s->id }}" data-items="{{ json_encode($s->items->map(fn($it) => [
                            'id' => $it->id,
                            'product_id' => $it->product_id,
                            'product_name' => $it->product->name,
                            'unit' => $it->product->baseUnit?->code ?? 'Pcs',
                            'qty' => $it->quantity,
                            'price' => $it->unit_price
                        ])) }}">
                            {{ $s->invoice_number }} - {{ $s->customer?->name ?? 'Umum' }} (Rp {{ number_format($s->grand_total, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Bentuk Pengembalian / Kompensasi <span class="text-rose-500">*</span></label>
                <select id="compensationTypeSelect" name="compensation_type" required onchange="toggleRefundMethod(this.value)"
                    class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    <option value="money">Pengembalian Uang (Refund Kas / Transfer)</option>
                    <option value="goods">Tukar Barang / Obat Pengganti (Tanpa Potong Kas)</option>
                </select>
            </div>

            <div id="refundMethodContainer">
                <label class="block font-semibold text-slate-700 mb-1">Metode Pengembalian Dana <span class="text-rose-500">*</span></label>
                <select name="refund_method" class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    <option value="cash">Tunai (Potong Kas Kasir Shift Ini)</option>
                    <option value="transfer">Transfer Bank</option>
                </select>
            </div>
        </div>

        <div id="exchangeNotesContainer" class="hidden">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Obat Pengganti / Tukar Barang</label>
            <input type="text" name="exchange_notes" placeholder="Contoh: Ditukar dengan Paracetamol Drop 1 botol / barang sejenis batch baru"
                class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Item Obat yang Diretur:</label>
            <div class="border border-slate-200 rounded-lg overflow-hidden">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold text-[11px]">
                        <tr>
                            <th class="py-2 px-3">Obat</th>
                            <th class="py-2 px-3 text-right">Beli</th>
                            <th class="py-2 px-3 text-right">Harga Satuan</th>
                            <th class="py-2 px-3 text-center" style="width: 130px;">Jumlah Retur</th>
                        </tr>
                    </thead>
                    <tbody id="saleItemsListBody" class="divide-y divide-slate-100">
                        <tr>
                            <td colspan="4" class="py-6 text-center text-slate-400">Pilih faktur di atas terlebih dahulu.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Retur <span class="text-rose-500">*</span></label>
            <input type="text" name="reason" placeholder="Contoh: Pasien salah beli / kemasan tersegel rusak / alergi obat" required
                class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>

        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-xs text-slate-600">
            <span class="font-bold text-slate-800">Dampak Otomatis Sistem:</span>
            Stok obat akan otomatis bertambah kembali ke batch terkait dan jurnal akuntansi pembalik otomatis diposting seimbang.
        </div>

        <div class="pt-3 border-t border-slate-200 flex justify-end space-x-2">
            <a href="{{ route('sales.returns') }}" class="px-4 py-2 rounded-md border border-slate-300 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                Batal
            </a>
            <button type="submit" id="btnSubmitSaleReturn" disabled
                class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 disabled:opacity-50">
                Simpan Retur Penjualan
            </button>
        </div>
    </form>
</div>

<script>
    function toggleRefundMethod(type) {
        const refundContainer = document.getElementById('refundMethodContainer');
        const exchangeContainer = document.getElementById('exchangeNotesContainer');
        if (type === 'goods') {
            refundContainer.classList.add('hidden');
            exchangeContainer.classList.remove('hidden');
        } else {
            refundContainer.classList.remove('hidden');
            exchangeContainer.classList.add('hidden');
        }
    }

    function loadSaleItems(select) {
        const tbody = document.getElementById('saleItemsListBody');
        const btnSubmit = document.getElementById('btnSubmitSaleReturn');

        if (!select.value) {
            tbody.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-slate-400">Pilih faktur di atas terlebih dahulu.</td></tr>';
            btnSubmit.disabled = true;
            return;
        }

        const opt = select.options[select.selectedIndex];
        const items = JSON.parse(opt.dataset.items);

        let html = '';
        items.forEach((it, idx) => {
            html += `
                <tr class="hover:bg-slate-50">
                    <td class="py-2 px-3 font-medium text-slate-800">
                        ${it.product_name}
                        <input type="hidden" name="items[${idx}][sale_item_id]" value="${it.id}">
                        <input type="hidden" name="items[${idx}][refund_price]" value="${it.price}">
                    </td>
                    <td class="py-2 px-3 font-mono text-right text-slate-600">${it.qty} ${it.unit}</td>
                    <td class="py-2 px-3 font-mono text-right text-slate-900">Rp ${it.price.toLocaleString('id-ID')}</td>
                    <td class="py-2 px-3 text-center">
                        <input type="number" name="items[${idx}][quantity]" min="0" max="${it.qty}" step="1" value="0"
                            class="w-20 px-2 py-1 text-center font-mono font-bold rounded border border-slate-300 text-xs focus:ring-1 focus:ring-slate-900">
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        btnSubmit.disabled = false;
    }
</script>
@endsection
