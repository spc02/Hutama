<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | ERP Apotek Hutama</title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('apotek_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        body { background-color: #f1f5f9; color: #1e293b; -webkit-font-smoothing: antialiased; }

        .login-shell { display: flex; min-height: 100vh; width: 100%; }
        .login-hero {
            display: none;
            width: 50%;
            padding: 48px;
            color: #ffffff;
            flex-direction: column;
            justify-content: space-between;
            background: radial-gradient(circle at 20% 20%, rgba(16, 185, 129, 0.24), transparent 45%),
                        radial-gradient(circle at 80% 80%, rgba(14, 165, 233, 0.16), transparent 45%),
                        linear-gradient(145deg, #0f172a 0%, #020617 100%);
        }
        @media (min-width: 1024px) {
            .login-hero { display: flex; }
        }
        .brand-row { display: flex; align-items: center; gap: 12px; }
        .brand-badge {
            width: 40px; height: 40px; border-radius: 10px;
            background: rgba(16, 185, 129, 0.18); border: 1px solid rgba(52, 211, 153, 0.4);
            color: #6ee7b7; font-weight: 800; font-size: 16px;
            display: flex; align-items: center; justify-content: center;
        }
        .brand-name { font-size: 18px; font-weight: 800; letter-spacing: -0.02em; }
        .brand-sub { font-size: 11px; color: #6ee7b7; text-transform: uppercase; letter-spacing: 0.06em; font-weight: 600; }

        .hero-center { max-width: 480px; }
        .hero-pill {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 5px 12px; border-radius: 9999px;
            background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(52, 211, 153, 0.3);
            color: #6ee7b7; font-size: 11px; font-weight: 600; margin-bottom: 18px;
        }
        .hero-dot { width: 8px; height: 8px; border-radius: 50%; background: #34d399; }
        .hero-title { font-size: 30px; font-weight: 800; line-height: 1.25; margin: 0 0 12px 0; }
        .hero-desc { font-size: 14px; color: #cbd5e1; line-height: 1.6; margin: 0 0 24px 0; }
        .feature-list { display: flex; flex-direction: column; gap: 12px; }
        .feature-item {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 14px; border-radius: 12px;
            background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .feature-num {
            width: 32px; height: 32px; border-radius: 8px; flex-shrink: 0;
            background: rgba(16, 185, 129, 0.2); color: #6ee7b7;
            font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center;
        }
        .feature-title { font-size: 13px; font-weight: 700; color: #ffffff; }
        .feature-sub { font-size: 11px; color: #94a3b8; margin-top: 2px; line-height: 1.4; }
        .hero-footer {
            display: flex; justify-content: space-between; font-size: 11px; color: #94a3b8;
            border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 16px;
        }

        .login-main {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 24px; position: relative;
        }
        .theme-btn {
            position: absolute; top: 20px; right: 20px;
            padding: 7px 14px; border-radius: 8px;
            border: 1px solid #cbd5e1; background: #ffffff; color: #334155;
            font-size: 12px; font-weight: 600; cursor: pointer;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .theme-btn:hover { background: #f8fafc; }

        .login-wrap { width: 100%; max-width: 420px; }
        .mobile-brand { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 20px; }
        @media (min-width: 1024px) { .mobile-brand { display: none; } }

        .login-card {
            background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px;
            padding: 32px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
        }
        .login-title { font-size: 20px; font-weight: 800; color: #0f172a; margin: 0 0 4px 0; }
        .login-sub { font-size: 12px; color: #64748b; margin: 0 0 24px 0; }

        .alert-error {
            margin-bottom: 18px; padding: 12px; border-radius: 8px;
            background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 12px;
        }
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px; }
        .input-wrap { position: relative; }
        .form-input {
            width: 100%; padding: 10px 14px; border-radius: 8px;
            border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;
            font-size: 13px; outline: none; transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-input:focus { border-color: #059669; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15); }
        .pwd-toggle {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            background: transparent; border: none; color: #64748b;
            font-size: 11px; font-weight: 600; cursor: pointer; padding: 4px 6px;
        }
        .remember-row { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #475569; margin-bottom: 20px; cursor: pointer; }
        .submit-btn {
            width: 100%; padding: 11px 16px; border: none; border-radius: 8px;
            background: #059669; color: #ffffff; font-size: 13px; font-weight: 700;
            cursor: pointer; transition: background 0.15s;
        }
        .submit-btn:hover { background: #047857; }

        .card-footer {
            margin-top: 22px; padding-top: 16px; border-top: 1px solid #f1f5f9;
            display: flex; justify-content: space-between; font-size: 11px; color: #94a3b8;
        }
        .pdf-link-wrap { text-align: center; margin-top: 18px; }
        .pdf-link { font-size: 12px; color: #64748b; text-decoration: none; font-weight: 500; }
        .pdf-link:hover { color: #059669; text-decoration: underline; }

        /* Dark Mode */
        html.dark body { background-color: #0b1120; color: #e2e8f0; }
        html.dark .theme-btn { background: #1e293b; border-color: #334155; color: #f8fafc; }
        html.dark .login-card { background: #1e293b; border-color: #334155; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4); }
        html.dark .login-title { color: #f8fafc; }
        html.dark .login-sub, html.dark .remember-row, html.dark .pdf-link { color: #94a3b8; }
        html.dark .form-label { color: #cbd5e1; }
        html.dark .form-input { background: #0f172a; border-color: #475569; color: #f8fafc; }
        html.dark .card-footer { border-color: #334155; color: #64748b; }
    </style>
</head>
<body>
    <div class="login-shell">
        <!-- Left Panel (Desktop) -->
        <div class="login-hero">
            <div class="brand-row">
                <div class="brand-badge">Rx</div>
                <div>
                    <div class="brand-name">APOTEK HUTAMA</div>
                    <div class="brand-sub">Enterprise Pharmacy ERP</div>
                </div>
            </div>

            <div class="hero-center">
                <div class="hero-pill">
                    <span class="hero-dot"></span>
                    <span>Multi-Cabang &amp; Terintegrasi AI</span>
                </div>
                <h1 class="hero-title">Kelola Operasional Apotek Lebih Cepat, Akurat, &amp; Terkendali.</h1>
                <p class="hero-desc">
                    Satu platform terpadu untuk kasir POS, kontrol batch FEFO, pengadaan PBF otomatis, hingga laporan keuangan dan regulasi BPOM.
                </p>

                <div class="feature-list">
                    <div class="feature-item">
                        <div class="feature-num">01</div>
                        <div>
                            <div class="feature-title">POS Kasir &amp; FEFO Otomatis</div>
                            <div class="feature-sub">Pengeluaran stok otomatis dari batch terdekat kedaluwarsa &amp; QRIS dinamis.</div>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-num">02</div>
                        <div>
                            <div class="feature-title">Defecta Pintar, PO &amp; AI Scan Faktur</div>
                            <div class="feature-sub">Auto-split PO per PBF dan pembacaan foto faktur otomatis dengan Groq AI.</div>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-num">03</div>
                        <div>
                            <div class="feature-title">Akuntansi Double-Entry &amp; Multi-Cabang</div>
                            <div class="feature-sub">Jurnal otomatis, buku hutang PBF, laba rugi, dan pantauan semua cabang real-time.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hero-footer">
                <span>PT Hutama Medika Farma</span>
                <span>v1.0 &bull; Secure Session</span>
            </div>
        </div>

        <!-- Right Panel (Form) -->
        <div class="login-main">
            <button type="button" class="theme-btn"
                onclick="(function(){ var isDark = document.documentElement.classList.toggle('dark'); localStorage.setItem('apotek_theme', isDark ? 'dark' : 'light'); document.getElementById('themeLabel').textContent = isDark ? 'Mode Terang' : 'Mode Gelap'; })()">
                <span id="themeLabel">Mode Gelap</span>
            </button>

            <div class="login-wrap">
                <div class="mobile-brand">
                    <div class="brand-badge" style="background:#0f172a;color:#34d399;">Rx</div>
                    <div class="brand-name">APOTEK HUTAMA</div>
                </div>

                <div class="login-card">
                    <h2 class="login-title">Selamat Datang Kembali</h2>
                    <p class="login-sub">Masuk dengan akun apotek Anda untuk memulai operasional.</p>

                    @if ($errors->any())
                        <div class="alert-error">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('login') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="email" class="form-label">Alamat Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                                placeholder="nama@apotekhutama.test" class="form-input">
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label">Kata Sandi</label>
                            <div class="input-wrap">
                                <input type="password" id="password" name="password" required
                                    placeholder="••••••••" class="form-input" style="padding-right: 60px;">
                                <button type="button" class="pwd-toggle"
                                    onclick="var p = document.getElementById('password'); var show = p.type === 'password'; p.type = show ? 'text' : 'password'; this.textContent = show ? 'Tutup' : 'Lihat';">
                                    Lihat
                                </button>
                            </div>
                        </div>

                        <label class="remember-row">
                            <input type="checkbox" name="remember">
                            <span>Ingat sesi saya</span>
                        </label>

                        <button type="submit" class="submit-btn">
                            Masuk ke Portal Operasional &rarr;
                        </button>
                    </form>

                    <div class="card-footer">
                        <span>Koneksi Terenkripsi</span>
                        <span>ERP Apotek Hutama</span>
                    </div>
                </div>

                @if (config('app.demo_credentials'))
                    <div class="pdf-link-wrap">
                        <a href="{{ route('credentials.pdf') }}" target="_blank" class="pdf-link">
                            Dokumen Akun Demo (PDF / Print) &rarr;
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        if (document.documentElement.classList.contains('dark')) {
            var lbl = document.getElementById('themeLabel');
            if (lbl) lbl.textContent = 'Mode Terang';
        }
    </script>
</body>
</html>
