@extends('layouts.app')

@section('title', 'Input Fisik Stock Opname - ' . $opname->opname_number)

@section('content')
@php
    $isDraft = $opname->status === 'draft';
    $initialStocks = $items->getCollection()->mapWithKeys(fn($item) => [$item->id => (float) $item->physical_stock]);
    $systemStocks = $items->getCollection()->mapWithKeys(fn($item) => [$item->id => (float) $item->system_stock]);
@endphp

<div x-data="{
        physicals: @js($initialStocks),
        systems: @js($systemStocks),
        diff(id) {
            const p = parseFloat(this.physicals[id]);
            const s = parseFloat(this.systems[id] ?? 0);
            if (isNaN(p)) return 0;
            return p - s;
        },
        formatDiff(id) {
            const d = this.diff(id);
            if (d > 0) return '+' + d;
            return String(d);
        }
    }" class="space-y-4">

    <!-- Top Navigation & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="space-y-1">
            <a href="{{ route('inventory.opname') }}" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900 transition">
                &larr; Kembali ke Daftar Sesi Opname
            </a>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg font-bold text-slate-900 font-mono">{{ $opname->opname_number }}</h1>
                @if($opname->status === 'approved')
                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800 uppercase">Disetujui</span>
                @else
                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 uppercase">Draft</span>
                @endif
            </div>
            <p class="text-xs text-slate-500">
                Lokasi: <span class="font-semibold text-slate-700">{{ $opname->branch?->name ?? '-' }}</span>
                &bull; Tanggal: <span class="font-mono text-slate-700">{{ $opname->opname_date->format('d/m/Y') }}</span>
                &bull; Petugas: <span class="text-slate-700">{{ $opname->user?->name ?? '-' }}</span>
                @if($opname->approver)
                    &bull; Disetujui oleh: <span class="text-slate-700">{{ $opname->approver->name }}</span>
                @endif
            </p>
        </div>

        <form method="GET" action="{{ route('inventory.opname.show', $opname) }}" class="flex flex-wrap items-center gap-2 print:hidden">
            <select name="rack" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs border border-slate-300 rounded-md bg-white text-slate-700 font-medium focus:ring-1 focus:ring-slate-900 focus:outline-none">
                <option value="all" {{ ($selectedRack ?? 'all') === 'all' ? 'selected' : '' }}>
                    Semua Rak ({{ $totalItemsCount }})
                </option>
                @foreach($rackCounts as $rackName => $rackItemCount)
                    <option value="{{ $rackName }}" {{ ($selectedRack ?? 'all') === $rackName ? 'selected' : '' }}>
                        {{ $rackName }} ({{ $rackItemCount }})
                    </option>
                @endforeach
                @if(($noRackCount ?? 0) > 0)
                    <option value="__empty__" {{ ($selectedRack ?? 'all') === '__empty__' ? 'selected' : '' }}>
                        Belum Diatur Rak ({{ $noRackCount }})
                    </option>
                @endif
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / kode / rak / batch..." class="w-56 px-3 py-1.5 text-xs border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer select-none">
                <input type="checkbox" name="only_diff" value="1" @checked($onlyDiff) class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                Hanya selisih
            </label>
            <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white rounded-md text-xs font-medium hover:bg-slate-800 transition cursor-pointer">
                Cari
            </button>
            <button type="button" onclick="window.print()" class="px-3 py-1.5 border border-slate-300 bg-white text-slate-700 rounded-md text-xs font-semibold hover:bg-slate-50 transition cursor-pointer">
                Cetak Lembar Rak
            </button>
            @if($search !== '' || $onlyDiff || ($selectedRack ?? 'all') !== 'all')
                <a href="{{ route('inventory.opname.show', $opname) }}" class="px-2.5 py-1.5 border border-slate-300 text-slate-600 rounded-md text-xs hover:bg-slate-50 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    @if(count($rackCounts) > 0 || ($noRackCount ?? 0) > 0)
        <div class="flex flex-wrap items-center gap-1.5 text-[11px] print:hidden">
            <span class="text-slate-500 font-semibold mr-1">Filter Rak Cepat:</span>
            <a href="{{ route('inventory.opname.show', array_filter(['opname' => $opname, 'q' => $search ?: null, 'only_diff' => $onlyDiff ? 1 : null])) }}"
                class="px-2.5 py-1 rounded-full border font-medium transition {{ ($selectedRack ?? 'all') === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                Semua ({{ $totalItemsCount }})
            </a>
            @foreach($rackCounts as $rackName => $rackItemCount)
                <a href="{{ route('inventory.opname.show', array_filter(['opname' => $opname, 'rack' => $rackName, 'q' => $search ?: null, 'only_diff' => $onlyDiff ? 1 : null])) }}"
                    class="px-2.5 py-1 rounded-full border font-medium transition {{ ($selectedRack ?? 'all') === $rackName ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    {{ $rackName }} <span class="opacity-75 font-mono">({{ $rackItemCount }})</span>
                </a>
            @endforeach
            @if(($noRackCount ?? 0) > 0)
                <a href="{{ route('inventory.opname.show', array_filter(['opname' => $opname, 'rack' => '__empty__', 'q' => $search ?: null, 'only_diff' => $onlyDiff ? 1 : null])) }}"
                    class="px-2.5 py-1 rounded-full border font-medium transition {{ ($selectedRack ?? 'all') === '__empty__' ? 'bg-amber-600 text-white border-amber-600' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
                    Belum Diatur Rak <span class="opacity-75 font-mono">({{ $noRackCount }})</span>
                </a>
            @endif
        </div>
    @endif

    @if($opname->notes)
        <div class="bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2 text-xs text-slate-600">
            <span class="font-semibold text-slate-700">Catatan Sesi:</span> {{ $opname->notes }}
        </div>
    @endif

    <form method="POST" action="{{ route('inventory.opname.reconcile', $opname) }}" class="space-y-4">
        @csrf
        <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-3 px-3 w-10 text-center">No.</th>
                            <th class="py-3 px-3">Rak Penyimpanan</th>
                            <th class="py-3 px-3">Produk</th>
                            <th class="py-3 px-3">Batch / ED</th>
                            <th class="py-3 px-3 text-right">HPP</th>
                            <th class="py-3 px-3 text-center">Stok Sistem</th>
                            <th class="py-3 px-3 text-center w-32">Stok Saat Ini</th>
                            <th class="py-3 px-3 text-center w-24">Selisih</th>
                            <th class="py-3 px-3 w-52">Keterangan</th>
                            <th class="py-3 px-3 whitespace-nowrap">Terakhir Disesuaikan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($items as $idx => $item)
                            @php
                                $unitName = $item->product?->baseUnit?->symbol ?? $item->product?->baseUnit?->name ?? '';
                                $hpp = $item->batch?->buy_price ?? 0;
                                $defaultReason = $item->reason === 'Initial snapshot' ? '' : ($item->reason ?? '');
                                $rackName = trim((string) ($item->product?->rack_location ?? ''));
                            @endphp
                            <tr class="hover:bg-slate-50/75 transition-colors">
                                <td class="py-2.5 px-3 text-center font-mono text-slate-500">{{ ($items->firstItem() ?? 1) + $idx }}</td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    @if($rackName !== '')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-[11px]">
                                            {{ $rackName }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-700 text-[10px]">
                                            Belum ada rak
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}">
                                    <div class="font-semibold text-slate-900">{{ $item->product?->name ?? 'Produk' }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">
                                        {{ $item->product?->code ?? '-' }}
                                        @if($unitName)
                                            &bull; {{ $unitName }}
                                        @endif
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <div class="font-mono text-slate-800">{{ $item->batch?->batch_number ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">
                                        ED: {{ $item->batch?->expired_date?->format('d/m/Y') ?? '-' }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700 whitespace-nowrap">
                                    Rp {{ number_format($hpp, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-800">
                                    {{ number_format($item->system_stock, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    @if($isDraft)
                                        <input
                                            type="number"
                                            step="1"
                                            min="0"
                                            name="items[{{ $idx }}][physical_stock]"
                                            x-model.number="physicals[{{ $item->id }}]"
                                            required
                                            class="w-24 px-2 py-1 text-center font-mono font-bold border border-slate-300 rounded focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white"
                                        >
                                    @else
                                        <span class="font-mono font-bold text-slate-900">{{ number_format($item->physical_stock, 0, ',', '.') }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold">
                                    <span
                                        x-text="formatDiff({{ $item->id }})"
                                        :class="{
                                            'bg-emerald-100 text-emerald-800': diff({{ $item->id }}) > 0,
                                            'bg-rose-100 text-rose-800': diff({{ $item->id }}) < 0,
                                            'bg-slate-100 text-slate-500': diff({{ $item->id }}) === 0
                                        }"
                                        class="inline-block px-2 py-0.5 rounded text-[11px]"
                                    ></span>
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($isDraft)
                                        <input
                                            type="text"
                                            name="items[{{ $idx }}][reason]"
                                            value="{{ $defaultReason }}"
                                            placeholder="Catatan selisih..."
                                            class="w-full px-2 py-1 text-xs border border-slate-200 rounded focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white"
                                        >
                                    @else
                                        <span class="text-slate-600">{{ $item->reason ?? '-' }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                    {{ $item->updated_at?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-8 text-center text-slate-400 text-xs">
                                    Tidak ada batch stok aktif pada sesi opname ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                    {{ $items->links() }}
                </div>
            @endif
        </div>

        <!-- Footer Action Bar -->
        <div class="bg-white rounded-lg border border-slate-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 print:hidden">
            <div class="text-xs text-slate-600">
                Total item: <span class="font-mono font-bold text-slate-900">{{ number_format($totalItemsCount, 0, ',', '.') }}</span>
                &bull; Item dengan selisih (tersimpan): <span class="font-mono font-bold text-amber-700">{{ number_format($changedItemsCount, 0, ',', '.') }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2 justify-end">
                <a href="{{ route('inventory.opname') }}" class="px-3 py-1.5 border border-slate-300 text-slate-700 rounded text-xs font-medium hover:bg-slate-50 transition">
                    Kembali
                </a>
                @if($isDraft && $totalItemsCount > 0)
                    @if($items->isNotEmpty())
                        <button type="submit" name="action" value="save_draft" class="px-3 py-1.5 border border-slate-300 bg-white text-slate-700 rounded text-xs font-semibold hover:bg-slate-50 transition">
                            Simpan Draft Halaman Ini
                        </button>
                    @endif
                    <button type="submit" name="action" value="approve" class="px-4 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
                        Simpan &amp; Rekonsiliasi Stok
                    </button>
                @endif
            </div>
        </div>
    </form>
</div>
@endsection
