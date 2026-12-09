@extends('layouts.app')

@section('title', 'Laporan Penjualan per Produk')

@section('content')
@php
    $branchName = $branch?->name ?? 'Apotek Hutama';
    $hideCost = (bool) ($isCostLocked ?? false);
    $excelUrl = route('reports.product_sales.export', [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'start_time' => $startTime ?? '',
        'end_time' => $endTime ?? '',
        'staff' => $selectedStaff ?? 'all',
        'q' => $search,
    ]);
@endphp

<div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Laporan Penjualan per Produk</h1>
            <p class="text-xs text-slate-500">
                Analisis penjualan produk, frekuensi transaksi, dan keuntungan &bull; Cabang: <span class="font-semibold text-slate-700">{{ $branchName }}</span>
                @if(($selectedStaff ?? 'all') !== 'all')
                    &bull; Sales/Karyawan: <span class="font-semibold text-emerald-700">{{ $selectedStaff }}</span>
                @endif
                @if(($startTime ?? '') !== '' || ($endTime ?? '') !== '')
                    &bull; Jam: <span class="font-mono font-semibold text-emerald-700">{{ ($startTime ?? '') !== '' ? $startTime : '00:00' }} - {{ ($endTime ?? '') !== '' ? $endTime : '23:59' }}</span>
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

    <!-- Collapsible Explanation (Farmalite Style) -->
    <div x-data="{ openHelp: false }" class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden print:hidden">
        <button type="button" @click="openHelp = !openHelp"
            class="w-full px-4 py-3 text-left text-xs font-semibold text-slate-700 flex items-center gap-2 hover:bg-slate-50 cursor-pointer">
            <span x-text="openHelp ? '▼' : '▶'" class="text-[10px] text-slate-500"></span>
            <span>Bagaimana angka di halaman ini dihitung?</span>
        </button>
        <div x-show="openHelp" x-cloak class="px-4 pb-3.5 pt-1 text-xs text-slate-600 border-t border-slate-100 space-y-1">
            <p><strong>Frek. Penjualan</strong>: Jumlah transaksi/faktur unik yang memuat produk tersebut pada periode terpilih.</p>
            <p><strong>Qty Terjual &amp; Total Penjualan</strong>: Total kuantitas dan omzet kotor penjualan sebelum dikurangi retur.</p>
            <p><strong>Qty Retur &amp; Nilai Retur</strong>: Jumlah dan nilai retur penjualan berstatus disetujui/selesai pada periode terpilih.</p>
            <p><strong>Penjualan Bersih</strong>: Total Penjualan dikurangi Nilai Retur. <strong>Keuntungan</strong>: Penjualan Bersih dikurangi Harga Pokok (HPP FEFO).</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs print:hidden">
        <form method="GET" action="{{ route('reports.product_sales') }}" class="flex flex-wrap items-end gap-3 text-xs">
            <input type="hidden" name="per_page" value="{{ $perPage }}">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded-md border border-slate-300 bg-white font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded-md border border-slate-300 bg-white font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Jam</label>
                <input type="time" name="start_time" value="{{ $startTime ?? '' }}" class="px-2.5 py-1.5 rounded-md border border-slate-300 bg-white font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Jam</label>
                <input type="time" name="end_time" value="{{ $endTime ?? '' }}" class="px-2.5 py-1.5 rounded-md border border-slate-300 bg-white font-mono">
            </div>
            <div class="min-w-[160px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sales / Karyawan</label>
                <select name="staff" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700">
                    <option value="all" @selected(($selectedStaff ?? 'all') === 'all')>Semua Sales / Karyawan</option>
                    @foreach($staffOptions ?? [] as $staffOpt)
                        <option value="{{ $staffOpt }}" @selected(($selectedStaff ?? 'all') === $staffOpt)>{{ $staffOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-[200px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Cari Produk / SKU</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="Ketik nama obat, kode, atau barcode..."
                    class="w-full px-3 py-1.5 rounded-md border border-slate-300 bg-white">
            </div>
            <div class="flex items-center gap-1.5">
                <a href="{{ route('reports.product_sales', ['start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d'), 'start_time' => $startTime ?? '', 'end_time' => $endTime ?? '', 'staff' => $selectedStaff ?? 'all', 'per_page' => $perPage]) }}"
                    class="px-3 py-1.5 rounded-md border font-semibold {{ $startDate === date('Y-m-d') && $endDate === date('Y-m-d') ? 'bg-slate-900 text-white border-slate-900' : 'border-slate-300 text-slate-700 bg-white hover:bg-slate-50' }}">
                    Hari Ini
                </a>
                <a href="{{ route('reports.product_sales', ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => date('Y-m-d'), 'start_time' => $startTime ?? '', 'end_time' => $endTime ?? '', 'staff' => $selectedStaff ?? 'all', 'per_page' => $perPage]) }}"
                    class="px-3 py-1.5 rounded-md border font-semibold {{ $startDate === now()->startOfMonth()->toDateString() && $endDate === date('Y-m-d') && $startDate !== $endDate ? 'bg-slate-900 text-white border-slate-900' : 'border-slate-300 text-slate-700 bg-white hover:bg-slate-50' }}">
                    Bulan Ini
                </a>
                <button type="submit" class="px-4 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                    Terapkan
                </button>
                @if(($startTime ?? '') !== '' || ($endTime ?? '') !== '' || ($selectedStaff ?? 'all') !== 'all' || $search !== '')
                    <a href="{{ route('reports.product_sales', ['start_date' => $startDate, 'end_date' => $endDate, 'per_page' => $perPage]) }}"
                        class="px-2.5 py-1.5 text-slate-500 hover:text-slate-800 underline font-medium">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Rekap Penjualan Produk -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Rekap Penjualan Produk</h2>
            <span class="px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-mono font-semibold text-slate-600">
                {{ $rows->total() }} baris
            </span>
        </div>

        <!-- Farmalite-Style Pagination & Per-Page Header -->
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3 text-xs print:hidden">
            <div class="text-slate-600">
                Menampilkan <strong class="text-slate-900">{{ $rows->firstItem() ?? 0 }}</strong> sampai <strong class="text-slate-900">{{ $rows->lastItem() ?? 0 }}</strong> dari <strong class="text-slate-900">{{ $rows->total() }}</strong> data
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($rows->hasPages())
                    <div class="inline-flex items-center gap-1">
                        <a href="{{ $rows->url(1) }}" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-600">&laquo;</a>
                        <a href="{{ $rows->previousPageUrl() ?? $rows->url(1) }}" class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700">&lsaquo; Sebelumnya</a>
                        @php
                            $cur = $rows->currentPage();
                            $last = $rows->lastPage();
                            $startP = max(1, $cur - 2);
                            $endP = min($last, $cur + 2);
                        @endphp
                        @for($p = $startP; $p <= $endP; $p++)
                            <a href="{{ $rows->url($p) }}"
                                class="px-2.5 py-1 rounded border font-mono font-bold {{ $p === $cur ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 bg-white hover:bg-slate-100 text-slate-700' }}">
                                {{ $p }}
                            </a>
                        @endfor
                        <a href="{{ $rows->nextPageUrl() ?? $rows->url($last) }}" class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-emerald-700 font-semibold">Berikutnya &rsaquo;</a>
                        <a href="{{ $rows->url($last) }}" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-600">&raquo;</a>
                    </div>
                @endif

                <form method="GET" action="{{ route('reports.product_sales') }}" class="inline-flex items-center gap-1.5">
                    <input type="hidden" name="start_date" value="{{ $startDate }}">
                    <input type="hidden" name="end_date" value="{{ $endDate }}">
                    <input type="hidden" name="start_time" value="{{ $startTime ?? '' }}">
                    <input type="hidden" name="end_time" value="{{ $endTime ?? '' }}">
                    <input type="hidden" name="staff" value="{{ $selectedStaff ?? 'all' }}">
                    <input type="hidden" name="q" value="{{ $search }}">
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                    <span class="text-slate-500">Ke halaman</span>
                    <input type="number" name="page" min="1" max="{{ max(1, $rows->lastPage()) }}" value="{{ $rows->currentPage() }}"
                        class="w-14 px-2 py-1 rounded border border-slate-300 bg-white text-center font-mono">
                    <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 font-semibold cursor-pointer">Buka</button>
                </form>

                <form method="GET" action="{{ route('reports.product_sales') }}" class="inline-flex items-center gap-1.5">
                    <input type="hidden" name="start_date" value="{{ $startDate }}">
                    <input type="hidden" name="end_date" value="{{ $endDate }}">
                    <input type="hidden" name="start_time" value="{{ $startTime ?? '' }}">
                    <input type="hidden" name="end_time" value="{{ $endTime ?? '' }}">
                    <input type="hidden" name="staff" value="{{ $selectedStaff ?? 'all' }}">
                    <input type="hidden" name="q" value="{{ $search }}">
                    <span class="text-slate-500">Tampilkan</span>
                    <select name="per_page" onchange="this.form.submit()" class="px-2 py-1 rounded border border-slate-300 bg-white font-mono">
                        @foreach([25, 50, 100] as $pp)
                            <option value="{{ $pp }}" @selected($perPage === $pp)>{{ $pp }}</option>
                        @endforeach
                    </select>
                    <span class="text-slate-500">data</span>
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                    <tr>
                        <th class="py-2.5 px-3 w-12">NO.</th>
                        <th class="py-2.5 px-3 min-w-[240px]">PRODUK</th>
                        <th class="py-2.5 px-3 min-w-[140px]">SALES / KARYAWAN</th>
                        <th class="py-2.5 px-3 text-center whitespace-nowrap">FREK. PENJUALAN</th>
                        <th class="py-2.5 px-3 text-left whitespace-nowrap">QTY TERJUAL</th>
                        <th class="py-2.5 px-3 text-right whitespace-nowrap">TOTAL PENJUALAN</th>
                        <th class="py-2.5 px-3 text-left whitespace-nowrap">QTY RETUR</th>
                        <th class="py-2.5 px-3 text-right whitespace-nowrap">NILAI RETUR</th>
                        <th class="py-2.5 px-3 text-right whitespace-nowrap">PENJUALAN BERSIH</th>
                        @if(! $hideCost)
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">HARGA POKOK</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">KEUNTUNGAN</th>
                        @endif
                        <th class="py-2.5 px-3 text-right whitespace-nowrap">SISA STOK</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($rows as $idx => $row)
                        @php $rowNo = ($rows->firstItem() ?? 1) + $idx; @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ $rowNo }}</td>
                            <td class="py-2.5 px-3">
                                <span class="font-bold text-slate-900">{{ $row->name }}</span>
                                <span class="text-[10px] font-mono text-slate-400 ml-1">SKU: {{ $row->code }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-xs font-medium text-slate-700">
                                {{ $row->staff_names ?? '—' }}
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-semibold text-slate-800">{{ $row->freq_sales }}x</td>
                            <td class="py-2.5 px-3 font-mono whitespace-nowrap">
                                {{ rtrim(rtrim(number_format($row->qty_sold, 2, ',', '.'), '0'), ',') }} {{ $row->unit_name }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($row->gross_sales, 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-3 font-mono whitespace-nowrap {{ $row->qty_return > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">
                                @if($row->qty_return > 0)
                                    {{ rtrim(rtrim(number_format($row->qty_return, 2, ',', '.'), '0'), ',') }} {{ $row->unit_name }}
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap {{ $row->return_amount > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">
                                @if($row->return_amount > 0)
                                    - Rp {{ number_format($row->return_amount, 0, ',', '.') }}
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($row->net_sales, 0, ',', '.') }}
                            </td>
                            @if(! $hideCost)
                                <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap underline decoration-dotted underline-offset-4 text-slate-700">
                                    Rp {{ number_format($row->net_cost, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $row->profit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    Rp {{ number_format($row->profit, 0, ',', '.') }}
                                </td>
                            @endif
                            <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-800 whitespace-nowrap">
                                {{ rtrim(rtrim(number_format($row->remaining_stock, 2, ',', '.'), '0'), ',') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $hideCost ? 10 : 12 }}" class="py-8 text-center text-slate-400">
                                Tidak ada data penjualan produk pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->count() > 0)
                    <tfoot class="bg-slate-50 border-t-2 border-slate-200 font-bold text-slate-900">
                        <tr>
                            <td colspan="5" class="py-2.5 px-3 text-right">TOTAL PERIODE INI ({{ $summary['total_products'] }} Produk):</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($summary['total_gross_sales'], 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3"></td>
                            <td class="py-2.5 px-3 text-right font-mono text-rose-600">
                                {{ $summary['total_return_amount'] > 0 ? '- Rp ' . number_format($summary['total_return_amount'], 0, ',', '.') : '—' }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($summary['total_net_sales'], 0, ',', '.') }}</td>
                            @if(! $hideCost)
                                <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($summary['total_net_cost'], 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-emerald-600">Rp {{ number_format($summary['total_profit'], 0, ',', '.') }}</td>
                            @endif
                            <td class="py-2.5 px-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
