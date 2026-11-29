@extends('layouts.app')

@section('title', 'Input Retur Penjualan Pasien')

@section('content')
<div class="max-w-5xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('sales.returns') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Retur Penjualan
        </a>
        <h1 class="text-lg font-bold text-slate-900">Form Retur Penjualan Obat Pasien</h1>
        <p class="text-xs text-slate-500">Pilih faktur, centang item yang diretur secara fleksibel, lalu pilih pengembalian uang atau tukar barang pengganti.</p>
    </div>

    <!-- Step Indicator -->
    <div class="flex items-center gap-2 text-xs">
        <span id="badgeStep1" class="px-3 py-1 rounded-full font-bold bg-slate-900 text-white">1. Pilih Faktur &amp; Barang Retur</span>
        <span class="text-slate-400">&rarr;</span>
        <span id="badgeStep2" class="px-3 py-1 rounded-full font-semibold bg-slate-200 text-slate-600">2. Pilih Barang Pengganti &amp; Hitung Selisih</span>
    </div>

    <form action="{{ route('sales.returns.store') }}" method="POST" id="saleReturnForm" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 shadow-xs">
        @csrf

        <!-- STEP 1 -->
        <div id="step1Panel" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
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
                                'qty' => (float) $it->quantity,
                                'price' => max(0, (float) $it->unit_price - ((float) $it->quantity > 0 ? (float) $it->discount_amount / (float) $it->quantity : 0))
                            ])) }}">
                                {{ $s->invoice_number }} - {{ $s->customer?->name ?? 'Umum' }} (Rp {{ number_format($s->grand_total, 0, ',', '.') }})
                            </option>
                        @endforeach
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

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-slate-700">Centang &amp; Isi Jumlah Item yang Diretur (Bisa Pilih Sebagian Item):</label>
                    <span class="text-xs font-bold text-slate-800">Total Nilai Retur: <span id="lblTotalReturn" class="font-mono text-emerald-700">Rp 0</span></span>
                </div>
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold text-[11px]">
                            <tr>
                                <th class="py-2 px-3 w-10 text-center">Pilih</th>
                                <th class="py-2 px-3">Obat</th>
                                <th class="py-2 px-3 text-right">Qty Beli</th>
                                <th class="py-2 px-3 text-right">Harga Satuan</th>
                                <th class="py-2 px-3 text-center" style="width: 130px;">Qty Retur</th>
                                <th class="py-2 px-3 text-right">Subtotal Retur</th>
                            </tr>
                        </thead>
                        <tbody id="saleItemsListBody" class="divide-y divide-slate-100">
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">Pilih faktur di atas terlebih dahulu.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Retur <span class="text-rose-500">*</span></label>
                <input type="text" name="reason" id="saleReturnReason" placeholder="Contoh: Pasien salah beli / kemasan tersegel rusak / ganti obat lain" required
                    class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>

            <!-- Pilihan Bentuk Kompensasi (Jelas & Terlihat sebelum Simpan) -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700">Pilih Bentuk Pengembalian / Kompensasi ke Pasien <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-slate-300 bg-slate-50 cursor-pointer hover:border-slate-900">
                        <input type="radio" name="compensation_type" value="money" checked onchange="onCompensationChange('money')" class="mt-0.5 cursor-pointer">
                        <div>
                            <div class="font-bold text-slate-900">Pengembalian Uang (Refund Kas / Transfer)</div>
                            <div class="text-[11px] text-slate-500">Uang dikembalikan ke pasien dan stok obat yang diretur masuk kembali.</div>
                        </div>
                    </label>
                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-emerald-300 bg-emerald-50 cursor-pointer hover:border-emerald-700">
                        <input type="radio" name="compensation_type" value="goods" onchange="onCompensationChange('goods')" class="mt-0.5 cursor-pointer">
                        <div>
                            <div class="font-bold text-emerald-900">Tukar Barang / Obat Pengganti (Lanjut Step 2)</div>
                            <div class="text-[11px] text-emerald-700">Pilih obat pengganti dari katalog, stok otomatis terpotong &amp; hitung selisih harga.</div>
                        </div>
                    </label>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end space-x-2">
                <a href="{{ route('sales.returns') }}" class="px-4 py-2 rounded-md border border-slate-300 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                    Batal
                </a>
                <button type="button" id="btnNextToReplacement" onclick="goToStep2()" disabled
                    class="hidden px-5 py-2 rounded-md bg-emerald-600 text-white font-semibold text-xs hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                    Lanjut: Pilih Barang Pengganti &rarr;
                </button>
                <button type="submit" id="btnSubmitSaleReturn" disabled
                    class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 disabled:opacity-50 cursor-pointer">
                    Simpan Retur Penjualan
                </button>
            </div>
        </div>

        <!-- STEP 2: PILIH BARANG PENGGANTI & PERHITUNGAN HARGA -->
        <div id="step2Panel" class="hidden space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-emerald-50 border border-emerald-200 rounded-lg p-3 text-xs">
                <div>
                    <span class="font-bold text-emerald-900">Pilih Barang Pengganti untuk Pasien</span>
                    <p class="text-[11px] text-emerald-700">Stok barang pengganti otomatis terpotong (FEFO) dan selisih harga dihitung otomatis.</p>
                </div>
                <button type="button" onclick="addReplacementRow()" class="px-3 py-1.5 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">
                    + Tambah Barang Pengganti
                </button>
            </div>

            <div class="border border-slate-200 rounded-lg overflow-hidden">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold text-[11px]">
                        <tr>
                            <th class="py-2 px-3">Produk Pengganti</th>
                            <th class="py-2 px-3 text-center w-28">Qty</th>
                            <th class="py-2 px-3 text-right w-36">Harga Satuan (Rp)</th>
                            <th class="py-2 px-3 text-right w-36">Subtotal</th>
                            <th class="py-2 px-2 text-center w-10">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="replacementBody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <!-- Kalkulator Perbandingan Harga -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-lg border border-slate-200 bg-slate-50">
                    <div class="text-slate-500 text-[11px]">Total Nilai Barang Diretur</div>
                    <div id="calcReturnTotal" class="font-mono font-bold text-base text-slate-900 mt-0.5">Rp 0</div>
                </div>
                <div class="p-3 rounded-lg border border-emerald-200 bg-emerald-50">
                    <div class="text-emerald-700 text-[11px]">Total Nilai Barang Pengganti</div>
                    <div id="calcReplacementTotal" class="font-mono font-bold text-base text-emerald-800 mt-0.5">Rp 0</div>
                </div>
                <div id="calcDiffBox" class="p-3 rounded-lg border border-slate-300 bg-white">
                    <div id="calcDiffLabel" class="text-slate-600 text-[11px] font-semibold">Selisih Harga</div>
                    <div id="calcDiffValue" class="font-mono font-extrabold text-base text-slate-900 mt-0.5">Rp 0 (Pas)</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div id="diffMethodContainer" class="hidden">
                    <label class="block font-semibold text-slate-700 mb-1">Metode Pembayaran / Kembalian Selisih</label>
                    <select name="difference_payment_method" class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white">
                        <option value="cash">Tunai (Masuk/Keluar Kas Kasir)</option>
                        <option value="transfer">Transfer Bank / QRIS</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Catatan Tukar Barang (Opsional)</label>
                    <input type="text" name="exchange_notes" placeholder="Contoh: Ditukar dengan obat sejenis batch baru"
                        class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-between">
                <button type="button" onclick="backToStep1()" class="px-4 py-2 rounded-md border border-slate-300 text-xs text-slate-700 hover:bg-slate-50 font-semibold cursor-pointer">
                    &larr; Kembali ke Step 1
                </button>
                <button type="submit" class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 cursor-pointer">
                    Simpan Retur &amp; Tukar Barang
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    const catalogProducts = @json($catalogProducts);
    let currentReturnTotal = 0;
    let replacementIdx = 0;

    function formatRp(num) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
    }

    function onCompensationChange(type) {
        const refundContainer = document.getElementById('refundMethodContainer');
        const btnNext = document.getElementById('btnNextToReplacement');
        const btnSubmit = document.getElementById('btnSubmitSaleReturn');

        if (type === 'goods') {
            refundContainer.classList.add('hidden');
            btnNext.classList.remove('hidden');
            btnSubmit.classList.add('hidden');
        } else {
            refundContainer.classList.remove('hidden');
            btnNext.classList.add('hidden');
            btnSubmit.classList.remove('hidden');
        }
        recalcReturnTotal();
    }

    document.getElementById('saleReturnForm').addEventListener('submit', function (e) {
        const selectedType = document.querySelector('input[name="compensation_type"]:checked')?.value || 'money';
        const step2Hidden = document.getElementById('step2Panel').classList.contains('hidden');
        if (selectedType === 'goods' && step2Hidden) {
            e.preventDefault();
            goToStep2();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const selectedType = document.querySelector('input[name="compensation_type"]:checked')?.value || 'money';
        onCompensationChange(selectedType);
    });

    function loadSaleItems(select) {
        const tbody = document.getElementById('saleItemsListBody');
        if (!select.value) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-400">Pilih faktur di atas terlebih dahulu.</td></tr>';
            recalcReturnTotal();
            return;
        }

        const opt = select.options[select.selectedIndex];
        const items = JSON.parse(opt.getAttribute('data-items') || '[]');
        let html = '';

        items.forEach((item, idx) => {
            html += `
                <tr class="hover:bg-slate-50">
                    <td class="py-2.5 px-3 text-center">
                        <input type="checkbox" id="chk_sale_${idx}" onchange="toggleSaleRow(${idx}, ${item.qty})" class="rounded border-slate-300 cursor-pointer">
                    </td>
                    <td class="py-2.5 px-3 font-medium text-slate-800">
                        ${item.product_name}
                        <span class="text-[11px] text-slate-400">(${item.unit})</span>
                        <input type="hidden" name="items[${idx}][sale_item_id]" value="${item.id}">
                        <input type="hidden" name="items[${idx}][refund_price]" value="${item.price}">
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono">${item.qty}</td>
                    <td class="py-2.5 px-3 text-right font-mono">${formatRp(item.price)}</td>
                    <td class="py-2.5 px-3 text-center">
                        <input type="number" id="qty_sale_${idx}" name="items[${idx}][quantity]" value="0" min="0" max="${item.qty}" step="1"
                            data-price="${item.price}" oninput="onQtyInput(${idx})"
                            class="w-24 px-2 py-1 text-center font-mono border border-slate-300 rounded text-xs">
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800" id="sub_sale_${idx}">Rp 0</td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        recalcReturnTotal();
    }

    function toggleSaleRow(idx, maxQty) {
        const chk = document.getElementById('chk_sale_' + idx);
        const inp = document.getElementById('qty_sale_' + idx);
        if (chk.checked) {
            if (parseFloat(inp.value || 0) <= 0) {
                inp.value = maxQty >= 1 ? 1 : maxQty;
            }
        } else {
            inp.value = 0;
        }
        recalcReturnTotal();
    }

    function onQtyInput(idx) {
        const chk = document.getElementById('chk_sale_' + idx);
        const inp = document.getElementById('qty_sale_' + idx);
        chk.checked = parseFloat(inp.value || 0) > 0;
        recalcReturnTotal();
    }

    function recalcReturnTotal() {
        let total = 0;
        document.querySelectorAll('[id^="qty_sale_"]').forEach((inp) => {
            const idx = inp.id.replace('qty_sale_', '');
            const qty = Math.max(0, parseFloat(inp.value || 0));
            const price = parseFloat(inp.getAttribute('data-price') || 0);
            const sub = qty * price;
            total += sub;
            const subEl = document.getElementById('sub_sale_' + idx);
            if (subEl) subEl.textContent = formatRp(sub);
        });

        currentReturnTotal = total;
        document.getElementById('lblTotalReturn').textContent = formatRp(total);
        document.getElementById('btnSubmitSaleReturn').disabled = total <= 0;
        document.getElementById('btnNextToReplacement').disabled = total <= 0;
        recalcReplacementDiff();
    }

    function goToStep2() {
        if (currentReturnTotal <= 0) {
            alert('Pilih minimal 1 barang yang akan diretur terlebih dahulu.');
            return;
        }
        const reasonInput = document.getElementById('saleReturnReason');
        if (!reasonInput.value.trim()) {
            reasonInput.focus();
            alert('Isi alasan retur terlebih dahulu.');
            return;
        }
        document.getElementById('step1Panel').classList.add('hidden');
        document.getElementById('step2Panel').classList.remove('hidden');
        document.getElementById('badgeStep1').className = 'px-3 py-1 rounded-full font-semibold bg-emerald-100 text-emerald-800';
        document.getElementById('badgeStep2').className = 'px-3 py-1 rounded-full font-bold bg-slate-900 text-white';

        if (document.getElementById('replacementBody').children.length === 0) {
            addReplacementRow();
        }
        recalcReplacementDiff();
    }

    function backToStep1() {
        document.getElementById('step2Panel').classList.add('hidden');
        document.getElementById('step1Panel').classList.remove('hidden');
        document.getElementById('badgeStep1').className = 'px-3 py-1 rounded-full font-bold bg-slate-900 text-white';
        document.getElementById('badgeStep2').className = 'px-3 py-1 rounded-full font-semibold bg-slate-200 text-slate-600';
    }

    function addReplacementRow() {
        const tbody = document.getElementById('replacementBody');
        const idx = replacementIdx++;
        let optionsHtml = '<option value="">-- Pilih Produk Pengganti --</option>';
        catalogProducts.forEach((p) => {
            optionsHtml += `<option value="${p.id}" data-price="${p.sell_price}">${p.name} (${p.unit} | Stok: ${p.stock} | Rp ${new Intl.NumberFormat('id-ID').format(p.sell_price)})</option>`;
        });

        const tr = document.createElement('tr');
        tr.id = 'rep_row_' + idx;
        tr.innerHTML = `
            <td class="py-2 px-3">
                <select name="replacement_items[${idx}][product_id]" required onchange="onRepProductChange(${idx}, this)"
                    class="w-full px-2 py-1.5 border border-slate-300 rounded bg-white text-xs">
                    ${optionsHtml}
                </select>
            </td>
            <td class="py-2 px-3">
                <input type="number" id="rep_qty_${idx}" name="replacement_items[${idx}][quantity]" value="1" min="1" step="1" required
                    oninput="recalcReplacementDiff()" class="w-full px-2 py-1.5 text-center font-mono border border-slate-300 rounded text-xs">
            </td>
            <td class="py-2 px-3">
                <input type="number" id="rep_price_${idx}" name="replacement_items[${idx}][unit_price]" value="0" min="0" step="1" required
                    oninput="recalcReplacementDiff()" class="w-full px-2 py-1.5 text-right font-mono border border-slate-300 rounded text-xs">
            </td>
            <td class="py-2 px-3 text-right font-mono font-bold text-slate-900" id="rep_sub_${idx}">Rp 0</td>
            <td class="py-2 px-2 text-center">
                <button type="button" onclick="removeReplacementRow(${idx})" class="text-rose-600 hover:text-rose-800 font-bold">&times;</button>
            </td>
        `;
        tbody.appendChild(tr);
        recalcReplacementDiff();
    }

    function onRepProductChange(idx, sel) {
        const opt = sel.options[sel.selectedIndex];
        const price = parseFloat(opt?.getAttribute('data-price') || 0);
        document.getElementById('rep_price_' + idx).value = price;
        recalcReplacementDiff();
    }

    function removeReplacementRow(idx) {
        const row = document.getElementById('rep_row_' + idx);
        if (row) row.remove();
        recalcReplacementDiff();
    }

    function recalcReplacementDiff() {
        let repTotal = 0;
        document.querySelectorAll('[id^="rep_row_"]').forEach((tr) => {
            const idx = tr.id.replace('rep_row_', '');
            const qty = Math.max(0, parseFloat(document.getElementById('rep_qty_' + idx)?.value || 0));
            const price = Math.max(0, parseFloat(document.getElementById('rep_price_' + idx)?.value || 0));
            const sub = qty * price;
            repTotal += sub;
            const subEl = document.getElementById('rep_sub_' + idx);
            if (subEl) subEl.textContent = formatRp(sub);
        });

        document.getElementById('calcReturnTotal').textContent = formatRp(currentReturnTotal);
        document.getElementById('calcReplacementTotal').textContent = formatRp(repTotal);

        const diff = repTotal - currentReturnTotal;
        const diffLabel = document.getElementById('calcDiffLabel');
        const diffValue = document.getElementById('calcDiffValue');
        const diffBox = document.getElementById('calcDiffBox');
        const diffMethod = document.getElementById('diffMethodContainer');

        if (Math.abs(diff) < 1) {
            diffLabel.textContent = 'Selisih Harga (Imbang)';
            diffValue.textContent = 'Rp 0 (Pas)';
            diffValue.className = 'font-mono font-extrabold text-base text-emerald-700 mt-0.5';
            diffBox.className = 'p-3 rounded-lg border border-emerald-300 bg-emerald-50';
            diffMethod.classList.add('hidden');
        } else if (diff > 0) {
            diffLabel.textContent = 'Pasien Tambah Bayar';
            diffValue.textContent = '+ ' + formatRp(diff);
            diffValue.className = 'font-mono font-extrabold text-base text-amber-800 mt-0.5';
            diffBox.className = 'p-3 rounded-lg border border-amber-300 bg-amber-50';
            diffMethod.classList.remove('hidden');
        } else {
            diffLabel.textContent = 'Kembalian ke Pasien';
            diffValue.textContent = '- ' + formatRp(Math.abs(diff));
            diffValue.className = 'font-mono font-extrabold text-base text-rose-700 mt-0.5';
            diffBox.className = 'p-3 rounded-lg border border-rose-300 bg-rose-50';
            diffMethod.classList.remove('hidden');
        }
    }
</script>
@endsection
