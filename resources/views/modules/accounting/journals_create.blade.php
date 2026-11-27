@extends('layouts.app')

@section('title', 'Buat Voucher Jurnal Umum Manual')

@section('content')
<div x-data="{
    description: @js(old('description', '')),
    entryDate: @js(old('entry_date', date('Y-m-d'))),
    debitAccount: @js(old('lines.0.account_code', '6-1002')),
    debitAmount: {{ (float) old('lines.0.debit', 150000) }},
    debitMemo: @js(old('lines.0.memo', '')),
    creditAccount: @js(old('lines.1.account_code', '1-1001')),
    creditAmount: {{ (float) old('lines.1.credit', 150000) }},
    creditMemo: @js(old('lines.1.memo', '')),
    syncCreditWithDebit() {
        this.creditAmount = this.debitAmount;
    },
    formatRupiah(val) {
        return new Intl.NumberFormat('id-ID').format(Math.round(val || 0));
    },
    get isBalanced() {
        const d = parseFloat(this.debitAmount) || 0;
        const c = parseFloat(this.creditAmount) || 0;
        return d > 0 && c > 0 && Math.abs(d - c) < 0.01;
    },
    get diffAmount() {
        const d = parseFloat(this.debitAmount) || 0;
        const c = parseFloat(this.creditAmount) || 0;
        return Math.abs(d - c);
    },
    applyPreset(type) {
        if (type === 'listrik') {
            this.description = 'Pembayaran Listrik PLN & Utilitas Apotek';
            this.debitAccount = '6-1002';
            this.creditAccount = '1-1001';
            this.debitMemo = 'Beban Listrik PLN';
            this.creditMemo = 'Uang Kas Kasir';
        } else if (type === 'atk') {
            this.description = 'Pembelian Kantong Plastik, Kresek & ATK Apotek';
            this.debitAccount = '6-1002';
            this.creditAccount = '1-1001';
            this.debitMemo = 'Plastik & ATK';
            this.creditMemo = 'Uang Kas Kasir';
        } else if (type === 'gaji') {
            this.description = 'Pembayaran Gaji / Uang Saku Karyawan';
            this.debitAccount = '6-1001';
            this.creditAccount = '1-1001';
            this.debitMemo = 'Gaji Staf';
            this.creditMemo = 'Uang Kas Kasir';
        } else if (type === 'setor_bank') {
            this.description = 'Setoran Kas Tunai Kasir ke Rekening Bank';
            this.debitAccount = '1-1002';
            this.creditAccount = '1-1001';
            this.debitMemo = 'Rekening Bank Bertambah';
            this.creditMemo = 'Kas Kasir Berkurang';
        } else if (type === 'modal') {
            this.description = 'Setoran Tambahan Modal Usaha Pemilik';
            this.debitAccount = '1-1001';
            this.creditAccount = '3-1001';
            this.debitMemo = 'Kas Kasir Menerima';
            this.creditMemo = 'Modal Pemilik';
        }
    }
}" class="max-w-4xl space-y-4">

    <!-- Header -->
    <div class="space-y-1">
        <a href="{{ route('accounting.journals') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Jurnal Umum
        </a>
        <h1 class="text-lg font-bold text-slate-900">Buat Voucher Jurnal Umum Manual</h1>
        <p class="text-xs text-slate-500">Catat pengeluaran atau pemasukan operasional toko di luar transaksi POS dan Pembelian PBF.</p>
    </div>

    <!-- Template Pilihan Cepat -->
    <div class="bg-white border border-slate-200 rounded-lg p-3.5 space-y-2 shadow-xs">
        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Pilih Cepat Jenis Transaksi</span>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="applyPreset('listrik')" class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded text-xs font-semibold text-slate-700 transition">
                Bayar Listrik / Air
            </button>
            <button type="button" @click="applyPreset('atk')" class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded text-xs font-semibold text-slate-700 transition">
                Beli Kresek / ATK
            </button>
            <button type="button" @click="applyPreset('gaji')" class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded text-xs font-semibold text-slate-700 transition">
                Bayar Gaji / Lembur
            </button>
            <button type="button" @click="applyPreset('setor_bank')" class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded text-xs font-semibold text-slate-700 transition">
                Setor Kasir ke Bank
            </button>
            <button type="button" @click="applyPreset('modal')" class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded text-xs font-semibold text-slate-700 transition">
                Setor Modal Awal
            </button>
        </div>
    </div>

    <!-- Form Utama -->
    <form method="POST" action="{{ route('accounting.journals.store') }}" class="bg-white border border-slate-200 rounded-lg p-5 space-y-4 text-xs shadow-xs">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Keterangan / Deskripsi Transaksi <span class="text-rose-500">*</span></label>
                <input type="text" name="description" x-model="description" required placeholder="Contoh: Pembayaran Listrik PLN Apotek Bulan Ini..." class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Entri <span class="text-rose-500">*</span></label>
                <input type="date" name="entry_date" x-model="entryDate" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white font-mono">
            </div>
        </div>

        <!-- Baris Debit & Kredit -->
        <div class="space-y-3 pt-1">
            <!-- 1. DEBIT -->
            <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/50 space-y-2">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <span class="font-bold text-slate-900">1. Akun Debit (Tujuan / Pos Biaya yang Dikeluarkan)</span>
                    <span class="text-[11px] text-slate-500">Contoh: Beban Listrik, Beban Gaji, dsb.</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    <div class="sm:col-span-6">
                        <select name="lines[0][account_code]" x-model="debitAccount" required class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
                            @foreach($accounts as $acc)
                                @php
                                    $extraHint = '';
                                    if ($acc->code === '6-1002') $extraHint = ' (Listrik, Air, WiFi, ATK)';
                                    elseif ($acc->code === '1-1001') $extraHint = ' (Uang Laci Kasir)';
                                    elseif ($acc->code === '1-1002') $extraHint = ' (Transfer / M-Banking)';
                                @endphp
                                <option value="{{ $acc->code }}">{{ $acc->code }} - {{ $acc->name }}{{ $extraHint }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <input type="number" step="1" min="1" name="lines[0][debit]" x-model.number="debitAmount" @input="syncCreditWithDebit()" required placeholder="Nominal Rp" class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded font-mono font-bold text-slate-900 text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    </div>
                    <div class="sm:col-span-3">
                        <input type="text" name="lines[0][memo]" x-model="debitMemo" placeholder="Catatan tambahan..." class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
                        <input type="hidden" name="lines[0][credit]" value="0">
                    </div>
                </div>
            </div>

            <!-- 2. KREDIT -->
            <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/50 space-y-2">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <span class="font-bold text-slate-900">2. Akun Kredit (Sumber Uang / Dari Mana Uangnya Keluar)</span>
                    <span class="text-[11px] text-slate-500">Contoh: Kas di Kasir jika tunai, atau Kas di Bank jika transfer.</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    <div class="sm:col-span-6">
                        <select name="lines[1][account_code]" x-model="creditAccount" required class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
                            @foreach($accounts as $acc)
                                @php
                                    $extraHint = '';
                                    if ($acc->code === '6-1002') $extraHint = ' (Listrik, Air, WiFi, ATK)';
                                    elseif ($acc->code === '1-1001') $extraHint = ' (Uang Laci Kasir)';
                                    elseif ($acc->code === '1-1002') $extraHint = ' (Transfer / M-Banking)';
                                @endphp
                                <option value="{{ $acc->code }}">{{ $acc->code }} - {{ $acc->name }}{{ $extraHint }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <input type="number" step="1" min="1" name="lines[1][credit]" x-model.number="creditAmount" required placeholder="Nominal Rp" class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded font-mono font-bold text-slate-900 text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
                    </div>
                    <div class="sm:col-span-3">
                        <input type="text" name="lines[1][memo]" x-model="creditMemo" placeholder="Catatan tambahan..." class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded text-xs focus:ring-1 focus:ring-slate-900 focus:outline-none">
                        <input type="hidden" name="lines[1][debit]" value="0">
                    </div>
                </div>
            </div>

            <!-- Indikator Keseimbangan -->
            <div>
                <template x-if="isBalanced">
                    <div class="flex items-center justify-between px-3.5 py-2.5 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-800 text-xs font-semibold">
                        <span>Debit &amp; Kredit Seimbang (Balance)</span>
                        <span class="font-mono">Rp <span x-text="formatRupiah(debitAmount)"></span></span>
                    </div>
                </template>
                <template x-if="!isBalanced">
                    <div class="flex items-center justify-between px-3.5 py-2.5 bg-rose-50 border border-rose-200 rounded-lg text-rose-800 text-xs font-semibold">
                        <span>Belum Seimbang! Selisih: Rp <span x-text="formatRupiah(diffAmount)"></span></span>
                        <button type="button" @click="syncCreditWithDebit()" class="underline hover:text-rose-900">
                            Samakan Otomatis &rarr;
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- Tombol Aksi -->
        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('accounting.journals') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium transition">
                Batal
            </a>
            <button type="submit" :disabled="!isBalanced" :class="isBalanced ? 'bg-slate-900 hover:bg-slate-800 text-white cursor-pointer' : 'bg-slate-300 text-slate-500 cursor-not-allowed'" class="px-5 py-2 rounded-md font-semibold transition">
                Posting Jurnal
            </button>
        </div>
    </form>
</div>
@endsection
