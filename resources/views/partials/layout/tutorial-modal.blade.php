    <!-- Interactive Guided Product Tour Modal (Role-aware + Searchable + Link to Full Book) -->
    @php
        $guideIsOwner = \App\Modules\User\Services\AccessControlService::isUnrestricted(auth()->user());
    @endphp
    <template x-if="tutorialModal">
    <div @click="finishTutorial()"
        x-data="{
            guideRole: '{{ $guideIsOwner ? 'owner' : 'kasir' }}',
            guideQuery: '',
            quickCases: [
                { role: 'kasir', title: 'Absen Masuk & Langsung Transaksi POS', desc: 'Klik HR -> Absensi untuk Absen Masuk (shift terdeteksi otomatis), lalu langsung layani transaksi di POS Kasir.', url: '{{ route('hr.attendances') }}' },
                { role: 'kasir', title: 'Bayar Campur Tunai + QRIS (Split Payment)', desc: 'Di POS pilih metode Split, lalu isi nominal Tunai dan QRIS/Transfer sesuai pembayaran pasien.', url: '{{ route('sales.pos') }}' },
                { role: 'kasir', title: 'Pasien Minta Tukar Barang / Retur Uang', desc: 'Buka Retur Penjualan -> pilih faktur asal. Untuk Tukar Barang, harga pengganti & selisih otomatis dihitung.', url: '{{ route('sales.returns') }}' },
                { role: 'kasir', title: 'Pasien Antri / Tunda (Hold Cart)', desc: 'Klik tombol Hold di POS, beri label nama pasien, dan panggil lagi saat pasien siap bayar.', url: '{{ route('sales.pos') }}' },
                { role: 'kasir', title: 'Obat Kosong Saat Ditanya Pasien', desc: 'Catat di Catatan Obat Kosong agar Owner segera menindaklanjuti belanja ke PBF.', url: '{{ route('sales.missed') }}' },
                { role: 'kasir', title: 'Terima Barang PBF / Scan Foto Faktur AI', desc: 'Buka Pembelian (PBF) -> Faktur & Penerimaan Barang, upload foto faktur atau input manual.', url: '{{ route('purchasing.invoices') }}' },
                { role: 'kasir', title: 'Retur Barang Rusak / ED ke PBF', desc: 'Buka Retur Pembelian (PBF) -> pilih faktur asal & qty retur. Hutang PBF terpotong sesuai harga faktur.', url: '{{ route('purchasing.returns') }}' },
                { role: 'owner', title: 'Mulai Dari Nol: Input Modal Awal Kas', desc: 'Buka Akuntansi -> Jurnal Umum: Debit 1-1001/1-1002 (Kas/Bank), Kredit 3-1001 (Modal Pemilik).', url: '{{ route('accounting.journals') }}' },
                { role: 'owner', title: 'Mulai Dari Nol: Input Stok Awal (Tanpa Faktur)', desc: 'Buka Stok & Gudang -> Stok Awal, download template CSV, isi qty & upload. Otomatis jurnal Persediaan vs Modal.', url: '{{ route('inventory.opening_stock') }}' },
                { role: 'owner', title: 'Koreksi HPP Batch Obat', desc: 'Buka Master Produk -> Koreksi HPP, isi nominal HPP baru & alasan. Selisih nilai otomatis terjurnal.', url: '{{ route('products.hpp_correction') }}' },
                { role: 'owner', title: 'Hitung & Bayar Gaji Karyawan (HR)', desc: 'Buka HR -> Penggajian, klik Siapkan Gaji lalu Tandai Dibayar (otomatis jurnal Beban Gaji 6-1001 vs Kas).', url: '{{ route('hr.payroll') }}' },
                { role: 'owner', title: 'Cek Laba Rugi, Neraca & KPI Shift', desc: 'Buka Akuntansi -> Laba Rugi / Neraca untuk keuangan, dan Laporan -> Penilaian KPI untuk performa staf.', url: '{{ route('accounting.income_statement') }}' }
            ],
            get filteredQuickCases() {
                const q = this.guideQuery.trim().toLowerCase();
                return this.quickCases.filter(c => {
                    if (q) {
                        return (c.title + ' ' + c.desc).toLowerCase().includes(q);
                    }
                    return this.guideRole === 'owner' ? true : c.role === 'kasir';
                });
            }
        }"
        class="fixed inset-0 z-50 overflow-y-auto p-3 sm:p-6 bg-slate-950/75 backdrop-blur-[1px] flex items-center justify-center">
        <div @click.stop class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl overflow-hidden flex flex-col max-h-[88vh] my-auto relative">

            <!-- Progress Bar Atas -->
            <div class="h-1.5 w-full bg-slate-100 flex-shrink-0">
                <div class="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-600 transition-all duration-300"
                    :style="'width: ' + ((tutorialStep / totalTutorialSteps) * 100) + '%'"></div>
            </div>

            <!-- Header Modal -->
            <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50 flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold font-mono bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Modul <span x-text="tutorialStep" class="mx-1"></span>/<span x-text="totalTutorialSteps" class="ml-0.5"></span>
                    </span>
                    <span class="text-sm font-bold text-slate-900">Panduan Cepat &amp; Kejadian Nyata</span>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('guide.index') }}" @click="finishTutorial()"
                        class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition">
                        Buka Buku Panduan Lengkap &rarr;
                    </a>
                    <button type="button" @click="finishTutorial()" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 text-lg font-bold leading-none cursor-pointer" title="Tutup Panduan">&times;</button>
                </div>
            </div>

            <!-- Role Switcher & Pencarian Cepat -->
            <div class="px-5 py-2.5 bg-white border-b border-slate-200 flex flex-col sm:flex-row sm:items-center gap-2 flex-shrink-0 text-xs">
                <div class="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-100 flex-shrink-0">
                    <button type="button" @click="guideRole = 'kasir'"
                        :class="guideRole === 'kasir' ? 'bg-emerald-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                        class="px-2.5 py-1 rounded-md font-bold text-[11px] transition cursor-pointer">Mode Kasir</button>
                    <button type="button" @click="guideRole = 'owner'"
                        :class="guideRole === 'owner' ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                        class="px-2.5 py-1 rounded-md font-bold text-[11px] transition cursor-pointer">Mode Owner (Semua)</button>
                </div>
                <input type="text" x-model="guideQuery" placeholder="Cari kasus nyata atau kendala (misal: split, tukar, stok awal, shift, minus)..."
                    class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 text-xs focus:ring-1 focus:ring-emerald-600 focus:outline-none">
            </div>

            <!-- Quick Module Selector Tabs (disembunyikan saat search aktif) -->
            <div x-show="guideQuery.trim() === ''" class="px-5 py-2 bg-slate-100/80 border-b border-slate-200 flex items-center gap-1.5 overflow-x-auto flex-shrink-0 text-xs">
                <button type="button" @click="tutorialStep = 1" :class="tutorialStep === 1 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">1. Kejadian Nyata</button>
                <button type="button" @click="tutorialStep = 2" :class="tutorialStep === 2 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">2. Kasir &amp; POS</button>
                <button type="button" @click="tutorialStep = 3" :class="tutorialStep === 3 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">3. Produk &amp; Stok</button>
                <button type="button" @click="tutorialStep = 4" :class="tutorialStep === 4 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">4. Pembelian PBF</button>
                <button type="button" @click="tutorialStep = 5" x-show="guideRole === 'owner'" :class="tutorialStep === 5 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">5. Akuntansi &amp; Buka Toko</button>
                <button type="button" @click="tutorialStep = 6" x-show="guideRole === 'owner'" :class="tutorialStep === 6 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">6. HR, Laporan &amp; Audit</button>
                <button type="button" @click="tutorialStep = 7" :class="tutorialStep === 7 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">7. Solusi Error &amp; Shortcut</button>
            </div>

            <!-- Body -->
            <div class="p-5 sm:p-6 text-xs text-slate-700 overflow-y-auto flex-1 space-y-4 leading-relaxed">

                <!-- HASIL PENCARIAN ATAU TAB 1: KEJADIAN NYATA -->
                <div x-show="guideQuery.trim() !== '' || tutorialStep === 1" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900" x-text="guideQuery.trim() !== '' ? 'Hasil Pencarian Panduan' : 'Kejadian Nyata Sehari-hari di Apotek'"></h3>
                            <p class="text-xs text-slate-500">Pilih kasus sesuai peran (<span class="font-semibold" x-text="guideRole === 'kasir' ? 'Mode Kasir' : 'Mode Owner'"></span>), atau buka <strong>Buku Panduan Lengkap</strong> untuk 14 skenario penuh.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <template x-for="item in filteredQuickCases" :key="item.title">
                            <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5 flex flex-col justify-between">
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900" x-text="item.title"></span>
                                        <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded"
                                            :class="item.role === 'kasir' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800'"
                                            x-text="item.role"></span>
                                    </div>
                                    <p class="text-slate-600" x-text="item.desc"></p>
                                </div>
                                <div class="pt-1">
                                    <a :href="item.url" class="text-[11px] font-bold text-emerald-700 hover:underline">Buka Menu Terkait &rarr;</a>
                                </div>
                            </div>
                        </template>
                        <div x-show="filteredQuickCases.length === 0" class="md:col-span-2 py-6 text-center text-slate-400">
                            Tidak ditemukan. Coba kata kunci lain atau buka <a href="{{ route('guide.index') }}" class="text-emerald-700 font-bold underline">Buku Panduan Lengkap</a>.
                        </div>
                    </div>
                </div>

                <!-- TAB 2: KASIR & POS -->
                <div x-show="guideQuery.trim() === '' && tutorialStep === 2" x-cloak class="space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">SOP Harian Kasir (1 Shift = 1 Orang)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">1. Absen Masuk HR (Auto Shift)</div>
                            <p class="text-slate-600">Klik <strong>HR &rarr; Absensi</strong> untuk absen masuk. Shift kerja terdeteksi otomatis dari jam datang sehingga kasir bisa langsung jualan di POS.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                            <div class="font-bold text-emerald-950">2. POS Kasir (F2 / F4 / F9)</div>
                            <p class="text-emerald-900">Scan/cari obat (<strong>F2</strong>), isi nominal bayar Tunai/QRIS/Split/Piutang (<strong>F4</strong>), lalu simpan &amp; cetak struk (<strong>F9</strong>).</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">3. Resep &amp; Etiket</div>
                            <p class="text-slate-600">Catat dokter, pasien, &amp; signa di <strong>Penjualan Resep</strong>, cetak etiket putih/biru, lalu lanjut bayar di POS.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">4. Retur, Tukar Barang &amp; Tutup Shift</div>
                            <p class="text-slate-600">Proses retur/tukar di <strong>Retur Penjualan</strong> (harga otomatis dari katalog). Di akhir shift, klik <strong>Tutup Shift</strong> &amp; Absen Pulang.</p>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: PRODUK & STOK -->
                <div x-show="guideQuery.trim() === '' && tutorialStep === 3" x-cloak class="space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">Master Produk &amp; Stok Gudang</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">Katalog, Harga &amp; Min/Max</div>
                            <p class="text-slate-600">Kelola produk di <strong>Daftar Produk</strong> (termasuk Upload CSV), ubah harga di <strong>Manajemen Harga</strong>, dan pantau <strong>Rekom Min/Max</strong>.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-1.5">
                            <div class="font-bold text-blue-950">Stok Awal (Tanpa Faktur)</div>
                            <p class="text-blue-900">Untuk stok rak lama saat mulai buka sistem: download template CSV di <strong>Stok Awal</strong>, isi qty &amp; upload — otomatis jadi batch &amp; jurnal modal.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">FEFO, Opname &amp; Penyesuaian</div>
                            <p class="text-slate-600">Pantau tanggal expired di <strong>Batch &amp; Expired</strong>, cek mutasi di <strong>Kartu Stok</strong>, dan cocokkan fisik lewat <strong>Stok Opname</strong>.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">Mutasi Cabang &amp; Koreksi HPP</div>
                            <p class="text-slate-600">Kirim stok Grabag &harr; Banyuwangi via <strong>Mutasi Antar-Cabang</strong>, dan koreksi HPP batch dengan jurnal otomatis di <strong>Koreksi HPP</strong>.</p>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: PEMBELIAN PBF -->
                <div x-show="guideQuery.trim() === '' && tutorialStep === 4" x-cloak class="space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">Pengadaan &amp; Pembelian (PBF)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">Defecta, Cek Termurah &amp; PO</div>
                            <p class="text-slate-600">Catat obat menipis di <strong>Buku Defecta</strong>, bandingkan harga di <strong>Cek Supplier Termurah</strong>, lalu cetak <strong>Surat Pesanan (PO)</strong>.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-purple-50/70 border border-purple-200 space-y-1.5">
                            <div class="font-bold text-purple-950">Faktur PBF &amp; Scan Foto AI</div>
                            <p class="text-purple-900">Input faktur barang datang (bisa foto faktur otomatis via AI). Stok batch, HPP, dan hutang PBF langsung tercatat.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">Hutang Dagang (AP)</div>
                            <p class="text-slate-600">Pantau tempo faktur di <strong>Hutang Dagang Supplier</strong> dan catat pelunasan tunai/transfer agar jurnal hutang berkurang.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">Retur Pembelian (PBF)</div>
                            <p class="text-slate-600">Pilih item dari faktur PBF asli untuk potong hutang atau tukar barang pengganti sesuai harga faktur.</p>
                        </div>
                    </div>
                </div>

                <!-- TAB 5: AKUNTANSI & BUKA TOKO -->
                <div x-show="guideQuery.trim() === '' && tutorialStep === 5" x-cloak class="space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">Akuntansi Otomatis &amp; Urutan Buka Toko</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                            <div class="font-bold text-emerald-950">1. Input Modal Awal Dulu</div>
                            <p class="text-emerald-900">Di <strong>Jurnal Umum</strong>: Debit <code>1-1001</code>/<code>1-1002</code> (Kas/Bank), Kredit <code>3-1001</code> (Modal Pemilik) agar kas tidak minus.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">2. Laba Rugi, Neraca &amp; Arus Kas</div>
                            <p class="text-slate-600">Laporan keuangan terbentuk otomatis dan real-time dari setiap transaksi kasir, pembelian PBF, koreksi HPP, biaya, dan gaji.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">3. Catatan Biaya Operasional</div>
                            <p class="text-slate-600">Catat listrik, air, internet, &amp; ATK di <strong>Catatan Biaya</strong> agar langsung masuk sebagai beban di Laba Rugi.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">4. Buku Besar &amp; Bagan Akun (COA)</div>
                            <p class="text-slate-600">Periksa mutasi per akun (misal <code>1-1004 Persediaan</code>) di <strong>Buku Besar</strong>.</p>
                        </div>
                    </div>
                </div>

                <!-- TAB 6: HR, LAPORAN & AUDIT -->
                <div x-show="guideQuery.trim() === '' && tutorialStep === 6" x-cloak class="space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">HR Karyawan, Laporan KPI &amp; Audit Trail</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">HR: Absensi, Cuti &amp; Penggajian</div>
                            <p class="text-slate-600">Hitung gaji otomatis berdasarkan gaji pokok, tunjangan, &amp; potongan keterlambatan. Tandai Dibayar otomatis membuat jurnal Beban Gaji.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-1.5">
                            <div class="font-bold text-indigo-950">Penilaian KPI (Owner)</div>
                            <p class="text-indigo-900">Pantau omzet &amp; produktivitas per karyawan dan per jam shift (Pagi/Siang/Malam).</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">Laporan Harian &amp; Jatuh Tempo</div>
                            <p class="text-slate-600">Cek rekap harian, produk terlaris, serta tagihan hutang PBF &amp; piutang yang jatuh tempo.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900">Audit Trail &amp; Pengaturan</div>
                            <p class="text-slate-600">Seluruh perubahan harga, koreksi HPP, &amp; stok awal tercatat di log aktivitas. Pengaturan PPN &amp; AI ada di <strong>Pengaturan</strong>.</p>
                        </div>
                    </div>
                </div>

                <!-- TAB 7: SOLUSI ERROR & SHORTCUT -->
                <div x-show="guideQuery.trim() === '' && tutorialStep === 7" x-cloak class="space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">Solusi Kendala Umum &amp; Shortcut Keyboard</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-3.5 rounded-xl bg-rose-50/60 border border-rose-200 space-y-1">
                            <div class="font-bold text-rose-950">Error "Wajib Buka Shift" saat POS</div>
                            <p class="text-slate-600">Solusi: Buka <strong>Penjualan &rarr; Shift Kasir</strong> dan buka shift dengan modal awal laci sebelum checkout.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-rose-50/60 border border-rose-200 space-y-1">
                            <div class="font-bold text-rose-950">Error "Stok Tidak Cukup" padahal barang ada</div>
                            <p class="text-slate-600">Solusi: Cek <strong>Batch &amp; Expired</strong> atau input stok lama lewat <strong>Stok Awal (Tanpa Faktur)</strong>.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="font-bold text-slate-900 flex justify-between"><span>Cari Menu Cepat</span><kbd class="font-mono bg-white border border-slate-300 px-1.5 py-0.5 rounded">Ctrl + K</kbd></div>
                            <p class="text-slate-600">Lompat ke halaman mana saja tanpa scroll sidebar.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="font-bold text-slate-900 flex justify-between"><span>Layar Lega / Sembunyikan Sidebar</span><kbd class="font-mono bg-white border border-slate-300 px-1.5 py-0.5 rounded">Ctrl + B</kbd></div>
                            <p class="text-slate-600">Memperlebar tampilan kasir POS atau tabel laporan.</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <button type="button" @click="finishTutorial()" class="text-slate-500 hover:text-slate-800 font-semibold text-xs transition cursor-pointer">
                    Tutup Panduan
                </button>

                <div class="hidden sm:flex items-center space-x-1.5">
                    <template x-for="step in totalTutorialSteps" :key="step">
                        <button type="button" @click="guideQuery = ''; tutorialStep = step"
                            class="h-2 rounded-full transition-all duration-200 cursor-pointer"
                            :class="tutorialStep === step && guideQuery.trim() === '' ? 'w-6 bg-emerald-600' : 'w-2 bg-slate-300 hover:bg-slate-400'"
                            :title="'Buka Modul ' + step">
                        </button>
                    </template>
                </div>

                <div class="flex items-center space-x-2">
                    <button type="button" @click="guideQuery = ''; prevTutorial()" :disabled="tutorialStep === 1"
                        class="px-3.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 font-semibold text-xs hover:bg-white transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                        &larr; Sebelumnya
                    </button>

                    <button type="button" @click="guideQuery = ''; nextTutorial()"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-xs transition flex items-center cursor-pointer">
                        <span x-text="tutorialStep === totalTutorialSteps ? 'Selesai ✓' : 'Berikutnya &rarr;'"></span>
                    </button>
                </div>
            </div>

        </div>
    </div>
    </template>
