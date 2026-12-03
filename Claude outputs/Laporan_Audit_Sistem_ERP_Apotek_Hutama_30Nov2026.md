# Laporan Audit Sistem Lengkap ERP Apotek Hutama (30 Nov 2026)

30 November 2026 · IT GAHC

## A. Executive Summary

**Belum layak production.** Fondasinya sudah matang: 74 test otomatis, isolasi data antar tenant yang terbukti, dan halaman yang cepat (≤ 70 ms di sandbox). Namun masih ada **3 celah CRITICAL** yang membuat akun kasir biasa bisa memanipulasi uang dan stok, dan ketiganya sudah saya buktikan langsung.

- **Satu celah baru yang serius:** kasir bisa mengubah harga jual di katalog menjadi Rp 1 lalu menjual obatnya. Penyebabnya, kasir punya izin `products.manage` secara bawaan. Celah ini sebenarnya sudah ada sejak awal dan terlewat di dua audit sebelumnya.
- **Celah lama yang masih terbuka:** tukar barang dengan harga Rp 0, retur pembelian dengan harga bebas, dan akun nonaktif yang tetap bisa login.
- **Satu regresi:** shift kasir sekarang opsional lagi. Akibatnya 1 dari 74 test gagal, dan rekonsiliasi kas tidak lagi terjamin.
- **Modul baru (HR, harga/HPP, laba rugi, neraca) bekerja**, tapi membawa risiko baru: absen titipan, karyawan fiktif, koreksi HPP tanpa jurnal, dan gaji yang belum dijurnal.

**Skor kesehatan rata-rata: 70/100.** Perbaikan prioritas *Immediate* diperkirakan 3–4 hari kerja.

**Metode:** kode terbaru dari laptop (30 Nov 2026, termasuk 6 migration baru hari ini) dijalankan di sandbox terpisah dengan SQLite dan data contoh: 426 transaksi, 30 produk, 2 cabang. Yang dilakukan:

- menjalankan 74 test;
- mengulang 10 skenario serangan dan menambah 2 skenario baru;
- mengukur waktu respons dan jumlah query di 23 halaman;
- mengambil gambar layar desktop, tablet, dan HP, serta mengukur LCP/CLS.

Database MySQL dan server production tidak disentuh, dan tidak ada kode yang diubah.

## B. Technology Stack

Versi diambil dari `composer.lock`, `package.json`, `.env`, dan file deploy.

| Lapisan | Teknologi & versi aktual |
| --- | --- |
| Bahasa | PHP 8.3 (lokal 8.3.26 Laragon, server ea-php83 cPanel) |
| Framework | Laravel 13.43.0, Guzzle 8.6, Carbon 3.15 |
| Database | MySQL 8.4.3 (lokal), MySQL cPanel (production), SQLite in-memory untuk test |
| Frontend | Blade (server-rendered), Tailwind CSS 4, Vite 8, Alpine.js + JavaScript biasa, font Instrument Sans |
| Session/cache/queue | Production: driver database, session terenkripsi. Lokal: file |
| Integrasi pihak ketiga | Groq, Google Gemini, OpenAI (scan faktur, lewat HTTP langsung), QRIS statis→dinamis (CRC16 di browser), WhatsApp `wa.me` |
| Ekspor | Excel XML (.xls) manual, PDF via print browser, CSV |
| Dev & QA | PHPUnit 12.5 (74 test), Larastan 3 level 5, Pint, Laravel Boost/MCP, Pail |
| Deployment | cPanel Git Deployment (`.cpanel.yml`), root project + `.htaccess` rewrite ke `public/` |

**Struktur data:** 12 modul (Accounting, AuditLog, Business, HR, Inventory, Prescription, Product, Purchasing, Reporting, Sales, Tenant, User), 32 migration, dan sekitar 55 model. Semua tabel bisnis memakai `tenant_id` dengan global scope, sebagian juga `branch_id`. Relasi intinya:

