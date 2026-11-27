@extends('layouts.app')

@section('title', 'Target Penjualan Bulanan & Lomba Cabang')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Target Omzet Bulanan &amp; Pencapaian Antar Cabang</h1>
            <p class="text-xs text-slate-500">Tetapkan target bulanan masing-masing apotek cabang dan pantau pencapaian secara real-time.</p>
        </div>
        <form method="GET" action="{{ route('targets.index') }}" class="flex items-center gap-2 text-xs">
            <label class="font-semibold text-slate-600">Bulan:</label>
            <input type="month" name="month" value="{{ $yearMonth }}" onchange="this.form.submit()"
                class="px-3 py-1.5 rounded border border-slate-300 bg-white font-mono">
        </form>
    </div>

    <!-- Peringkat & Lomba Pencapaian Cabang -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($scoreboard as $rank => $row)
            @php
                $pct = min(100, $row['achievement_pct']);
                $barColor = $row['achievement_pct'] >= 100 ? 'bg-emerald-600' : ($row['achievement_pct'] >= 60 ? 'bg-blue-600' : 'bg-amber-500');
            @endphp
            <div class="bg-white rounded-lg border border-slate-200 p-4 space-y-3">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $rank === 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                            Peringkat #{{ $rank + 1 }}
                        </span>
                        <h2 class="text-sm font-bold text-slate-900 mt-1">{{ $row['branch']->name }}</h2>
                        <div class="text-[11px] text-slate-500">{{ $row['trx_count'] }} transaksi selesai bulan ini</div>
                    </div>
                    <div class="text-right">
                        <div class="text-2xl font-mono font-extrabold {{ $row['achievement_pct'] >= 100 ? 'text-emerald-700' : 'text-slate-900' }}">
                            {{ number_format($row['achievement_pct'], 1) }}%
                        </div>
                        <div class="text-[10px] text-slate-500">Pencapaian Target</div>
                    </div>
                </div>

                <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full {{ $barColor }} transition-all" style="width: {{ $pct }}%"></div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs pt-1 border-t border-slate-100">
                    <div>
                        <span class="text-slate-500 block text-[11px]">Realisasi Omzet:</span>
                        <span class="font-mono font-bold text-slate-900">Rp {{ number_format($row['actual'], 0, ',', '.') }}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-slate-500 block text-[11px]">Target Bulanan:</span>
                        <span class="font-mono font-bold text-blue-700">Rp {{ number_format($row['target'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Form Set Target Bulanan (Halaman Langsung, Bukan Pop-up) -->
    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Atur Target Omzet Bulan {{ $yearMonth }}</h2>
        <form action="{{ route('targets.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="year_month" value="{{ $yearMonth }}">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                        <tr>
                            <th class="px-3 py-2">Cabang Apotek</th>
                            <th class="px-3 py-2">Target Omzet Bulanan (Rp)</th>
                            <th class="px-3 py-2">Catatan / Strategi Cabang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($branches as $b)
                            @php $saved = $savedTargets->get($b->id); @endphp
                            <tr>
                                <td class="px-3 py-2.5 font-bold text-slate-900">{{ $b->name }}</td>
                                <td class="px-3 py-2.5">
                                    <input type="number" name="targets[{{ $b->id }}]" value="{{ (int) ($saved?->target_amount ?? 100000000) }}" min="0" step="100000"
                                        class="w-full max-w-xs px-3 py-1.5 rounded border border-slate-300 font-mono font-bold">
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="text" name="notes[{{ $b->id }}]" value="{{ $saved?->notes }}" placeholder="Contoh: Fokus promo vitamin..."
                                        class="w-full px-3 py-1.5 rounded border border-slate-300">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">
                    Simpan Target Bulanan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
