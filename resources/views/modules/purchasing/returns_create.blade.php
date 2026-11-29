@extends('layouts.app')

@section('title', 'Input Retur Pembelian ke Supplier')

@section('content')
@php
    $catalogProducts = $products->map(fn($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'unit' => $p->baseUnit?->code ?? 'PCS',
        'buy_price' => (float) $p->buy_price,
    ])->values();
@endphp

<div class="max-w-5xl space-y-4">
    <!-- Header -->
    <div class="space-y-1">
        <a href="{{ route('purchasing.returns') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Retur Pembelian
        </a>
        <h1 class="text-lg font-bold text-slate-900">Form Retur Pembelian ke Supplier / PBF</h1>
        <p class="text-xs text-slate-500">Pilih faktur pembelian PBF, centang item yang diretur secara fleksibel, lalu pilih potong hutang atau tukar barang pengganti.</p>
    </div>

    <!-- Step Indicator -->
    <div class="flex items-center gap-2 text-xs">
        <span id="pbfBadgeStep1" class="px-3 py-1 rounded-full font-bold bg-slate-900 text-white">1. Pilih Faktur &amp; Barang Retur</span>
        <span class="text-slate-400">&rarr;</span>
        <span id="pbfBadgeStep2" class="px-3 py-1 rounded-full font-semibold bg-slate-200 text-slate-600">2. Input Barang Pengganti PBF &amp; Selisih</span>
    </div>

    <!-- Form Utama -->
    <form action="{{ route('purchasing.returns.store') }}" method="POST" id="purchaseReturnForm" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 shadow-xs">
        @csrf

        <!-- STEP 1 -->
        <div id="pbfStep1Panel" class="space-y-4">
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
                                'qty' => (float) $it->quantity,
                                'available_stock' => (float) ($it->available_stock ?? 0),
                                'buy_price' => (float) $it->buy_price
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
            </div>

            <!-- Tabel Item -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-slate-700">Centang &amp; Isi Jumlah Item yang Dikembalikan ke PBF:</label>
                    <span class="text-xs font-bold text-slate-800">Total Nilai Retur: <span id="lblPbfReturnTotal" class="font-mono text-rose-700">Rp 0</span></span>
                </div>
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold text-[11px] uppercase">
                            <tr>
                                <th class="py-2.5 px-3 w-10 text-center">Pilih</th>
                                <th class="py-2.5 px-3">Obat &amp; Batch</th>
                                <th class="py-2.5 px-3 text-right">Diterima</th>
                                <th class="py-2.5 px-3 text-center">Sisa Stok</th>
                                <th class="py-2.5 px-3 text-right">Harga Beli</th>
                                <th class="py-2.5 px-3 text-center" style="width: 120px;">Qty Retur</th>
                                <th class="py-2.5 px-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="purchaseItemsListBody" class="divide-y divide-slate-100">
                            <tr>
                                <td colspan="7" class="py-6 text-center text-slate-400">Pilih faktur pembelian di atas terlebih dahulu.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Pengembalian ke PBF <span class="text-rose-500">*</span></label>
                <input type="text" name="reason" id="pbfReturnReason" placeholder="Contoh: Kemasan obat basah/bocor saat diterima / ED kurang dari 6 bulan" required
                    class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>

            <!-- Pilihan Bentuk Kompensasi (Jelas & Terlihat sebelum Simpan) -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700">Pilih Bentuk Pengembalian / Kompensasi dari PBF <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-slate-300 bg-slate-50 cursor-pointer hover:border-slate-900">
                        <input type="radio" name="compensation_type" value="money" checked onchange="onPbfCompensationChange('money')" class="mt-0.5 cursor-pointer">
                        <div>
                            <div class="font-bold text-slate-900">Potong Hutang / Pengembalian Uang</div>
                            <div class="text-[11px] text-slate-500">Saldo hutang faktur PBF otomatis dikurangi senilai barang yang diretur.</div>
                        </div>
                    </label>
                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-emerald-300 bg-emerald-50 cursor-pointer hover:border-emerald-700">
                        <input type="radio" name="compensation_type" value="goods" onchange="onPbfCompensationChange('goods')" class="mt-0.5 cursor-pointer">
                        <div>
                            <div class="font-bold text-emerald-900">Tukar Barang / Obat Pengganti (Lanjut Step 2)</div>
                            <div class="text-[11px] text-emerald-700">Pilih barang pengganti dari PBF, stok otomatis masuk gudang &amp; hitung selisih harga.</div>
                        </div>
                    </label>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end space-x-2">
                <a href="{{ route('purchasing.returns') }}" class="px-4 py-2 rounded-md border border-slate-300 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                    Batal
                </a>
                <button type="button" id="btnPbfNext" onclick="goToPbfStep2()" disabled
                    class="hidden px-5 py-2 rounded-md bg-emerald-600 text-white font-semibold text-xs hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                    Lanjut: Input Barang Pengganti &rarr;
                </button>
                <button type="submit" id="btnSubmitPurchaseReturn" disabled
                    class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 disabled:opacity-50 transition cursor-pointer">
                    Simpan Retur Pembelian
                </button>
            </div>
        </div>

        <!-- STEP 2: BARANG PENGGANTI DARI PBF -->
        <div id="pbfStep2Panel" class="hidden space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-emerald-50 border border-emerald-200 rounded-lg p-3 text-xs">
                <div>
                    <span class="font-bold text-emerald-900">Input Barang Pengganti dari PBF</span>
                    <p class="text-[11px] text-emerald-700">Stok pengganti akan langsung masuk ke batch gudang dan selisih harga otomatis menyesuaikan hutang faktur.</p>
                </div>
                <button type="button" onclick="addPbfRepRow()" class="px-3 py-1.5 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">
                    + Tambah Barang Pengganti
                </button>
            </div>

            <div class="border border-slate-200 rounded-lg overflow-hidden">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold text-[11px]">
                        <tr>
                            <th class="py-2 px-3">Produk Pengganti</th>
                            <th class="py-2 px-2 w-28">No. Batch</th>
                            <th class="py-2 px-2 w-32">Expired Date</th>
                            <th class="py-2 px-2 w-20 text-center">Qty</th>
                            <th class="py-2 px-2 w-28 text-right">Harga Beli</th>
                            <th class="py-2 px-3 w-32 text-right">Subtotal</th>
                            <th class="py-2 px-2 w-10 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="pbfReplacementBody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <!-- Kalkulator Perbandingan Harga PBF -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-lg border border-slate-200 bg-slate-50">
                    <div class="text-slate-500 text-[11px]">Nilai Barang Diretur ke PBF</div>
                    <div id="pbfCalcReturnTotal" class="font-mono font-bold text-base text-slate-900 mt-0.5">Rp 0</div>
                </div>
                <div class="p-3 rounded-lg border border-emerald-200 bg-emerald-50">
                    <div class="text-emerald-700 text-[11px]">Nilai Barang Pengganti Masuk</div>
                    <div id="pbfCalcRepTotal" class="font-mono font-bold text-base text-emerald-800 mt-0.5">Rp 0</div>
                </div>
                <div id="pbfCalcDiffBox" class="p-3 rounded-lg border border-slate-300 bg-white">
                    <div id="pbfCalcDiffLabel" class="text-slate-600 text-[11px] font-semibold">Penyesuaian Hutang PBF</div>
                    <div id="pbfCalcDiffValue" class="font-mono font-extrabold text-base text-slate-900 mt-0.5">Rp 0 (Imbang)</div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tukar Barang PBF (Opsional)</label>
                <input type="text" name="exchange_notes" placeholder="Contoh: Diganti fisik batch baru oleh sales PBF"
                    class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs">
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-between">
                <button type="button" onclick="backToPbfStep1()" class="px-4 py-2 rounded-md border border-slate-300 text-xs text-slate-700 hover:bg-slate-50 font-semibold cursor-pointer">
                    &larr; Kembali ke Step 1
                </button>
                <button type="submit" class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 cursor-pointer">
                    Simpan Retur &amp; Masukkan Stok Pengganti
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    const pbfCatalogProducts = @json($catalogProducts);
    let pbfReturnTotal = 0;
    let pbfRepIdx = 0;

    function formatRpPbf(num) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
    }

    function onPbfCompensationChange(type) {
        const btnNext = document.getElementById('btnPbfNext');
        const btnSubmit = document.getElementById('btnSubmitPurchaseReturn');
        if (type === 'goods') {
            btnNext.classList.remove('hidden');
            btnSubmit.classList.add('hidden');
        } else {
            btnNext.classList.add('hidden');
            btnSubmit.classList.remove('hidden');
        }
        recalcPbfReturnTotal();
    }

    document.getElementById('purchaseReturnForm').addEventListener('submit', function (e) {
        const selectedType = document.querySelector('input[name="compensation_type"]:checked')?.value || 'money';
        const step2Hidden = document.getElementById('pbfStep2Panel').classList.contains('hidden');
        if (selectedType === 'goods' && step2Hidden) {
            e.preventDefault();
            goToPbfStep2();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const selectedType = document.querySelector('input[name="compensation_type"]:checked')?.value || 'money';
        onPbfCompensationChange(selectedType);
    });

    function loadPurchaseItems(select) {
        const tbody = document.getElementById('purchaseItemsListBody');
        if (!select.value) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-6 text-center text-slate-400">Pilih faktur pembelian di atas terlebih dahulu.</td></tr>';
            recalcPbfReturnTotal();
            return;
        }

        const opt = select.options[select.selectedIndex];
        const items = JSON.parse(opt.getAttribute('data-items') || '[]');
        let html = '';

        items.forEach((item, idx) => {
            const maxRet = Math.min(item.qty, item.available_stock);
            html += `
                <tr class="hover:bg-slate-50">
                    <td class="py-2.5 px-3 text-center">
                        <input type="checkbox" id="chk_pbf_${idx}" onchange="togglePbfRow(${idx}, ${maxRet})" ${maxRet <= 0 ? 'disabled' : ''} class="rounded border-slate-300 cursor-pointer">
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800">${item.product_name}</div>
                        <div class="text-[11px] font-mono text-slate-500">Batch: ${item.batch_number}</div>
                        <input type="hidden" name="items[${idx}][product_id]" value="${item.product_id}">
                        <input type="hidden" name="items[${idx}][product_batch_id]" value="${item.batch_id}">
                        <input type="hidden" name="items[${idx}][batch_number]" value="${item.batch_number}">
                        <input type="hidden" name="items[${idx}][buy_price]" value="${item.buy_price}">
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono">${item.qty}</td>
                    <td class="py-2.5 px-3 text-center font-mono font-bold ${item.available_stock > 0 ? 'text-emerald-700' : 'text-rose-600'}">
                        ${item.available_stock}
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono">${formatRpPbf(item.buy_price)}</td>
                    <td class="py-2.5 px-3 text-center">
                        <input type="number" id="qty_pbf_${idx}" name="items[${idx}][quantity]" value="0" min="0" max="${maxRet}" step="1"
                            data-price="${item.buy_price}" oninput="onPbfQtyInput(${idx})" ${maxRet <= 0 ? 'readonly' : ''}
                            class="w-24 px-2 py-1 text-center font-mono border border-slate-300 rounded text-xs">
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800" id="sub_pbf_${idx}">Rp 0</td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        recalcPbfReturnTotal();
    }

    function togglePbfRow(idx, maxQty) {
        const chk = document.getElementById('chk_pbf_' + idx);
        const inp = document.getElementById('qty_pbf_' + idx);
        if (chk.checked && maxQty > 0) {
            if (parseFloat(inp.value || 0) <= 0) {
                inp.value = maxQty >= 1 ? 1 : maxQty;
            }
        } else {
            inp.value = 0;
        }
        recalcPbfReturnTotal();
    }

    function onPbfQtyInput(idx) {
        const chk = document.getElementById('chk_pbf_' + idx);
        const inp = document.getElementById('qty_pbf_' + idx);
        chk.checked = parseFloat(inp.value || 0) > 0;
        recalcPbfReturnTotal();
    }

    function recalcPbfReturnTotal() {
        let total = 0;
        document.querySelectorAll('[id^="qty_pbf_"]').forEach((inp) => {
            const idx = inp.id.replace('qty_pbf_', '');
            const qty = Math.max(0, parseFloat(inp.value || 0));
            const price = parseFloat(inp.getAttribute('data-price') || 0);
            const sub = qty * price;
            total += sub;
            const subEl = document.getElementById('sub_pbf_' + idx);
            if (subEl) subEl.textContent = formatRpPbf(sub);
        });

        pbfReturnTotal = total;
        document.getElementById('lblPbfReturnTotal').textContent = formatRpPbf(total);
        document.getElementById('btnSubmitPurchaseReturn').disabled = total <= 0;
        document.getElementById('btnPbfNext').disabled = total <= 0;
        recalcPbfRepDiff();
    }

    function goToPbfStep2() {
        if (pbfReturnTotal <= 0) {
            alert('Pilih minimal 1 barang yang akan diretur ke PBF terlebih dahulu.');
            return;
        }
        const reasonInput = document.getElementById('pbfReturnReason');
        if (!reasonInput.value.trim()) {
            reasonInput.focus();
            alert('Isi alasan pengembalian terlebih dahulu.');
            return;
        }
        document.getElementById('pbfStep1Panel').classList.add('hidden');
        document.getElementById('pbfStep2Panel').classList.remove('hidden');
        document.getElementById('pbfBadgeStep1').className = 'px-3 py-1 rounded-full font-semibold bg-emerald-100 text-emerald-800';
        document.getElementById('pbfBadgeStep2').className = 'px-3 py-1 rounded-full font-bold bg-slate-900 text-white';

        if (document.getElementById('pbfReplacementBody').children.length === 0) {
            addPbfRepRow();
        }
        recalcPbfRepDiff();
    }

    function backToPbfStep1() {
        document.getElementById('pbfStep2Panel').classList.add('hidden');
        document.getElementById('pbfStep1Panel').classList.remove('hidden');
        document.getElementById('pbfBadgeStep1').className = 'px-3 py-1 rounded-full font-bold bg-slate-900 text-white';
        document.getElementById('pbfBadgeStep2').className = 'px-3 py-1 rounded-full font-semibold bg-slate-200 text-slate-600';
    }

    function addPbfRepRow() {
        const tbody = document.getElementById('pbfReplacementBody');
        const idx = pbfRepIdx++;
        let optionsHtml = '<option value="">-- Pilih Produk Pengganti --</option>';
        pbfCatalogProducts.forEach((p) => {
            optionsHtml += `<option value="${p.id}" data-price="${p.buy_price}">${p.name} (${p.unit} | Beli: Rp ${new Intl.NumberFormat('id-ID').format(p.buy_price)})</option>`;
        });

        const defaultExp = new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);
        const tr = document.createElement('tr');
        tr.id = 'pbf_rep_row_' + idx;
        tr.innerHTML = `
            <td class="py-2 px-3">
                <select name="replacement_items[${idx}][product_id]" required onchange="onPbfRepProductChange(${idx}, this)"
                    class="w-full px-2 py-1.5 border border-slate-300 rounded bg-white text-xs">
                    ${optionsHtml}
                </select>
            </td>
            <td class="py-2 px-2">
                <input type="text" name="replacement_items[${idx}][batch_number]" placeholder="Auto"
                    class="w-full px-2 py-1.5 font-mono border border-slate-300 rounded text-xs">
            </td>
            <td class="py-2 px-2">
                <input type="date" name="replacement_items[${idx}][expired_date]" value="${defaultExp}"
                    class="w-full px-2 py-1.5 font-mono border border-slate-300 rounded text-xs">
            </td>
            <td class="py-2 px-2">
                <input type="number" id="pbf_rep_qty_${idx}" name="replacement_items[${idx}][quantity]" value="1" min="1" step="1" required
                    oninput="recalcPbfRepDiff()" class="w-full px-2 py-1.5 text-center font-mono border border-slate-300 rounded text-xs">
            </td>
            <td class="py-2 px-2">
                <input type="number" id="pbf_rep_price_${idx}" name="replacement_items[${idx}][buy_price]" value="0" min="0" step="1" required
                    oninput="recalcPbfRepDiff()" class="w-full px-2 py-1.5 text-right font-mono border border-slate-300 rounded text-xs">
            </td>
            <td class="py-2 px-3 text-right font-mono font-bold text-slate-900" id="pbf_rep_sub_${idx}">Rp 0</td>
            <td class="py-2 px-2 text-center">
                <button type="button" onclick="removePbfRepRow(${idx})" class="text-rose-600 hover:text-rose-800 font-bold">&times;</button>
            </td>
        `;
        tbody.appendChild(tr);
        recalcPbfRepDiff();
    }

    function onPbfRepProductChange(idx, sel) {
        const opt = sel.options[sel.selectedIndex];
        const price = parseFloat(opt?.getAttribute('data-price') || 0);
        document.getElementById('pbf_rep_price_' + idx).value = price;
        recalcPbfRepDiff();
    }

    function removePbfRepRow(idx) {
        const row = document.getElementById('pbf_rep_row_' + idx);
        if (row) row.remove();
        recalcPbfRepDiff();
    }

    function recalcPbfRepDiff() {
        let repTotal = 0;
        document.querySelectorAll('[id^="pbf_rep_row_"]').forEach((tr) => {
            const idx = tr.id.replace('pbf_rep_row_', '');
            const qty = Math.max(0, parseFloat(document.getElementById('pbf_rep_qty_' + idx)?.value || 0));
            const price = Math.max(0, parseFloat(document.getElementById('pbf_rep_price_' + idx)?.value || 0));
            const sub = qty * price;
            repTotal += sub;
            const subEl = document.getElementById('pbf_rep_sub_' + idx);
            if (subEl) subEl.textContent = formatRpPbf(sub);
        });

        document.getElementById('pbfCalcReturnTotal').textContent = formatRpPbf(pbfReturnTotal);
        document.getElementById('pbfCalcRepTotal').textContent = formatRpPbf(repTotal);

        const diff = repTotal - pbfReturnTotal;
        const label = document.getElementById('pbfCalcDiffLabel');
        const val = document.getElementById('pbfCalcDiffValue');
        const box = document.getElementById('pbfCalcDiffBox');

        if (Math.abs(diff) < 1) {
            label.textContent = 'Penyesuaian Hutang PBF';
            val.textContent = 'Rp 0 (Imbang)';
            val.className = 'font-mono font-extrabold text-base text-emerald-700 mt-0.5';
            box.className = 'p-3 rounded-lg border border-emerald-300 bg-emerald-50';
        } else if (diff > 0) {
            label.textContent = 'Hutang PBF Bertambah';
            val.textContent = '+ ' + formatRpPbf(diff);
            val.className = 'font-mono font-extrabold text-base text-amber-800 mt-0.5';
            box.className = 'p-3 rounded-lg border border-amber-300 bg-amber-50';
        } else {
            label.textContent = 'Hutang PBF Berkurang';
            val.textContent = '- ' + formatRpPbf(Math.abs(diff));
            val.className = 'font-mono font-extrabold text-base text-rose-700 mt-0.5';
            box.className = 'p-3 rounded-lg border border-rose-300 bg-rose-50';
        }
    }
</script>
@endsection