- Produk → Batch → Mutasi Stok;
- Penjualan → Item → Batch;
- Faktur PBF → Item → Batch;
- setiap transaksi → Jurnal → Baris Jurnal → Akun (COA);
- Karyawan → Absensi / Cuti / Gaji.

**Catatan dependency:** `alpinejs` diimpor di `resources/js/app.js` tetapi tidak tercatat di `package.json`. `npm run build` di komputer baru kemungkinan gagal.

## C. System Architecture

```mermaid
flowchart TD
    B["Browser pengguna (kasir, apoteker, owner)<br/>Blade + Alpine.js · POS offline di localStorage · QRIS dinamis"]
    C["Hosting cPanel · Apache · PHP 8.3<br/>.htaccess memblokir file sensitif, request diteruskan ke public/"]
    subgraph L["Aplikasi Laravel 13 (monolit modular, 12 modul)"]
        M["Middleware<br/>auth · TenantContext · perm: (AccessControlService) · throttle login"]
        K["Controller + Form Request (validasi input)<br/>Sales · Purchasing · Inventory · Product · Prescription · Accounting<br/>HR · Reporting · Business · User · AuditLog · Tenant"]
        S["Service: aturan bisnis, transaksi DB + lockForUpdate<br/>SalesService · InventoryService (FEFO) · TransferService<br/>AccountingService (jurnal double-entry) · InvoiceTextParser"]
        E["Eloquent Model<br/>TenantScope + BranchScope menyaring data per tenant/cabang"]
    end
    D[("MySQL (satu database untuk semua tenant)<br/>tabel bisnis ber-tenant_id · session, cache dan queue di database")]
    W["WhatsApp dan printer<br/>wa.me promo dan laporan · struk via print browser"]
    A["API AI pihak ketiga<br/>Groq · Gemini · OpenAI (scan faktur PBF)"]
    B --> C --> M --> K --> S --> E --> D
    B --> W
    S --> A
```

Setiap request dari browser masuk ke Apache di cPanel, diteruskan ke `public/index.php`, lalu melewati middleware: cek login, menentukan tenant dan cabang aktif, dan cek izin menu. Setelah itu Form Request memvalidasi input, controller memanggil service yang menjalankan aturan bisnis di dalam transaksi database, dan model Eloquent otomatis menyaring data per tenant/cabang sebelum query ke MySQL. Hasilnya dirender sebagai HTML Blade. Satu-satunya integrasi server-ke-server adalah API AI untuk scan faktur; WhatsApp, QRIS, dan printer bekerja di sisi browser.

Titik lemahnya: celah F-01..F-03 terjadi karena sebagian aturan harga ditentukan dari input controller, bukan di service.

## D. Audit Findings

"Terbukti" berarti dibuktikan dengan skenario serangan atau test di sandbox; "Kode" berarti dibaca dari kode tanpa uji terpisah. Lokasi baris mengacu ke file per 30 Nov 2026.

