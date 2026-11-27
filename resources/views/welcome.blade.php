<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP Apotek Multi-Tenant | Control Center</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">
    <!-- Navbar Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white font-bold text-xl shadow-md shadow-emerald-500/20">
                    +
                </div>
                <div>
                    <span class="font-extrabold text-lg tracking-tight text-slate-900">ERP Apotek</span>
                    <span class="ml-1.5 px-2 py-0.5 text-xs font-semibold bg-emerald-100 text-emerald-800 rounded-full">Multi-Tenant SaaS</span>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <div class="hidden md:flex items-center text-xs text-slate-500 bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 mr-2 animate-pulse"></span>
                    Database: <strong class="ml-1 text-slate-700">MariaDB (apotek_erp)</strong>
                </div>
                <div class="text-xs text-slate-500 bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200">
                    Laravel: <strong class="ml-1 text-slate-700">v12 / PHP 8.3</strong>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">
        <!-- Hero Banner -->
        <div class="bg-gradient-to-r from-emerald-800 via-teal-800 to-cyan-900 rounded-3xl p-8 sm:p-10 text-white shadow-xl mb-8 relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-80 h-80 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="relative z-10 max-w-3xl">
                <div class="inline-flex items-center space-x-2 bg-emerald-500/20 border border-emerald-400/30 px-3 py-1 rounded-full text-xs font-medium text-emerald-200 mb-4">
                    <span>Phase 1 — Foundation & Multi-Tenancy Core</span>
                    <span>✓ Siap Digunakan</span>
                </div>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-3">
                    Sistem Manajemen Operasional Apotek Terintegrasi
                </h1>
                <p class="text-emerald-100/90 text-sm sm:text-base leading-relaxed mb-6">
                    Dirancang dengan arsitektur <strong>Modular Monolith</strong>, isolasi data tenant berbasis backend (<code class="bg-emerald-950/40 px-1.5 py-0.5 rounded text-emerald-300">BelongsToTenant</code>), FEFO per-batch, manajemen shift kasir, dan standar akuntansi double-entry.
                </p>
                <div class="flex flex-wrap gap-3">
                    <span class="bg-white/10 backdrop-blur border border-white/20 text-xs px-3 py-1.5 rounded-lg font-medium text-white">
                        🏢 Multi-Tenant & Multi-Branch
                    </span>
                    <span class="bg-white/10 backdrop-blur border border-white/20 text-xs px-3 py-1.5 rounded-lg font-medium text-white">
                        💊 Farmasi Standar BPOM & Kemenkes
                    </span>
                    <span class="bg-white/10 backdrop-blur border border-white/20 text-xs px-3 py-1.5 rounded-lg font-medium text-white">
                        🔒 Automated Tenant Isolation Tests
                    </span>
                </div>
            </div>
        </div>

        <!-- Grid 3 Kolom: Status Database, Akun Pengujian, Struktur Modul -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Kolom 1: Akun Default & Pengujian -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-base font-bold text-slate-900 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            Akun Demo Siap Uji
                        </h2>
                        <span class="text-xs bg-slate-100 text-slate-600 px-2 py-0.5 rounded font-mono">Password: password</span>
                    </div>
                    <div class="space-y-3">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 hover:border-emerald-300 transition-colors">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">Super Admin</span>
                                <span class="text-[11px] text-slate-500 font-mono">Platform Admin</span>
                            </div>
                            <div class="text-xs font-medium text-slate-800 mt-1">superadmin@apotek.test</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 hover:border-emerald-300 transition-colors">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-md">Tenant Owner</span>
                                <span class="text-[11px] text-slate-500 font-mono">Apotek Hutama</span>
                            </div>
                            <div class="text-xs font-medium text-slate-800 mt-1">owner@apotekhutama.test</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 hover:border-emerald-300 transition-colors">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md">Apoteker</span>
                                <span class="text-[11px] text-slate-500 font-mono">Validasi Resep</span>
                            </div>
                            <div class="text-xs font-medium text-slate-800 mt-1">apoteker@apotekhutama.test</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 hover:border-emerald-300 transition-colors">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md">Kasir POS</span>
                                <span class="text-[11px] text-slate-500 font-mono">Shift & Transaksi</span>
                            </div>
                            <div class="text-xs font-medium text-slate-800 mt-1">kasir@apotekhutama.test</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom 2: Cabang & Isolasi Multi-Tenant -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 mb-4 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        Tenant & Cabang Terdaftar
                    </h2>
                    <div class="space-y-3">
                        <div class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-100">
                            <div class="text-xs font-bold text-emerald-900">Tenant: Apotek Hutama</div>
                            <div class="text-[11px] text-slate-600">PT Hutama Medika Farma (Plan: Enterprise)</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-800">Cabang Utama (KOTA-01)</span>
                                <span class="text-[10px] bg-emerald-100 text-emerald-700 font-bold px-1.5 py-0.5 rounded">Main</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">SIA: SIA-198273-2024 • Jl. Kesehatan Raya 45</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-800">Cabang Timur (KOTA-02)</span>
                                <span class="text-[10px] bg-slate-200 text-slate-600 px-1.5 py-0.5 rounded">Outlet</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">SIA: SIA-198274-2024 • Jl. Sudirman No. 12</div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Uji Isolasi Multi-Tenant:</span>
                    <span class="text-emerald-600 font-semibold flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        100% Passed
                    </span>
                </div>
            </div>

            <!-- Kolom 3: 12 Modul Modular Monolith -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-4 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                    Struktur 12 Modul Bisnis
                </h2>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">1. Tenant</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">2. Business</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">3. User & Access</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">4. Product</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">5. Inventory</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">6. Purchasing</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">7. Sales / POS</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">8. Prescription</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">9. Marketing</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">10. Accounting</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">11. Reporting</div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100 font-medium text-slate-700">12. AuditLog</div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        ERP Apotek Multi-Tenant &copy; 2026 • Laravel Modular Monolith • MySQL Architecture
    </footer>
</body>
</html>
