    <!-- Interactive Guided Product Tour Modal (All Modules Step-by-Step) -->
    <template x-if="tutorialModal">
    <div @click="finishTutorial()" class="fixed inset-0 z-50 overflow-y-auto p-3 sm:p-6 bg-slate-950/75 backdrop-blur-[1px] flex items-center justify-center">
        <div @click.stop class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl overflow-hidden flex flex-col max-h-[88vh] my-auto relative">

            <!-- Progress Bar Atas -->
            <div class="h-1.5 w-full bg-slate-100 flex-shrink-0">
                <div class="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-600 transition-all duration-300"
                    :style="'width: ' + ((tutorialStep / totalTutorialSteps) * 100) + '%'"></div>
            </div>

            <!-- Header Modal -->
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50 flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold font-mono bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Modul <span x-text="tutorialStep" class="mx-1"></span>/<span x-text="totalTutorialSteps" class="ml-0.5"></span>
                    </span>
                    <span class="text-sm font-bold text-slate-900">Panduan Singkat ERP Apotek Hutama</span>
                </div>
                <button type="button" @click="finishTutorial()" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 text-lg font-bold leading-none cursor-pointer" title="Tutup Panduan">&times;</button>
            </div>

            <!-- Quick Module Selector Tabs -->
            <div class="px-5 py-2.5 bg-slate-100/80 border-b border-slate-200 flex items-center gap-1.5 overflow-x-auto flex-shrink-0 text-xs">
                <button type="button" @click="tutorialStep = 1" :class="tutorialStep === 1 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-3 py-1.5 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">1. Penjualan &amp; Kasir</button>
                <button type="button" @click="tutorialStep = 2" :class="tutorialStep === 2 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-3 py-1.5 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">2. Produk &amp; Stok</button>
                <button type="button" @click="tutorialStep = 3" :class="tutorialStep === 3 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-3 py-1.5 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">3. Pembelian (PBF)</button>
                <button type="button" @click="tutorialStep = 4" :class="tutorialStep === 4 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-3 py-1.5 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">4. Akuntansi</button>
                <button type="button" @click="tutorialStep = 5" :class="tutorialStep === 5 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-3 py-1.5 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">5. Bisnis &amp; HR</button>
                <button type="button" @click="tutorialStep = 6" :class="tutorialStep === 6 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-3 py-1.5 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">6. Laporan &amp; Audit</button>
                <button type="button" @click="tutorialStep = 7" :class="tutorialStep === 7 ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-3 py-1.5 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer">7. Shortcut</button>
            </div>

            <!-- Body Tutorial Steps -->
            <div class="p-5 sm:p-6 text-xs text-slate-700 overflow-y-auto flex-1 space-y-4 leading-relaxed">

                <!-- MODUL 1: Penjualan & Kasir -->
                <div x-show="tutorialStep === 1" x-cloak class="space-y-4">
                    <div class="flex items-center gap-3 pb-2 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg flex-shrink-0">🛒</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 1: Penjualan &amp; Kasir</h3>
                            <p class="text-xs text-slate-500">Alur harian kasir mulai dari buka shift, transaksi POS, resep dokter, hingga retur.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.1 Absen &amp; Buka Shift Kasir</span>
                                <a href="{{ route('shifts.index') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Klik <strong>HR &rarr; Absensi</strong> untuk absen masuk (shift terdeteksi otomatis).</li>
                                <li>Sebelum transaksi POS, wajib klik <strong>Buka Shift</strong> dan isi modal awal laci.</li>
                                <li>Saat pulang, klik <strong>Tutup Shift</strong> untuk mencocokkan uang fisik.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-emerald-950">1.2 Transaksi POS Kasir</span>
                                <a href="{{ route('sales.pos') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka POS &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-emerald-900">
                                <li>Tekan <strong>F2</strong> untuk cari obat / scan barcode, <strong>Enter</strong> masuk keranjang.</li>
                                <li>Tekan <strong>F4</strong> isi nominal bayar (Tunai / QRIS / Split / Piutang), lalu <strong>F9</strong> simpan.</li>
                                <li>Stok otomatis terpotong dari batch paling cepat expired (<strong>FEFO</strong>).</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.3 Resep &amp; Cetak Etiket</span>
                                <a href="{{ route('prescriptions.index') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Input data dokter, pasien, obat, dan aturan pakai (Signa).</li>
                                <li>Validasi resep lalu proses langsung ke POS atau cetak etiket obat.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.4 Retur &amp; Tukar Barang</span>
                                <a href="{{ route('sales.returns') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Pilih faktur asal, lalu pilih <strong>Refund Uang</strong> atau <strong>Tukar Barang</strong>.</li>
                                <li>Harga barang pengganti &amp; selisih bayar dihitung otomatis oleh sistem.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- MODUL 2: Produk & Persediaan -->
                <div x-show="tutorialStep === 2" x-cloak class="space-y-4">
                    <div class="flex items-center gap-3 pb-2 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-lg flex-shrink-0">📦</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 2: Master Produk &amp; Stok Gudang</h3>
                            <p class="text-xs text-slate-500">Kelola katalog obat, input stok awal toko, pantau expired, opname, hingga koreksi HPP.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.1 Katalog &amp; Harga Obat</span>
                                <a href="{{ route('products.index') }}" class="text-[11px] font-semibold text-blue-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Tambah produk satuan atau gunakan tombol <strong>Upload Massal (CSV)</strong>.</li>
                                <li>Atur harga jual cepat di <strong>Manajemen Harga</strong> dan cek stok min/max di <strong>Rekom Min/Max</strong>.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-blue-950">2.2 Stok Awal (Tanpa Faktur)</span>
                                <a href="{{ route('inventory.opening_stock') }}" class="text-[11px] font-semibold text-blue-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-blue-900">
                                <li>Khusus stok fisik yang sudah ada saat mulai buka sistem.</li>
                                <li>Download template CSV, isi qty &amp; expired, lalu upload — otomatis masuk batch &amp; jurnal <strong>Persediaan vs Modal</strong>.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.3 Batch FEFO, Opname &amp; Mutasi</span>
                                <a href="{{ route('inventory.batches') }}" class="text-[11px] font-semibold text-blue-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Pantau obat mendekati expired di <strong>Batch &amp; Expired</strong> dan lacak mutasi di <strong>Kartu Stok</strong>.</li>
                                <li>Gunakan <strong>Stok Opname</strong> untuk pencocokan fisik, atau <strong>Mutasi Antar-Cabang</strong> untuk kirim stok.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.4 Koreksi HPP &amp; Konsinyasi</span>
                                <a href="{{ route('products.hpp_correction') }}" class="text-[11px] font-semibold text-blue-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Ubah HPP batch dengan alasan wajib — selisih nilai otomatis terjurnal.</li>
                                <li>Tandai obat titipan distributor di menu <strong>Konsinyasi</strong>.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- MODUL 3: Pembelian (PBF) -->
                <div x-show="tutorialStep === 3" x-cloak class="space-y-4">
                    <div class="flex items-center gap-3 pb-2 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center text-lg flex-shrink-0">🚚</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 3: Pembelian ke Supplier (PBF)</h3>
                            <p class="text-xs text-slate-500">Alur pengadaan mulai dari daftar kebutuhan (defecta), PO, penerimaan faktur, hingga bayar hutang.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.1 Defecta &amp; Surat Pesanan (PO)</span>
                                <a href="{{ route('purchasing.orders') }}" class="text-[11px] font-semibold text-purple-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Catat obat menipis di <strong>Buku Defecta</strong> lalu buat <strong>Surat Pesanan (PO)</strong>.</li>
                                <li>Gunakan <strong>Cek Supplier Termurah</strong> untuk membandingkan harga antar PBF.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-purple-50/70 border border-purple-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-purple-950">3.2 Faktur &amp; Penerimaan Barang</span>
                                <a href="{{ route('purchasing.invoices') }}" class="text-[11px] font-semibold text-purple-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-purple-900">
                                <li>Input faktur manual atau pakai <strong>Scan Foto Faktur AI</strong> agar item terisi otomatis.</li>
                                <li>Stok batch, HPP, hutang PBF, dan jurnal persediaan otomatis tercatat.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.3 Hutang Dagang Supplier (AP)</span>
                                <a href="{{ route('purchasing.payables') }}" class="text-[11px] font-semibold text-purple-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Pantau faktur tempo yang akan jatuh tempo.</li>
                                <li>Klik <strong>Bayar Hutang</strong> (tunai/transfer) untuk melunasi &amp; mencatat jurnal.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.4 Retur Pembelian ke PBF</span>
                                <a href="{{ route('purchasing.returns') }}" class="text-[11px] font-semibold text-purple-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Pilih faktur asal &amp; isi qty yang dikembalikan (potong hutang atau tukar barang).</li>
                                <li>Harga beli mengacu ke faktur asli sehingga saldo hutang tetap akurat.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- MODUL 4: Akuntansi -->
                <div x-show="tutorialStep === 4" x-cloak class="space-y-4">
                    <div class="flex items-center gap-3 pb-2 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg flex-shrink-0">💰</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 4: Akuntansi &amp; Keuangan Otomatis</h3>
                            <p class="text-xs text-slate-500">Setiap penjualan, pembelian, koreksi HPP, dan gaji otomatis membentuk jurnal seimbang (Debit = Kredit).</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-emerald-950">4.1 Modal Awal &amp; Jurnal Umum</span>
                                <a href="{{ route('accounting.journals') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-emerald-900">
                                <li>Saat awal buka toko, catat <strong>Modal Awal Kas/Bank</strong>: Debit <code>1-1001</code>/<code>1-1002</code>, Kredit <code>3-1001</code>.</li>
                                <li>Lihat seluruh jurnal otomatis transaksi maupun input jurnal penyesuaian manual.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">4.2 Laba Rugi, Neraca &amp; Arus Kas</span>
                                <a href="{{ route('accounting.income_statement') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li><strong>Laba Rugi:</strong> Pantau Omzet, HPP Obat, Laba Kotor, Beban, dan Laba Bersih.</li>
                                <li><strong>Neraca &amp; Arus Kas:</strong> Cek posisi Kas, Persediaan (<code>1-1004</code>), Hutang, dan Modal.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">4.3 Catatan Biaya Operasional</span>
                                <a href="{{ route('accounting.expenses') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Catat pengeluaran listrik, air, internet, ATK, atau belanja operasional harian.</li>
                                <li>Otomatis mengurangi kas/bank dan masuk ke laporan Laba Rugi.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">4.4 Buku Besar &amp; Bagan Akun (COA)</span>
                                <a href="{{ route('accounting.ledger') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Pilih akun (misal <code>1-1001 Kas</code> atau <code>1-1004 Persediaan</code>) untuk melihat rincian mutasi.</li>
                                <li>Tambahkan akun baru di <strong>Bagan Akun</strong> jika diperlukan.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- MODUL 5: Master Bisnis & HR -->
                <div x-show="tutorialStep === 5" x-cloak class="space-y-4">
                    <div class="flex items-center gap-3 pb-2 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg flex-shrink-0">🏢</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 5: Master Bisnis, Karyawan (HR) &amp; Pengaturan</h3>
                            <p class="text-xs text-slate-500">Kelola data pelanggan, supplier, cabang, shift kerja, absensi, penggajian, dan pengaturan toko.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">5.1 Pelanggan, Poin &amp; Supplier</span>
                                <a href="{{ route('customers.index') }}" class="text-[11px] font-semibold text-amber-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Kelola data pasien, level member, dan <strong>Poin Pelanggan</strong>.</li>
                                <li>Simpan data <strong>Supplier PBF</strong>, <strong>Dokter</strong>, dan <strong>Apoteker (SIPA)</strong>.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-amber-950">5.2 HR: Absensi, Cuti &amp; Gaji</span>
                                <a href="{{ route('hr.attendances') }}" class="text-[11px] font-semibold text-amber-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-amber-900">
                                <li>Staf absen masuk setiap mulai kerja; keterlambatan terhitung otomatis.</li>
                                <li>Di akhir bulan, hitung gaji di <strong>Penggajian</strong> lalu tandai dibayar (otomatis terjurnal).</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">5.3 Cabang, Master Shift &amp; Pengguna</span>
                                <a href="{{ route('users.index') }}" class="text-[11px] font-semibold text-amber-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Atur cabang (Grabag &amp; Banyuwangi), target bulanan, dan maksimal 3 jam shift kerja.</li>
                                <li>Buat akun login staf dengan role <strong>Owner</strong> atau <strong>Kasir</strong>.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">5.4 Pengaturan Toko &amp; AI</span>
                                <a href="{{ route('settings.customization') }}" class="text-[11px] font-semibold text-amber-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Atur header/footer struk, tarif PPN POS, potongan keterlambatan, QRIS statis, dan API Key AI.</li>
                                <li>Atur batasan kolom/menu di <strong>Hak Akses &amp; Kunci Modal</strong>.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- MODUL 6: Laporan & Audit -->
                <div x-show="tutorialStep === 6" x-cloak class="space-y-4">
                    <div class="flex items-center gap-3 pb-2 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-lg flex-shrink-0">📈</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 6: Laporan Manajerial &amp; Audit</h3>
                            <p class="text-xs text-slate-500">Evaluasi omzet harian, performa staf per shift, hutang/piutang jatuh tempo, dan jejak aktivitas.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-indigo-950">6.1 Penilaian KPI (Owner)</span>
                                <a href="{{ route('reports.kpi') }}" class="text-[11px] font-semibold text-indigo-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-indigo-900">
                                <li>Pantau kontribusi omzet, jumlah nota, dan rata-rata keranjang per staf &amp; per jam shift.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.2 Laporan Harian &amp; Penjualan</span>
                                <a href="{{ route('reports.daily') }}" class="text-[11px] font-semibold text-indigo-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Rekap omzet per metode bayar, produk terlaris, dan perbandingan harian/bulanan.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.3 Nilai Stok &amp; Jatuh Tempo</span>
                                <a href="{{ route('reports.ageing') }}" class="text-[11px] font-semibold text-indigo-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Cek umur hutang PBF &amp; piutang pasien (30/60/90 hari) serta total valuasi stok gudang.</li>
                            </ul>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.4 Audit Trail Aktivitas</span>
                                <a href="{{ route('audit.index') }}" class="text-[11px] font-semibold text-indigo-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ul class="list-disc pl-4 space-y-1 text-slate-600">
                                <li>Mencatat otomatis perubahan harga, koreksi HPP, stok awal, dan aktivitas sensitif lainnya.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- MODUL 7: Shortcut & Tips -->
                <div x-show="tutorialStep === 7" x-cloak class="space-y-4">
                    <div class="flex items-center gap-3 pb-2 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center text-lg flex-shrink-0">🚀</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 7: Navigasi Cepat &amp; Shortcut Keyboard</h3>
                            <p class="text-xs text-slate-500">Tips agar kerja kasir dan admin lebih cepat setiap hari.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>Cari Menu Kilat</span>
                                <kbd class="font-mono text-[11px] bg-white border border-slate-300 px-2 py-0.5 rounded shadow-2xs">Ctrl + K</kbd>
                            </div>
                            <p class="text-slate-600">Tekan <strong>Ctrl + K</strong> di halaman mana saja untuk langsung lompat ke menu apa pun.</p>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>Sembunyikan Menu Samping</span>
                                <kbd class="font-mono text-[11px] bg-white border border-slate-300 px-2 py-0.5 rounded shadow-2xs">Ctrl + B</kbd>
                            </div>
                            <p class="text-slate-600">Layar kasir atau tabel laporan jadi lebih lega saat sidebar disembunyikan.</p>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>Ganti Cabang Aktif</span>
                                <span class="font-mono text-[11px] text-slate-700 bg-slate-200 px-2 py-0.5 rounded">Header Kanan</span>
                            </div>
                            <p class="text-slate-600">Owner bisa berpindah antara Apotek Hutama Grabag &amp; Banyuwangi dari dropdown kanan atas.</p>
                        </div>

                        <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                            <div class="font-bold text-emerald-950 flex items-center justify-between">
                                <span>Buka Panduan Kapan Saja</span>
                                <span class="font-mono text-[11px] text-emerald-800 bg-emerald-200/70 px-2 py-0.5 rounded">Tombol Panduan</span>
                            </div>
                            <p class="text-emerald-900">Klik tombol <strong>Panduan</strong> di kanan atas untuk membuka modul bantuan sesuai halaman yang sedang dibuka.</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer Action Controls -->
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <button type="button" @click="finishTutorial()" class="text-slate-500 hover:text-slate-800 font-semibold text-xs transition cursor-pointer">
                    Tutup Panduan
                </button>

                <div class="hidden sm:flex items-center space-x-1.5">
                    <template x-for="step in totalTutorialSteps" :key="step">
                        <button type="button" @click="tutorialStep = step"
                            class="h-2 rounded-full transition-all duration-200 cursor-pointer"
                            :class="tutorialStep === step ? 'w-6 bg-emerald-600' : 'w-2 bg-slate-300 hover:bg-slate-400'"
                            :title="'Buka Modul ' + step">
                        </button>
                    </template>
                </div>

                <div class="flex items-center space-x-2">
                    <button type="button" @click="prevTutorial()" :disabled="tutorialStep === 1"
                        class="px-3.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 font-semibold text-xs hover:bg-white transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                        &larr; Sebelumnya
                    </button>

                    <button type="button" @click="nextTutorial()"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-xs transition flex items-center cursor-pointer">
                        <span x-text="tutorialStep === totalTutorialSteps ? 'Selesai & Mulai ✓' : 'Berikutnya &rarr;'"></span>
                    </button>
                </div>
            </div>

        </div>
    </div>
    </template>