| No | Temuan | Lokasi Kode | Risiko | Dampak | Rekomendasi |
| --- | --- | --- | --- | --- | --- |
| F-01 | Kasir bisa mengubah harga jual katalog lalu menjual. **Terbukti:** harga diubah ke Rp 1, 10 unit terjual Rp 10 | `ProductController::updatePricing` (±baris 374); route `products.pricing.update` & `products.update` memakai `perm:products.manage`; `AccessControlService` memberi `products.manage` ke kasir | CRITICAL | Kunci harga POS tidak berguna; kebocoran omzet | Cabut `products.manage` dari kasir & apoteker; buat izin `products.pricing`; catat perubahan harga di audit trail |
| F-02 | Tukar barang: harga barang pengganti dari klien. **Terbukti:** 20 tablet seharga Rp 0 + uang kembali Rp 1.000 | `SalesService.php:470-471`; `Sales/Requests/StoreReturnRequest.php:31` | CRITICAL | Stok keluar gratis, kas keluar fiktif | Pakai `sell_price` database kecuali punya `sales.price_override`; selisih negatif ≤ nilai refund sah |
| F-03 | Retur pembelian: harga & produk bebas. **Terbukti (29 Nov, kode tidak berubah):** hutang Rp 7.471.200 → Rp 471.200 | `Purchasing/Controllers/ReturnController.php:98-99`; `Purchasing/Requests/StoreReturnRequest.php:24-34` | CRITICAL | Hutang PBF dan jurnal bisa dimanipulasi | Harga & produk dari `purchase_invoice_items`; qty ≤ diterima − sudah diretur; lock baris |
| F-04 | Akun nonaktif tetap bisa login. **Terbukti** | `AuthController::login` (baris 32) tidak memeriksa `status` | HIGH | Staf yang keluar masih bisa masuk | Tambahkan syarat `status = active` di `Auth::attempt`, plus middleware yang memutus session akun nonaktif |
| F-05 | Koreksi HPP bisa dilakukan kasir, tanpa jurnal penyesuaian | `ProductController::storeHppCorrection` (±baris 407-440), `perm:products.manage` | HIGH | Laba dan nilai persediaan bisa diubah; buku besar tidak sinkron dengan nilai stok | Izin khusus Owner; posting jurnal selisih persediaan; wajib alasan |
| F-06 | Regresi: shift kasir tidak lagi wajib. **Terbukti:** test `test_info03_checkout_requires_open_shift...` gagal | `SalesService.php:55` (komentar "Optional active cashier shift") | HIGH | Penjualan tunai tidak masuk rekonsiliasi kas mana pun | Putuskan aturannya. Bila opsional per cabang, jadikan pengaturan cabang, bukan dimatikan untuk semua, dan perbarui test |
| F-07 | Paket deploy berisi `.env` production + dump SQL | `deploy-cpanel/` | HIGH | Kunci aplikasi & password DB bocor jika folder tersalin | Hapus atau enkripsi; jangan sertakan `.env` di zip |
| F-08 | Absen titipan & karyawan fiktif. **Terbukti:** kasir absen-masuk untuk karyawan lain dan membuat karyawan baru lewat `new_employee_name` | `HrController::clockIn` (baris 118-175) | MEDIUM | Data kehadiran & gaji tidak bisa dipercaya | Kasir hanya bisa absen untuk dirinya (`employees.user_id`); pembuatan karyawan khusus `hr.manage` |
| F-09 | Nama staf di transaksi diisi bebas dari klien | `CheckoutRequest.php:19`; `SalesService.php:212` | MEDIUM | Atribusi penjualan & KPI bisa direkayasa | Ambil dari absensi aktif atau user login; input manual hanya dari daftar karyawan |
| F-10 | Poin pelanggan bisa ditambah tanpa batas oleh pemegang `master.contacts` (termasuk kasir) | `MasterBusinessController::adjustCustomerPoints` (±baris 104) | MEDIUM | Kecurangan poin loyalitas | Izin terpisah; batas per penyesuaian; alasan wajib |
| F-11 | Kasir punya `accounting.expenses` bawaan | `AccessControlService` (kasirAllowed) | MEDIUM | Pengeluaran kas bisa dicatat tanpa persetujuan | Persetujuan Owner untuk biaya di atas nominal tertentu |
| F-12 | Gaji: keterlambatan dihitung tapi tidak memotong; pembayaran gaji tidak dijurnal | `HrController::generatePayroll` (±baris 430-462), `markPayrollPaid` (±baris 509) | MEDIUM | Laba rugi tidak memuat beban gaji dari modul HR | Posting jurnal beban gaji saat dibayar; aturan potongan dibuat eksplisit |
| F-13 | Tidak ada security headers (CSP, HSTS, X-Frame-Options) | `bootstrap/app.php`, `.htaccess` | MEDIUM | Rentan clickjacking, tidak ada pertahanan lapis kedua terhadap XSS | Middleware header atau `Header set` di `.htaccess` |
| F-14 | Laporan tanpa paginasi (23 `->get()`, 0 `paginate`) | `ReportingController.php` | MEDIUM | Lambat saat data tahunan bertambah | Paginasi atau agregasi SQL; batasi rentang tanggal |
| F-15 | Fitur koreksi belum ada: edit/hapus master data, void transaksi, ganti/reset password | `routes/web.php` (hanya index/create/store) | MEDIUM | Salah input harus diakali lewat retur | Lihat Prioritas |
| F-16 | Backup otomatis & monitoring error tidak terverifikasi | `DEPLOYMENT.md` (panduan VPS), `.cpanel.yml` | MEDIUM | Risiko kehilangan data | Backup harian cPanel + uji restore; alert error |
| F-17 | `tax_amount` dikirim klien | `SalesService.php:151` | LOW | Total bisa bertambah | Hitung dari pengaturan PPN |
| F-18 | Format Rupiah belum seragam (debit/kredit buku besar & jurnal) | `ledger.blade.php:47-48`, `journals.blade.php:53,56` | LOW | Tampilan tidak konsisten | Helper `@rupiah` |
| F-19 | Aksesibilitas: banyak input tanpa label (42 di Manajemen Harga, 10 di POS) | `product/pricing.blade.php`, `sales/pos.blade.php` | LOW | Sulit untuk pembaca layar | Tambahkan `<label for>` atau `aria-label` |
| F-20 | `alpinejs` tidak di `package.json`; asset build terakhir 27 Nov | `resources/js/app.js`, `public/build` | LOW | Build gagal di mesin baru; class Tailwind baru bisa tidak ikut | `npm i alpinejs`, build ulang sebelum deploy |
| F-21 | Kode mati: `DashboardController::ai` + `dashboard_ai.blade.php` tanpa route; `welcome.blade.php` memuat Tailwind CDN | `DashboardController.php:259` | INFO | Membingungkan perawatan | Hapus |
| F-22 | Larastan belum bisa diverifikasi (paket gagal diunduh di sandbox) | `phpstan.neon` | INFO | Error tipe mungkin tersembunyi | Jalankan `vendor/bin/phpstan analyse` di laptop |

