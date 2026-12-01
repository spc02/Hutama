@extends('layouts.app')

@section('title', 'Buku Panduan & SOP Lengkap ERP Apotek Hutama')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="guideBook()">

    <!-- Header Buku Panduan -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold mb-2">
                    <span>BUKU MANUAL OPERASIONAL</span>
                    <span>&bull;</span>
                    <span>EDISI TERBARU</span>
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Buku Panduan Lengkap &amp; Skenario Kejadian Nyata ERP Apotek Hutama</h1>
                <p class="text-xs text-slate-500 mt-1 max-w-3xl leading-relaxed">
                    Berisi panduan persiapan buka toko dari nol, SOP harian kasir, 14 skenario kejadian nyata di apotek lengkap dengan dampak stok &amp; jurnalnya, kamus fungsi setiap menu, arti kode akun COA, serta pemecahan masalah.
                </p>
            </div>
            <div class="flex items-center gap-2 print:hidden flex-shrink-0">
                <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 shadow-xs cursor-pointer">
                    <span>Cetak / Simpan Buku PDF</span>
                </button>
            </div>
        </div>

        <!-- Pencarian & Filter Peran -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-3 border-t border-slate-100 print:hidden">
            <div class="md:col-span-7 relative">
                <input type="text" x-model="search" placeholder="Cari kejadian, menu, kode akun, atau pesan error (misal: split, tukar barang, stok awal, 1-1004, shift)..."
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-1 focus:ring-emerald-600 focus:outline-none">
            </div>
            <div class="md:col-span-5 flex flex-wrap items-center gap-1.5 text-xs">
                <span class="text-slate-500 font-semibold mr-1">Peran:</span>
                <button type="button" @click="roleFilter = 'all'"
                    :class="roleFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="px-3 py-1.5 rounded-lg font-semibold cursor-pointer">Semua</button>
                <button type="button" @click="roleFilter = 'kasir'"
                    :class="roleFilter === 'kasir' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="px-3 py-1.5 rounded-lg font-semibold cursor-pointer">Kasir (Harian)</button>
                <button type="button" @click="roleFilter = 'owner'"
                    :class="roleFilter === 'owner' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="px-3 py-1.5 rounded-lg font-semibold cursor-pointer">Owner / Pemilik</button>
            </div>
        </div>

        <!-- Daftar Isi Cepat -->
        <div class="flex flex-wrap gap-2 text-xs pt-1 print:hidden">
            <a href="#bab-1" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Bab 1: Mulai dari Nol</a>
            <a href="#bab-2" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Bab 2: SOP Harian Kasir</a>
            <a href="#bab-3" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Bab 3: 14 Skenario Kejadian Nyata</a>
            <a href="#bab-4" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Bab 4: Kamus Fungsi Menu &amp; COA</a>
            <a href="#bab-5" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Bab 5: Pemecahan Masalah</a>
        </div>
    </div>

    <!-- BAB 1: MULAI DARI NOL (OWNER) -->
    <section id="bab-1" x-show="roleFilter !== 'kasir'" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <div class="text-[11px] font-bold text-indigo-700 uppercase tracking-wide">Bab 1 &bull; Khusus Owner / Saat Pertama Buka Sistem</div>
            <h2 class="text-base font-extrabold text-slate-900 mt-0.5">Checklist Hari Pertama: Urutan Mulai dari Nol</h2>
            <p class="text-xs text-slate-500 mt-0.5">Ikuti urutan ini agar saldo Kas, Persediaan, dan Laporan Neraca langsung benar sejak hari pertama.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs leading-relaxed">
            <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-emerald-950">Langkah 1 &bull; Input Modal Awal Uang (Kas &amp; Bank)</span>
                    <a href="{{ route('accounting.journals') }}" class="text-[11px] font-bold text-emerald-700 hover:underline print:hidden">Buka Jurnal &rarr;</a>
                </div>
                <p class="text-emerald-900">Wajib diisi pertama kali agar saldo kas tidak minus saat bayar faktur/biaya.</p>
                <ol class="list-decimal pl-4 space-y-1 text-emerald-900">
                    <li>Buka <strong>Akuntansi &rarr; Jurnal Umum &rarr; + Input Jurnal Manual</strong>.</li>
                    <li>Baris 1: <strong>Debit</strong> <code>1-1001</code> (Kas) atau <code>1-1002</code> (Bank) senilai uang tunai/rekening awal.</li>
                    <li>Baris 2: <strong>Kredit</strong> <code>3-1001</code> (Modal Pemilik) senilai jumlah yang sama, lalu simpan.</li>
                </ol>
            </div>

            <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-blue-950">Langkah 2 &bull; Input Stok Awal (Tanpa Faktur)</span>
                    <a href="{{ route('inventory.opening_stock') }}" class="text-[11px] font-bold text-blue-700 hover:underline print:hidden">Buka Stok Awal &rarr;</a>
                </div>
                <p class="text-blue-900">Untuk stok obat yang sudah ada di rak sejak sebelum pakai sistem ini.</p>
                <ol class="list-decimal pl-4 space-y-1 text-blue-900">
                    <li>Buka <strong>Stok &amp; Gudang &rarr; Stok Awal (Tanpa Faktur)</strong>.</li>
                    <li>Klik <strong>Download Template CSV</strong>, isi kolom <code>qty_stok_awal</code>, <code>no_batch</code>, <code>expired_date</code>, dan <code>hpp_modal</code> di Excel.</li>
                    <li>Upload CSV: sistem otomatis membuat Batch + Kartu Stok + Jurnal <code>1-1004</code> vs <code>3-1001</code> tanpa memotong Kas.</li>
                </ol>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-slate-900">Langkah 3 &bull; Cek Master Shift, Karyawan &amp; Toko</span>
                    <a href="{{ route('work_shifts.index') }}" class="text-[11px] font-bold text-slate-700 hover:underline print:hidden">Buka Shift &rarr;</a>
                </div>
                <ol class="list-decimal pl-4 space-y-1 text-slate-600">
                    <li>Atur jam kerja (maks. 3 shift) di <strong>Master Bisnis &rarr; Master Shift</strong>.</li>
                    <li>Pastikan data karyawan &amp; gaji pokok ada di <strong>HR &rarr; Karyawan</strong>.</li>
                    <li>Cek alamat/SIA cabang &amp; target bulanan di <strong>Master Bisnis &rarr; Cabang Apotek / Target</strong>.</li>
                </ol>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-slate-900">Langkah 4 &bull; Pengaturan Struk, PPN, QRIS &amp; AI</span>
                    <a href="{{ route('settings.customization') }}" class="text-[11px] font-bold text-slate-700 hover:underline print:hidden">Buka Pengaturan &rarr;</a>
                </div>
                <ol class="list-decimal pl-4 space-y-1 text-slate-600">
                    <li>Buka <strong>Pengaturan &rarr; Pengaturan Toko</strong>. Di tab <strong>Struk &amp; Kasir</strong> isi header/footer struk dan Tarif PPN POS (%); di tab <strong>Pembayaran QRIS</strong> tempel payload QRIS statis.</li>
                    <li>Atur <strong>Potongan Keterlambatan/Hari</strong> di tab <strong>SDM &amp; Gaji</strong> (default 0).</li>
                    <li>Masukkan API Key AI di tab <strong>Integrasi AI</strong> bila ingin pakai fitur scan foto faktur PBF otomatis.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- BAB 2: SOP HARIAN KASIR -->
    <section id="bab-2" x-show="roleFilter !== 'owner'" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <div class="text-[11px] font-bold text-emerald-700 uppercase tracking-wide">Bab 2 &bull; SOP Rutin Staf Shift / Kasir (1 Shift = 1 Orang)</div>
            <h2 class="text-base font-extrabold text-slate-900 mt-0.5">Alur Kerja Harian dari Datang Sampai Pulang</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs leading-relaxed">
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
                <div class="text-[11px] font-extrabold text-emerald-700 uppercase">1. Saat Datang</div>
                <div class="font-bold text-slate-900">Absen Masuk HR</div>
                <p class="text-slate-600">Buka <strong>HR &rarr; Absensi</strong> dan klik <strong>Absen Masuk</strong>. Sistem otomatis mencatat jam hadir, status terlambat, dan menutup absen shift sebelumnya.</p>
            </div>
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
                <div class="text-[11px] font-extrabold text-emerald-700 uppercase">2. Mulai Jualan</div>
                <div class="font-bold text-slate-900">Langsung Buka POS Kasir</div>
                <p class="text-slate-600">Tidak perlu buka/tutup shift manual: begitu sudah Absen Masuk, kasir bisa langsung transaksi di <strong>POS Kasir (F2)</strong> (kecuali cabang mengaktifkan mode wajib shift).</p>
            </div>
            <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/60 space-y-1.5">
                <div class="text-[11px] font-extrabold text-emerald-700 uppercase">3. Selama Shift</div>
                <div class="font-bold text-emerald-950">POS, Resep &amp; Terima PBF</div>
                <p class="text-emerald-900">Layani pasien di <strong>POS Kasir (F2)</strong>, validasi resep, catat obat kosong jika habis, serta terima barang PBF jika ada pengiriman masuk.</p>
            </div>
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
                <div class="text-[11px] font-extrabold text-emerald-700 uppercase">4. Akhir Shift</div>
                <div class="font-bold text-slate-900">Tutup Shift &amp; Pulang</div>
                <p class="text-slate-600">Hitung uang fisik laci, klik <strong>Tutup Shift</strong> untuk cek selisih kas, lalu klik <strong>Absen Pulang</strong> di menu HR &rarr; Absensi.</p>
            </div>
        </div>
    </section>

    <!-- BAB 3: BUKU KASUS KEJADIAN NYATA -->
    <section id="bab-3" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
        <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <div class="text-[11px] font-bold text-blue-700 uppercase tracking-wide">Bab 3 &bull; Playbook Lapangan</div>
                <h2 class="text-base font-extrabold text-slate-900 mt-0.5">14 Skenario Kejadian Nyata di Apotek</h2>
                <p class="text-xs text-slate-500">Panduan praktis: <em>"Kalau ada kejadian seperti ini, apa yang harus dilakukan di sistem dan apa efeknya?"</em></p>
            </div>
            <span class="text-xs font-mono font-semibold text-slate-500" x-text="`Menampilkan ${filteredScenarios.length} skenario`"></span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs leading-relaxed">
            <template x-for="sc in filteredScenarios" :key="sc.id">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5 flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide"
                                    :class="sc.role === 'kasir' ? 'bg-emerald-100 text-emerald-800' : (sc.role === 'owner' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-800')"
                                    x-text="sc.badge"></span>
                                <h3 class="text-sm font-bold text-slate-900 mt-1" x-text="sc.title"></h3>
                            </div>
                            <a :href="sc.url" class="text-[11px] font-bold text-emerald-700 hover:underline whitespace-nowrap print:hidden">Buka &rarr;</a>
                        </div>

                        <p class="text-slate-600"><strong class="text-slate-800">Kejadian:</strong> <span x-text="sc.situation"></span></p>

                        <div>
                            <div class="font-bold text-slate-800 mb-1">Langkah di Sistem:</div>
                            <ol class="list-decimal pl-4 space-y-0.5 text-slate-600">
                                <template x-for="(step, i) in sc.steps" :key="i">
                                    <li x-text="step"></li>
                                </template>
                            </ol>
                        </div>
                    </div>

                    <div class="p-2.5 rounded-lg bg-white border border-slate-200 text-[11px] text-slate-700">
                        <strong class="text-slate-900">Dampak Otomatis:</strong> <span x-text="sc.impact"></span>
                    </div>
                </div>
            </template>

            <div x-show="filteredScenarios.length === 0" class="md:col-span-2 py-8 text-center text-slate-400 text-xs">
                Tidak ada skenario yang cocok dengan pencarian Anda.
            </div>
        </div>
    </section>

    <!-- BAB 4: KAMUS FUNGSI MENU & KODE AKUN COA -->
    <section id="bab-4" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="border-b border-slate-100 pb-3">
            <div class="text-[11px] font-bold text-amber-700 uppercase tracking-wide">Bab 4 &bull; Referensi Menu &amp; Akuntansi</div>
            <h2 class="text-base font-extrabold text-slate-900 mt-0.5">Kamus Fungsi Setiap Menu &amp; Kode Akun (COA)</h2>
            <p class="text-xs text-slate-500">Penjelasan singkat agar setiap staf paham kegunaan masing-masing menu dan arti angka di pembukuan.</p>
        </div>

        <!-- Tabel Kamus Menu -->
        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold text-[11px] uppercase">
                    <tr>
                        <th class="py-2.5 px-3">Menu / Fitur</th>
                        <th class="py-2.5 px-3">Untuk Apa &amp; Kapan Dipakai?</th>
                        <th class="py-2.5 px-3 w-28">Siapa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <template x-for="m in filteredMenusDict" :key="m.name">
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-3 font-bold text-slate-900">
                                <div x-text="m.name"></div>
                                <div class="text-[10px] font-normal text-slate-400" x-text="m.group"></div>
                            </td>
                            <td class="py-2.5 px-3 leading-relaxed" x-text="m.desc"></td>
                            <td class="py-2.5 px-3">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold"
                                    :class="m.role === 'owner' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800'"
                                    x-text="m.who"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Tabel Kode Akun COA -->
        <div class="space-y-2">
            <h3 class="text-sm font-bold text-slate-900">Arti Kode Akun Bagan Akun (COA) Standar</h3>
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold text-[11px] uppercase">
                        <tr>
                            <th class="py-2 px-3 w-24">Kode</th>
                            <th class="py-2 px-3">Nama Akun</th>
                            <th class="py-2 px-3">Kategori</th>
                            <th class="py-2 px-3">Penjelasan Mudah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <template x-for="c in filteredCoas" :key="c.code">
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold text-slate-900" x-text="c.code"></td>
                                <td class="py-2 px-3 font-semibold" x-text="c.name"></td>
                                <td class="py-2 px-3 text-[11px] uppercase text-slate-500" x-text="c.type"></td>
                                <td class="py-2 px-3 text-slate-600" x-text="c.note"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- BAB 5: PEMECAHAN MASALAH (TROUBLESHOOTING) -->
    <section id="bab-5" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <div class="text-[11px] font-bold text-rose-700 uppercase tracking-wide">Bab 5 &bull; Troubleshooting</div>
            <h2 class="text-base font-extrabold text-slate-900 mt-0.5">Solusi Jika Muncul Pesan Error / Kendala Umum</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-xs leading-relaxed">
            <template x-for="tr in filteredTroubles" :key="tr.q">
                <div class="p-4 rounded-xl border border-rose-200/80 bg-rose-50/40 space-y-1.5">
                    <div class="font-bold text-rose-950" x-text="tr.q"></div>
                    <p class="text-slate-600"><strong class="text-slate-800">Penyebab:</strong> <span x-text="tr.cause"></span></p>
                    <p class="text-emerald-900"><strong>Solusi:</strong> <span x-text="tr.fix"></span></p>
                </div>
            </template>
        </div>
    </section>

