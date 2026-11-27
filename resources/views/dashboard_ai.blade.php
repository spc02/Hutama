@extends('layouts.app')

@section('title', 'Dashboard AI & Prediksi Cerdas')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Dashboard AI &amp; Rekomendasi Cerdas</h1>
            <p class="text-xs text-slate-500">
                Analisa otomatis kecepatan jual obat, prediksi stok habis, risiko expired, dan pola jam ramai untuk
                <strong class="text-slate-700">{{ $activeBranch?->name ?? 'Cabang Aktif' }}</strong>.
            </p>
        </div>
        <a href="{{ route('purchasing.defecta.create') }}" class="inline-block px-3 py-1.5 rounded-md bg-slate-900 text-white hover:bg-slate-800 text-xs font-semibold">
            + Ajukan Defecta Sekarang
        </a>
    </div>

    <!-- AI Executive Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500">Tren Omzet 7 Hari Terakhir</div>
            <div class="text-lg font-extrabold text-slate-900 font-mono mt-1">
                Rp {{ number_format($thisWeekOmzet, 0, ',', '.') }}
            </div>
            <div class="text-[11px] font-semibold mt-1 {{ $growthPct >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ $growthPct >= 0 ? '+' : '' }}{{ $growthPct }}% dibanding minggu lalu
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500">Jam Paling Ramai Kasir</div>
            <div class="text-lg font-extrabold text-slate-900 font-mono mt-1">{{ $peakHour }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Rekomendasi: pastikan kasir siaga penuh</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500">Obat Terancam Habis (&le; 14 Hari)</div>
            <div class="text-lg font-extrabold text-amber-700 font-mono mt-1">{{ $restockPredictions->count() }} Produk</div>
            <div class="text-[11px] text-slate-400 mt-1">Perlu segera masuk Buku Defecta / PO</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500">Stok Lambat / Dead Stock (30 Hari)</div>
            <div class="text-lg font-extrabold text-rose-700 font-mono mt-1">{{ $deadStock->count() }} Produk</div>
            <div class="text-[11px] text-slate-400 mt-1">0 penjualan dalam 30 hari terakhir</div>
        </div>
    </div>

    <!-- AI 1: Prediksi Stok Habis & Rekomendasi Order -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
            <div>
                <h2 class="text-xs font-bold text-slate-900">Prediksi AI: Obat Segera Habis &amp; Saran Jumlah Order (Cover 14 Hari)</h2>
                <p class="text-[11px] text-slate-500">Dihitung dari rata-rata penjualan harian 30 hari terakhir vs sisa stok saat ini.</p>
            </div>
            <a href="{{ route('purchasing.defecta') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Buka Buku Defecta &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] text-slate-600">
                    <tr>
                        <th class="py-2.5 px-3">Produk Obat</th>
                        <th class="py-2.5 px-3 text-center">Stok Saat Ini</th>
                        <th class="py-2.5 px-3 text-center">Terjual (30 Hari)</th>
                        <th class="py-2.5 px-3 text-center">Rata-rata / Hari</th>
                        <th class="py-2.5 px-3 text-center">Estimasi Habis</th>
                        <th class="py-2.5 px-3 text-center">Saran Order AI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($restockPredictions as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $row['product']->name }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold {{ $row['stock'] <= $row['product']->min_stock ? 'text-rose-600' : 'text-slate-800' }}">
                                {{ $row['stock'] }} {{ $row['product']->baseUnit?->code ?? '' }}
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono text-slate-600">{{ $row['sold_30d'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono text-slate-600">{{ $row['avg_daily'] }}</td>
                            <td class="py-2.5 px-3 text-center">
                                @if($row['days_left'] <= 3)
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-mono font-bold text-[10px]">Kritis ({{ $row['days_left'] }} hr)</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-mono font-bold text-[10px]">{{ $row['days_left'] }} hari</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-emerald-700">
                                +{{ $row['recommended_order'] }} {{ $row['product']->baseUnit?->code ?? '' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400">Semua stok obat aman untuk 14 hari ke depan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- AI 2: Risiko Kerugian Expired -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-xs font-bold text-slate-900">Peringatan Risiko Kerugian Expired (&le; 90 Hari)</h2>
                <p class="text-[11px] text-slate-500">Saran AI: prioritaskan jual (FEFO), promo, atau retur ke PBF sebelum tanggal ED.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] text-slate-600">
                        <tr>
                            <th class="py-2 px-3">Produk &amp; Batch</th>
                            <th class="py-2 px-3 text-center">Sisa Hari</th>
                            <th class="py-2 px-3 text-right">Potensi Rugi Modal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($expiryRisks as $er)
                            <tr class="hover:bg-slate-50">
                                <td class="py-2 px-3">
                                    <div class="font-semibold text-slate-900">{{ $er['batch']->product?->name ?? '-' }}</div>
                                    <div class="text-[11px] font-mono text-slate-400">Batch: {{ $er['batch']->batch_number }} &bull; Stok: {{ $er['batch']->current_stock }}</div>
                                </td>
                                <td class="py-2 px-3 text-center font-mono font-bold {{ $er['days_to_exp'] < 0 ? 'text-rose-700' : 'text-amber-700' }}">
                                    {{ $er['days_to_exp'] < 0 ? 'Sudah ED' : $er['days_to_exp'] . ' hr' }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-rose-700">
                                    Rp {{ number_format($er['potential_loss'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-slate-400">Tidak ada batch berisiko expired dalam 90 hari.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- AI 3: Dead Stock / Slow Moving -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-xs font-bold text-slate-900">Deteksi Modal Mengendap (0 Penjualan 30 Hari)</h2>
                <p class="text-[11px] text-slate-500">Saran AI: evaluasi transfer ke cabang lain yang lebih laku agar modal berputar.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] text-slate-600">
                        <tr>
                            <th class="py-2 px-3">Nama Produk</th>
                            <th class="py-2 px-3 text-center">Stok Mengendap</th>
                            <th class="py-2 px-3 text-right">Estimasi Nilai Modal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($deadStock as $ds)
                            <tr class="hover:bg-slate-50">
                                <td class="py-2 px-3 font-semibold text-slate-900">{{ $ds->name }}</td>
                                <td class="py-2 px-3 text-center font-mono">{{ $ds->total_stock }} {{ $ds->baseUnit?->code ?? '' }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-slate-800">
                                    Rp {{ number_format($ds->total_stock * (float) $ds->buy_price, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-slate-400">Semua produk aktif mengalami perputaran penjualan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