## Bukti per area audit

### Performa (diukur di sandbox: SQLite, 426 penjualan, 1.156 mutasi stok)

| Halaman | Waktu | Query | Ukuran HTML |
| --- | --- | --- | --- |
| Dashboard | 39 ms | 25 | 159 KB |
| POS | 16 ms | 13 | 245 KB |
| Laporan KPI | 70 ms | 19 | 629 KB |
| Laporan Nilai Stok | 13 ms | 41 | 136 KB |
| Laporan Arus Kas | 15 ms | 28 | 148 KB |
| Komparasi Harga Supplier | 19 ms | 12 | 310 KB |
| 17 halaman lain | 7–23 ms | 4–20 | 136–213 KB |

- **Core Web Vitals** di dashboard (Chrome headless, lokal): LCP 96–108 ms dan CLS 0–0,004 di desktop, tablet, dan HP. Angka ini tanpa latensi internet; di hosting nyata LCP akan lebih tinggi. INP tidak bisa diukur tanpa interaksi pengguna sungguhan.
- **Bottleneck yang perlu dipantau:**
  - HTML per halaman besar (±140 KB minimal) karena layout berisi CSS/JS inline sekitar 105 KB yang dikirim ulang di setiap halaman.
  - Laporan memuat semua baris tanpa paginasi.
  - Laporan Nilai Stok memakai 41 query (pola N+1).
- **Cache:** belum ada `Cache::remember` sama sekali. Untuk data sebesar ini belum perlu, tetapi laporan bulanan dan tahunan nanti akan butuh.

### Fungsional

