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
                <a href="{{ route('sales.index') }}"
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

            <!-- Item Obat Resep (14 Kolom Lengkap Gaya Farmalite) -->
            <div class="space-y-2 pt-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-800">Obat &amp; Aturan Pakai (Etiket)</span>
                        <span class="text-[11px] text-slate-500 ml-2">Ketik nama/SKU/barcode atau klik <strong>Cari (tabel)</strong></span>
                    </div>
                    <button type="button" onclick="addRxItemRow()"
                        class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">
                        + Tambah Baris Obat
                    </button>
                </div>
                <div class="border border-slate-200 rounded-lg overflow-x-auto pb-2">
                    <table class="w-max min-w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-600 whitespace-nowrap">
                            <tr>
                                <th class="py-2 px-2 text-center min-w-[56px]">
                                    <div class="flex items-center justify-center gap-1">
                                        <span>No.</span>
                                        <button type="button" onclick="addRxItemRow()" title="Tambah baris"
                                            class="w-4 h-4 rounded bg-emerald-600 text-white font-bold leading-none flex items-center justify-center cursor-pointer">+</button>
                                    </div>
                                </th>
                                <th class="py-2 px-2 min-w-[88px]">No. R</th>
                                <th class="py-2 px-2 min-w-[235px]">Produk</th>
                                <th class="py-2 px-2 text-center min-w-[85px]">Stok</th>
                                <th class="py-2 px-2 text-center min-w-[88px]">Kuantitas</th>
                                <th class="py-2 px-2 min-w-[130px]">Satuan</th>
                                <th class="py-2 px-2 min-w-[135px]">Opsi Harga</th>
                                <th class="py-2 px-2 text-right min-w-[125px]">Harga Jual</th>
                                <th class="py-2 px-2 min-w-[150px]">Diskon</th>
                                <th class="py-2 px-2 text-center min-w-[50px]">Info</th>
                                <th class="py-2 px-2 text-right min-w-[115px]">Sub Total</th>
                                <th class="py-2 px-2 min-w-[145px]">Catatan</th>
                                <th class="py-2 px-2 min-w-[245px]">Etiket (aturan pakai)</th>
                                <th class="py-2 px-2 text-center min-w-[112px]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="rxItemsBody" class="divide-y divide-slate-100 align-top"></tbody>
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

<!-- Modal Cari Produk (Tabel) -->
<div id="rxProductPickerModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/60">
    <div class="bg-white rounded-xl max-w-4xl w-full border border-slate-200 shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Cari Produk / Obat Resep</h3>
                <p class="text-[11px] text-slate-500">Klik <strong>Pilih</strong> untuk memasukkan produk ke baris resep.</p>
            </div>
            <button type="button" onclick="closeRxPickerModal()" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
        </div>
        <div class="p-3.5 border-b border-slate-200 bg-slate-50">
            <input type="text" id="rxPickerSearchInput" oninput="renderRxPickerRows()"
                placeholder="Ketik nama obat, kode SKU, atau barcode..."
                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs focus:outline-none focus:ring-1 focus:ring-emerald-600">
        </div>
        <div class="overflow-y-auto flex-1">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 sticky top-0">
                    <tr>
                        <th class="py-2 px-3">Produk</th>
                        <th class="py-2 px-3">SKU / Barcode</th>
                        <th class="py-2 px-3 text-center">Stok</th>
                        <th class="py-2 px-3 text-right">Harga Resep</th>
                        <th class="py-2 px-3 text-right">Harga Reguler</th>
                        <th class="py-2 px-3 text-right">Harga Grosir</th>
                        <th class="py-2 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="rxPickerBody" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Info Produk -->
<div id="rxProductInfoModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/50">
    <div class="bg-white rounded-xl max-w-md w-full border border-slate-200 shadow-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900" id="rxInfoTitle">Info Produk</h3>
            <button type="button" onclick="document.getElementById('rxProductInfoModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
        </div>
        <div class="p-4 text-xs space-y-2 text-slate-700" id="rxInfoContent"></div>
    </div>
</div>

@php
    $rxCustomersPayload = $customers->pluck('id', 'name');
@endphp

