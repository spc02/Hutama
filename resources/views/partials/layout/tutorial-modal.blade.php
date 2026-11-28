    <!-- Interactive Guided Product Tour Modal (All Modules Step-by-Step) -->
    <template x-if="tutorialModal">
    <div class="fixed inset-0 z-50 overflow-y-auto p-3 sm:p-6 bg-slate-950/75 flex items-center justify-center">
        <div @click.stop class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl overflow-hidden transform transition-all flex flex-col max-h-[92vh] my-auto relative">
            
            <!-- Progress Bar Atas -->
            <div class="h-1.5 w-full bg-slate-100 flex-shrink-0">
                <div class="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-600 transition-all duration-300"
                    :style="'width: ' + ((tutorialStep / totalTutorialSteps) * 100) + '%'"></div>
            </div>

            <!-- Header Modal -->
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50 flex-shrink-0">
                <div class="flex items-center space-x-2.5">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Modul <span x-text="tutorialStep" class="mx-1"></span>/<span x-text="totalTutorialSteps" class="ml-0.5"></span>
                    </span>
                    <span class="text-xs font-bold text-slate-800">Panduan Step-by-Step Semua Fitur Apotek Hutama</span>
                </div>
                <button type="button" @click="finishTutorial()" class="text-slate-400 hover:text-slate-600 text-lg font-bold p-1 leading-none" title="Tutup Panduan">&times;</button>
            </div>

            <!-- Quick Module Selector Tabs -->
            <div class="px-5 py-2 bg-slate-100/80 border-b border-slate-200 flex items-center gap-1.5 overflow-x-auto flex-shrink-0 text-[11px]">
                <button type="button" @click="tutorialStep = 1" :class="tutorialStep === 1 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">1. Penjualan & Kasir</button>
                <button type="button" @click="tutorialStep = 2" :class="tutorialStep === 2 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">2. Produk & Persediaan</button>
                <button type="button" @click="tutorialStep = 3" :class="tutorialStep === 3 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">3. Pembelian (PBF)</button>
                <button type="button" @click="tutorialStep = 4" :class="tutorialStep === 4 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">4. Keuangan & Buku Besar</button>
                <button type="button" @click="tutorialStep = 5" :class="tutorialStep === 5 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">5. Master Bisnis</button>
                <button type="button" @click="tutorialStep = 6" :class="tutorialStep === 6 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">6. Laporan & Audit</button>
                <button type="button" @click="tutorialStep = 7" :class="tutorialStep === 7 ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-200/70 border border-slate-200'" class="px-2.5 py-1 rounded-md font-semibold whitespace-nowrap transition">7. Dashboard & Shortcut</button>
            </div>

            <!-- Body Tutorial Carousel Steps -->
            <div class="p-5 sm:p-6 text-xs text-slate-700 overflow-y-auto flex-1 space-y-4">
                
                <!-- MODUL 1: Penjualan & Kasir -->
                <div x-show="tutorialStep === 1" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl flex-shrink-0">🛒</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 1: Penjualan & Kasir (Operasional Harian)</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Panduan langkah demi langkah membuka shift, melayani pembeli di POS, skrining resep dokter, hingga retur penjualan.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.1 Shift Kasir & Tutup Buku</span>
                                <a href="{{ route('shifts.index') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka Menu &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Masuk ke menu <strong>Shift Kasir & Tutup Buku</strong> sebelum mulai berjualan.</li>
                                <li>Pilih nama shift (Pagi/Siang/Malam) dan isi <strong>Modal Awal Kas</strong> di laci, lalu klik <strong>Buka Shift</strong>.</li>
                                <li>Saat pergantian kasir/tutup toko, klik <strong>Tutup Shift</strong> dan hitung uang fisik di laci untuk rekonsiliasi otomatis.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-emerald-950">1.2 Point of Sale (POS Kasir)</span>
                                <a href="{{ route('sales.pos') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka POS (F2) &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-emerald-900">
                                <li>Tekan <strong>F2</strong> untuk mencari nama obat atau scan barcode, lalu tekan <strong>Enter</strong> untuk masuk keranjang.</li>
                                <li>Pilih pelanggan/resep (opsional), tekan <strong>F4</strong> isi uang diterima, lalu tekan <strong>F9</strong> untuk simpan.</li>
                                <li>Modal struk langsung muncul di halaman POS: klik <strong>Cetak Struk (Enter)</strong> lalu <strong>Transaksi Baru (Esc)</strong>.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.3 Resep & Dispensing Obat</span>
                                <a href="{{ route('prescriptions.index') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka Menu &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Klik <strong>+ Input Resep Baru</strong>, pilih Dokter, nama Pasien, obat, dan aturan pakai (Signa).</li>
                                <li>Apoteker (SIPA) melakukan <strong>Validasi / Skrining Resep</strong> sebelum obat diserahkan.</li>
                                <li>Klik <strong>Proses ke Kasir POS</strong> atau <strong>Cetak Etiket Putih/Biru</strong> sesuai jenis obat.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">1.4 Daftar Transaksi & Retur Pasien</span>
                                <a href="{{ route('sales.returns') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka Retur &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Di <strong>Daftar Transaksi Penjualan</strong>, cari nomor faktur untuk melihat detail atau cetak ulang struk/etiket.</li>
                                <li>Jika pasien mengembalikan barang, buka <strong>Retur Penjualan Pasien</strong>, pilih faktur asal & qty retur.</li>
                                <li>Stok otomatis kembali ke batch dan jurnal pengembalian dana tercatat otomatis.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 2: Produk & Persediaan -->
                <div x-show="tutorialStep === 2" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-xl flex-shrink-0">📦</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 2: Produk & Persediaan (Stok FEFO & Gudang)</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Kelola master data obat, pantau tanggal kedaluwarsa, cek riwayat mutasi, stock opname, hingga transfer antar-cabang.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.1 Katalog Produk Obat</span>
                                <a href="{{ route('products.index') }}" class="text-[10px] font-semibold text-blue-700 hover:underline">Buka Menu &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Klik <strong>+ Tambah Obat Baru</strong> untuk mendaftarkan item baru (Kode/Barcode, Nama, Golongan, Satuan).</li>
                                <li>Atur <strong>Harga Beli (HNA)</strong>, <strong>Harga Jual</strong>, dan batas <strong>Stok Minimum</strong> untuk alarm defekta otomatis.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-blue-950">2.2 Batch & Expired (FEFO)</span>
                                <a href="{{ route('inventory.batches') }}" class="text-[10px] font-semibold text-blue-700 hover:underline">Buka Menu &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-blue-900">
                                <li>Pantau seluruh stok per nomor batch dan tanggal kedaluwarsa di cabang aktif.</li>
                                <li>Batch yang mendekati kedaluwarsa (&lt; 90 hari) ditandai kuning/merah agar diprioritaskan keluar atau diretur ke PBF.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.3 Kartu Stok & Penyesuaian</span>
                                <a href="{{ route('inventory.stock_card') }}" class="text-[10px] font-semibold text-blue-700 hover:underline">Buka Kartu Stok &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li><strong>Kartu Stok Mutasi:</strong> Lacak keluar/masuk setiap item obat beserta petugas dan nomor referensinya.</li>
                                <li><strong>Penyesuaian Stok:</strong> Gunakan jika ada obat rusak, pecah, atau pemakaian internal apotek.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">2.4 Stock Opname & Mutasi Cabang</span>
                                <a href="{{ route('inventory.opname') }}" class="text-[10px] font-semibold text-blue-700 hover:underline">Buka Opname &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li><strong>Stock Opname Fisik:</strong> Masukkan jumlah fisik obat di rak untuk mencocokkan dengan stok sistem secara otomatis.</li>
                                <li><strong>Mutasi Antar-Cabang:</strong> Kirim stok obat dari satu cabang ke cabang lain dengan status Pengiriman & Penerimaan.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 3: Pembelian (PBF) -->
                <div x-show="tutorialStep === 3" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center text-xl flex-shrink-0">🚚</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 3: Pembelian (PBF) & Pengadaan Obat</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Alur lengkap pengadaan dari pencatatan kebutuhan hingga penerimaan faktur multi-produk dan pelunasan hutang supplier.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.1 Buku Defecta & Surat Pesanan (PO)</span>
                                <a href="{{ route('purchasing.orders') }}" class="text-[10px] font-semibold text-purple-700 hover:underline">Buka PO &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Catat obat yang stoknya menipis di <strong>Buku Defecta</strong> sebagai daftar rencana belanja.</li>
                                <li>Buka <strong>Surat Pesanan (PO)</strong>, pilih PBF, klik <strong>+ Tambah Baris Obat</strong> untuk memesan banyak obat dalam 1 PO.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-purple-50/70 border border-purple-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-purple-950">3.2 Faktur & Penerimaan Barang (Multi-Item)</span>
                                <a href="{{ route('purchasing.invoices') }}" class="text-[10px] font-semibold text-purple-700 hover:underline">Buka Faktur &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-purple-900">
                                <li>Klik <strong>+ Terima Barang / Input Faktur</strong> saat barang dari PBF datang.</li>
                                <li>Isi Supplier, No. Faktur PBF, Tanggal & Tempo, lalu klik <strong>+ Tambah Baris Obat</strong> untuk menginput banyak produk sekaligus (Batch, Exp Date, Qty, Harga Beli).</li>
                                <li>Klik Simpan: stok bertambah per batch & hutang dagang tercatat otomatis.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.3 Hutang Dagang Supplier (AP)</span>
                                <a href="{{ route('purchasing.payables') }}" class="text-[10px] font-semibold text-purple-700 hover:underline">Buka Hutang &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Pantau faktur pembelian kredit yang mendekati atau melewati tanggal jatuh tempo.</li>
                                <li>Klik <strong>Bayar Hutang</strong> untuk melunasi tagihan (penuh/cicil); jurnal pembayaran otomatis tercatat di Buku Besar.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">3.4 Retur Pembelian (PBF)</span>
                                <a href="{{ route('purchasing.returns') }}" class="text-[10px] font-semibold text-purple-700 hover:underline">Buka Retur PBF &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Gunakan saat mengembalikan obat kedaluwarsa atau rusak kembali ke distributor PBF.</li>
                                <li>Pilih faktur & batch terkait, sistem otomatis mengurangi stok dan memotong saldo hutang supplier.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 4: Keuangan & Buku Besar -->
                <div x-show="tutorialStep === 4" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl flex-shrink-0">💰</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 4: Keuangan & Buku Besar (Akuntansi Otomatis)</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Semua transaksi kasir, pembelian PBF, dan pelunasan hutang otomatis membuat jurnal akuntansi Double-Entry.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">4.1 Bagan Akun (COA)</span>
                                <a href="{{ route('accounting.coa') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Lihat daftar kode akun standar apotek (Kas, Bank, Persediaan Obat, Hutang Dagang, Penjualan, HPP, Beban).</li>
                                <li>Anda dapat menambahkan akun biaya operasional baru (misal: Listrik, Gaji, Sewa) jika diperlukan.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">4.2 Jurnal Double-Entry</span>
                                <a href="{{ route('accounting.journals') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Memuat seluruh jurnal otomatis dari POS dan Pembelian PBF.</li>
                                <li>Klik <strong>+ Input Jurnal Manual</strong> untuk mencatat pengeluaran kas harian (biaya listrik, air, ATK, dll) dengan Debit = Kredit seimbang.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-emerald-950">4.3 Buku Besar (Ledger)</span>
                                <a href="{{ route('accounting.ledger') }}" class="text-[10px] font-semibold text-emerald-700 hover:underline">Buka &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-emerald-900">
                                <li>Pilih salah satu akun (misal: <strong>1-1001 Kas Tunai</strong>) dan rentang tanggal.</li>
                                <li>Sistem menampilkan rincian mutasi saldo berjalan secara akurat per transaksi.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 5: Master Bisnis & Kontak -->
                <div x-show="tutorialStep === 5" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl flex-shrink-0">🏢</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 5: Master Bisnis, Relasi Medis & Pengguna</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Kelola data partner PBF, pasien member, dokter, apoteker penanggung jawab (SIPA), cabang outlet, dan hak akses staf.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">5.1 Supplier PBF & Pelanggan</span>
                                <a href="{{ route('suppliers.index') }}" class="text-[10px] font-semibold text-amber-700 hover:underline">Supplier &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li><strong>Supplier PBF:</strong> Simpan nama PBF, nomor izin, kontak, dan termin tempo kredit pembayaran.</li>
                                <li><strong>Pelanggan & Pasien:</strong> Catat data pasien beserta level member (Reguler/Silver/Gold) untuk pelacakan riwayat belanja.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">5.2 Dokter & Apoteker (SIPA)</span>
                                <a href="{{ route('pharmacists.index') }}" class="text-[10px] font-semibold text-amber-700 hover:underline">Apoteker &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li><strong>Dokter Penulis Resep:</strong> Daftarkan nama dokter, SIP, dan klinik agar mudah dipilih saat input resep.</li>
                                <li><strong>Apoteker (SIPA):</strong> Daftarkan APJ beserta nomor SIPA resmi yang akan tercetak otomatis di struk dan etiket obat.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-amber-950">5.3 Cabang & Hak Akses Staf</span>
                                <a href="{{ route('users.index') }}" class="text-[10px] font-semibold text-amber-700 hover:underline">Pengguna &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-amber-900">
                                <li><strong>Outlet Cabang:</strong> Tambah/kelola cabang apotek lengkap dengan nomor SIA untuk header struk cabang.</li>
                                <li><strong>Pengguna & Hak Akses:</strong> Buat akun staf baru dan tentukan perannya (Owner, Apoteker, atau Kasir) serta cabang tugasnya.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 6: Laporan & Audit -->
                <div x-show="tutorialStep === 6" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-xl flex-shrink-0">📈</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 6: Laporan Manajerial & Audit Sistem</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Analisa kinerja omzet, valuasi aset persediaan obat, laporan keuangan resmi, hingga jejak audit aktivitas staf.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.1 Laporan Rekap Penjualan</span>
                                <a href="{{ route('reports.sales') }}" class="text-[10px] font-semibold text-indigo-700 hover:underline">Buka Laporan &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Filter berdasarkan rentang tanggal mulai dan tanggal akhir.</li>
                                <li>Lihat rincian omzet per metode pembayaran (Tunai, QRIS, Debit, Transfer), diskon, dan produk terlaris.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.2 Laporan Persediaan & Nilai Stok</span>
                                <a href="{{ route('reports.inventory') }}" class="text-[10px] font-semibold text-indigo-700 hover:underline">Buka Laporan &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Pantau total valuasi aset obat di gudang berdasarkan harga beli (HPP) maupun potensi harga jual.</li>
                                <li>Identifikasi stok mati atau stok yang hampir kedaluwarsa per cabang.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-indigo-950">6.3 Laporan Laba Rugi & Neraca</span>
                                <a href="{{ route('reports.financial') }}" class="text-[10px] font-semibold text-indigo-700 hover:underline">Buka Laporan &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-indigo-900">
                                <li>Tarik laporan <strong>Laba Rugi (Profit & Loss)</strong> untuk mengetahui margin bersih apotek (Penjualan - HPP - Beban).</li>
                                <li>Periksa posisi <strong>Neraca (Balance Sheet)</strong>: Aset = Kewajiban + Modal secara real-time.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">6.4 Audit Trail Aktivitas</span>
                                <a href="{{ route('audit.index') }}" class="text-[10px] font-semibold text-indigo-700 hover:underline">Buka Audit &rarr;</a>
                            </div>
                            <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                                <li>Semua perubahan data penting (penghapusan, penyesuaian stok, transaksi) tercatat otomatis.</li>
                                <li>Lihat siapa pengguna, waktu kejadian, dan detail perubahan data untuk mencegah kecurangan.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- MODUL 7: Dashboard & Navigasi Cepat -->
                <div x-show="tutorialStep === 7" x-cloak class="space-y-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-11 h-11 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center text-xl flex-shrink-0">🚀</div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Modul 7: Dashboard, Navigasi Cepat & Shortcut Keyboard</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Tips agar pekerjaan staf apotek lebih cepat, nyaman, dan bebas hambatan setiap hari.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>1. Cari Menu Kilat (Command Palette)</span>
                                <kbd class="font-mono text-[10px] bg-white border border-slate-300 px-1.5 py-0.5 rounded shadow-2xs">Ctrl + K</kbd>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                Tekan <strong>Ctrl + K</strong> di halaman mana saja, ketik nama menu (misal: <em>Faktur</em>, <em>Opname</em>, <em>Jurnal</em>), lalu tekan Enter untuk berpindah instan.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>2. Sembunyikan Sidebar & Layar Penuh</span>
                                <kbd class="font-mono text-[10px] bg-white border border-slate-300 px-1.5 py-0.5 rounded shadow-2xs">Ctrl + B</kbd>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                Klik tombol <strong>Sembunyikan Menu</strong> (atau <strong>Ctrl + B</strong>) dan <strong>Layar Penuh</strong> di bagian atas agar tampilan kasir atau tabel faktur menjadi lebih lega.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-900 flex items-center justify-between">
                                <span>3. Pindah Cabang Aktif (Multi-Cabang)</span>
                                <span class="font-mono text-[10px] text-slate-600 bg-slate-200 px-1.5 py-0.5 rounded">Header Kanan</span>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                Owner/Admin dapat mengganti outlet apotek (Apotek Hutama Grabag / Apotek Hutama Banyuwangi) langsung dari dropdown lokasi di kanan atas.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                            <div class="font-bold text-emerald-950 flex items-center justify-between">
                                <span>4. Akses Panduan Sesuai Halaman</span>
                                <span class="font-mono text-[10px] text-emerald-800 bg-emerald-200/70 px-1.5 py-0.5 rounded">Tombol Panduan</span>
                            </div>
                            <p class="text-[11px] text-emerald-900 leading-relaxed">
                                Kapan pun Anda membuka suatu menu lalu klik tombol <strong>Panduan</strong> di atas, tutorial otomatis terbuka tepat di langkah modul tersebut!
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer Action Controls (Prev, Dots, Next) -->
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <div>
                    <button type="button" @click="finishTutorial()" class="text-slate-500 hover:text-slate-700 font-medium text-xs transition">
                        Tutup Panduan
                    </button>
                </div>

                <!-- Step Indicator Dots -->
                <div class="flex items-center space-x-1.5">
                    <template x-for="step in totalTutorialSteps" :key="step">
                        <button type="button" @click="tutorialStep = step"
                            class="h-2 rounded-full transition-all duration-200"
                            :class="tutorialStep === step ? 'w-6 bg-emerald-600' : 'w-2 bg-slate-300 hover:bg-slate-400'"
                            :title="'Buka Modul ' + step">
                        </button>
                    </template>
                </div>

                <!-- Navigation Buttons -->
                <div class="flex items-center space-x-2">
                    <button type="button" @click="prevTutorial()" :disabled="tutorialStep === 1"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 font-semibold text-xs hover:bg-white transition disabled:opacity-40 disabled:cursor-not-allowed">
                        &larr; Sebelumnya
                    </button>

                    <button type="button" @click="nextTutorial()"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-xs transition flex items-center">
                        <span x-text="tutorialStep === totalTutorialSteps ? 'Selesai & Mulai ✓' : 'Modul Berikutnya &rarr;'"></span>
                    </button>
                </div>
            </div>

        </div>
    </div>
    </template>