</div>

<script>
    function guideBook() {
        return {
            search: '',
            roleFilter: 'all',
            scenarios: [
                {
                    id: 1,
                    role: 'kasir',
                    badge: 'Kasir • Penjualan',
                    title: '1. Pasien Beli Obat Tunai / QRIS / Transfer',
                    url: '{{ route('sales.pos') }}',
                    situation: 'Pasien datang membeli beberapa item obat bebas atau alkes dan membayar lunas saat itu juga.',
                    steps: [
                        'Pastikan Shift Kasir sudah dibuka.',
                        'Tekan F2 / klik kolom cari, ketik nama obat atau scan barcode, tekan Enter.',
                        'Tekan F4, pilih metode bayar (Tunai / QRIS Dinamis / Transfer), lalu tekan F9 untuk simpan & cetak struk.'
                    ],
                    impact: 'Stok berkurang otomatis dari batch paling cepat expired (FEFO), kas shift bertambah (jika Tunai), jurnal Kas/Bank vs Penjualan + HPP vs Persediaan terbentuk otomatis.'
                },
                {
                    id: 2,
                    role: 'kasir',
                    badge: 'Kasir • Penjualan',
                    title: '2. Pasien Bayar Campur Tunai + QRIS (Split Payment)',
                    url: '{{ route('sales.pos') }}',
                    situation: 'Total belanja Rp 100.000, pasien hanya membawa uang tunai Rp 40.000 dan sisanya Rp 60.000 bayar pakai QRIS/Transfer.',
                    steps: [
                        'Masukkan semua obat ke keranjang POS seperti biasa.',
                        'Di metode pembayaran pilih Split Payment.',
                        'Isi baris 1: Tunai Rp 40.000, baris 2: QRIS Rp 60.000, lalu simpan.'
                    ],
                    impact: 'Uang Tunai Rp 40.000 masuk ke laci shift & akun 1-1001 Kas, sedangkan Rp 60.000 masuk ke akun 1-1002 Bank.'
                },
                {
                    id: 3,
                    role: 'kasir',
                    badge: 'Kasir • Piutang',
                    title: '3. Klinik / Pelanggan Langganan Beli Tempo (Kredit)',
                    url: '{{ route('sales.receivables') }}',
                    situation: 'Pelanggan/klinik rekanan mengambil obat hari ini dan baru membayar minggu depan (atau baru bayar DP sebagian).',
                    steps: [
                        'Di POS wajib pilih nama Pelanggan terlebih dahulu.',
                        'Pilih metode bayar Kredit / Tempo, isi DP (bisa 0) & tanggal jatuh tempo.',
                        'Saat pelanggan melunasi nanti, buka menu Penjualan -> Piutang Pelanggan & klik Bayar.'
                    ],
                    impact: 'Sisa tagihan dicatat ke akun 1-1003 Piutang Pelanggan. Saat dilunasi, Piutang berkurang dan Kas/Bank bertambah.'
                },
                {
                    id: 4,
                    role: 'kasir',
                    badge: 'Kasir • Resep',
                    title: '4. Pasien Membawa Resep Dokter',
                    url: '{{ route('prescriptions.index') }}',
                    situation: 'Pasien menebus resep dokter yang membutuhkan aturan pakai (Signa) serta label etiket obat.',
                    steps: [
                        'Buka Penjualan -> Penjualan Resep -> + Input Resep Baru.',
                        'Pilih Dokter, isi nama Pasien, daftar obat, dosis/aturan pakai, dan jenis etiket (Putih/Biru).',
                        'Validasi resep, cetak etiket, lalu klik Proses ke Kasir POS untuk pembayaran.'
                    ],
                    impact: 'Omzet masuk ke akun Pendapatan Resep (4-1002) dan riwayat resep pasien tersimpan untuk penelusuran BPOM.'
                },
                {
                    id: 5,
                    role: 'kasir',
                    badge: 'Kasir • Antrean',
                    title: '5. Pasien Masih Tanya Keluarga / Antri (Hold Cart)',
                    url: '{{ route('sales.pos') }}',
                    situation: 'Obat sudah discan di POS, tetapi pasien bilang sebentar mau ambil uang atau tanya keluarga, sementara di belakang ada antrean lain.',
                    steps: [
                        'Klik tombol Hold / Tahan Transaksi dan beri nama label (misal: Ibu Ani).',
                        'Layani pembeli berikutnya di kasir seperti biasa.',
                        'Saat pasien pertama kembali, buka Daftar Hold dan klik Lanjutkan.'
                    ],
                    impact: 'Keranjang tersimpan aman tanpa mengurangi stok sampai benar-benar dibayar/checkout.'
                },
                {
                    id: 6,
                    role: 'kasir',
                    badge: 'Kasir • Defecta',
                    title: '6. Pasien Mencari Obat yang Stoknya Kosong',
                    url: '{{ route('sales.missed') }}',
                    situation: 'Pasien menanyakan obat tertentu namun stok di apotek sedang habis atau belum dijual.',
                    steps: [
                        'Catat permintaan tersebut di Catatan Obat Kosong (bisa langsung dari POS/menu Penjualan).',
                        'Isi nama obat yang dicari dan jumlah permintaan pasien.'
                    ],
                    impact: 'Owner/bagian pembelian tahu obat apa yang banyak dicari sehingga bisa segera diorder ke PBF.'
                },
                {
                    id: 7,
                    role: 'kasir',
                    badge: 'Kasir • Retur',
                    title: '7. Pasien Mengembalikan Obat Minta Uang Kembali',
                    url: '{{ route('sales.returns') }}',
                    situation: 'Pasien batal membeli atau salah dosis dan mengembalikan obat yang masih utuh.',
                    steps: [
                        'Buka Penjualan -> Retur Penjualan -> + Input Retur.',
                        'Pilih nomor faktur asal, centang item & qty yang dikembalikan, pilih kompensasi Uang (Tunai/Transfer) dan isi alasan.',
                        'Simpan retur.'
                    ],
                    impact: 'Stok otomatis masuk kembali ke batch asal, kas shift berkurang, dan jurnal retur penjualan + penyesuaian HPP tercatat otomatis.'
                },
                {
                    id: 8,
                    role: 'kasir',
                    badge: 'Kasir • Retur',
                    title: '8. Pasien Tukar Barang (Beda Obat / Beda Harga)',
                    url: '{{ route('sales.returns') }}',
                    situation: 'Pasien mengembalikan obat A (Rp 5.000) dan menukarnya dengan obat B (Rp 10.000 atau Rp 3.000).',
                    steps: [
                        'Buka Retur Penjualan -> pilih faktur asal & item yang dikembalikan.',
                        'Pilih bentuk kompensasi: Tukar Barang, lalu lanjut pilih barang pengganti & qty.',
                        'Sistem menghitung selisih otomatis dari harga katalog: jika lebih mahal pasien bayar tambahan, jika lebih murah ada refund maksimal senilai barang retur.'
                    ],
                    impact: 'Harga pengganti terkunci aman dari database, stok masuk & keluar tercatat FEFO, dan jurnal penjualan/HPP/kas tetap seimbang.'
                },
                {
                    id: 9,
                    role: 'kasir',
                    badge: 'Kasir / Owner • Pembelian',
                    title: '9. Barang Datang dari PBF (Manual atau Scan Foto Faktur AI)',
                    url: '{{ route('purchasing.invoices') }}',
                    situation: 'Sales/kurir PBF mengantar obat beserta lembar faktur pembelian (Tunai atau Tempo 30 hari).',
                    steps: [
                        'Buka Pembelian (PBF) -> Faktur & Penerimaan Barang -> + Input Faktur.',
                        'Pilih Supplier, isi No. Faktur PBF, tipe bayar (Tunai/Kredit), atau upload foto faktur agar AI mengisi item otomatis.',
                        'Periksa No. Batch, Tanggal Expired, Qty, Diskon, PPN, lalu Simpan.'
                    ],
                    impact: 'Batch stok baru langsung aktif untuk dijual, harga beli/HPP terupdate, dan hutang PBF (2-1001) atau kas berkurang tercatat otomatis.'
                },
                {
                    id: 10,
                    role: 'kasir',
                    badge: 'Kasir / Owner • Pembelian',
                    title: '10. Mengembalikan Obat Rusak / Mendekati ED ke PBF',
                    url: '{{ route('purchasing.returns') }}',
                    situation: 'Obat dari PBF rusak kemasan atau mendekati expired dan disepakati diretur ke distributor.',
                    steps: [
                        'Buka Pembelian (PBF) -> Retur Pembelian (PBF) -> + Input Retur.',
                        'Pilih Faktur PBF asal, centang item faktur & isi qty yang diretur (maksimal sisa qty yang belum pernah diretur).',
                        'Pilih Potong Hutang atau Tukar Barang Pengganti, lalu simpan.'
                    ],
                    impact: 'Harga retur otomatis mengambil harga faktur asli (anti manipulasi), stok batch berkurang, dan saldo hutang PBF langsung dipotong.'
                },
                {
                    id: 11,
                    role: 'kasir',
                    badge: 'Kasir / Owner • Gudang',
                    title: '11. Kirim & Terima Stok Antar Cabang (Grabag ↔ Banyuwangi)',
                    url: '{{ route('inventory.transfers') }}',
                    situation: 'Cabang A kehabisan stok obat tertentu sedangkan di Cabang B masih berlebih.',
                    steps: [
                        'Dari cabang pengirim, buka Stok & Gudang -> Mutasi Antar-Cabang -> + Kirim Stok.',
                        'Pilih cabang tujuan, produk, batch, dan qty, lalu cetak Surat Jalan.',
                        'Setelah barang sampai, cabang penerima klik Terima Mutasi.'
                    ],
                    impact: 'Stok cabang pengirim berkurang dan stok batch baru otomatis masuk ke cabang penerima lengkap dengan kartu stoknya.'
                },
                {
                    id: 12,
                    role: 'owner',
                    badge: 'Owner / Admin • Stok & HPP',
                    title: '12. Stok Opname Bulanan, Barang Pecah, atau Koreksi HPP',
                    url: '{{ route('inventory.opname') }}',
                    situation: 'Ditemukan selisih jumlah fisik saat cek rak, botol obat pecah, atau ada koreksi harga modal faktur.',
                    steps: [
                        'Untuk cek fisik massal: buka Stok & Gudang -> Stok Opname.',
                        'Untuk obat rusak/hilang satuan: buka Penyesuaian Stok (otomatis menjurnal Beban Selisih Stok 5-1002).',
                        'Untuk ralat modal batch: buka Master Produk -> Koreksi HPP, isi HPP baru & alasan wajib.'
                    ],
                    impact: 'Nilai stok fisik batch tetap sama persis dengan saldo akun Persediaan (1-1004) di Neraca.'
                },
                {
                    id: 13,
                    role: 'owner',
                    badge: 'Owner • Biaya, Promo & Gaji',
                    title: '13. Catat Biaya Listrik/ATK, Broadcast WA & Bayar Gaji Karyawan',
                    url: '{{ route('hr.payroll') }}',
                    situation: 'Setiap pengeluaran operasional harian, promo pelanggan, dan pembayaran gaji bulanan staf.',
                    steps: [
                        'Biaya listrik/air/ATK: catat di Akuntansi -> Catatan Biaya.',
                        'Promo ke pelanggan: kirim pesan massal di Marketing -> Broadcast WA.',
                        'Gaji bulanan: buka HR -> Penggajian -> Siapkan Gaji (potongan telat dihitung otomatis jika diatur), lalu klik Tandai Dibayar.'
                    ],
                    impact: 'Semua beban masuk otomatis ke Laba Rugi, dan pembayaran gaji otomatis menjurnal Beban Gaji (6-1001) vs Kas (1-1001) serta dicegah agar tidak terbayar dua kali.'
                },
                {
                    id: 14,
                    role: 'owner',
                    badge: 'Owner • Analisa',
                    title: '14. Cek Laba Rugi, Neraca, Arus Kas & KPI Per Staf',
                    url: '{{ route('accounting.income_statement') }}',
                    situation: 'Akhir minggu atau akhir bulan Owner ingin mengetahui apotek untung/rugi berapa dan kasir mana paling produktif.',
                    steps: [
                        'Buka Akuntansi -> Laba Rugi untuk melihat Omzet, HPP, Beban, dan Laba Bersih.',
                        'Buka Akuntansi -> Neraca & Arus Kas untuk cek saldo Kas/Bank, nilai stok, hutang, dan modal.',
                        'Buka Laporan -> Penilaian KPI (Owner) untuk melihat omzet & nota per karyawan dan per jam shift.'
                    ],
                    impact: 'Owner mendapat gambaran utuh kesehatan uang, stok, dan kinerja setiap shift secara real-time.'
                }
            ],
            menusDict: [
                { name: 'POS Kasir', group: 'Penjualan', role: 'kasir', who: 'Kasir & Owner', desc: 'Layar transaksi cepat harian (F2 cari obat, F4 bayar, F9 simpan). Mendukung Tunai, QRIS Dinamis, Transfer, Split, Piutang, Hold Cart, & Voucher.' },
                { name: 'Penjualan Resep', group: 'Penjualan', role: 'kasir', who: 'Kasir & Owner', desc: 'Mencatat resep dokter, validasi aturan pakai, cetak etiket putih/biru, lalu lanjut bayar ke POS.' },
                { name: 'Retur Penjualan', group: 'Penjualan', role: 'kasir', who: 'Kasir & Owner', desc: 'Mengembalikan barang dari pasien (refund uang) atau tukar barang dengan harga otomatis dari katalog.' },
                { name: 'Daftar Produk & Manajemen Harga', group: 'Master Produk', role: 'kasir', who: 'Kasir & Owner', desc: 'Mengelola katalog obat, import CSV massal produk, atur harga jual/margin, dan batas stok min/max.' },
                { name: 'Koreksi HPP & Konsinyasi', group: 'Master Produk', role: 'owner', who: 'Owner', desc: 'Mengoreksi HPP batch dengan audit trail & jurnal otomatis ke Persediaan (1-1004), serta menandai obat konsinyasi.' },
                { name: 'Stok Awal (Tanpa Faktur)', group: 'Stok & Gudang', role: 'owner', who: 'Kasir & Owner', desc: 'Memasukkan stok fisik awal saat buka sistem (manual/CSV). Otomatis menjurnal Persediaan (1-1004) vs Modal Pemilik (3-1001).' },
                { name: 'Batch & Expired (FEFO) / Kartu Stok', group: 'Stok & Gudang', role: 'kasir', who: 'Kasir & Owner', desc: 'Memantau sisa stok per nomor batch & tanggal kadaluwarsa serta riwayat keluar/masuk obat.' },
                { name: 'Stok Opname / Penyesuaian / Mutasi', group: 'Stok & Gudang', role: 'kasir', who: 'Kasir & Owner', desc: 'Mencocokkan stok fisik rak, mencatat barang rusak/hilang, dan kirim/terima stok antar cabang.' },
                { name: 'Defecta, PO, Faktur PBF, AP & Retur', group: 'Pembelian (PBF)', role: 'kasir', who: 'Kasir & Owner', desc: 'Alur lengkap belanja ke distributor: rencana belanja, surat pesanan, terima faktur (bisa Scan AI), cek PBF termurah, bayar hutang, & retur PBF.' },
                { name: 'Laba Rugi, Neraca, Arus Kas & Buku Besar', group: 'Akuntansi', role: 'owner', who: 'Owner', desc: 'Laporan keuangan otomatis hasil double-entry jurnal dari seluruh transaksi toko.' },
                { name: 'HR: Absensi, Cuti & Penggajian', group: 'HR & Karyawan', role: 'kasir', who: 'Kasir & Owner', desc: 'Absen masuk/pulang (auto-deteksi shift), pengajuan cuti, serta hitung & bayar gaji karyawan dengan jurnal otomatis.' },
                { name: 'Laporan KPI, Harian & Audit Trail', group: 'Laporan & Audit', role: 'owner', who: 'Owner', desc: 'Analisa omzet harian/bulanan, jatuh tempo hutang-piutang, KPI per staf/shift, dan jejak aktivitas sensitif.' }
            ],
            coas: [
                { code: '1-1001', name: 'Kas di Kasir (Kas Operasional)', type: 'Aset', note: 'Uang tunai di laci kasir. Bertambah saat jual tunai/modal kas, berkurang saat biaya kas/retur/gaji.' },
                { code: '1-1002', name: 'Kas di Bank / Rekening Operasional', type: 'Aset', note: 'Saldo rekening bank apotek. Bertambah saat terima QRIS/transfer/debit, berkurang saat transfer bayar PBF.' },
                { code: '1-1003', name: 'Piutang Pelanggan / Resep', type: 'Aset', note: 'Tagihan penjualan tempo/kredit yang belum dibayar oleh pasien atau klinik.' },
                { code: '1-1004', name: 'Persediaan Obat & Alkes', type: 'Aset', note: 'Total nilai modal (HPP) seluruh stok fisik obat yang tersimpan di gudang/rak cabang.' },
                { code: '2-1001', name: 'Hutang Usaha (PBF / Supplier)', type: 'Kewajiban', note: 'Tagihan faktur pembelian kredit dari distributor PBF yang belum dilunasi.' },
                { code: '3-1001', name: 'Modal Pemilik', type: 'Ekuitas', note: 'Setoran modal uang awal maupun modal stok awal barang saat mulai mengoperasikan apotek.' },
                { code: '4-1001 / 4-1002', name: 'Pendapatan Penjualan (OTC & Resep)', type: 'Pendapatan', note: 'Total omzet penjualan obat bebas dan resep dokter sebelum dikurangi HPP dan beban.' },
                { code: '5-1001', name: 'Harga Pokok Penjualan (HPP) Obat', type: 'Beban Pokok', note: 'Nilai modal obat yang keluar karena terjual ke pasien.' },
                { code: '5-1002', name: 'Beban Selisih Stok / Opname', type: 'Beban', note: 'Selisih nilai persediaan akibat barang rusak, hilang, opname, atau koreksi HPP.' },
                { code: '6-1001 / 6-1002', name: 'Beban Gaji & Operasional', type: 'Beban Usaha', note: 'Biaya gaji karyawan, listrik, air, internet, sewa, dan ATK apotek.' }
            ],
            troubles: [
                {
                    q: 'Muncul pesan "Anda wajib membuka Shift Kasir terlebih dahulu"',
                    cause: 'Pengaturan "Wajib Buka Shift Kasir" sedang aktif pada cabang tersebut dan user belum membuka Shift Kasir.',
                    fix: 'Buka menu Penjualan -> Shift Kasir untuk membuka shift, atau matikan aturan wajib shift di Pengaturan -> Pajak & Payroll.'
                },
                {
                    q: 'Muncul pesan "Stok obat tidak mencukupi" padahal obat ada di rak',
                    cause: 'Stok belum diinput ke Batch (masih 0), seluruh batch sudah lewat tanggal expired, atau stok tercatat di cabang lain.',
                    fix: 'Cek Stok & Gudang -> Batch & Expired (FEFO). Jika stok lama belum pernah diinput, masukkan lewat Stok Awal (Tanpa Faktur).'
                },
                {
                    q: 'Saldo Awal Kas di Arus Kas bernilai minus',
                    cause: 'Sebelumnya tercatat banyak pengeluaran/pembelian sebelum ada jurnal Modal Awal (atau masih sisa data simulasi/seeder).',
                    fix: 'Jika baru mulai dari nol, jalankan reset transaksi lalu input Modal Awal Kas/Bank di Akuntansi -> Jurnal Umum (Debit 1-1001/1-1002, Kredit 3-1001).'
                },
                {
                    q: 'Retur pembelian ke PBF ditolak ("melebihi sisa yang dapat diretur")',
                    cause: 'Qty retur lebih besar dari qty diterima pada faktur dikurangi qty yang sudah pernah diretur sebelumnya.',
                    fix: 'Periksa jumlah sisa pada faktur PBF terkait dan pastikan memilih item faktur yang benar.'
                },
                {
                    q: 'Gaji karyawan tidak bisa ditandai dibayar dua kali / diubah setelah dibayar',
                    cause: 'Sistem mengunci slip gaji yang sudah berstatus Paid untuk mencegah beban gaji dan kas keluar tercatat ganda.',
                    fix: 'Gaji yang sudah Paid tidak dapat dibayar ulang. Gunakan filter bulan berikutnya saat membuat payroll bulan baru.'
                },
                {
                    q: 'Scan foto faktur AI gagal membaca atau error API Key',
                    cause: 'API Key Groq/Gemini/OpenAI belum diisi, kuota key habis, atau foto faktur terlalu buram.',
                    fix: 'Cek Pengaturan -> Pengaturan Toko -> tab Integrasi AI (bisa tumpuk beberapa key per baris), atau gunakan foto yang lebih terang & tegak.'
                }
            ],
            get filteredScenarios() {
                const q = this.search.trim().toLowerCase();
                return this.scenarios.filter(s => {
                    const roleMatch = this.roleFilter === 'all' || s.role === this.roleFilter;
                    if (!roleMatch) return false;
                    if (!q) return true;
                    return (s.title + ' ' + s.situation + ' ' + s.steps.join(' ') + ' ' + s.impact).toLowerCase().includes(q);
                });
            },
            get filteredMenusDict() {
                const q = this.search.trim().toLowerCase();
                return this.menusDict.filter(m => {
                    const roleMatch = this.roleFilter === 'all' || m.role === this.roleFilter;
                    if (!roleMatch) return false;
                    if (!q) return true;
                    return (m.name + ' ' + m.group + ' ' + m.desc + ' ' + m.who).toLowerCase().includes(q);
                });
            },
            get filteredCoas() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.coas;
                return this.coas.filter(c => (c.code + ' ' + c.name + ' ' + c.type + ' ' + c.note).toLowerCase().includes(q));
            },
            get filteredTroubles() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.troubles;
                return this.troubles.filter(t => (t.q + ' ' + t.cause + ' ' + t.fix).toLowerCase().includes(q));
            }
        };
    }
</script>
@endsection
