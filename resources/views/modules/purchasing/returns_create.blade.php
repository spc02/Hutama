@extends('layouts.app')

@section('title', 'Input Retur Pembelian ke Supplier')

@section('content')
<div class="max-w-5xl space-y-4">
    <!-- Header -->
    <div class="space-y-1">
        <a href="{{ route('purchasing.returns') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Retur Pembelian
        </a>
        <h1 class="text-lg font-bold text-slate-900">Form Retur Pembelian ke Supplier / PBF</h1>
        <p class="text-xs text-slate-500">Pilih faktur pembelian PBF, periksa sisa stok batch yang masih tersedia, lalu masukkan jumlah yang diretur.</p>
    </div>

    <!-- Form Utama -->
    <form action="{{ route('purchasing.returns.store') }}" method="POST" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 shadow-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Pilih Faktur Pembelian PBF <span class="text-rose-500">*</span></label>
                <select id="selectPurchaseInvoice" name="purchase_invoice_id" required onchange="loadPurchaseItems(this)"
                    class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    <option value="">-- Pilih Faktur Pembelian --</option>
                    @foreach($invoices as $inv)
                        <option value="{{ $inv->id }}" data-items="{{ json_encode($inv->items->map(fn($it) => [
                            'id' => $it->id,
                            'product_id' => $it->product_id,
                            'product_name' => $it->product->name,
                            'batch_id' => $it->resolved_batch_id ?? '',
                            'batch_number' => $it->batch_number ?? '-',
                            'qty' => $it->quantity,
                            'available_stock' => $it->available_stock ?? 0,
                            'buy_price' => $it->buy_price
                        ])) }}">
                            {{ $inv->invoice_number }} - {{ $inv->supplier->name }} (Hutang: Rp {{ number_format($inv->balance_due, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Retur <span class="text-rose-500">*</span></label>
                <input type="date" name="return_date" value="{{ date('Y-m-d') }}" required
                    class="w-full px-3 py-2 rounded-md border border-slate-300 font-mono focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>

            <div class="sm:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Bentuk Kompensasi dari PBF <span class="text-rose-500">*</span></label>
                    <select id="pbfCompensationType" name="compensation_type" required onchange="togglePbfCompensation(this.value)"
                        class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                        <option value="money">Potong Hutang / Pengembalian Uang Faktur</option>
                        <option value="goods">Tukar Barang Fisik / Obat Pengganti (Hutang Tetap)</option>
                    </select>
                </div>
                <div id="pbfExchangeNotesContainer" class="hidden">
                    <label class="block font-semibold text-slate-700 mb-1">Catatan Obat Pengganti PBF</label>
                    <input type="text" name="exchange_notes" placeholder="Contoh: Diganti produk sejenis batch baru langsung / CN barang"
                        class="w-full px-3 py-2 rounded-md border border-slate-300 focus:ring-1 focus:ring-slate-900 focus:outline-none">
                </div>
            </div>
        </div>

        <!-- Tabel Item -->
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Item Obat yang Dikembalikan ke PBF:</label>
            <div class="border border-slate-200 rounded-lg overflow-hidden">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold text-[11px] uppercase">
                        <tr>
                            <th class="py-2.5 px-3">Obat &amp; Batch</th>
                            <th class="py-2.5 px-3 text-right">Diterima</th>
                            <th class="py-2.5 px-3 text-center">Sisa Stok Sekarang</th>
                            <th class="py-2.5 px-3 text-right">Harga Beli</th>
                            <th class="py-2.5 px-3 text-center" style="width: 140px;">Jumlah Retur</th>
                        </tr>
                    </thead>
                    <tbody id="purchaseItemsListBody" class="divide-y divide-slate-100">
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400">Pilih faktur pembelian di atas terlebih dahulu.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Pengembalian ke PBF <span class="text-rose-500">*</span></label>
            <input type="text" name="reason" placeholder="Contoh: Kemasan obat basah/bocor saat diterima / ED kurang dari 6 bulan" required
                class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>

        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-xs text-slate-600">
            <span class="font-bold text-slate-800">Dampak Otomatis Sistem:</span>
            Stok obat di gudang cabang akan otomatis dipotong, saldo hutang dagang pada faktur akan berkurang, dan jurnal akuntansi (Debit: Hutang Usaha, Kredit: Persediaan Obat) akan otomatis tercatat seimbang.
        </div>

        <div class="pt-3 border-t border-slate-200 flex justify-end space-x-2">
            <a href="{{ route('purchasing.returns') }}" class="px-4 py-2 rounded-md border border-slate-300 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                Batal
            </a>
            <button type="submit" id="btnSubmitPurchaseReturn" disabled
                class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 disabled:opacity-50 transition">
                Simpan Retur Pembelian
            </button>
        </div>
    </form>
</div>

<script>
    function togglePbfCompensation(type) {
        const notesContainer = document.getElementById('pbfExchangeNotesContainer');
        if (type === 'goods') {
            notesContainer.classList.remove('hidden');
        } else {
            notesContainer.classList.add('hidden');
        }
    }

    function loadPurchaseItems(select) {
        const tbody = document.getElementById('purchaseItemsListBody');
        const btnSubmit = document.getElementById('btnSubmitPurchaseReturn');

        if (!select.value) {
            tbody.innerHTML = '<tr><td colspan="5" class="py-6 text-center text-slate-400">Pilih faktur pembelian di atas terlebih dahulu.</td></tr>';
            btnSubmit.disabled = true;
            return;
        }

        const opt = select.options[select.selectedIndex];
        const items = JSON.parse(opt.dataset.items);

        let html = '';
        items.forEach((it, idx) => {
            const avail = Number(it.available_stock || 0);
            const maxReturn = Math.min(Number(it.qty || 0), avail);
            const stockBadge = avail > 0
                ? `<span class="inline-block px-2.5 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono font-bold">${avail}</span>`
                : `<span class="inline-block px-2.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 font-mono font-bold">Habis (0)</span>`;

            html += `
                <tr class="hover:bg-slate-50">
                    <td class="py-2.5 px-3">
                        <div class="font-semibold text-slate-900">${it.product_name}</div>
                        <div class="text-[11px] text-slate-400 font-mono">Batch: ${it.batch_number}</div>
                        <input type="hidden" name="items[${idx}][product_id]" value="${it.product_id}">
                        <input type="hidden" name="items[${idx}][product_batch_id]" value="${it.batch_id ?? ''}">
                        <input type="hidden" name="items[${idx}][batch_number]" value="${it.batch_number ?? ''}">
                        <input type="hidden" name="items[${idx}][buy_price]" value="${it.buy_price}">
                    </td>
                    <td class="py-2.5 px-3 font-mono text-right text-slate-500">${it.qty}</td>
                    <td class="py-2.5 px-3 text-center">${stockBadge}</td>
                    <td class="py-2.5 px-3 font-mono text-right text-slate-900">Rp ${it.buy_price.toLocaleString('id-ID')}</td>
                    <td class="py-2.5 px-3 text-center">
                        <input type="number" name="items[${idx}][quantity]" min="0" max="${maxReturn}" step="1" value="0" ${maxReturn <= 0 ? 'readonly' : ''}
                            class="w-24 px-2 py-1 text-center font-mono font-bold rounded border border-slate-300 text-xs focus:ring-1 focus:ring-slate-900 ${maxReturn <= 0 ? 'bg-slate-100 text-slate-400' : 'bg-white'}">
                        <div class="text-[10px] text-slate-500 font-mono mt-0.5">Maks: ${maxReturn}</div>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        btnSubmit.disabled = false;
    }
</script>
@endsection