<script>
    const rxProducts = @json($rxProductsPayload);
    const rxCustomersMap = @json($rxCustomersPayload);
    const rxCostLocked = @json((bool) ($isCostLocked ?? false));
    const oldRGroups = @json(old('r_groups', []));
    const oldRxItems = @json(old('items', []));
    let rGroupIdx = 0;
    let rxItemIdx = 0;
    let rxSplitIdx = 0;
    let rxPickerTargetRow = null;
    let rxAmountPaidTouched = @json(old('amount_paid') !== null);

    function formatRpRx(n) {
        return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
    }

    function escapeHtmlAttr(v) {
        return String(v ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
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

    function getRGroupNumbers() {
        const vals = [];
        document.querySelectorAll('#rGroupsBody input[name$="[r_number]"]').forEach(inp => {
            const v = inp.value.trim();
            if (v) vals.push(v);
        });
        return vals.length > 0 ? vals : ['R/1'];
    }

    function refreshItemRNumberOptions() {
        const rNums = getRGroupNumbers();
        document.querySelectorAll('#rxItemsBody select.rx-rnum-select').forEach(sel => {
            const cur = sel.value || rNums[0];
            const opts = rNums.includes(cur) ? rNums : [cur, ...rNums];
            sel.innerHTML = opts.map(r => `<option value="${escapeHtmlAttr(r)}" ${r === cur ? 'selected' : ''}>${escapeHtmlAttr(r)}</option>`).join('');
        });
    }

    function addRGroupRow(preset = null) {
        const idx = rGroupIdx++;
        const rLabel = preset?.r_number ?? ('R/' + (document.querySelectorAll('#rGroupsBody tr').length + 1));
        const feeVal = preset?.pharmacy_fee ?? 0;
        const notesVal = preset?.notes ?? '';
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="p-2">
                <input type="text" name="r_groups[${idx}][r_number]" value="${escapeHtmlAttr(rLabel)}" oninput="refreshItemRNumberOptions()"
                    class="w-full px-2.5 py-1.5 rounded border border-slate-300 font-mono font-bold">
            </td>
            <td class="p-2">
                <input type="number" step="1" min="0" name="r_groups[${idx}][pharmacy_fee]" value="${feeVal}" oninput="recalcRxTotals()"
                    class="rx-jasa-input w-full px-2.5 py-1.5 rounded border border-slate-300 font-mono">
            </td>
            <td class="p-2">
                <input type="text" name="r_groups[${idx}][notes]" value="${escapeHtmlAttr(notesVal)}" placeholder="Catatan racikan / R/..."
                    class="w-full px-2.5 py-1.5 rounded border border-slate-300">
            </td>
            <td class="p-2 text-center">
                <button type="button" onclick="this.closest('tr').remove(); refreshItemRNumberOptions(); recalcRxTotals();"
                    class="px-2.5 py-1 rounded border border-slate-300 text-slate-600 hover:bg-rose-50 hover:text-rose-700 cursor-pointer">Hapus</button>
            </td>
        `;
        document.getElementById('rGroupsBody').appendChild(tr);
        refreshItemRNumberOptions();
        recalcRxTotals();
    }

    function renumberRxRows() {
        document.querySelectorAll('#rxItemsBody tr').forEach((tr, i) => {
            const noEl = tr.querySelector('.rx-row-num');
            if (noEl) noEl.innerText = i + 1;
        });
    }

    function addRxItemRow(preset = null, afterRow = null) {
        const idx = rxItemIdx++;
        const rNums = getRGroupNumbers();
        const rNumVal = preset?.r_number ?? rNums[0];
        const rOpts = (rNums.includes(rNumVal) ? rNums : [rNumVal, ...rNums])
            .map(r => `<option value="${escapeHtmlAttr(r)}" ${r === rNumVal ? 'selected' : ''}>${escapeHtmlAttr(r)}</option>`)
            .join('');

        const matchedProd = preset?.product_id ? rxProducts.find(p => String(p.id) === String(preset.product_id)) : null;
        const qtyVal = preset?.quantity_prescribed ?? 1;
        const priceOpt = preset?.price_option ?? 'resep';
        const discType = preset?.discount_type ?? 'nominal';
        const discVal = preset?.discount_value ?? 0;
        const itemNotes = preset?.item_notes ?? '';
        const dosageVal = preset?.dosage_instructions ?? '';
        const etiketType = preset?.etiket_type ?? (matchedProd?.default_etiket || 'putih');
        const etiketShake = Boolean(preset?.etiket_shake);

        const tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-50/70';
        tr.innerHTML = `
            <td class="py-2 px-2 text-center font-mono font-bold text-slate-500 pt-3 rx-row-num">1</td>
            <td class="py-2 px-2 pt-2">
                <select name="items[${idx}][r_number]" class="rx-rnum-select w-full min-w-[74px] px-2 py-1.5 rounded border border-slate-300 bg-white font-mono font-semibold">
                    ${rOpts}
                </select>
            </td>
            <td class="py-2 px-2 pt-2 relative">
                <input type="hidden" name="items[${idx}][product_id]" value="${matchedProd ? matchedProd.id : ''}" class="rx-prod-id">
                <div class="flex flex-col gap-1">
                    <div class="relative">
                        <input type="text" value="${escapeHtmlAttr(matchedProd ? matchedProd.name : '')}"
                            placeholder="Cari nama, SKU, barcode"
                            oninput="onRxSearchInput(this)" onfocus="onRxSearchInput(this)"
                            autocomplete="off"
                            class="rx-prod-search w-full min-w-[215px] px-2.5 py-1.5 rounded border border-slate-300 bg-white text-xs">
                        <div class="rx-search-dropdown hidden absolute left-0 right-0 top-full mt-0.5 z-30 bg-white border border-slate-300 rounded-lg shadow-lg max-h-56 overflow-y-auto divide-y divide-slate-100"></div>
                    </div>
                    <button type="button" onclick="openRxPickerModal(this.closest('tr'))"
                        class="self-start px-2 py-0.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[10px] font-semibold text-slate-700 cursor-pointer">
                        Cari (tabel)
                    </button>
                </div>
            </td>
            <td class="py-2 px-2 pt-3 text-center font-mono text-slate-600 whitespace-nowrap rx-stock-cell">-</td>
            <td class="py-2 px-2 pt-2">
                <input type="number" step="1" min="1" name="items[${idx}][quantity_prescribed]" value="${qtyVal}" required oninput="recalcRxTotals()"
                    class="rx-qty-input w-full min-w-[72px] px-2 py-1.5 rounded border border-slate-300 text-center font-mono bg-white">
            </td>
            <td class="py-2 px-2 pt-2">
                <select name="items[${idx}][unit_id]" onchange="onRxUnitOrOptionChange(this.closest('tr'))"
                    class="rx-unit-select w-full min-w-[115px] px-2 py-1.5 rounded border border-slate-300 bg-white text-xs">
                    <option value="">-</option>
                </select>
            </td>
            <td class="py-2 px-2 pt-2">
                <select name="items[${idx}][price_option]" onchange="onRxUnitOrOptionChange(this.closest('tr'))"
                    class="rx-price-opt w-full min-w-[120px] px-2 py-1.5 rounded border border-slate-300 bg-white text-xs">
                    <option value="resep" ${priceOpt === 'resep' ? 'selected' : ''}>Harga Resep</option>
                    <option value="reguler" ${priceOpt === 'reguler' ? 'selected' : ''}>Reguler</option>
                    <option value="grosir" ${priceOpt === 'grosir' ? 'selected' : ''}>Grosir</option>
                    <option value="custom" ${priceOpt === 'custom' ? 'selected' : ''}>Manual</option>
                </select>
            </td>
            <td class="py-2 px-2 pt-2">
                <input type="number" step="1" min="0" name="items[${idx}][unit_price]" value="${preset?.unit_price ?? 0}"
                    oninput="onRxManualPriceInput(this.closest('tr'))"
                    class="rx-price-input w-full min-w-[105px] px-2 py-1.5 rounded border border-slate-300 text-right font-mono bg-white">
            </td>
            <td class="py-2 px-2 pt-2">
                <div class="flex items-center gap-1 min-w-[136px]">
                    <select name="items[${idx}][discount_type]" onchange="recalcRxTotals()"
                        class="rx-disc-type w-14 shrink-0 px-1.5 py-1.5 rounded border border-slate-300 bg-white text-[11px] font-semibold">
                        <option value="nominal" ${discType === 'nominal' ? 'selected' : ''}>Rp</option>
                        <option value="percent" ${discType === 'percent' ? 'selected' : ''}>%</option>
                    </select>
                    <input type="number" step="1" min="0" name="items[${idx}][discount_value]" value="${discVal}" oninput="recalcRxTotals()"
                        class="rx-disc-val w-20 px-1.5 py-1.5 rounded border border-slate-300 text-right font-mono bg-white">
                </div>
            </td>
            <td class="py-2 px-2 pt-2.5 text-center">
                <button type="button" onclick="openRxProductInfo(this.closest('tr'))" title="Info HPP & Harga"
                    class="w-6 h-6 rounded-full border border-slate-300 bg-white hover:bg-slate-100 text-slate-600 font-bold text-[11px] inline-flex items-center justify-center cursor-pointer">
                    i
                </button>
            </td>
            <td class="py-2 px-2 pt-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap rx-line-sub">Rp 0</td>
            <td class="py-2 px-2 pt-2">
                <input type="text" name="items[${idx}][item_notes]" value="${escapeHtmlAttr(itemNotes)}" placeholder="Catatan..."
                    class="w-full min-w-[130px] px-2 py-1.5 rounded border border-slate-300 bg-white">
            </td>
            <td class="py-2 px-2 pt-2 space-y-1">
                <input type="text" name="items[${idx}][dosage_instructions]" value="${escapeHtmlAttr(dosageVal)}"
                    placeholder="mis. 3x sehari 1 tablet sesudah makan" required
                    class="rx-dosage-input w-full min-w-[225px] px-2 py-1.5 rounded border border-slate-300 bg-white">
                <div class="flex items-center gap-2">
                    <select name="items[${idx}][etiket_type]" class="rx-etiket-type min-w-[125px] px-2 py-1 rounded border border-slate-300 bg-white text-[11px]">
                        <option value="putih" ${etiketType === 'putih' ? 'selected' : ''}>Putih (dalam)</option>
                        <option value="biru" ${etiketType === 'biru' ? 'selected' : ''}>Biru (luar)</option>
                    </select>
                    <label class="inline-flex items-center gap-1 text-[11px] text-slate-700 cursor-pointer whitespace-nowrap">
                        <input type="checkbox" name="items[${idx}][etiket_shake]" value="1" ${etiketShake ? 'checked' : ''}
                            class="rounded border-slate-300 text-emerald-600">
                        <span>Kocok</span>
                    </label>
                </div>
            </td>
            <td class="py-2 px-2 pt-2 text-center">
                <div class="flex flex-col items-center gap-1">
                    <button type="button" onclick="addRxItemRow(null, this.closest('tr'))"
                        class="w-full px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                        Tambahkan
                    </button>
                    <button type="button" onclick="removeRxItemRow(this.closest('tr'))"
                        class="w-full px-2 py-0.5 rounded border border-slate-300 text-slate-600 hover:bg-rose-50 hover:text-rose-700 text-[11px] cursor-pointer">
                        Hapus
                    </button>
                </div>
            </td>
        `;

        if (afterRow && afterRow.parentNode) {
            afterRow.after(tr);
        } else {
            document.getElementById('rxItemsBody').appendChild(tr);
        }

        if (matchedProd) {
            applyProductToRxRow(tr, matchedProd, preset?.unit_id, preset?.unit_price !== undefined);
        }
        renumberRxRows();
        recalcRxTotals();
    }

    function removeRxItemRow(tr) {
        const rows = document.querySelectorAll('#rxItemsBody tr');
        if (rows.length <= 1) {
            tr.querySelector('.rx-prod-id').value = '';
            tr.querySelector('.rx-prod-search').value = '';
            tr.querySelector('.rx-stock-cell').innerText = '-';
            tr.querySelector('.rx-unit-select').innerHTML = '<option value="">-</option>';
            tr.querySelector('.rx-price-input').value = 0;
            recalcRxTotals();
            return;
        }
        tr.remove();
        renumberRxRows();
        recalcRxTotals();
    }

    function onRxSearchInput(inp) {
        const tr = inp.closest('tr');
        const dd = tr.querySelector('.rx-search-dropdown');
        const q = inp.value.trim().toLowerCase();
        const matches = (q === ''
            ? rxProducts.slice(0, 15)
            : rxProducts.filter(p =>
                p.name.toLowerCase().includes(q)
                || (p.code || '').toLowerCase().includes(q)
                || (p.barcode || '').toLowerCase().includes(q)
            ).slice(0, 15));

        if (matches.length === 0) {
            dd.innerHTML = '<div class="px-3 py-2 text-slate-400">Produk tidak ditemukan</div>';
        } else {
            dd.innerHTML = matches.map(p => `
                <button type="button" onclick="selectRxDropdownProduct(this, ${p.id})"
                    class="w-full text-left px-3 py-2 hover:bg-emerald-50 flex items-center justify-between gap-2 cursor-pointer">
                    <div>
                        <div class="font-bold text-slate-900">${escapeHtmlAttr(p.name)}</div>
                        <div class="text-[10px] font-mono text-slate-400">${escapeHtmlAttr(p.code)} &middot; Stok: ${p.stock} ${escapeHtmlAttr(p.unit)}</div>
                    </div>
                    <div class="font-mono font-bold text-emerald-700 whitespace-nowrap">${formatRpRx(p.rx_price)}</div>
                </button>
            `).join('');
        }
        dd.classList.remove('hidden');
    }

    function selectRxDropdownProduct(btn, productId) {
        const tr = btn.closest('tr');
        const prod = rxProducts.find(p => Number(p.id) === Number(productId));
        if (prod) {
            applyProductToRxRow(tr, prod);
        }
        tr.querySelector('.rx-search-dropdown')?.classList.add('hidden');
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.rx-prod-search') && !e.target.closest('.rx-search-dropdown')) {
            document.querySelectorAll('.rx-search-dropdown').forEach(dd => dd.classList.add('hidden'));
        }
    });

    function applyProductToRxRow(tr, prod, presetUnitId = null, keepExistingPrice = false) {
        tr.querySelector('.rx-prod-id').value = prod.id;
        tr.querySelector('.rx-prod-search').value = prod.name;
        tr.querySelector('.rx-stock-cell').innerText = `${prod.stock} ${prod.unit_code || prod.unit}`;

        const unitSel = tr.querySelector('.rx-unit-select');
        const targetUid = presetUnitId ? String(presetUnitId) : String(prod.unit_id);
        unitSel.innerHTML = (prod.units || []).map(u =>
            `<option value="${u.id}" data-factor="${u.factor}" data-pkg-sell="${u.sell_price}" ${String(u.id) === targetUid ? 'selected' : ''}>${escapeHtmlAttr(u.name)}${u.factor > 1 ? ' (isi ' + u.factor + ')' : ''}</option>`
        ).join('');

        const etiketSel = tr.querySelector('.rx-etiket-type');
        if (etiketSel && !keepExistingPrice) {
            etiketSel.value = prod.default_etiket || 'putih';
        }

        const dosageInp = tr.querySelector('.rx-dosage-input');
        if (dosageInp && dosageInp.value.trim() === '') {
            dosageInp.value = '3 x sehari 1 tablet sesudah makan';
        }

        if (!keepExistingPrice) {
            onRxUnitOrOptionChange(tr);
        }
    }

    function onRxUnitOrOptionChange(tr) {
        const pid = tr.querySelector('.rx-prod-id')?.value;
        const prod = rxProducts.find(p => String(p.id) === String(pid));
        if (!prod) return;

        const unitSel = tr.querySelector('.rx-unit-select');
        const optSel = tr.querySelector('.rx-price-opt');
        const selectedUnitOpt = unitSel.options[unitSel.selectedIndex];
        const factor = parseFloat(selectedUnitOpt?.dataset?.factor || '1') || 1;
        const pkgSell = parseFloat(selectedUnitOpt?.dataset?.pkgSell || '0') || 0;
        const priceOpt = optSel?.value || 'resep';
        const priceInp = tr.querySelector('.rx-price-input');

        if (priceOpt === 'custom') return;

        let newPrice = prod.rx_price;
        if (priceOpt === 'reguler') {
            newPrice = factor > 1 && pkgSell > 0 ? pkgSell : Math.round(prod.sell_price * factor);
        } else if (priceOpt === 'grosir') {
            newPrice = Math.round(prod.wholesale_price * factor);
        } else {
            newPrice = Math.round(prod.rx_price * factor);
        }

        if (priceInp) priceInp.value = newPrice;
        recalcRxTotals();
    }

    function onRxManualPriceInput(tr) {
        const optSel = tr.querySelector('.rx-price-opt');
        if (optSel) optSel.value = 'custom';
        recalcRxTotals();
    }

    function openRxPickerModal(tr) {
        rxPickerTargetRow = tr;
        document.getElementById('rxPickerSearchInput').value = '';
        renderRxPickerRows();
        document.getElementById('rxProductPickerModal').classList.remove('hidden');
        setTimeout(() => document.getElementById('rxPickerSearchInput').focus(), 50);
    }

    function closeRxPickerModal() {
        document.getElementById('rxProductPickerModal').classList.add('hidden');
        rxPickerTargetRow = null;
    }

    function renderRxPickerRows() {
        const q = (document.getElementById('rxPickerSearchInput')?.value || '').trim().toLowerCase();
        const list = q === ''
            ? rxProducts.slice(0, 60)
            : rxProducts.filter(p =>
                p.name.toLowerCase().includes(q)
                || (p.code || '').toLowerCase().includes(q)
                || (p.barcode || '').toLowerCase().includes(q)
            ).slice(0, 60);

        const tbody = document.getElementById('rxPickerBody');
        if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-6 text-center text-slate-400">Tidak ada produk yang cocok.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(p => `
            <tr class="hover:bg-slate-50">
                <td class="py-2 px-3 font-bold text-slate-900">${escapeHtmlAttr(p.name)}</td>
                <td class="py-2 px-3 font-mono text-slate-500">${escapeHtmlAttr(p.code)}${p.barcode ? ' / ' + escapeHtmlAttr(p.barcode) : ''}</td>
                <td class="py-2 px-3 text-center font-mono">${p.stock} ${escapeHtmlAttr(p.unit_code || p.unit)}</td>
                <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">${formatRpRx(p.rx_price)}</td>
                <td class="py-2 px-3 text-right font-mono">${formatRpRx(p.sell_price)}</td>
                <td class="py-2 px-3 text-right font-mono">${formatRpRx(p.wholesale_price)}</td>
                <td class="py-2 px-3 text-center">
                    <button type="button" onclick="pickProductForRxRow(${p.id})"
                        class="px-3 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Pilih</button>
                </td>
            </tr>
        `).join('');
    }

    function pickProductForRxRow(productId) {
        if (!rxPickerTargetRow) return;
        const prod = rxProducts.find(p => Number(p.id) === Number(productId));
        if (prod) {
            applyProductToRxRow(rxPickerTargetRow, prod);
        }
        closeRxPickerModal();
    }

    function openRxProductInfo(tr) {
        const pid = tr.querySelector('.rx-prod-id')?.value;
        const prod = rxProducts.find(p => String(p.id) === String(pid));
        const title = document.getElementById('rxInfoTitle');
        const content = document.getElementById('rxInfoContent');

        if (!prod) {
            title.innerText = 'Info Produk';
            content.innerHTML = '<p class="text-slate-500">Pilih produk terlebih dahulu untuk melihat detail harga dan stok.</p>';
        } else {
            title.innerText = `${prod.name} (${prod.code})`;
            const buyRow = rxCostLocked ? '' : `<div class="flex justify-between py-1 border-b border-slate-100"><span>HPP / Harga Beli:</span><span class="font-mono font-bold">${formatRpRx(prod.buy_price)}</span></div>`;
            content.innerHTML = `
                <div class="flex justify-between py-1 border-b border-slate-100"><span>Stok Cabang Tersedia:</span><span class="font-mono font-bold">${prod.stock} ${escapeHtmlAttr(prod.unit)}</span></div>
                ${buyRow}
                <div class="flex justify-between py-1 border-b border-slate-100"><span>Harga Resep:</span><span class="font-mono font-bold text-emerald-700">${formatRpRx(prod.rx_price)}</span></div>
                <div class="flex justify-between py-1 border-b border-slate-100"><span>Harga Reguler:</span><span class="font-mono font-bold">${formatRpRx(prod.sell_price)}</span></div>
                <div class="flex justify-between py-1"><span>Harga Grosir:</span><span class="font-mono font-bold">${formatRpRx(prod.wholesale_price)}</span></div>
            `;
        }
        document.getElementById('rxProductInfoModal').classList.remove('hidden');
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
            const gross = qty * price;
            const discType = tr.querySelector('.rx-disc-type')?.value || 'nominal';
            const discVal = parseFloat(tr.querySelector('.rx-disc-val')?.value) || 0;
            const discAmt = discType === 'percent'
                ? Math.round(gross * (Math.min(100, Math.max(0, discVal)) / 100))
                : Math.min(gross, Math.max(0, discVal));
            const sub = Math.max(0, gross - discAmt);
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
        const rows = document.querySelectorAll('#rxItemsBody tr');
        for (const tr of rows) {
            const pid = tr.querySelector('.rx-prod-id')?.value;
            if (!pid) {
                const searchInp = tr.querySelector('.rx-prod-search');
                searchInp?.focus();
                alert('Silakan pilih produk obat pada semua baris resep terlebih dahulu.');
                return;
            }
        }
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