| Status | Fitur |
| --- | --- |
| Berjalan | Login, cabang aktif, POS (cari, keranjang, split, QRIS, tempo, hold, voucher, struk, etiket), shift, resep & validasi, retur penjualan (uang), piutang, obat kosong, voucher & promo expired, broadcast WA, katalog & import CSV, harga & min-max, batch/FEFO, kartu stok, opname, penyesuaian, mutasi cabang, defecta, komparasi harga, PO PDF/Excel, faktur & scan AI, hutang, jurnal otomatis, buku besar, neraca saldo, laba rugi, neraca, arus kas, laporan harian/penjualan/KPI/regulasi/ageing/nilai stok, absensi, cuti, gaji, shift kerja, poin pelanggan, hak akses, audit trail |
| Bermasalah | Tukar barang (F-02), retur pembelian (F-03), nonaktifkan user (F-04), koreksi HPP (F-05), shift wajib (F-06), absensi (F-08), gaji (F-12) |
| Belum ada | Edit/hapus supplier, pelanggan, dokter, apoteker, cabang, COA, biaya, voucher; void transaksi; edit/batal PO & faktur; ganti/reset password; edit user; tugas terjadwal (pengingat expired, laporan otomatis) |
| Kode mati | Dashboard AI (controller & view ada, route sudah dihapus) |

### UI/UX

- **Konsisten:** satu layout, komponen dan warna seragam, mode gelap, panduan interaktif, Ctrl+K, dan shortcut F-key di POS.
- **Responsif:** di HP (390 px) dan tablet (820 px) tidak ada halaman yang melebar horizontal. Menu samping tersembunyi di HP. Tabel lebar (Produk, KPI) tetap padat di HP dan hanya nyaman di desktop.
- **Feedback & error:** pesan sukses/error tampil di atas halaman, error validasi per field, dan pesan aturan bisnis yang jelas. Halaman kosong menampilkan teks seperti "Belum ada data".
- **Kekurangan:**
  - belum ada loading state di beberapa tombol simpan (risiko klik ganda);
  - aksesibilitas label input (F-19);
  - 1 tombol ikon tanpa label di setiap halaman (header).

### Database

- **Desain:** relasi dengan foreign key dan index komposit `(tenant_id, branch_id, …)`. Tabel HR baru sudah memakai FK dan unique `(employee_id, attendance_date)` serta `(employee_id, period_month)`. Uang disimpan sebagai `decimal(15,2)`.
- **Transaksi:** semua proses stok dan uang memakai `DB::transaction` + `lockForUpdate`.
- **Risiko konsistensi:**
  - koreksi HPP dan pembayaran gaji tidak membuat jurnal (F-05, F-12), sehingga neraca bisa tidak cocok dengan nilai stok dan beban;
  - nama staf disimpan sebagai teks bebas, tidak sebagai relasi ke karyawan.
- **Backup & recovery:** belum ada bukti backup otomatis di cPanel.

### Testing & QA

- 74 test fitur, 73 lulus. 1 gagal karena regresi F-06.
- Sudah tercakup: RBAC, isolasi tenant, FEFO, checkout, voucher, retur, transfer, purchasing, laporan, HR, master produk.
- Belum tercakup: harga pengganti saat tukar barang, retur pembelian lintas faktur, kasir mengubah harga katalog, akun nonaktif, absensi untuk orang lain. Tidak ada unit test murni, test end-to-end browser, atau naskah UAT.
- Coverage baris tidak bisa diukur (Xdebug/PCOV tidak aktif).

## Proses bisnis (BPMN ringkas)

Kotak bertanda ⚠ = titik risiko yang terbukti atau terbaca di kode.

```mermaid
flowchart LR
    subgraph Penjualan
        S1["⚠ Buka shift<br/>F-06 shift opsional"] --> S2["⚠ Keranjang POS<br/>harga dari katalog<br/>F-01 kasir ubah harga"] --> S3["Checkout<br/>FEFO + jurnal"] --> S4["Tutup shift<br/>cocokkan kas"]
    end
    subgraph Pembelian
        P1["Defecta + PO<br/>ke PBF"] --> P2["Terima faktur<br/>scan AI opsional"] --> P3["⚠ Batch masuk<br/>hutang + jurnal<br/>F-05 HPP tanpa jurnal"] --> P4["Bayar hutang<br/>lock + jurnal"]
    end
    subgraph Retur
        R1["Retur penjualan<br/>refund harga asli"] --> R2["⚠ Tukar barang<br/>F-02 harga dari klien"]
        R3["⚠ Retur ke PBF<br/>F-03 harga, produk bebas"] --> R4["Jurnal retur<br/>otomatis"]
    end
    classDef risk stroke:#d33,stroke-width:2px;
    class S1,S2,P3,R2,R3 risk;
```

