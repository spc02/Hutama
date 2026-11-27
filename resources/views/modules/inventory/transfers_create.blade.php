@extends('layouts.app')

@section('title', 'Buat Transfer Stok Antar-Cabang')

@section('content')
<div class="max-w-4xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('inventory.transfers') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Mutasi Transfer Stok
        </a>
        <h1 class="text-lg font-bold text-slate-900">Form Pengiriman Transfer Stok Antar-Cabang</h1>
        <p class="text-xs text-slate-500">Pilih cabang tujuan dan batch obat yang akan dikirim dari cabang aktif.</p>
    </div>

    <form action="{{ route('inventory.transfers.store') }}" method="POST" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 shadow-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Cabang Tujuan <span class="text-rose-500">*</span></label>
                <select name="to_branch_id" required class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    <option value="">-- Pilih Cabang Penerima --</option>
                    @foreach($otherBranches as $ob)
                        <option value="{{ $ob->id }}">{{ $ob->name }} ({{ $ob->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Transfer <span class="text-rose-500">*</span></label>
                <input type="date" name="transfer_date" value="{{ date('Y-m-d') }}" required
                    class="w-full px-3 py-2 rounded-md border border-slate-300 font-mono focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Batch Obat yang Ditransfer (Cabang Ini):</label>
            <div class="grid grid-cols-12 gap-2 text-xs">
                <div class="col-span-8">
                    <select id="transferBatchSelect" class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white">
                        <option value="">-- Pilih Obat &amp; Batch Tersedia --</option>
                        @foreach($availableBatches as $b)
                            <option value="{{ $b->id }}" data-name="{{ $b->product->name }}" data-unit="{{ $b->product->baseUnit->code }}" data-stock="{{ $b->current_stock }}" data-batch="{{ $b->batch_number }}">
                                {{ $b->product->name }} | Batch: {{ $b->batch_number }} | Tersedia: {{ $b->current_stock }} {{ $b->product->baseUnit->code }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-2">
                    <input type="number" id="transferQtyInput" min="1" step="1" placeholder="Qty" class="w-full px-3 py-2 rounded-md border border-slate-300 font-mono">
                </div>
                <div class="col-span-2">
                    <button type="button" onclick="addTransferItem()" class="w-full py-2 rounded-md bg-slate-800 text-white font-semibold text-xs hover:bg-slate-700">
                        + Tambah
                    </button>
                </div>
            </div>
        </div>

        <div class="border border-slate-200 rounded-lg overflow-hidden">
            <table class="w-full text-xs text-left" id="tableTransferItems">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold text-[11px]">
                    <tr>
                        <th class="py-2 px-3">Obat</th>
                        <th class="py-2 px-3">Batch</th>
                        <th class="py-2 px-3 text-right">Jumlah</th>
                        <th class="py-2 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="transferItemsBody" class="divide-y divide-slate-100">
                    <tr id="emptyTransferRow">
                        <td colspan="4" class="py-6 text-center text-slate-400">Belum ada item obat dipilih.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="hiddenTransferInputs"></div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pengiriman / Ekspedisi</label>
            <textarea name="notes" rows="2" placeholder="Contoh: Dikirim via kurir internal, perkiraan sampai sore ini."
                class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none"></textarea>
        </div>

        <div class="pt-3 border-t border-slate-200 flex justify-end space-x-2">
            <a href="{{ route('inventory.transfers') }}" class="px-4 py-2 rounded-md border border-slate-300 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                Batal
            </a>
            <button type="submit" id="btnSubmitTransfer" disabled
                class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 disabled:opacity-50">
                Kirim Transfer Stok
            </button>
        </div>
    </form>
</div>

<script>
    let transferList = [];

    function addTransferItem() {
        const select = document.getElementById('transferBatchSelect');
        const qtyInput = document.getElementById('transferQtyInput');

        const batchId = select.value;
        const qty = parseFloat(qtyInput.value);

        if (!batchId || isNaN(qty) || qty <= 0) {
            alert('Pilih batch obat dan masukkan kuantitas valid.');
            return;
        }

        const opt = select.options[select.selectedIndex];
        const maxStock = parseFloat(opt.dataset.stock);

        if (qty > maxStock) {
            alert('Kuantitas melebihi stok yang tersedia di cabang (' + maxStock + ').');
            return;
        }

        if (transferList.some(item => item.batchId === batchId)) {
            alert('Batch obat ini sudah ada di daftar.');
            return;
        }

        transferList.push({
            batchId: batchId,
            name: opt.dataset.name,
            batch: opt.dataset.batch,
            unit: opt.dataset.unit,
            qty: qty
        });

        qtyInput.value = '';
        renderTransferItems();
    }

    function removeTransferItem(index) {
        transferList.splice(index, 1);
        renderTransferItems();
    }

    function renderTransferItems() {
        const tbody = document.getElementById('transferItemsBody');
        const hiddenDiv = document.getElementById('hiddenTransferInputs');
        const btnSubmit = document.getElementById('btnSubmitTransfer');

        if (transferList.length === 0) {
            tbody.innerHTML = '<tr id="emptyTransferRow"><td colspan="4" class="py-6 text-center text-slate-400">Belum ada item obat dipilih.</td></tr>';
            hiddenDiv.innerHTML = '';
            btnSubmit.disabled = true;
            return;
        }

        let html = '';
        let inputsHtml = '';

        transferList.forEach((item, index) => {
            html += `
                <tr class="hover:bg-slate-50">
                    <td class="py-2 px-3 font-medium text-slate-800">${item.name}</td>
                    <td class="py-2 px-3 font-mono text-slate-600">${item.batch}</td>
                    <td class="py-2 px-3 font-mono font-bold text-slate-900 text-right">${item.qty} ${item.unit}</td>
                    <td class="py-2 px-3 text-center">
                        <button type="button" onclick="removeTransferItem(${index})" class="text-rose-600 hover:text-rose-800 font-bold">&times;</button>
                    </td>
                </tr>
            `;

            inputsHtml += `
                <input type="hidden" name="items[${index}][product_batch_id]" value="${item.batchId}">
                <input type="hidden" name="items[${index}][quantity]" value="${item.qty}">
            `;
        });

        tbody.innerHTML = html;
        hiddenDiv.innerHTML = inputsHtml;
        btnSubmit.disabled = false;
    }
</script>
@endsection
