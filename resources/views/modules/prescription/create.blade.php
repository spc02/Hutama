@extends('layouts.app')

@section('title', 'Penjualan Resep Dokter')

@section('content')
<div class="max-w-7xl mx-auto space-y-4">
    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold space-y-1">
            @foreach($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('prescriptions.store') }}" id="rxSaleForm" class="space-y-4 text-xs">
        @csrf
        <input type="hidden" name="action_mode" id="rxActionMode" value="dispense">
        <input type="hidden" name="print_receipt" id="rxPrintReceipt" value="0">

        <!-- Top Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('prescriptions.index') }}"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold inline-flex items-center gap-1.5 transition">
                    <span>&larr; Daftar Penjualan</span>
                </a>
                @if(auth()->user()?->hasPermission('products.manage'))
                    <a href="{{ route('products.create') }}" target="_blank"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold inline-flex items-center gap-1.5 transition">
                        <span>+ Produk Baru</span>
                    </a>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="px-3.5 py-2 rounded-lg bg-slate-100 border border-slate-200 flex items-center gap-2">
                    <span class="text-slate-500 font-medium">Total transaksi</span>
                    <span class="font-mono font-extrabold text-sm text-slate-900" id="rxTopTotal">Rp 0</span>
                </div>
                <button type="button" id="btnTogglePrintRx" onclick="toggleRxPrint()"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold inline-flex items-center gap-1.5 cursor-pointer transition">
                    <span>Cetak OFF</span>
                </button>
                <button type="button" onclick="submitRxForm('register')"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer transition">
                    Simpan Resep Saja
                </button>
                <button type="button" onclick="submitRxForm('dispense')"
                    class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition shadow-xs">
                    <span>Simpan &amp; Tebus</span>
                </button>
            </div>
        </div>

        <!-- Card 1: Header Transaksi -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No. Invoice</label>
                    <input type="text" readonly value="Otomatis saat simpan"
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-500 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Transaksi <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="prescription_date" value="{{ old('prescription_date', now()->format('Y-m-d\TH:i')) }}" required
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Cabang <span class="text-rose-500">*</span></label>
                    <select class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-slate-50 text-slate-800 font-medium" disabled>
                        @foreach($branches as $br)
                            <option value="{{ $br->id }}" {{ ($activeBranch?->id === $br->id) ? 'selected' : '' }}>{{ $br->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Gudang/Pelayanan <span class="text-rose-500">*</span></label>
                    <select name="warehouse_location" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="Pelayanan" {{ old('warehouse_location', 'Pelayanan') === 'Pelayanan' ? 'selected' : '' }}>Pelayanan</option>
                        <option value="Gudang Utama" {{ old('warehouse_location') === 'Gudang Utama' ? 'selected' : '' }}>Gudang Utama</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kanal Penjualan</label>
                    <select name="sales_channel" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="Offline" {{ old('sales_channel', 'Offline') === 'Offline' ? 'selected' : '' }}>Offline</option>
                        <option value="Online / WhatsApp" {{ old('sales_channel') === 'Online / WhatsApp' ? 'selected' : '' }}>Online / WhatsApp</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-semibold text-slate-700">Pasien <span class="text-rose-500">*</span></label>
                        <div class="flex items-center gap-2 text-[11px]">
                            <a href="{{ route('customers.create') }}" target="_blank" class="text-emerald-700 font-bold hover:underline">+ Baru</a>
                        </div>
                    </div>
                    <input type="hidden" name="customer_id" id="rxCustomerId" value="{{ old('customer_id') }}">
                    <input type="text" name="patient_name" id="rxPatientName" value="{{ old('patient_name') }}" list="rxCustomerList" required
                        placeholder="Ketik nama/kode pasien..."
                        oninput="syncCustomerIdFromName(this.value)"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    <datalist id="rxCustomerList">
                        @foreach($customers as $c)
                            <option value="{{ $c->name }}" data-id="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? ' - '.$c->phone : '' }}</option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-semibold text-slate-700">Dokter <span class="text-rose-500">*</span></label>
                        <a href="{{ route('doctors.index') }}" target="_blank" class="text-[11px] text-emerald-700 font-bold hover:underline">+ Baru</a>
                    </div>
                    <select name="doctor_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                        <option value="">-- Pilih Dokter --</option>
                        @foreach($doctors as $d)
                            <option value="{{ $d->id }}" {{ old('doctor_id') == $d->id ? 'selected' : '' }}>
                                {{ $d->name }}{{ $d->specialization ? ' (' . $d->specialization . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sales/Pelayan</label>
                    <select name="staff_name" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                        <option value="">Pilih sales (opsional)</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->name }}" {{ old('staff_name') === $emp->name ? 'selected' : '' }}>
                                {{ $emp->name }}{{ $emp->position ? ' (' . $emp->position . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Card 2: Detail Resep -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Detail Resep</h2>
                <span class="px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-600">
                    Langsung simpan &amp; tebus tanpa validasi terpisah
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-semibold text-slate-700">Apoteker <span class="font-normal text-slate-400">(opsional)</span></label>
                        <a href="{{ route('pharmacists.index') }}" target="_blank" class="text-[11px] text-emerald-700 font-bold hover:underline">+ Baru</a>
                    </div>
                    <select name="pharmacist_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:ring-1 focus:ring-slate-900 focus:outline-none">
                        <option value="">-- Pilih Apoteker Penanggung Jawab --</option>
                        @foreach($pharmacists as $ph)
                            <option value="{{ $ph->id }}" {{ old('pharmacist_id', $pharmacists->first()?->id) == $ph->id ? 'selected' : '' }}>
                                {{ $ph->name }}{{ $ph->sipa_number ? ' (SIPA: ' . $ph->sipa_number . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Usia Pasien (Thn)</label>
                        <input type="number" min="0" name="patient_age" value="{{ old('patient_age') }}" placeholder="Opsional"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                        <select name="patient_gender" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                            <option value="L" {{ old('patient_gender', 'L') === 'L' ? 'selected' : '' }}>Laki-Laki (L)</option>
                            <option value="P" {{ old('patient_gender') === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Nomor R -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-800">Nomor R</span>
                    <button type="button" onclick="addRGroupRow()"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                        + Tambah No. R
                    </button>
                </div>
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                            <tr>
                                <th class="py-2 px-3 w-28">NO. R</th>
                                <th class="py-2 px-3 w-40">JASA FARMASI (Rp)</th>
                                <th class="py-2 px-3">CATATAN</th>
                                <th class="py-2 px-3 w-20 text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="rGroupsBody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>

            <!-- Item Obat Resep -->
            <div class="space-y-2 pt-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-800">Obat &amp; Aturan Pakai (Signa)</span>
                    <button type="button" onclick="addRxItemRow()"
                        class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">
                        + Tambah Obat
                    </button>
                </div>
                <div class="border border-slate-200 rounded-lg overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                            <tr>
                                <th class="py-2 px-3 w-24">NO. R</th>
                                <th class="py-2 px-3">OBAT</th>
                                <th class="py-2 px-3 w-24 text-center">QTY</th>
                                <th class="py-2 px-3 w-32 text-right">HARGA (Rp)</th>
                                <th class="py-2 px-3">ATURAN PAKAI (SIGNA)</th>
                                <th class="py-2 px-3 w-32 text-right">SUBTOTAL</th>
                                <th class="py-2 px-3 w-16 text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="rxItemsBody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Card 3: Pembayaran & Relasi Transaksi -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Pembayaran -->
            <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3 shadow-xs">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Pembayaran</h2>
                    <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-700">Siap</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Metode Pembayaran</label>
                        <select name="payment_method" id="rxPayMethod" onchange="onRxPayMethodChange()"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                            <option value="cash">Tunai / default</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="debit">Kartu Debit</option>
                            <option value="credit">Tempo / Piutang</option>
                            <option value="split">Split Pembayaran</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Sub-total</label>
                        <input type="text" id="rxSubtotalDisplay" readonly value="Rp 0"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 font-mono font-bold text-slate-800">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Diskon Faktur</label>
                        <div class="flex gap-1.5">
                            <select name="discount_type" id="rxDiscType" onchange="recalcRxTotals()"
                                class="w-28 px-2 py-2 rounded-lg border border-slate-300 bg-white">
                                <option value="none">Rp / %</option>
                                <option value="nominal">Rp</option>
                                <option value="percent">%</option>
                            </select>
                            <input type="number" step="1" min="0" name="discount_value" id="rxDiscVal" value="0" oninput="recalcRxTotals()"
                                class="flex-1 px-3 py-2 rounded-lg border border-slate-300 font-mono">
                        </div>
                    </div>
                    <div id="rxAmountPaidWrap">
                        <label class="block font-semibold text-slate-700 mb-1">Uang Diterima</label>
                        <input type="number" step="1" min="0" name="amount_paid" id="rxAmountPaid" value="{{ old('amount_paid', 0) }}"
                            oninput="rxAmountPaidTouched = true; recalcRxTotals()"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono font-bold">
                    </div>
                </div>

                <!-- Split Toggle -->
                <div>
                    <button type="button" onclick="toggleRxSplit()" class="text-xs font-bold text-emerald-700 hover:underline cursor-pointer">
                        <span id="rxSplitCaret">▶</span> Split pembayaran (bayar campur, mis. Tunai + QRIS)
                    </button>
                    <div id="rxSplitPanel" class="hidden mt-2 p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-700">Rincian Split</span>
                            <button type="button" onclick="addRxSplitRow()" class="px-2 py-0.5 rounded bg-slate-900 text-white text-[11px] font-bold cursor-pointer">+ Metode</button>
                        </div>
                        <div id="rxSplitRows" class="space-y-1.5"></div>
                    </div>
                </div>

                <!-- Jatuh Tempo -->
                <div class="space-y-1.5">
                    <label class="block font-semibold text-slate-700">Jatuh Tempo <span class="font-normal text-slate-400">(isi bila kredit/tempo)</span></label>
                    <input type="date" name="due_date" id="rxDueDate" value="" class="w-full sm:w-56 px-3 py-2 rounded-lg border border-slate-300 font-mono">
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="setRxDueDays(7)" class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-[11px] cursor-pointer">7 hari</button>
                        <button type="button" onclick="setRxDueDays(14)" class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-[11px] cursor-pointer">14 hari</button>
                        <button type="button" onclick="setRxDueDays(30)" class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-[11px] cursor-pointer">30 hari</button>
                    </div>
                </div>

                <!-- Biaya Tambahan -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Biaya tambahan (Rp)</label>
                    <input type="number" step="1" min="0" name="extra_fee" id="rxExtraFee" value="0" oninput="recalcRxTotals()"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono" placeholder="0">
                </div>

                <!-- Total Bar -->
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                    <span class="font-bold text-slate-900 text-sm">Total</span>
                    <div class="flex items-baseline gap-3">
                        <span class="font-mono font-extrabold text-xl text-slate-900" id="rxGrandTotalDisplay">Rp 0</span>
                        <span class="text-xs font-semibold text-slate-600" id="rxChangeDisplay">Kembalian: Rp 0</span>
                    </div>
                </div>
            </div>

            <!-- Relasi Transaksi -->
            <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3 shadow-xs">
                <div class="pb-2 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Relasi Transaksi</h2>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Invoice Eksternal</label>
                    <input type="text" name="external_invoice_code" value="{{ old('external_invoice_code') }}" placeholder="Opsional (mis. nomor antrean / e-resep RS)"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan</label>
                    <textarea name="notes" rows="5" placeholder="Catatan tambahan resep atau penyerahan obat..."
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>
    </form>
</div>

@php
    $rxProductsPayload = $products->map(function ($p) {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'unit' => $p->baseUnit->code ?? 'PCS',
            'price' => (float) ($p->rx_sell_price ?? $p->sell_price),
            'stock' => (float) ($p->available_stock ?? 0),
        ];
    })->values();
    $rxCustomersPayload = $customers->pluck('id', 'name');
@endphp

<script>
    const rxProducts = @json($rxProductsPayload);
    const rxCustomersMap = @json($rxCustomersPayload);
    const oldRGroups = @json(old('r_groups', []));
    const oldRxItems = @json(old('items', []));
    let rGroupIdx = 0;
    let rxItemIdx = 0;
    let rxSplitIdx = 0;
    let rxAmountPaidTouched = @json(old('amount_paid') !== null);

    function formatRpRx(n) {
        return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
    }

    function syncCustomerIdFromName(val) {
        const hidden = document.getElementById('rxCustomerId');
        if (hidden) hidden.value = rxCustomersMap[val] || '';
    }

    function toggleRxPrint() {
        const inp = document.getElementById('rxPrintReceipt');
        const btn = document.getElementById('btnTogglePrintRx');
        const next = inp.value === '1' ? '0' : '1';
        inp.value = next;
        btn.innerText = next === '1' ? 'Cetak ON' : 'Cetak OFF';
        btn.className = next === '1'
            ? 'px-3.5 py-2 rounded-lg border border-emerald-500 bg-emerald-50 text-emerald-800 font-bold inline-flex items-center gap-1.5 cursor-pointer transition'
            : 'px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold inline-flex items-center gap-1.5 cursor-pointer transition';
    }

    function addRGroupRow(preset = null) {
        const idx = rGroupIdx++;
        const rLabel = preset?.r_number ?? ('R/' + (document.querySelectorAll('#rGroupsBody tr').length + 1));
        const feeVal = preset?.pharmacy_fee ?? 0;
        const notesVal = preset?.notes ?? '';
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="p-2">
                <input type="text" name="r_groups[${idx}][r_number]" value="${String(rLabel).replace(/"/g, '&quot;')}"
                    class="w-full px-2.5 py-1.5 rounded border border-slate-300 font-mono font-bold">
            </td>
            <td class="p-2">
                <input type="number" step="1" min="0" name="r_groups[${idx}][pharmacy_fee]" value="${feeVal}" oninput="recalcRxTotals()"
                    class="rx-jasa-input w-full px-2.5 py-1.5 rounded border border-slate-300 font-mono">
            </td>
            <td class="p-2">
                <input type="text" name="r_groups[${idx}][notes]" value="${String(notesVal).replace(/"/g, '&quot;')}" placeholder="Catatan racikan / R/..."
                    class="w-full px-2.5 py-1.5 rounded border border-slate-300">
            </td>
            <td class="p-2 text-center">
                <button type="button" onclick="this.closest('tr').remove(); recalcRxTotals();"
                    class="px-2.5 py-1 rounded border border-slate-300 text-slate-600 hover:bg-rose-50 hover:text-rose-700 cursor-pointer">Hapus</button>
            </td>
        `;
        document.getElementById('rGroupsBody').appendChild(tr);
        recalcRxTotals();
    }

    function addRxItemRow(preset = null) {
        const idx = rxItemIdx++;
        const selectedPid = preset?.product_id ? String(preset.product_id) : (rxProducts[0]?.id ? String(rxProducts[0].id) : '');
        const optionsHtml = rxProducts.map(p =>
            `<option value="${p.id}" data-price="${p.price}" ${String(p.id) === selectedPid ? 'selected' : ''}>${p.name} (Stok: ${p.stock} ${p.unit} - Rp ${Math.round(p.price).toLocaleString('id-ID')})</option>`
        ).join('');
        const matchedProd = rxProducts.find(p => String(p.id) === selectedPid);
        const unitPrice = preset?.unit_price !== undefined && preset?.unit_price !== null ? preset.unit_price : (matchedProd?.price || 0);
        const qtyVal = preset?.quantity_prescribed ?? 1;
        const rNumVal = preset?.r_number ?? 'R/1';
        const dosageVal = preset?.dosage_instructions ?? '3 x sehari 1 tablet sesudah makan';
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="p-2">
                <input type="text" name="items[${idx}][r_number]" value="${String(rNumVal).replace(/"/g, '&quot;')}" class="w-full px-2 py-1.5 rounded border border-slate-300 font-mono">
            </td>
            <td class="p-2">
                <select name="items[${idx}][product_id]" required onchange="onRxProdChange(this)"
                    class="w-full px-2 py-1.5 rounded border border-slate-300 bg-white">
                    ${optionsHtml}
                </select>
            </td>
            <td class="p-2">
                <input type="number" step="1" min="1" name="items[${idx}][quantity_prescribed]" value="${qtyVal}" required oninput="recalcRxTotals()"
                    class="rx-qty-input w-full px-2 py-1.5 rounded border border-slate-300 text-center font-mono">
            </td>
            <td class="p-2">
                <input type="number" step="1" min="0" name="items[${idx}][unit_price]" value="${unitPrice}" oninput="recalcRxTotals()"
                    class="rx-price-input w-full px-2 py-1.5 rounded border border-slate-300 text-right font-mono">
            </td>
            <td class="p-2">
                <input type="text" name="items[${idx}][dosage_instructions]" value="${String(dosageVal).replace(/"/g, '&quot;')}" required
                    class="w-full px-2 py-1.5 rounded border border-slate-300">
            </td>
            <td class="p-2 text-right font-mono font-bold text-slate-800 rx-line-sub">Rp 0</td>
            <td class="p-2 text-center">
                <button type="button" onclick="this.closest('tr').remove(); recalcRxTotals();"
                    class="px-2 py-1 rounded border border-slate-300 text-slate-600 hover:bg-rose-50 hover:text-rose-700 cursor-pointer">&times;</button>
            </td>
        `;
        document.getElementById('rxItemsBody').appendChild(tr);
        recalcRxTotals();
    }

    function onRxProdChange(sel) {
        const price = parseFloat(sel.options[sel.selectedIndex]?.dataset?.price) || 0;
        const row = sel.closest('tr');
        const priceInp = row.querySelector('.rx-price-input');
        if (priceInp) priceInp.value = price;
        recalcRxTotals();
    }

    function onRxPayMethodChange() {
        const m = document.getElementById('rxPayMethod').value;
        document.getElementById('rxSplitPanel').classList.toggle('hidden', m !== 'split');
        document.getElementById('rxSplitCaret').innerText = m === 'split' ? '▼' : '▶';
        if (m === 'split' && document.querySelectorAll('#rxSplitRows > div').length === 0) {
            addRxSplitRow();
            addRxSplitRow('qris');
        }
        rxAmountPaidTouched = false;
        recalcRxTotals();
    }

    function toggleRxSplit() {
        const sel = document.getElementById('rxPayMethod');
        sel.value = sel.value === 'split' ? 'cash' : 'split';
        onRxPayMethodChange();
    }

    function addRxSplitRow(defaultMethod = 'cash') {
        const idx = rxSplitIdx++;
        const div = document.createElement('div');
        div.className = 'flex items-center gap-2';
        div.innerHTML = `
            <select name="payment_details[${idx}][method]" class="px-2 py-1.5 rounded border border-slate-300 bg-white">
                <option value="cash" ${defaultMethod === 'cash' ? 'selected' : ''}>Tunai</option>
                <option value="qris" ${defaultMethod === 'qris' ? 'selected' : ''}>QRIS</option>
                <option value="transfer" ${defaultMethod === 'transfer' ? 'selected' : ''}>Transfer</option>
                <option value="debit" ${defaultMethod === 'debit' ? 'selected' : ''}>Debit</option>
            </select>
            <input type="number" step="1" min="0" name="payment_details[${idx}][amount]" value="0" oninput="recalcRxTotals()"
                class="rx-split-amt flex-1 px-2.5 py-1.5 rounded border border-slate-300 font-mono text-right">
            <button type="button" onclick="this.closest('div').remove(); recalcRxTotals();" class="px-2 py-1 text-rose-600 font-bold cursor-pointer">&times;</button>
        `;
        document.getElementById('rxSplitRows').appendChild(div);
    }

    function setRxDueDays(days) {
        const d = new Date();
        d.setDate(d.getDate() + days);
        document.getElementById('rxDueDate').value = d.toISOString().slice(0, 10);
    }

    function recalcRxTotals() {
        let itemsSub = 0;
        document.querySelectorAll('#rxItemsBody tr').forEach(tr => {
            const qty = parseFloat(tr.querySelector('.rx-qty-input')?.value) || 0;
            const price = parseFloat(tr.querySelector('.rx-price-input')?.value) || 0;
            const sub = qty * price;
            itemsSub += sub;
            const lbl = tr.querySelector('.rx-line-sub');
            if (lbl) lbl.innerText = formatRpRx(sub);
        });

        let jasaTotal = 0;
        document.querySelectorAll('.rx-jasa-input').forEach(inp => {
            jasaTotal += parseFloat(inp.value) || 0;
        });

        const extraFee = parseFloat(document.getElementById('rxExtraFee')?.value) || 0;
        const gross = itemsSub + jasaTotal + extraFee;
        const discType = document.getElementById('rxDiscType')?.value || 'none';
        const discVal = parseFloat(document.getElementById('rxDiscVal')?.value) || 0;
        let discAmt = 0;
        if (discType === 'nominal') discAmt = Math.min(gross, Math.max(0, discVal));
        else if (discType === 'percent') discAmt = Math.round(gross * (Math.min(100, Math.max(0, discVal)) / 100));

        const grandTotal = Math.max(0, gross - discAmt);

        document.getElementById('rxSubtotalDisplay').value = formatRpRx(gross);
        document.getElementById('rxGrandTotalDisplay').innerText = formatRpRx(grandTotal);
        document.getElementById('rxTopTotal').innerText = formatRpRx(grandTotal);

        const method = document.getElementById('rxPayMethod')?.value || 'cash';
        const paidInp = document.getElementById('rxAmountPaid');
        let paid = 0;
        if (method === 'split') {
            document.querySelectorAll('.rx-split-amt').forEach(inp => { paid += parseFloat(inp.value) || 0; });
            if (paidInp) paidInp.value = paid;
        } else if (method === 'credit') {
            if (paidInp && !rxAmountPaidTouched) {
                paidInp.value = 0;
            }
            paid = parseFloat(paidInp?.value) || 0;
        } else {
            if (paidInp && !rxAmountPaidTouched) {
                paidInp.value = grandTotal;
            }
            paid = parseFloat(paidInp?.value) || 0;
        }
        const change = method === 'credit' ? 0 : Math.max(0, paid - grandTotal);
        document.getElementById('rxChangeDisplay').innerText = 'Kembalian: ' + formatRpRx(change);
    }

    function submitRxForm(mode) {
        document.getElementById('rxActionMode').value = mode;
        document.getElementById('rxSaleForm').requestSubmit();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const groups = Array.isArray(oldRGroups) ? oldRGroups : Object.values(oldRGroups || {});
        if (groups.length > 0) {
            groups.forEach(g => addRGroupRow(g));
        } else {
            addRGroupRow();
        }

        const items = Array.isArray(oldRxItems) ? oldRxItems : Object.values(oldRxItems || {});
        if (items.length > 0) {
            items.forEach(it => addRxItemRow(it));
        } else {
            addRxItemRow();
        }
    });
</script>
@endsection