- **Alur sudah benar dan tercatat lengkap:** stok berkurang dengan FEFO, jurnal dibuat otomatis, dan hutang PBF tercatat.
- **Titik lemahnya ada di nilai uang yang masih bisa ditentukan pengguna:** harga katalog oleh kasir, harga barang pengganti, dan harga/produk retur pembelian.
- **Kontrol kas melemah** karena shift tidak lagi wajib.
- **Perlu persetujuan berjenjang (Owner)** untuk: perubahan harga, koreksi HPP, retur ke PBF di atas nominal tertentu, dan pengeluaran kas besar.

## Test case fitur kritis

Semua kasus negatif di bawah ini sebaiknya dijadikan feature test PHPUnit. Kasus bertanda ✗ gagal di sistem saat ini.

| ID | Fitur | Langkah | Hasil yang diharapkan | Saat ini |
| --- | --- | --- | --- | --- |
| TC-01 | Checkout | Kasir kirim `unit_price` 1 di checkout | Harga tetap harga katalog | ✓ |
| TC-02 | Harga katalog | Akun kasir POST `/products/{id}/pricing` dengan `sell_price` 1 | Ditolak 403 | ✗ (F-01) |
| TC-03 | Shift | Checkout tanpa shift terbuka | Ditolak dengan pesan wajib buka shift | ✗ (F-06) |
| TC-04 | Retur penjualan | Retur item yang sama dua kali | Retur kedua ditolak | ✓ |
| TC-05 | Tukar barang | Barang pengganti dengan `unit_price` 0 | Harga dari katalog; selisih tidak negatif melebihi refund | ✗ (F-02) |
| TC-06 | Retur pembelian | Retur produk yang tidak ada di faktur | Ditolak | ✗ (F-03) |
| TC-07 | Retur pembelian | Retur dengan `buy_price` lebih tinggi dari faktur | Harga dari faktur; hutang turun sesuai nilai faktur | ✗ (F-03) |
| TC-08 | Login | Login akun berstatus inactive | Ditolak; session lama terputus | ✗ (F-04) |
| TC-09 | Login | 6 kali salah password dalam 1 menit | Percobaan ke-6 ditolak | ✓ |
| TC-10 | RBAC | Supervisor membuat user role Owner | Ditolak | ✓ |
| TC-11 | Isolasi tenant | Owner tenant B menonaktifkan user tenant A | 403 | ✓ |
| TC-12 | Nomor faktur | Checkout pertama di dua cabang | Keduanya sukses, nomor berbeda | ✓ |
| TC-13 | Absensi | Kasir absen-masuk untuk karyawan lain | Ditolak | ✗ (F-08) |
| TC-14 | Absensi | Kasir membuat karyawan baru lewat form absen | Ditolak | ✗ (F-08) |
| TC-15 | Koreksi HPP | Kasir koreksi HPP batch | Ditolak; bila Owner, jurnal penyesuaian tercatat | ✗ (F-05) |
| TC-16 | Gaji | Tandai gaji dibayar | Jurnal beban gaji & kas tercatat | ✗ (F-12) |
| TC-17 | FEFO | Jual obat dengan 2 batch | Batch expired terdekat terpotong dulu; batch kedaluwarsa tidak dijual | ✓ |
| TC-18 | Bayar hutang | Dua permintaan bayar bersamaan untuk sisa hutang | Hanya satu berhasil | ✓ |

