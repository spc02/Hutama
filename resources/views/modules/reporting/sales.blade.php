@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
@php
    $branchName = $branch?->name ?? 'Apotek Hutama';
    $cashTotal = (float) ($paymentBreakdown->get('cash')?->total_amount ?? 0);
    $qrisTotal = (float) ($paymentBreakdown->get('qris')?->total_amount ?? 0);
    $otherTotal = max(0.0, $totalSales - $cashTotal - $qrisTotal);

    $periodeText = $startDate === $endDate
        ? \Carbon\Carbon::parse($startDate)->format('d/m/Y')
        : \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');

    $excelUrl = route('reports.sales.export', [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'staff' => $selectedStaff,
        'shift' => $selectedShift ?? 'all',
        'product_class' => $selectedProductClass ?? 'all',
    ]);
    $hideCost = (bool) ($isCostLocked ?? false);
@endphp

<div x-data="{ tab: @js($activeTab ?? 'transactions') }" class="space-y-4">
    <!-- Header Simpel -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Penjualan &amp; Margin</h1>
            <p class="text-xs text-slate-500">
                Cabang: <span class="font-semibold text-slate-700">{{ $branchName }}</span>
                &bull; Periode: <span class="font-semibold text-slate-700">{{ $periodeText }}</span>
                @if(($selectedStaff ?? 'all') !== 'all')
                    &bull; Staff: <span class="font-semibold text-emerald-700">{{ $selectedStaff }}</span>
                @endif
                @if(($selectedShift ?? 'all') !== 'all')
                    &bull; Shift: <span class="font-semibold text-emerald-700">{{ $selectedShift }}</span>
                @endif
                @if(($selectedProductClass ?? 'all') !== 'all')
                    &bull; Kategori Obat: <span class="font-semibold text-amber-700">{{ $selectedProductClassLabel ?? $selectedProductClass }}</span>
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2 print:hidden">
            <a href="{{ $excelUrl }}" class="px-3.5 py-2 rounded-md bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold">
                Export Excel (.xls)
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-md border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-xs font-semibold cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    <!-- Resume Penjualan: Kiri (Filter) & Kanan (Ringkasan Angka) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <!-- Kiri: Filter Resume Penjualan -->
        <div class="lg:col-span-5 bg-white p-4 rounded-xl border border-slate-200 shadow-xs print:hidden">
            <form method="GET" action="{{ route('reports.sales') }}" class="space-y-2.5 text-xs">
                <input type="hidden" name="tab" :value="tab">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <span class="font-bold text-slate-900">Filter Resume Penjualan</span>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('reports.sales', ['start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d'), 'staff' => $selectedStaff, 'shift' => $selectedShift ?? 'all', 'tab' => $activeTab]) }}"
                            class="px-2.5 py-1 rounded-md border font-semibold {{ $startDate === date('Y-m-d') && $endDate === date('Y-m-d') ? 'bg-slate-900 text-white border-slate-900' : 'border-slate-300 text-slate-700 bg-white hover:bg-slate-50' }}">
                            Hari Ini
                        </a>
                        <a href="{{ route('reports.sales', ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => date('Y-m-d'), 'staff' => $selectedStaff, 'shift' => $selectedShift ?? 'all', 'tab' => $activeTab]) }}"
                            class="px-2.5 py-1 rounded-md border font-semibold {{ $startDate === now()->startOfMonth()->toDateString() && $endDate === date('Y-m-d') && $startDate !== $endDate ? 'bg-slate-900 text-white border-slate-900' : 'border-slate-300 text-slate-700 bg-white hover:bg-slate-50' }}">
                            Bulan Ini
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">No. Invoice</label>
                        <input type="text" name="invoice_no" value="{{ $invoiceQuery ?? '' }}" placeholder="Nomor Invoice..."
                            class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Sales / Staff</label>
                        <select name="staff" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                            <option value="all" {{ ($selectedStaff ?? 'all') === 'all' ? 'selected' : '' }}>Semua Sales</option>
                            @foreach($staffOptions as $staffOpt)
                                <option value="{{ $staffOpt }}" {{ ($selectedStaff ?? 'all') === $staffOpt ? 'selected' : '' }}>{{ $staffOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Pelanggan</label>
                        <select name="customer_id" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                            <option value="all" {{ ($selectedCustomer ?? 'all') === 'all' ? 'selected' : '' }}>Semua Pelanggan</option>
                            @foreach($customerOptions ?? [] as $custOpt)
                                <option value="{{ $custOpt->id }}" {{ (string) ($selectedCustomer ?? 'all') === (string) $custOpt->id ? 'selected' : '' }}>{{ $custOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Dokter</label>
                        <select name="doctor_id" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                            <option value="all" {{ ($selectedDoctor ?? 'all') === 'all' ? 'selected' : '' }}>Semua Dokter</option>
                            @foreach($doctorOptions ?? [] as $docOpt)
                                <option value="{{ $docOpt->id }}" {{ (string) ($selectedDoctor ?? 'all') === (string) $docOpt->id ? 'selected' : '' }}>{{ $docOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Tipe Pembayaran</label>
                        <select name="payment_method" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                            <option value="all" {{ ($selectedPaymentMethod ?? 'all') === 'all' ? 'selected' : '' }}>Semua Pembayaran</option>
                            @foreach(['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer Bank', 'debit' => 'Kartu Debit', 'credit' => 'Tempo / Piutang', 'split' => 'Split'] as $pmKey => $pmLabel)
                                <option value="{{ $pmKey }}" {{ ($selectedPaymentMethod ?? 'all') === $pmKey ? 'selected' : '' }}>{{ $pmLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Cari Obat</label>
                        <input type="text" name="product_q" value="{{ $productQuery ?? '' }}" placeholder="Paracetamol / Krim..."
                            class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Kategori Obat</label>
                        <select name="product_class" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                            <option value="all" {{ ($selectedProductClass ?? 'all') === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                            @foreach($productClassOptions ?? [] as $pcOpt)
                                @php
                                    $pcLabel = trim(($pcOpt->code ? "{$pcOpt->code} — " : '') . $pcOpt->name);
                                    $isSelectedPc = (string) ($selectedProductClass ?? 'all') === (string) $pcOpt->id
                                        || ($pcOpt->code && strcasecmp((string) ($selectedProductClass ?? ''), (string) $pcOpt->code) === 0);
                                @endphp
                                <option value="{{ $pcOpt->id }}" {{ $isSelectedPc ? 'selected' : '' }}>{{ $pcLabel }}</option>
                            @endforeach
                            <option value="uncategorized" {{ ($selectedProductClass ?? 'all') === 'uncategorized' ? 'selected' : '' }}>Tidak Berkategori</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Shift</label>
                        <select name="shift" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                            <option value="all" {{ ($selectedShift ?? 'all') === 'all' ? 'selected' : '' }}>Semua Shift</option>
                            @foreach($shiftOptions ?? [] as $shiftOpt)
                                <option value="{{ $shiftOpt }}" {{ ($selectedShift ?? 'all') === $shiftOpt ? 'selected' : '' }}>{{ $shiftOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <a href="{{ route('reports.sales', ['start_date' => $startDate, 'end_date' => $endDate, 'tab' => $activeTab]) }}"
                        class="px-3 py-1.5 rounded-md border border-slate-300 bg-slate-50 text-slate-600 hover:bg-slate-100 font-medium">
                        Reset
                    </a>
                    <button type="submit" class="px-4 py-1.5 rounded-md bg-slate-900 text-white font-semibold hover:bg-slate-800 cursor-pointer">
                        Tampilkan
                    </button>
                </div>
            </form>
        </div>

        <!-- Kanan: Resume Penjualan (2 Kolom Rapi) -->
        <div class="lg:col-span-7 bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex flex-col gap-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Resume Penjualan</h2>
                    <p class="text-[11px] text-slate-500">{{ $branch?->name ?? 'Semua Cabang' }} &bull; {{ $totalTransactions }} transaksi</p>
                </div>
                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-[11px] font-mono font-semibold text-slate-700">
                    {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                </span>
            </div>

            <!-- Strip Metrik Cepat -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80">
                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Rata-rata / Hari</div>
                    <div class="font-mono font-bold text-slate-900 text-sm mt-0.5">Rp {{ number_format($avgSalesPerDay ?? 0, 0, ',', '.') }}</div>
                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $periodDays ?? 1 }} hari ({{ $activeSaleDays ?? 0 }} hari aktif)</div>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80">
                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Rata-rata / Transaksi</div>
                    <div class="font-mono font-bold text-slate-900 text-sm mt-0.5">Rp {{ number_format($avgTransactionValue ?? 0, 0, ',', '.') }}</div>
                    <div class="text-[10px] text-slate-500 mt-0.5">dari {{ $totalTransactions }} transaksi</div>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80">
                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Metode Pembayaran</div>
                    <div class="flex items-center justify-between text-[11px] mt-1">
                        <span class="text-slate-600">Tunai</span>
                        <span class="font-mono font-bold text-slate-900">Rp {{ number_format($cashTotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] mt-0.5">
                        <span class="text-slate-600">Non-Tunai</span>
                        <span class="font-mono font-bold text-emerald-700">Rp {{ number_format($qrisTotal + $otherTotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- Strip Kontribusi Obat Prioritas (OP) / Kategori Terpilih -->
            @if(($selectedProductClass ?? 'all') !== 'all')
                <div class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-bold text-amber-900">Filter Kategori: {{ $selectedProductClassLabel ?? $selectedProductClass }}</span>
                        <span class="text-[11px] text-amber-800 ml-1">
                            (dari Total Omzet Semua Kategori: <span class="font-mono font-semibold">Rp {{ number_format($allClassNetSales ?? 0, 0, ',', '.') }}</span>)
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] text-amber-800">Persentase Kontribusi:</span>
                        <span class="px-2 py-0.5 rounded bg-amber-600 text-white font-mono font-bold">{{ number_format($selectedCategoryPercentage ?? 0, 2, ',', '.') }}%</span>
                    </div>
                </div>
            @elseif(! empty($opClassIds))
                <div class="px-3 py-2 rounded-lg bg-emerald-50/70 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-bold text-emerald-900">Obat Prioritas (OP)</span>
                        <span class="text-slate-600">Pendapatan OP: <span class="font-mono font-bold text-emerald-700">Rp {{ number_format($opNetSales ?? 0, 0, ',', '.') }}</span></span>
                        @if(! $hideCost)
                            <span class="text-slate-600">Margin OP: <span class="font-mono font-bold text-blue-700">Rp {{ number_format($opMargin ?? 0, 0, ',', '.') }}</span></span>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[11px] text-emerald-800 font-medium">Persentase OP:</span>
                        <span class="px-2 py-0.5 rounded bg-emerald-600 text-white font-mono font-bold">{{ number_format($opPercentage ?? 0, 2, ',', '.') }}%</span>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-xs">
                <!-- Sub-kolom Kiri -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-600">Total Pendapatan</span>
                        <span class="font-mono font-bold text-slate-900">Rp {{ number_format($totalSales, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-600">Total Retur</span>
                        <span class="font-mono font-semibold text-rose-600">Rp {{ number_format($totalReturns ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-600">Total Diskon Tambahan</span>
                        <span class="font-mono font-semibold text-amber-700">Rp {{ number_format($totalAdditionalDiscount ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-200 bg-slate-50/70 px-2 rounded">
                        <span class="font-bold text-slate-800">Subtotal Pendapatan</span>
                        <span class="font-mono font-extrabold text-slate-900">Rp {{ number_format($netSales ?? $totalSales, 0, ',', '.') }}</span>
                    </div>
                    @if(! $hideCost)
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-600">HPP</span>
                            <span class="font-mono font-semibold text-rose-700">Rp {{ number_format($totalHpp, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-600">HPP Retur</span>
                            <span class="font-mono font-semibold text-slate-700">Rp {{ number_format($hppReturns ?? 0, 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>

                <!-- Sub-kolom Kanan -->
                <div class="space-y-2 flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-600">Total Diskon Barang</span>
                            <span class="font-mono font-semibold text-slate-700">Rp {{ number_format($totalItemDiscount ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-600">Total PPN</span>
                            <span class="font-mono font-semibold text-slate-700">Rp {{ number_format($totalTax ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-600">Total Ongkir</span>
                            <span class="font-mono font-semibold text-slate-700">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-600">Penjualan Jasa</span>
                            <span class="font-mono font-semibold text-slate-700">Rp 0</span>
                        </div>
                    </div>

                    @if(! $hideCost)
                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-between mt-2">
                            <div>
                                <div class="text-[11px] font-bold text-emerald-800">Margin Keuntungan</div>
                                <div class="text-[10px] text-emerald-700 font-mono">({{ number_format($marginPercent, 1) }}% dari netto)</div>
                            </div>
                            <span class="font-mono font-extrabold text-base text-emerald-700">Rp {{ number_format($totalMargin, 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if(($productQuery ?? '') !== '')
        <div class="bg-white rounded-lg border border-emerald-200 shadow-xs overflow-hidden">
            <div class="px-4 py-2.5 bg-emerald-50 border-b border-emerald-200 flex items-center justify-between text-xs">
                <div class="font-bold text-emerald-900">
                    Rekap Penjualan Produk "{{ $productQuery }}" Per Staff
                </div>
                <span class="font-mono font-semibold text-emerald-800">
                    Total: {{ $productStaffBreakdown->sum('tx_count') }} kali transaksi &bull; {{ number_format($productStaffBreakdown->sum('total_qty'), 0, ',', '.') }} item
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2 px-4">Nama Produk</th>
                            <th class="py-2 px-4">Staff / Kasir</th>
                            <th class="py-2 px-4 text-center">Berapa Kali Terjual (Nota)</th>
                            <th class="py-2 px-4 text-center">Total Qty</th>
                            <th class="py-2 px-4 text-right">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($productStaffBreakdown as $psRow)
                            <tr class="hover:bg-slate-50">
                                <td class="py-2 px-4 font-semibold text-slate-900">{{ $psRow->product_name }}</td>
                                <td class="py-2 px-4 font-bold text-emerald-700">{{ $psRow->staff_name }}</td>
                                <td class="py-2 px-4 text-center font-mono font-extrabold text-slate-900">{{ $psRow->tx_count }}x</td>
                                <td class="py-2 px-4 text-center font-mono">{{ number_format($psRow->total_qty, 0, ',', '.') }} {{ $psRow->unit_code }}</td>
                                <td class="py-2 px-4 text-right font-mono font-bold text-slate-900">Rp {{ number_format($psRow->total_revenue, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-5 text-center text-slate-400">Tidak ada penjualan untuk produk "{{ $productQuery }}" pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Detail Transaksi (Jam & Rincian Obat) -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
            <h3 class="font-bold text-slate-900">
                Detail Transaksi (Jam &amp; Rincian Obat) {{ ($selectedStaff ?? 'all') !== 'all' ? "— {$selectedStaff}" : '' }}
                <span class="font-normal text-slate-500">({{ $salesList->count() }} transaksi)</span>
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Tanggal &amp; Jam</th>
                        <th class="py-2.5 px-3">No. Nota</th>
                        <th class="py-2.5 px-3">Staff / Shift</th>
                        <th class="py-2.5 px-3">Pelanggan</th>
                        <th class="py-2.5 px-3">Detail Item Obat</th>
                        <th class="py-2.5 px-3 text-center">Metode</th>
                        <th class="py-2.5 px-3 text-right">Total Netto</th>
                        @if(! $hideCost)
                            <th class="py-2.5 px-3 text-right">HPP</th>
                            <th class="py-2.5 px-3 text-right">Margin</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($salesList as $sRow)
                        @php
                            $rowStaff = $sRow->staff_name ?: ($sRow->cashierShift?->staff_name ?: ($sRow->cashier?->name ?? '-'));
                            $isCatFiltered = ($selectedProductClass ?? 'all') !== 'all';
                            $rowItems = $isCatFiltered
                                ? ($filteredItemsBySale[$sRow->id] ?? collect())
                                : $sRow->items;
                            if ($isCatFiltered && isset($filteredRowMetricsBySale[$sRow->id])) {
                                $rowMetric = $filteredRowMetricsBySale[$sRow->id];
                                $rowReturn = (float) $rowMetric['return'];
                                $rowNet = (float) $rowMetric['net'];
                                $rowHpp = (float) $rowMetric['hpp'];
                                $rowMargin = (float) $rowMetric['margin'];
                            } else {
                                $rowReturn = (float) ($returnsBySale[$sRow->id] ?? 0);
                                $rowNet = max(0.0, (float) $sRow->grand_total - $rowReturn);
                                $rowHpp = (float) ($hppBySale[$sRow->id] ?? 0);
                                $rowMargin = $rowNet - $rowHpp;
                            }
                        @endphp
                        <tr class="hover:bg-slate-50 align-top">
                            <td class="py-2 px-3 font-mono whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ $sRow->sale_date->format('d/m/Y') }}</div>
                                <div class="text-[11px] font-bold text-emerald-700">{{ $sRow->sale_date->format('H:i:s') }}</div>
                            </td>
                            <td class="py-2 px-3 font-mono font-bold text-emerald-700 whitespace-nowrap">
                                <a href="{{ route('sales.receipt', $sRow->id) }}" target="_blank" class="hover:underline">{{ $sRow->invoice_number }}</a>
                                @if($rowReturn > 0)
                                    <div class="text-[10px] font-sans text-rose-600 font-semibold">Retur: -Rp {{ number_format($rowReturn, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="py-2 px-3">
                                <div class="font-semibold text-slate-900">{{ $rowStaff }}</div>
                                @if($sRow->work_shift_name)
                                    <div class="text-[10px] text-slate-500">{{ $sRow->work_shift_name }}</div>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-slate-700">{{ $sRow->customer->name ?? 'Umum' }}</td>
                            <td class="py-2 px-3">
                                <div class="space-y-0.5 text-[11px]">
                                    @foreach($rowItems as $it)
                                        @php
                                            $pcCodeRaw = trim((string) ($it->product?->productClass?->code ?? ''));
                                            $pcNameRaw = trim((string) ($it->product?->productClass?->name ?? ''));
                                            $pcBadgeCode = $pcCodeRaw !== '' ? $pcCodeRaw : $pcNameRaw;
                                            $isOpItem = strtoupper($pcCodeRaw) === 'OP'
                                                || ($pcCodeRaw === '' && strtolower($pcNameRaw) === 'obat prioritas');
                                        @endphp
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-slate-800">
                                                {{ $it->product->name ?? '-' }}
                                                @if($pcBadgeCode !== '')
                                                    <span class="ml-1 inline-block px-1.5 py-0.2 rounded text-[9px] font-bold {{ $isOpItem ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">{{ $pcBadgeCode }}</span>
                                                @endif
                                            </span>
                                            <span class="font-mono text-slate-500 whitespace-nowrap">{{ number_format((float) $it->quantity, 0, ',', '.') }} {{ $it->product->baseUnit->code ?? 'pcs' }} &times; Rp {{ number_format((float) $it->unit_price, 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-2 px-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">{{ $sRow->payment_method }}</span>
                            </td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($rowNet, 0, ',', '.') }}
                            </td>
                            @if(! $hideCost)
                                <td class="py-2 px-3 text-right font-mono text-rose-700 whitespace-nowrap">Rp {{ number_format($rowHpp, 0, ',', '.') }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">Rp {{ number_format($rowMargin, 0, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $hideCost ? 7 : 9 }}" class="py-8 text-center text-slate-400">Belum ada detail transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
