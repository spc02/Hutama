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

                @if(($shiftOptions ?? collect())->isNotEmpty())
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-0.5">Shift</label>
                        <select name="shift" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                            <option value="all" {{ ($selectedShift ?? 'all') === 'all' ? 'selected' : '' }}>Semua Shift</option>
                            @foreach($shiftOptions as $shiftOpt)
                                <option value="{{ $shiftOpt }}" {{ ($selectedShift ?? 'all') === $shiftOpt ? 'selected' : '' }}>{{ $shiftOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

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
        <div class="lg:col-span-7 bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 mb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Resume Penjualan</h2>
                    <p class="text-[11px] text-slate-500">{{ $branch?->name ?? 'Semua Cabang' }} &bull; {{ $totalTransactions }} transaksi</p>
                </div>
                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-[11px] font-mono font-semibold text-slate-700">
                    {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                </span>
            </div>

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

    <!-- Kartu Ringkasan: Omzet, HPP, Margin, Metode Bayar -->
    <div class="grid grid-cols-1 sm:grid-cols-2 {{ $hideCost ? 'lg:grid-cols-2' : 'lg:grid-cols-4' }} gap-3">
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500">Total Omzet Penjualan</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">Rp {{ number_format($netSales ?? $totalSales, 0, ',', '.') }}</div>
            @if(($totalReturns ?? 0) > 0)
                <div class="text-[11px] text-slate-500 mt-1">
                    Bruto: Rp {{ number_format($totalSales, 0, ',', '.') }}
                    &bull; <span class="text-rose-600 font-semibold">Retur: -Rp {{ number_format($totalReturns, 0, ',', '.') }}</span>
                </div>
            @else
                <div class="text-[11px] text-slate-500 mt-1">{{ $totalTransactions }} transaksi selesai</div>
            @endif
        </div>
        @if(! $hideCost)
            <div class="bg-white p-4 rounded-lg border border-slate-200">
                <div class="text-[11px] font-semibold text-slate-500">Total HPP (Modal Terjual)</div>
                <div class="text-xl font-extrabold text-rose-700 font-mono mt-1">Rp {{ number_format($totalHpp, 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Harga pokok obat terjual</div>
            </div>
            <div class="bg-white p-4 rounded-lg border border-slate-200">
                <div class="text-[11px] font-semibold text-slate-500">Laba Kotor (Margin)</div>
                <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">Rp {{ number_format($totalMargin, 0, ',', '.') }}</div>
                <div class="text-[11px] font-bold text-emerald-700 mt-1">Margin: {{ number_format($marginPercent, 1, ',', '.') }}%</div>
            </div>
        @endif
        <div class="bg-white p-4 rounded-lg border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500">Rincian Pembayaran</div>
            <div class="mt-1.5 space-y-0.5 text-[11px] font-mono text-slate-700">
                <div class="flex justify-between"><span>Tunai:</span><span class="font-bold">Rp {{ number_format($cashTotal, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>QRIS:</span><span class="font-bold">Rp {{ number_format($qrisTotal, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Lainnya:</span><span class="font-bold">Rp {{ number_format($otherTotal, 0, ',', '.') }}</span></div>
            </div>
        </div>
    </div>

    <!-- Tab Transaksi, Per Staff & Produk Terlaris -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center gap-2 text-xs">
            <button type="button" @click="tab = 'transactions'"
                :class="tab === 'transactions' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                class="px-3 py-1.5 rounded-md font-semibold cursor-pointer">
                Rincian Transaksi ({{ $salesList->count() }})
            </button>
            <button type="button" @click="tab = 'staff'"
                :class="tab === 'staff' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                class="px-3 py-1.5 rounded-md font-semibold cursor-pointer">
                Per Staff ({{ $staffBreakdown->count() }})
            </button>
            <button type="button" @click="tab = 'products'"
                :class="tab === 'products' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                class="px-3 py-1.5 rounded-md font-semibold cursor-pointer">
                10 Produk Terlaris ({{ $topProducts->count() }})
            </button>
        </div>

        <!-- TAB 1: RINCIAN TRANSAKSI -->
        <div x-show="tab === 'transactions'" class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-4">No. Struk</th>
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-4">Barang Terjual</th>
                        <th class="py-2.5 px-4">Staff / Kasir</th>
                        <th class="py-2.5 px-4 text-center">Metode</th>
                        <th class="py-2.5 px-4 text-right">Omzet</th>
                        @if(! $hideCost)
                            <th class="py-2.5 px-4 text-right">HPP</th>
                            <th class="py-2.5 px-4 text-right">Margin (Laba)</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($salesList as $sale)
                        @php
                            $grossSale = (float) $sale->grand_total;
                            $saleRet = (float) ($returnsBySale[$sale->id] ?? 0);
                            $omzet = max(0.0, $grossSale - $saleRet);
                            $hpp = (float) ($hppBySale[$sale->id] ?? 0);
                            $margin = $omzet - $hpp;
                            $pct = $omzet > 0 ? ($margin / $omzet) * 100 : 0;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-mono font-bold text-slate-900">
                                <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" class="hover:underline">{{ $sale->invoice_number }}</a>
                            </td>
                            <td class="py-2.5 px-4 font-mono text-slate-500">{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-4">
                                <div class="space-y-0.5 text-[11px]">
                                    @foreach($sale->items as $it)
                                        <div>
                                            <span class="font-semibold text-slate-800">{{ $it->product?->name ?? 'Produk' }}</span>
                                            <span class="font-mono text-slate-500">&times; {{ (float) $it->quantity }} {{ $it->product?->baseUnit?->code ?? '' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-2.5 px-4">
                                <div class="font-medium text-slate-800">{{ $sale->staff_name ?: ($sale->cashierShift?->staff_name ?: ($sale->cashier?->name ?? '-')) }}</div>
                                @if($sale->work_shift_name)
                                    <div class="text-[10px] text-slate-400">{{ $sale->work_shift_name }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase bg-slate-100 text-slate-700">{{ $sale->payment_method }}</span>
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900">
                                Rp {{ number_format($omzet, 0, ',', '.') }}
                                @if($saleRet > 0)
                                    <div class="text-[10px] font-semibold text-rose-600">Retur: -Rp {{ number_format($saleRet, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            @if(! $hideCost)
                                <td class="py-2.5 px-4 text-right font-mono text-rose-700">Rp {{ number_format($hpp, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-4 text-right font-mono font-bold text-emerald-700">
                                    Rp {{ number_format($margin, 0, ',', '.') }}
                                    <span class="text-[10px] text-slate-400 font-normal">({{ number_format($pct, 1, ',', '.') }}%)</span>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $hideCost ? 6 : 8 }}" class="py-8 text-center text-slate-400">Tidak ada transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- TAB 2: 10 PRODUK TERLARIS -->
        <div x-show="tab === 'products'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-4">Nama Produk Obat</th>
                        <th class="py-2.5 px-4 text-center">Terjual</th>
                        <th class="py-2.5 px-4 text-right">Omzet</th>
                        @if(! $hideCost)
                            <th class="py-2.5 px-4 text-right">HPP</th>
                            <th class="py-2.5 px-4 text-right">Margin (Laba)</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($topProducts as $tp)
                        @php
                            $pOmzet = (float) $tp->total_revenue;
                            $pHpp = (float) ($tp->total_hpp ?? 0);
                            $pMargin = $pOmzet - $pHpp;
                            $pPct = $pOmzet > 0 ? ($pMargin / $pOmzet) * 100 : 0;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-bold text-slate-900">{{ $tp->product?->name ?? 'Produk' }}</td>
                            <td class="py-2.5 px-4 text-center font-mono font-bold">{{ (float) $tp->total_qty }} {{ $tp->product?->baseUnit?->code ?? '' }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900">Rp {{ number_format($pOmzet, 0, ',', '.') }}</td>
                            @if(! $hideCost)
                                <td class="py-2.5 px-4 text-right font-mono text-rose-700">Rp {{ number_format($pHpp, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-4 text-right font-mono font-bold text-emerald-700">
                                    Rp {{ number_format($pMargin, 0, ',', '.') }}
                                    <span class="text-[10px] text-slate-400 font-normal">({{ number_format($pPct, 1, ',', '.') }}%)</span>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $hideCost ? 3 : 5 }}" class="py-8 text-center text-slate-400">Belum ada data penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- TAB 3: REKAP PENJUALAN PER STAFF -->
        <div x-show="tab === 'staff'" x-cloak class="space-y-4 p-4">
            @if($staffBreakdown->isNotEmpty())
                @php
                    $topByOmzet = $staffBreakdown->sortByDesc('omzet')->first();
                    $topByTx = $staffBreakdown->sortByDesc('tx_count')->first();
                    $topByBasket = $staffBreakdown->sortByDesc('avg_basket')->first();
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3 rounded-lg border border-emerald-200 bg-emerald-50/50">
                        <div class="text-[11px] font-semibold text-emerald-700">Omzet Tertinggi</div>
                        <div class="font-bold text-slate-900 mt-0.5">{{ $topByOmzet->staff_name }}</div>
                        <div class="font-mono font-bold text-emerald-700 mt-0.5">Rp {{ number_format($topByOmzet->omzet, 0, ',', '.') }} ({{ number_format($topByOmzet->share_pct, 1, ',', '.') }}%)</div>
                    </div>
                    <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/70">
                        <div class="text-[11px] font-semibold text-slate-500">Transaksi Terbanyak</div>
                        <div class="font-bold text-slate-900 mt-0.5">{{ $topByTx->staff_name }}</div>
                        <div class="font-mono font-bold text-slate-800 mt-0.5">{{ $topByTx->tx_count }} Nota ({{ number_format($topByTx->item_qty, 0, ',', '.') }} item)</div>
                    </div>
                    <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/70">
                        <div class="text-[11px] font-semibold text-slate-500">Rata-rata / Nota Tertinggi</div>
                        <div class="font-bold text-slate-900 mt-0.5">{{ $topByBasket->staff_name }}</div>
                        <div class="font-mono font-bold text-slate-800 mt-0.5">Rp {{ number_format($topByBasket->avg_basket, 0, ',', '.') }}</div>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-100 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2.5 px-3 w-10 text-center">No</th>
                            <th class="py-2.5 px-3">Nama Staff</th>
                            <th class="py-2.5 px-3">Shift</th>
                            <th class="py-2.5 px-3 text-center">Nota</th>
                            <th class="py-2.5 px-3 text-center">Qty Item</th>
                            <th class="py-2.5 px-3 text-right">Tunai</th>
                            <th class="py-2.5 px-3 text-right">QRIS</th>
                            <th class="py-2.5 px-3 text-right">Lainnya</th>
                            <th class="py-2.5 px-3 text-right">Diskon</th>
                            <th class="py-2.5 px-3 text-right">Retur</th>
                            <th class="py-2.5 px-3 text-right">Omzet Bersih</th>
                            <th class="py-2.5 px-3 text-center">Kontribusi</th>
                            @if(! $hideCost)
                                <th class="py-2.5 px-3 text-right">HPP</th>
                                <th class="py-2.5 px-3 text-right">Margin (Laba)</th>
                            @endif
                            <th class="py-2.5 px-3 text-right">Avg / Nota</th>
                            <th class="py-2.5 px-3 text-center print:hidden">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($staffBreakdown as $idx => $row)
                            @php
                                $isSelected = ($selectedStaff ?? 'all') === $row->staff_name;
                            @endphp
                            <tr class="hover:bg-slate-50 {{ $isSelected ? 'bg-emerald-50/60' : '' }}">
                                <td class="py-2.5 px-3 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3 font-bold text-slate-900 whitespace-nowrap">
                                    {{ $row->staff_name }}
                                    @if($isSelected)
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold">Difilter</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-[11px] text-slate-500">{{ $row->shifts_label }}</td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold">{{ $row->tx_count }}</td>
                                <td class="py-2.5 px-3 text-center font-mono">{{ number_format($row->item_qty, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-600">Rp {{ number_format($row->cash_amount, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-600">Rp {{ number_format($row->qris_amount, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-600">Rp {{ number_format($row->other_amount, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-amber-700">Rp {{ number_format($row->discount_total, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-rose-600">{{ ($row->return_total ?? 0) > 0 ? '-Rp ' . number_format($row->return_total, 0, ',', '.') : 'Rp 0' }}</td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($row->omzet, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-center font-mono font-semibold text-emerald-700">{{ number_format($row->share_pct, 1, ',', '.') }}%</td>
                                @if(! $hideCost)
                                    <td class="py-2.5 px-3 text-right font-mono text-rose-700">Rp {{ number_format($row->hpp, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700">
                                        Rp {{ number_format($row->margin, 0, ',', '.') }}
                                        <span class="text-[10px] text-slate-400 font-normal">({{ number_format($row->margin_pct, 1, ',', '.') }}%)</span>
                                    </td>
                                @endif
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700">Rp {{ number_format($row->avg_basket, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap print:hidden">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('reports.sales', ['start_date' => $startDate, 'end_date' => $endDate, 'staff' => $row->staff_name, 'shift' => $selectedShift ?? 'all', 'tab' => 'transactions']) }}"
                                            class="inline-flex items-center px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700">
                                            Nota
                                        </a>
                                        <a href="{{ route('reports.sales', ['start_date' => $startDate, 'end_date' => $endDate, 'staff' => $row->staff_name, 'shift' => $selectedShift ?? 'all', 'tab' => 'products']) }}"
                                            class="inline-flex items-center px-2 py-1 rounded border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-[11px] font-semibold text-emerald-800">
                                            Produk
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $hideCost ? 13 : 15 }}" class="py-8 text-center text-slate-400">Belum ada data penjualan per staff pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    @if($staffBreakdown->isNotEmpty())
                        <tfoot class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900">
                            <tr>
                                <td colspan="3" class="py-2.5 px-3">Total Semua Staff ({{ $staffBreakdown->count() }} Staff)</td>
                                <td class="py-2.5 px-3 text-center font-mono">{{ $staffBreakdown->sum('tx_count') }}</td>
                                <td class="py-2.5 px-3 text-center font-mono">{{ number_format($staffBreakdown->sum('item_qty'), 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($staffBreakdown->sum('cash_amount'), 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($staffBreakdown->sum('qris_amount'), 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($staffBreakdown->sum('other_amount'), 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-amber-700">Rp {{ number_format($staffBreakdown->sum('discount_total'), 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-rose-600">Rp {{ number_format($staffBreakdown->sum('return_total'), 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($staffBreakdown->sum('omzet'), 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-center font-mono">100%</td>
                                @if(! $hideCost)
                                    <td class="py-2.5 px-3 text-right font-mono text-rose-700">Rp {{ number_format($staffBreakdown->sum('hpp'), 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-emerald-700">Rp {{ number_format($staffBreakdown->sum('margin'), 0, ',', '.') }}</td>
                                @endif
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if(($staffDailyBreakdown ?? collect())->isNotEmpty())
                <div class="space-y-2">
                    <div class="text-xs font-bold text-slate-800">Rincian Harian Per Staff {{ ($selectedStaff ?? 'all') !== 'all' ? "({$selectedStaff})" : '' }}</div>
                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                                <tr>
                                    <th class="py-2 px-3">Tanggal</th>
                                    <th class="py-2 px-3">Nama Staff</th>
                                    <th class="py-2 px-3 text-center">Jam Aktif</th>
                                    <th class="py-2 px-3 text-center">Nota</th>
                                    <th class="py-2 px-3 text-center">Qty Item</th>
                                    <th class="py-2 px-3 text-right">Omzet</th>
                                    @if(! $hideCost)
                                        <th class="py-2 px-3 text-right">HPP</th>
                                        <th class="py-2 px-3 text-right">Margin (Laba)</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @foreach($staffDailyBreakdown as $dRow)
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-2 px-3 font-mono text-slate-600">{{ \Carbon\Carbon::parse($dRow->date)->format('d/m/Y') }}</td>
                                        <td class="py-2 px-3 font-semibold text-slate-900">{{ $dRow->staff_name }}</td>
                                        <td class="py-2 px-3 text-center font-mono text-[11px] text-slate-600">
                                            {{ ($dRow->first_time ?? '-') === ($dRow->last_time ?? '-') ? ($dRow->first_time ?? '-') : (($dRow->first_time ?? '-') . ' - ' . ($dRow->last_time ?? '-')) }}
                                        </td>
                                        <td class="py-2 px-3 text-center font-mono">{{ $dRow->tx_count }}</td>
                                        <td class="py-2 px-3 text-center font-mono">{{ number_format($dRow->item_qty, 0, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($dRow->omzet, 0, ',', '.') }}</td>
                                        @if(! $hideCost)
                                            <td class="py-2 px-3 text-right font-mono text-rose-700">Rp {{ number_format($dRow->hpp, 0, ',', '.') }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">
                                                Rp {{ number_format($dRow->margin, 0, ',', '.') }}
                                                <span class="text-[10px] text-slate-400 font-normal">({{ number_format($dRow->margin_pct, 1, ',', '.') }}%)</span>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Detail Per Transaksi Per Staff (dengan Jam & Rincian Obat) -->
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs font-bold text-slate-800">
                        Detail Transaksi Per Staff (Jam &amp; Rincian Obat) {{ ($selectedStaff ?? 'all') !== 'all' ? "— {$selectedStaff}" : '' }}
                        <span class="font-normal text-slate-500">({{ $salesList->count() }} transaksi)</span>
                    </div>
                </div>
                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                            <tr>
                                <th class="py-2 px-3">Tanggal &amp; Jam</th>
                                <th class="py-2 px-3">No. Nota</th>
                                <th class="py-2 px-3">Staff / Shift</th>
                                <th class="py-2 px-3">Pelanggan</th>
                                <th class="py-2 px-3">Detail Item Obat</th>
                                <th class="py-2 px-3 text-center">Metode</th>
                                <th class="py-2 px-3 text-right">Total Netto</th>
                                @if(! $hideCost)
                                    <th class="py-2 px-3 text-right">HPP</th>
                                    <th class="py-2 px-3 text-right">Margin</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($salesList as $sRow)
                                @php
                                    $rowStaff = $sRow->staff_name ?: ($sRow->cashierShift?->staff_name ?: ($sRow->cashier?->name ?? '-'));
                                    $rowReturn = (float) ($returnsBySale[$sRow->id] ?? 0);
                                    $rowNet = max(0.0, (float) $sRow->grand_total - $rowReturn);
                                    $rowHpp = (float) ($hppBySale[$sRow->id] ?? 0);
                                    $rowMargin = $rowNet - $rowHpp;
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
                                            @foreach($sRow->items as $it)
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-slate-800">{{ $it->product->name ?? '-' }}</span>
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
                                <tr><td colspan="{{ $hideCost ? 7 : 9 }}" class="py-6 text-center text-slate-400">Belum ada detail transaksi pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
