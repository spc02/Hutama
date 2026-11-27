<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dokumen Kredensial Akun & Hak Akses - ERP Apotek</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.5;
            padding: 32px;
            max-width: 850px;
            margin: 0 auto;
            background-color: #f8fafc;
        }
        .page {
            background-color: #ffffff;
            padding: 32px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .brand-title {
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #0f172a;
            text-transform: uppercase;
        }
        .confidential-tag {
            font-size: 10px;
            font-weight: 700;
            color: #991b1b;
            background-color: #fee2e2;
            padding: 3px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid #fecaca;
        }
        h2 {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 18px;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 11px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 10px;
            text-align: left;
        }
        th {
            background-color: #f1f5f9;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            color: #475569;
        }
        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        .bold {
            font-weight: 700;
        }
        .info-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-size: 11px;
        }
        .no-print {
            margin-bottom: 16px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn-print {
            padding: 8px 18px;
            background-color: #0f172a;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
        }
        .btn-back {
            padding: 8px 14px;
            background-color: #ffffff;
            color: #475569;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
            }
            .page {
                border: none;
                box-shadow: none;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ route('login') }}" class="btn-back">&larr; Kembali ke Form Login</a>
        <button onclick="window.print()" class="btn-print">Cetak / Simpan PDF</button>
    </div>

    <div class="page">
        <!-- Header Dokumen -->
        <div class="header">
            <div>
                <div class="brand-title">ERP APOTEK MULTI-TENANT</div>
                <div style="font-size: 11px; color: #475569;">Dokumen Kredensial Pengguna & Panduan Hak Akses Sistem</div>
                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">Diterbitkan untuk: <strong>PT Hutama Medika Farma (Apotek Hutama)</strong></div>
            </div>
            <div>
                <span class="confidential-tag">RAHASIA / CONFIDENTIAL</span>
            </div>
        </div>

        <div class="info-box">
            <strong>Pemberitahuan Keamanan:</strong> Dokumen ini berisi daftar kredensial akun pengguna sistem operasional apotek. Harap simpan dokumen ini secara aman dan segera lakukan penggantian kata sandi setelah sistem resmi diimplementasikan di seluruh cabang.
        </div>

        <!-- 1. Tabel Kredensial Pengguna -->
        <h2>1. Kredensial Akun Pengguna</h2>
        <table>
            <thead>
                <tr>
                    <th style="width: 30px;">No</th>
                    <th>Peran / Jabatan</th>
                    <th>Nama Pengguna</th>
                    <th>Alamat Email (Login)</th>
                    <th>Kata Sandi</th>
                    <th>Cakupan Akses Cabang</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td class="bold">Super Administrator</td>
                    <td>Super Administrator</td>
                    <td class="mono bold">superadmin@apotek.test</td>
                    <td class="mono">password</td>
                    <td>Seluruh Platform & Multi-Tenant</td>
                </tr>
                <tr>
                    <td>2</td>
                    <td class="bold">Tenant Owner (Direktur)</td>
                    <td>H. Hutama, S.Farm</td>
                    <td class="mono bold">owner@apotekhutama.test</td>
                    <td class="mono">password</td>
                    <td>Pantau Semua Cabang (Apotek Hutama Grabag &amp; Banyuwangi)</td>
                </tr>
                <tr>
                    <td>3</td>
                    <td class="bold">Operasional Cabang Grabag</td>
                    <td>Operasional Grabag - Budi</td>
                    <td class="mono bold">kasir.grabag@apotekhutama.test</td>
                    <td class="mono">password</td>
                    <td>Khusus Apotek Hutama Grabag</td>
                </tr>
                <tr>
                    <td>4</td>
                    <td class="bold">Operasional Cabang Banyuwangi</td>
                    <td>Operasional Banyuwangi - Maya</td>
                    <td class="mono bold">kasir.banyuwangi@apotekhutama.test</td>
                    <td class="mono">password</td>
                    <td>Khusus Apotek Hutama Banyuwangi</td>
                </tr>
            </tbody>
        </table>

        <!-- 2. Tabel Cabang Apotek -->
        <h2>2. Daftar Cabang Apotek Aktif</h2>
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Cabang Apotek</th>
                    <th>Alamat Lengkap</th>
                    <th>Nomor Telepon</th>
                    <th>Nomor Izin Apotek (SIA)</th>
                    <th>Tipe Cabang</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="mono bold">CBG-GBG</td>
                    <td class="bold">Apotek Hutama Grabag</td>
                    <td>Jl. Raya Grabag, Magelang, Jawa Tengah</td>
                    <td class="mono">0293-362111</td>
                    <td class="mono">SIA-3308-2024</td>
                    <td>Cabang Utama</td>
                </tr>
                <tr>
                    <td class="mono bold">CBG-BWI</td>
                    <td class="bold">Apotek Hutama Banyuwangi</td>
                    <td>Jl. Raya Banyuwangi, Jawa Timur</td>
                    <td class="mono">031-5678901</td>
                    <td class="mono">SIA-3578-2024</td>
                    <td>Cabang Operasional</td>
                </tr>
            </tbody>
        </table>

        <!-- 3. Panduan Operasional & Shortcut Kasir -->
        <h2>3. Panduan Cepat Operasional</h2>
        <div style="display: flex; gap: 16px;">
            <div style="flex: 1;">
                <strong>Cara Beralih Cabang (Branch Switcher):</strong>
                <ol style="padding-left: 18px; margin: 4px 0;">
                    <li>Login dengan akun Owner (atau Super Admin).</li>
                    <li>Pada pojok kanan atas topbar, pilih dropdown <strong>"Cabang"</strong>.</li>
                    <li>Pilih cabang yang diinginkan (Apotek Hutama Grabag atau Apotek Hutama Banyuwangi). Seluruh data transaksi dan stok akan langsung menyesuaikan.</li>
                </ol>
            </div>
            <div style="flex: 1;">
                <strong>Tombol Cepat Kasir POS (Keyboard Shortcuts):</strong>
                <ul style="padding-left: 18px; margin: 4px 0; list-style-type: square;">
                    <li><span class="mono bold">[F2]</span> : Fokus ke pencarian obat / scanner barcode.</li>
                    <li><span class="mono bold">[Enter]</span> : Otomatis menambahkan item pertama ke keranjang.</li>
                    <li><span class="mono bold">[F4]</span> : Fokus langsung ke input uang bayar.</li>
                    <li><span class="mono bold">[F9]</span> : Eksekusi selesai transaksi & cetak struk kasir.</li>
                    <li><span class="mono bold">[Esc]</span> : Bersihkan/reset filter pencarian obat.</li>
                </ul>
            </div>
        </div>

        <div style="margin-top: 24px; padding-top: 10px; border-top: 1px solid #cbd5e1; display: flex; justify-content: space-between; font-size: 10px; color: #64748b;">
            <span>Dokumen Sistem Informasi Manajemen Apotek v1.0</span>
            <span>Dicetak pada: {{ now()->translatedFormat('d F Y, H:i') }} WIB</span>
        </div>
    </div>
</body>
</html>
