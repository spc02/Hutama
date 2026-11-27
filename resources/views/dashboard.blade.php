@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
<div class="space-y-5">
    <!-- Top Greeting & Header Bar -->
    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 font-medium mb-1">
                <span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-slate-700 font-semibold border border-slate-200">
                    {{ $activeBranch?->code ?? 'PUSAT' }}
                </span>
                <span>•</span>
                <span class="font-bold text-slate-800">{{ $activeBranch?->name ?? 'Apotek Pusat' }}</span>
                <span>•</span>
                <span class="text-slate-400">{{ now()->translatedFormat('l, d F Y') }}</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                Selamat Datang, {{ $user->name }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Role: <span class="font-semibold text-slate-700">{{ $user->is_super_admin ? 'Super Admin' : $user->roles->pluck('name')->join(', ') }}</span>. 
                Sistem monitoring kasir, persediaan obat FEFO, dan operasional kefarmasian.
            </p>
        </div>

        <div class="flex items-center space-x-2.5 flex-shrink-0">
            <a href="{{ route('sales.pos') }}" class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs transition-colors shadow-2xs flex items-center">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Kasir Baru (F2)</span>
            </a>
            <a href="{{ route('prescriptions.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors bg-white shadow-2xs">
                Validasi Resep
            </a>
            <a href="{{ route('purchasing.defecta') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors bg-white shadow-2xs">
                Buku Defecta
            </a>
        </div>
    </div>

    @php
        $acl = \App\Modules\User\Services\AccessControlService::class;
    @endphp
    <!-- 4 KPI Metrics Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
        <!-- 1. Omzet Penjualan Hari Ini -->
        @if($acl::canViewBlock($user, 'sales_today'))
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-500 font-medium">
                <span>Omzet Kasir Hari Ini</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs">
                    Rp
                </span>
            </div>
            <div class="my-2">
                <div class="text-xl sm:text-2xl font-bold font-mono text-slate-900 tracking-tight">
                    Rp {{ number_format($todaySalesAmount, 0, ',', '.') }}
                </div>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                <span>{{ $todaySalesCount }} Transaksi Selesai</span>
                <a href="{{ route('sales.index') }}" class="text-slate-600 hover:text-slate-900 font-semibold">Riwayat &rarr;</a>
            </div>
        </div>
        @endif

        <!-- 2. Resep Hari Ini -->
        @if($acl::canViewBlock($user, 'prescriptions_today'))
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-500 font-medium">
                <span>Resep Dokter Hari Ini</span>
                <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-xs">
                    Rx
                </span>
            </div>
            <div class="my-2">
                <div class="text-xl sm:text-2xl font-bold font-mono text-slate-900 tracking-tight">
                    {{ $todayPrescriptionsCount }} <span class="text-xs font-normal text-slate-400">Lembar</span>
                </div>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                <span>Dispensing Farmasi</span>
                <a href="{{ route('prescriptions.index') }}" class="text-slate-600 hover:text-slate-900 font-semibold">Kelola &rarr;</a>
            </div>
        </div>
        @endif

        <!-- 3. Stok Menipis (Defecta Alert) -->
        @if($acl::canViewBlock($user, 'low_stock'))
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-500 font-medium">
                <span>Stok Menipis (&le; Min)</span>
                <span class="w-7 h-7 rounded-lg {{ $lowStockProducts->count() > 0 ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center font-bold text-xs">
                    !
                </span>
            </div>
            <div class="my-2">
                <div class="text-xl sm:text-2xl font-bold font-mono {{ $lowStockProducts->count() > 0 ? 'text-rose-700' : 'text-slate-900' }} tracking-tight">
                    {{ $lowStockProducts->count() }} <span class="text-xs font-normal text-slate-400">Produk</span>
                </div>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                <span>Perlu Pesan ke PBF</span>
                <a href="{{ route('purchasing.defecta') }}" class="text-slate-600 hover:text-slate-900 font-semibold">Defecta &rarr;</a>
            </div>
        </div>
        @endif

        <!-- 4. Dekat Kadaluarsa (< 90 Hari) -->
        @if($acl::canViewBlock($user, 'near_expiry'))
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-500 font-medium">
                <span>Dekat Expired (&lt; 90 Hari)</span>
                <span class="w-7 h-7 rounded-lg {{ $nearExpiryBatches->count() > 0 ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center font-bold text-xs">
                    ED
                </span>
            </div>
            <div class="my-2">
                <div class="text-xl sm:text-2xl font-bold font-mono {{ $nearExpiryBatches->count() > 0 ? 'text-amber-700' : 'text-slate-900' }} tracking-tight">
                    {{ $nearExpiryBatches->count() }} <span class="text-xs font-normal text-slate-400">Batch</span>
                </div>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                <span>Prioritas FEFO / Retur</span>
                <a href="{{ route('inventory.batches') }}" class="text-slate-600 hover:text-slate-900 font-semibold">Batch &rarr;</a>
            </div>
        </div>
        @endif
    </div>

    @if($acl::canViewBlock($user, 'branch_target') && isset($branchTargetScoreboard) && $branchTargetScoreboard->isNotEmpty())
    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs space-y-2.5 text-xs">
        <div class="flex items-center justify-between">
            <div class="font-bold text-slate-900 uppercase tracking-wider">Target Bulanan &amp; Pencapaian Cabang ({{ now()->translatedFormat('F Y') }})</div>
            @if($acl::can($user, 'master.branches'))
                <a href="{{ route('targets.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Atur Target &rarr;</a>
            @endif
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($branchTargetScoreboard as $row)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-800">{{ $row['branch']->name }}</span>
                        <span class="font-mono font-bold {{ $row['pct'] >= 100 ? 'text-emerald-700' : 'text-slate-800' }}">{{ number_format($row['pct'], 1) }}%</span>
                    </div>
                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full {{ $row['pct'] >= 100 ? 'bg-emerald-600' : 'bg-blue-600' }}" style="width: {{ min(100, $row['pct']) }}%"></div>
                    </div>
                    <div class="flex justify-between text-[11px] text-slate-500 font-mono">
                        <span>Omzet: Rp {{ number_format($row['actual'], 0, ',', '.') }}</span>
                        <span>Target: Rp {{ number_format($row['target'], 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Active Operational Workspace (Two Columns) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Left: Recent Sales Live Activity (7 Cols) -->
        @if($acl::canViewBlock($user, 'recent_sales'))
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/80 shadow-2xs flex flex-col overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Transaksi Kasir Terakhir</h2>
                </div>
                <a href="{{ route('sales.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="p-0 overflow-x-auto flex-1">
                <table class="w-full text-left text-xs divide-y divide-slate-100">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-2.5 px-4">No. Faktur</th>
                            <th class="py-2.5 px-3">Jam</th>
                            <th class="py-2.5 px-3">Pelanggan</th>
                            <th class="py-2.5 px-3">Metode</th>
                            <th class="py-2.5 px-4 text-right">Total</th>
                            <th class="py-2.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($recentSales as $sale)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-2.5 px-4 font-mono font-bold text-slate-900">
                                    {{ $sale->invoice_number }}
                                </td>
                                <td class="py-2.5 px-3 text-slate-500 font-mono text-[11px]">
                                    {{ $sale->created_at->format('H:i') }}
                                </td>
                                <td class="py-2.5 px-3">
                                    {{ $sale->customer?->name ?? 'Umum / Pasien' }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $sale->payment_method }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900">
                                    Rp {{ number_format($sale->grand_total, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-4 text-center">
                                    <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" class="text-slate-500 hover:text-slate-900 text-[11px] font-semibold underline">
                                        Struk
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    Belum ada transaksi penjualan kasir hari ini.
                                    <div class="mt-2">
                                        <a href="{{ route('sales.pos') }}" class="text-emerald-700 font-semibold hover:underline">
                                            Mulai Transaksi Kasir Sekarang (F2) &rarr;
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Right: Shift Status & Alerts (5 Cols) -->
        <div class="lg:col-span-5 space-y-4 flex flex-col">
            <!-- 1. Active Shift Card -->
            @if($acl::canViewBlock($user, 'shift_status'))
            <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full {{ $activeShift ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">Status Shift Kasir</span>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold {{ $activeShift ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                        {{ $activeShift ? 'SEDANG AKTIF' : 'BELUM DIBUKA' }}
                    </span>
                </div>

                <div class="py-3 text-xs space-y-2">
                    @if($activeShift)
                        <div class="flex justify-between items-center text-slate-600">
                            <span>Nama Shift:</span>
                            <span class="font-semibold text-slate-900">{{ $activeShift->shift_name }}</span>
                        </div>
                        <div class="flex justify-between items-center text-slate-600">
                            <span>Modal Kas Awal:</span>
                            <span class="font-mono font-semibold text-slate-900">Rp {{ number_format($activeShift->starting_cash, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-slate-600">
                            <span>Kas Masuk Hari Ini:</span>
                            <span class="font-mono font-semibold text-emerald-700">Rp {{ number_format($activeShift->cash_in, 0, ',', '.') }}</span>
                        </div>
                    @else
                        <p class="text-slate-500 text-xs">
                            Shift kasir Anda belum dibuka. Silakan buka shift kasir terlebih dahulu sebelum melayani pembayaran tunai.
                        </p>
                    @endif
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                    <a href="{{ route('shifts.index') }}" class="text-slate-600 hover:text-slate-900 font-semibold">
                        Kelola Shift & Tutup Kas &rarr;
                    </a>
                </div>
            </div>
            @endif

            <!-- 2. Low Stock Watchlist (Buku Defecta) -->
            @if($acl::canViewBlock($user, 'low_stock_list'))
            <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs flex-1">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full {{ $lowStockProducts->count() > 0 ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                        <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">Perhatian Stok Menipis</span>
                    </div>
                    <a href="{{ route('purchasing.defecta') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                        Defecta &rarr;
                    </a>
                </div>

                <div class="py-2 text-xs divide-y divide-slate-100">
                    @forelse($lowStockProducts as $prod)
                        <div class="py-2 flex items-center justify-between">
                            <div>
                                <div class="font-bold text-slate-800">{{ $prod->name }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $prod->code }}</div>
                            </div>
                            <div class="text-right">
                                <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    {{ $prod->total_stock }} / Min {{ $prod->min_stock }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-slate-400 text-xs">
                            Seluruh stok obat berada di atas batas minimum.
                        </div>
                    @endforelse
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Quick Module Navigation (Clean, Compact, Professional) -->
    @if($acl::canViewBlock($user, 'quick_links'))
    <div>
        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">
            Akses Cepat Modul Utama
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
            <!-- 1. POS -->
            <a href="{{ route('sales.pos') }}" class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-2xs hover:border-slate-400 hover:shadow-xs transition-all group flex flex-col justify-between">
                <div>
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs mb-2 group-hover:scale-105 transition-transform">
                        POS
                    </div>
                    <div class="font-bold text-slate-900">Kasir POS</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Penjualan cepat</div>
                </div>
                <div class="text-[10px] font-mono text-emerald-700 mt-3 font-semibold">Hotkey [F2] &rarr;</div>
            </a>

            <!-- 2. Resep -->
            <a href="{{ route('prescriptions.index') }}" class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-2xs hover:border-slate-400 hover:shadow-xs transition-all group flex flex-col justify-between">
                <div>
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-xs mb-2 group-hover:scale-105 transition-transform">
                        Rx
                    </div>
                    <div class="font-bold text-slate-900">Resep Dokter</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Etiket putih/biru</div>
                </div>
                <div class="text-[10px] font-semibold text-slate-600 mt-3">Buka Modul &rarr;</div>
            </a>

            <!-- 3. Katalog Obat -->
            <a href="{{ route('products.index') }}" class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-2xs hover:border-slate-400 hover:shadow-xs transition-all group flex flex-col justify-between">
                <div>
                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-xs mb-2 group-hover:scale-105 transition-transform">
                        MED
                    </div>
                    <div class="font-bold text-slate-900">Master Obat</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Katalog & satuan</div>
                </div>
                <div class="text-[10px] font-semibold text-slate-600 mt-3">Buka Modul &rarr;</div>
            </a>

            <!-- 4. Batch & FEFO -->
            <a href="{{ route('inventory.batches') }}" class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-2xs hover:border-slate-400 hover:shadow-xs transition-all group flex flex-col justify-between">
                <div>
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center font-bold text-xs mb-2 group-hover:scale-105 transition-transform">
                        ED
                    </div>
                    <div class="font-bold text-slate-900">Batch & FEFO</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Kontrol kadaluarsa</div>
                </div>
                <div class="text-[10px] font-semibold text-slate-600 mt-3">Buka Modul &rarr;</div>
            </a>

            <!-- 5. Pembelian PBF -->
            <a href="{{ route('purchasing.orders') }}" class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-2xs hover:border-slate-400 hover:shadow-xs transition-all group flex flex-col justify-between">
                <div>
                    <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-700 flex items-center justify-center font-bold text-xs mb-2 group-hover:scale-105 transition-transform">
                        PO
                    </div>
                    <div class="font-bold text-slate-900">Surat Pesanan</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Order ke PBF</div>
                </div>
                <div class="text-[10px] font-semibold text-slate-600 mt-3">Buka Modul &rarr;</div>
            </a>

            <!-- 6. Mutasi Cabang -->
            <a href="{{ route('inventory.transfers') }}" class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-2xs hover:border-slate-400 hover:shadow-xs transition-all group flex flex-col justify-between">
                <div>
                    <div class="w-8 h-8 rounded-lg bg-teal-50 text-teal-700 flex items-center justify-center font-bold text-xs mb-2 group-hover:scale-105 transition-transform">
                        TF
                    </div>
                    <div class="font-bold text-slate-900">Mutasi Cabang</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Kirim antar cabang</div>
                </div>
                <div class="text-[10px] font-semibold text-slate-600 mt-3">Buka Modul &rarr;</div>
            </a>
        </div>
    </div>
    @endif
</div>
@endsection