**UAT yang disarankan:** satu hari simulasi penuh per cabang. Isinya: buka shift, 30 transaksi (tunai, QRIS, split, tempo), 1 resep, 1 retur, terima 1 faktur PBF, opname 10 obat, tutup shift. Hasilnya lalu dicocokkan dengan laporan harian dan kas fisik.

## E. System Health Score

Rata-rata **70/100**.

| Aspek | Skor | Alasan & bukti |
| --- | --- | --- |
| Security | 52 | Kuat: CSRF, escape XSS, tanpa SQL mentah dari input, isolasi tenant terbukti, rate limit login, session terenkripsi, API key terenkripsi. Ditahan oleh 3 CRITICAL yang terbukti (F-01..03), akun nonaktif bisa login (F-04), dan tanpa security headers |
| Performance | 82 | 23 halaman 7–70 ms dengan 4–41 query; LCP ±100 ms dan CLS ≈ 0 di sandbox. Minus: laporan tanpa paginasi, HTML ≥ 136 KB per halaman, belum ada cache, dan belum diuji dengan data besar |
| Code Quality | 72 | Modul per domain, 40+ Form Request, service layer, policy, exception domain. Minus: controller besar (Reporting 55 KB, HR 25 KB, Product 24 KB), aturan izin tersebar, kode mati |
| Database | 76 | FK, index komposit, unique yang tepat, decimal untuk uang, transaksi + lock. Minus: koreksi HPP & gaji tanpa jurnal, nama staf berupa teks bebas, backup belum terverifikasi |
| Functionality | 66 | Cakupan fitur sangat luas (±60 fitur berjalan), tetapi 7 alur bermasalah dan fitur koreksi (edit, hapus, void, reset password) belum ada |
| UI/UX | 74 | Konsisten, responsif tanpa overflow, shortcut & panduan interaktif, pesan error jelas. Minus: label aksesibilitas, tabel padat di HP, sebagian tombol tanpa loading state |
| Maintainability | 68 | Git, Pint, Larastan terpasang, struktur modul jelas. Minus: dua sistem izin paralel, `alpinejs` tidak tercatat, panduan deploy tidak sesuai cPanel |
| Testing | 70 | 74 test fitur yang bermakna (510 assertion). Minus: 1 test gagal, tanpa unit/E2E/UAT, celah kritis lolos dari test |

## F. Prioritas Perbaikan

### 1. Immediate Fix (sebelum dipakai melayani pasien, ±3–4 hari)

- [ ] F-01: cabut `products.manage` dari kasir/apoteker, buat izin `products.pricing`, dan tambahkan test TC-02.
- [ ] F-02: harga barang pengganti dari katalog, batasi selisih negatif, test TC-05.
- [ ] F-03: retur pembelian berbasis item faktur, test TC-06/07.
- [ ] F-04: blokir akun nonaktif saat login dan putus session-nya, test TC-08.
- [ ] F-06: putuskan aturan shift (wajib, atau pengaturan per cabang) dan perbaiki test yang gagal.
- [ ] F-07: hapus `.env` dan dump SQL dari `deploy-cpanel/`.

### 2. Short Term (1–2 minggu)

- [ ] F-05: koreksi HPP khusus Owner + jurnal penyesuaian.
- [ ] F-08: absensi hanya untuk diri sendiri; karyawan dibuat lewat `hr.manage`.
- [ ] F-09/F-10/F-11: nama staf dari data karyawan, izin & batas poin pelanggan, persetujuan biaya.
- [ ] F-13: security headers.
- [ ] F-16: aktifkan backup harian cPanel, uji restore, dan pasang notifikasi error.
- [ ] Ganti password sendiri + reset password oleh Owner.

### 3. Medium Term (1–2 bulan)

- [ ] F-12: jurnal gaji dan aturan potongan keterlambatan/absen.
- [ ] F-15: edit/hapus master data, void transaksi, batal PO, koreksi faktur, semuanya dengan izin dan audit trail.
- [ ] F-14: paginasi atau agregasi laporan; perbaiki N+1 di Laporan Nilai Stok; cache untuk laporan bulanan.
- [ ] Pecah ReportingController, HrController, ProductController per sub-fitur; satukan dua sistem izin.
- [ ] Tambah test untuk semua TC bertanda ✗, plus 1 test end-to-end alur kasir.

### 4. Long Term (pengembangan berikutnya)

- [ ] Tugas terjadwal: pengingat expired, stok minimum, laporan harian otomatis ke WhatsApp/email Owner.
- [ ] Ekspor .xlsx dan PDF asli (PhpSpreadsheet, dompdf).
- [ ] 2FA untuk Owner; log aktivitas yang tidak bisa dihapus.
- [ ] Integrasi BPJS/marketplace bila dibutuhkan klien.
- [ ] F-18..F-22: format Rupiah, aksesibilitas, `alpinejs`, hapus kode mati, jalankan Larastan.

## G. Rekomendasi Arsitektur

Tidak perlu pindah framework. Laravel monolit modular sudah tepat untuk skala apotek multi-cabang dan cocok dengan hosting cPanel. Yang perlu dirapikan:

1. **Satu pintu untuk aturan uang.** Semua harga jual, harga beli, refund, dan selisih ditentukan di service (`PricingService`), tidak pernah dari request. Controller hanya meneruskan qty dan id. Ini menutup pola celah F-01..F-03 sekaligus.
2. **Satu sistem izin.** Gabungkan `role_permissions` lama ke `AccessControlService` dan pakai Policy Laravel per resource (Product, Sale, PurchaseReturn, Employee). Tambahkan izin baru yang lebih halus: `products.pricing`, `products.hpp`, `hr.self_attendance`, `customers.points`.
3. **Jurnal lewat event.** Setiap kejadian keuangan (penjualan, retur, koreksi HPP, gaji) memicu event yang ditangani `AccountingService`. Dengan begitu fitur baru tidak bisa lupa membuat jurnal.
4. **Pecah controller besar** per sub-fitur (mis. `Reporting/DailyReportController`, `Reporting/KpiController`), dengan query laporan dipindah ke kelas Query/Report tersendiri.
5. **Layout ringan.** Pindahkan CSS/JS inline layout ke Vite agar ter-cache browser; HTML per halaman bisa turun dari ±140 KB ke puluhan KB.
6. **Operasional:** cron cPanel untuk `schedule:run`, backup harian + uji restore, notifikasi error, dan document root diarahkan ke `public/`.

## H. Final Assessment

| Pertanyaan | Jawaban |
| --- | --- |
| Layak production? | **Belum.** Layak setelah 6 poin Immediate Fix selesai dan test kembali hijau |
| Aman? | **Sebagian.** Aman dari serangan web umum (SQLi, XSS, CSRF, akses lintas tenant), tetapi belum aman dari penyalahgunaan oleh staf sendiri: harga, retur, HPP, dan absensi |
| Siap banyak pengguna? | **Cukup untuk beberapa cabang.** Respons cepat dan query efisien di data contoh. Untuk data bertahun-tahun, laporan perlu paginasi/agregasi, dan sistem belum diuji beban |
| Risiko terbesar? | **Kecurangan internal yang tidak terdeteksi:** kasir bisa menurunkan harga, menukar barang gratis, atau memangkas hutang PBF, dan semuanya terlihat sebagai transaksi normal di laporan |

### 5 tindakan paling penting

1. Cabut izin ubah harga & HPP dari kasir dan tutup celah harga di tukar barang serta retur pembelian (F-01, F-02, F-03, F-05).
2. Blokir login akun nonaktif (F-04).
3. Tetapkan aturan shift kasir dan perbaiki test yang gagal (F-06).
4. Amankan file rahasia deploy dan aktifkan backup harian dengan uji restore (F-07, F-16).
5. Jadikan semua skenario TC bertanda ✗ sebagai test otomatis, supaya celah serupa tidak muncul lagi saat fitur baru ditambahkan.
