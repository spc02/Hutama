@extends('layouts.app')

@section('title', 'Input Fisik Stock Opname - ' . $opname->opname_number)

@section('content')
@php
    $isDraft = $opname->status === 'draft';
    $initialStocks = $items->getCollection()->mapWithKeys(fn($item) => [$item->id => (float) $item->physical_stock]);
    $systemStocks = $items->getCollection()->mapWithKeys(fn($item) => [$item->id => (float) $item->system_stock]);
    $hasAnyRack = count($rackCounts ?? []) > 0;
    $groupedProducts = $items->getCollection()->groupBy('product_id');
    $productItemMap = $groupedProducts->map(fn($group) => $group->pluck('id')->values())->all();
    $initialExpanded = $groupedProducts->count() === 1 ? [$groupedProducts->keys()->first() => true] : [];
@endphp

<div x-data="{
        physicals: @js($initialStocks),
        systems: @js($systemStocks),
        productItems: @js($productItemMap),
        expanded: @js($initialExpanded),
        showAddBatch: false,
        newBatchProductId: '',
        splitUrlTemplate: @js(route('inventory.opname.split_batch', ['opname' => $opname->id, 'item' => '__ITEM_ID__'])),
        splitModal: {
            open: false,
            itemId: null,
            productName: '',
            systemStock: 0,
            keepBatchNumber: '',
            keepExpiredDate: '',
            keepQty: 0,
            splits: [{ batch_number: '', expired_date: '', physical_stock: 0 }]
        },
        toggleProduct(pid) {
            this.expanded[pid] = !this.expanded[pid];
        },
        expandAll(open) {
            Object.keys(this.productItems).forEach(pid => {
                this.expanded[pid] = open;
            });
        },
        productPhysicalSum(pid) {
            return (this.productItems[pid] || []).reduce((sum, id) => sum + (parseFloat(this.physicals[id]) || 0), 0);
        },
        productSystemSum(pid) {
            return (this.productItems[pid] || []).reduce((sum, id) => sum + (parseFloat(this.systems[id]) || 0), 0);
        },
        productDiff(pid) {
            return this.productPhysicalSum(pid) - this.productSystemSum(pid);
        },
        formatProductDiff(pid) {
            const d = this.productDiff(pid);
            if (d > 0) return '+' + d;
            return String(d);
        },
        openAddBatch(productId = '') {
            this.newBatchProductId = productId ? String(productId) : '';
            this.showAddBatch = true;
            this.$nextTick(() => {
                this.$refs.addBatchCard?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        },
        openSplitModal(itemId, productName, batchNumber, expiredDate, systemStock) {
            const currentQty = parseFloat(this.physicals[itemId] ?? systemStock) || 0;
            this.splitModal = {
                open: true,
                itemId: itemId,
                productName: productName,
                systemStock: parseFloat(systemStock) || 0,
                keepBatchNumber: batchNumber || '',
                keepExpiredDate: expiredDate || '',
                keepQty: currentQty,
                splits: [{ batch_number: '', expired_date: '', physical_stock: Math.max(0, (parseFloat(systemStock) || 0) - currentQty) }]
            };
        },
        onKeepQtyChange() {
            if (this.splitModal.splits.length === 1) {
                const rem = this.splitModal.systemStock - (parseFloat(this.splitModal.keepQty) || 0);
                this.splitModal.splits[0].physical_stock = rem > 0 ? rem : 0;
            }
        },
        onSplitQtyChange() {
            const totalSplit = this.splitModal.splits.reduce((sum, s) => sum + (parseFloat(s.physical_stock) || 0), 0);
            const rem = this.splitModal.systemStock - totalSplit;
            this.splitModal.keepQty = rem > 0 ? rem : 0;
        },
        addSplitRow() {
            this.splitModal.splits.push({ batch_number: '', expired_date: '', physical_stock: 0 });
        },
        removeSplitRow(idx) {
            if (this.splitModal.splits.length > 1) {
                this.splitModal.splits.splice(idx, 1);
            }
        },
        splitTotalPhysical() {
            const base = parseFloat(this.splitModal.keepQty) || 0;
            const extras = this.splitModal.splits.reduce((sum, s) => sum + (parseFloat(s.physical_stock) || 0), 0);
            return base + extras;
        },
        async saveDraftThenSubmit(formEl) {
            const mainForm = document.getElementById('reconcileOpnameForm');
            if (mainForm) {
                try {
                    const fd = new FormData(mainForm);
                    fd.set('action', 'save_draft');
                    await fetch(mainForm.action, {
                        method: 'POST',
                        body: fd,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                } catch (e) {}
            }
            formEl.submit();
        },
        async removeExtraItem(url) {
            if (!confirm('Hapus baris batch tambahan ini dari sesi opname?')) {
                return;
            }
            const rmForm = document.getElementById('removeOpnameItemForm');
            if (rmForm) {
                rmForm.action = url;
                await this.saveDraftThenSubmit(rmForm);
            }
        },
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

    <!-- Header & Filter -->
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3">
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
            @if($hasAnyRack)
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
                            Tanpa Rak ({{ $noRackCount }})
                        </option>
                    @endif
                </select>
            @endif
            <select name="ed_status" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs border border-slate-300 rounded-md bg-white text-slate-700 font-medium focus:ring-1 focus:ring-slate-900 focus:outline-none">
                <option value="all" {{ ($edStatus ?? 'all') === 'all' ? 'selected' : '' }}>Semua Exp Date</option>
                <option value="expired" {{ ($edStatus ?? 'all') === 'expired' ? 'selected' : '' }}>
                    Sudah Expired ({{ $expiredItemsCount ?? 0 }})
                </option>
                <option value="near_expired" {{ ($edStatus ?? 'all') === 'near_expired' ? 'selected' : '' }}>
                    Hampir ED &le; 90 hr ({{ $nearExpiredItemsCount ?? 0 }})
                </option>
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / kode / batch..." class="w-48 px-3 py-1.5 text-xs border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer select-none">
                <input type="checkbox" name="only_diff" value="1" @checked($onlyDiff) class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                Hanya selisih
            </label>
            <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white rounded-md text-xs font-medium hover:bg-slate-800 transition cursor-pointer">
                Cari
            </button>
            @if($isDraft)
                <button type="button" @click="showAddBatch ? showAddBatch = false : openAddBatch('')"
                    class="px-3 py-1.5 border border-emerald-300 bg-emerald-50 text-emerald-800 rounded-md text-xs font-semibold hover:bg-emerald-100 transition cursor-pointer">
                    + Tambah Batch
                </button>
            @endif
            <button type="button" onclick="window.print()" class="px-3 py-1.5 border border-slate-300 bg-white text-slate-700 rounded-md text-xs font-semibold hover:bg-slate-50 transition cursor-pointer">
                Cetak
            </button>
            @if($search !== '' || $onlyDiff || ($selectedRack ?? 'all') !== 'all' || ($edStatus ?? 'all') !== 'all')
                <a href="{{ route('inventory.opname.show', $opname) }}" class="px-2.5 py-1.5 border border-slate-300 text-slate-600 rounded-md text-xs hover:bg-slate-50 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    @if($hasAnyRack)
        <div class="flex flex-wrap items-center gap-1.5 text-[11px] print:hidden">
            <span class="text-slate-500 font-semibold mr-1">Rak:</span>
            <a href="{{ route('inventory.opname.show', array_filter(['opname' => $opname, 'q' => $search ?: null, 'ed_status' => ($edStatus ?? 'all') !== 'all' ? $edStatus : null, 'only_diff' => $onlyDiff ? 1 : null])) }}"
                class="px-2.5 py-1 rounded-full border font-medium transition {{ ($selectedRack ?? 'all') === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                Semua ({{ $totalItemsCount }})
            </a>
            @foreach($rackCounts as $rackName => $rackItemCount)
                <a href="{{ route('inventory.opname.show', array_filter(['opname' => $opname, 'rack' => $rackName, 'q' => $search ?: null, 'ed_status' => ($edStatus ?? 'all') !== 'all' ? $edStatus : null, 'only_diff' => $onlyDiff ? 1 : null])) }}"
                    class="px-2.5 py-1 rounded-full border font-medium transition {{ ($selectedRack ?? 'all') === $rackName ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    {{ $rackName }} <span class="opacity-75 font-mono">({{ $rackItemCount }})</span>
                </a>
            @endforeach
            @if(($noRackCount ?? 0) > 0)
                <a href="{{ route('inventory.opname.show', array_filter(['opname' => $opname, 'rack' => '__empty__', 'q' => $search ?: null, 'ed_status' => ($edStatus ?? 'all') !== 'all' ? $edStatus : null, 'only_diff' => $onlyDiff ? 1 : null])) }}"
                    class="px-2.5 py-1 rounded-full border font-medium transition {{ ($selectedRack ?? 'all') === '__empty__' ? 'bg-amber-600 text-white border-amber-600' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
                    Tanpa Rak <span class="opacity-75 font-mono">({{ $noRackCount }})</span>
                </a>
            @endif
        </div>
    @endif

    @if($opname->notes)
        <div class="bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2 text-xs text-slate-600">
            <span class="font-semibold text-slate-700">Catatan Sesi:</span> {{ $opname->notes }}
        </div>
    @endif

    @if($isDraft)
        <div x-show="showAddBatch" x-cloak x-ref="addBatchCard" class="bg-emerald-50/70 border border-emerald-200 rounded-lg p-4 print:hidden">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-xs font-bold text-emerald-900">Tambah Produk / Batch Baru di Luar Daftar</h3>
                    <p class="text-[11px] text-emerald-700">Gunakan jika ditemukan fisik obat di rak yang belum masuk daftar sesi opname ini. Untuk membagi stok baris yang sudah ada, pakai tombol <strong>Bagi ED</strong> pada baris produknya.</p>
                </div>
                <button type="button" @click="showAddBatch = false" class="text-xs text-slate-500 hover:text-slate-800 font-semibold cursor-pointer">&times; Tutup</button>
            </div>
            <form method="POST" action="{{ route('inventory.opname.add_batch', $opname) }}" @submit.prevent="saveDraftThenSubmit($event.target)" class="grid grid-cols-1 sm:grid-cols-6 gap-2.5 text-xs items-end">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Produk Obat *</label>
                    <select name="product_id" x-model="newBatchProductId" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-slate-800">
                        <option value="">-- Pilih Produk --</option>
                        @foreach($productOptions as $pOpt)
                            <option value="{{ $pOpt->id }}">
                                {{ $pOpt->name }} ({{ $pOpt->code }}){{ $pOpt->rack_location ? ' - ' . $pOpt->rack_location : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No. Batch (Opsional)</label>
                    <input type="text" name="batch_number" placeholder="Otomatis jika kosong" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Exp Date (ED) *</label>
                    <input type="date" name="expired_date" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Qty Fisik *</label>
                    <input type="number" name="physical_stock" min="0" step="1" value="1" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono font-bold text-center">
                </div>
                <div>
                    <button type="submit" class="w-full px-3 py-1.5 bg-emerald-700 text-white rounded font-semibold hover:bg-emerald-800 transition cursor-pointer">
                        + Tambah
                    </button>
                </div>
            </form>
        </div>

        <form id="removeOpnameItemForm" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif

    <form id="reconcileOpnameForm" method="POST" action="{{ route('inventory.opname.reconcile', $opname) }}" class="space-y-4">
        @csrf
        <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
            @if($groupedProducts->isNotEmpty())
                <div class="px-4 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between text-[11px] print:hidden">
                    <span class="text-slate-500">Klik baris produk atau <strong>Detail Batch</strong> untuk melihat &amp; menginput jumlah per Batch / Exp Date.</span>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="expandAll(true)" class="text-emerald-700 hover:underline font-semibold cursor-pointer">Buka Semua</button>
                        <span class="text-slate-300">|</span>
                        <button type="button" @click="expandAll(false)" class="text-slate-600 hover:underline font-semibold cursor-pointer">Tutup Semua</button>
                    </div>
                </div>
            @endif
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-3 px-3 w-10 text-center">No</th>
                            <th class="py-3 px-3">Produk</th>
                            <th class="py-3 px-3">Batch &amp; Exp Date</th>
                            <th class="py-3 px-3 text-center">Total Sistem</th>
                            <th class="py-3 px-3 text-center">Total Fisik</th>
                            <th class="py-3 px-3 text-center w-20">Selisih</th>
                            <th class="py-3 px-3 text-right print:hidden">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @php $flatIdx = 0; $prodRowNum = 0; @endphp
                        @forelse($groupedProducts as $productId => $productGroup)
                            @php
                                $prodRowNum++;
                                $firstItem = $productGroup->first();
                                $prod = $firstItem->product;
                                $unitName = $prod?->baseUnit?->symbol ?? $prod?->baseUnit?->name ?? '';
                                $rackName = trim((string) ($prod?->rack_location ?? ''));
                                $batchCount = $productGroup->count();
                                $nearestEd = $productGroup->map(fn($it) => $it->batch?->expired_date)->filter()->sort()->first();
                                $nearestDays = $nearestEd ? (int) now()->startOfDay()->diffInDays($nearestEd->copy()->startOfDay(), false) : null;
                                $totalSysProd = (float) $productGroup->sum('system_stock');
                            @endphp
                            <!-- Baris Ringkasan Per Produk -->
                            <tr @click="toggleProduct({{ $productId }})" class="hover:bg-slate-50/90 transition-colors cursor-pointer">
                                <td class="py-3 px-3 text-center font-mono text-slate-500">{{ $prodRowNum }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900">{{ $prod?->name ?? 'Produk' }}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[11px] text-slate-400 font-mono">
                                        <span>{{ $prod?->code ?? '-' }}</span>
                                        @if($unitName)
                                            <span>&bull; {{ $unitName }}</span>
                                        @endif
                                        @if($rackName !== '')
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 font-sans font-semibold text-[10px]">
                                                {{ $rackName }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-semibold text-[11px]">
                                            {{ $batchCount }} Batch
                                        </span>
                                        @if($nearestEd)
                                            <span class="text-[11px] font-mono {{ $nearestDays !== null && $nearestDays < 0 ? 'text-rose-700 font-semibold' : ($nearestDays !== null && $nearestDays <= 90 ? 'text-amber-700 font-semibold' : 'text-slate-500') }}">
                                                ED terdekat: {{ $nearestEd->format('d/m/Y') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-center font-mono font-bold text-slate-800">
                                    {{ number_format($totalSysProd, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-center font-mono font-bold text-slate-900">
                                    <span x-text="productPhysicalSum({{ $productId }})"></span>
                                </td>
                                <td class="py-3 px-3 text-center font-mono font-bold">
                                    <span
                                        x-text="formatProductDiff({{ $productId }})"
                                        :class="{
                                            'bg-emerald-100 text-emerald-800': productDiff({{ $productId }}) > 0,
                                            'bg-rose-100 text-rose-800': productDiff({{ $productId }}) < 0,
                                            'bg-slate-100 text-slate-500': productDiff({{ $productId }}) === 0
                                        }"
                                        class="inline-block px-2 py-0.5 rounded text-[11px]"
                                    ></span>
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap print:hidden">
                                    <button type="button" @click.stop="toggleProduct({{ $productId }})"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                        <span x-text="expanded[{{ $productId }}] ? 'Tutup Detail' : 'Detail Batch ({{ $batchCount }})'"></span>
                                        <span x-text="expanded[{{ $productId }}] ? '▴' : '▾'"></span>
                                    </button>
                                </td>
                            </tr>

                            <!-- Panel Detail Batch & ED Satu Per Satu -->
                            <tr x-show="expanded[{{ $productId }}]" x-cloak class="bg-slate-50/70 print:table-row">
                                <td colspan="7" class="p-0 border-b border-slate-200">
                                    <div class="px-4 py-3 pl-10 space-y-2">
                                        <div class="overflow-x-auto bg-white rounded-md border border-slate-200">
                                            <table class="w-full text-left text-[11px] border-collapse">
                                                <thead class="bg-slate-100/80 border-b border-slate-200 text-slate-600 font-semibold">
                                                    <tr>
                                                        <th class="py-2 px-3">No. Batch</th>
                                                        <th class="py-2 px-3">Exp Date (ED)</th>
                                                        <th class="py-2 px-3 text-right">HPP</th>
                                                        <th class="py-2 px-3 text-center">Stok Sistem</th>
                                                        <th class="py-2 px-3 text-center w-24">Stok Fisik</th>
                                                        <th class="py-2 px-3 text-center w-20">Selisih</th>
                                                        <th class="py-2 px-3">Catatan &amp; Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    @foreach($productGroup as $item)
                                                        @php
                                                            $idx = $flatIdx++;
                                                            $hpp = $item->batch?->buy_price ?? 0;
                                                            $defaultReason = $item->reason === 'Initial snapshot' ? '' : ($item->reason ?? '');
                                                            $edDate = $item->batch?->expired_date;
                                                            $daysToEd = $edDate ? (int) now()->startOfDay()->diffInDays($edDate->copy()->startOfDay(), false) : null;
                                                            $isExtraAdded = (float) $item->system_stock == 0.0;
                                                        @endphp
                                                        <tr class="hover:bg-slate-50">
                                                            <td class="py-2 px-3 whitespace-nowrap">
                                                                <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}">
                                                                @if($isDraft && $item->batch)
                                                                    <input type="text"
                                                                        name="items[{{ $idx }}][batch_number]"
                                                                        value="{{ $item->batch->batch_number }}"
                                                                        placeholder="No. Batch"
                                                                        class="w-32 px-2 py-1 font-mono border border-slate-200 rounded bg-white text-slate-800 print:border-0 print:px-0">
                                                                @else
                                                                    <span class="font-mono text-slate-800">{{ $item->batch?->batch_number ?? '-' }}</span>
                                                                @endif
                                                            </td>
                                                            <td class="py-2 px-3 whitespace-nowrap">
                                                                @if($isDraft && $item->batch)
                                                                    <div class="flex items-center gap-1.5">
                                                                        <input type="date"
                                                                            name="items[{{ $idx }}][expired_date]"
                                                                            value="{{ $edDate?->toDateString() }}"
                                                                            class="px-2 py-1 font-mono border rounded bg-white {{ $daysToEd !== null && $daysToEd < 0 ? 'border-rose-300 text-rose-700 bg-rose-50/40' : ($daysToEd !== null && $daysToEd <= 90 ? 'border-amber-300 text-amber-800 bg-amber-50/40' : 'border-slate-200 text-slate-700') }} print:border-0 print:px-0">
                                                                        @if($daysToEd !== null && $daysToEd < 0)
                                                                            <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-semibold">Expired</span>
                                                                        @elseif($daysToEd !== null && $daysToEd <= 90)
                                                                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">{{ $daysToEd }} hr</span>
                                                                        @endif
                                                                    </div>
                                                                @else
                                                                    <span class="font-mono {{ $daysToEd !== null && $daysToEd < 0 ? 'text-rose-700 font-semibold' : ($daysToEd !== null && $daysToEd <= 90 ? 'text-amber-700 font-semibold' : 'text-slate-600') }}">
                                                                        {{ $edDate?->format('d/m/Y') ?? '-' }}
                                                                    </span>
                                                                @endif
                                                            </td>
                                                            <td class="py-2 px-3 text-right font-mono text-slate-500 whitespace-nowrap">
                                                                Rp {{ number_format($hpp, 0, ',', '.') }}
                                                            </td>
                                                            <td class="py-2 px-3 text-center font-mono font-bold text-slate-700">
                                                                {{ number_format($item->system_stock, 0, ',', '.') }}
                                                            </td>
                                                            <td class="py-2 px-3 text-center">
                                                                @if($isDraft)
                                                                    <input
                                                                        type="number"
                                                                        step="1"
                                                                        min="0"
                                                                        name="items[{{ $idx }}][physical_stock]"
                                                                        x-model.number="physicals[{{ $item->id }}]"
                                                                        required
                                                                        class="w-20 px-2 py-1 text-center font-mono font-bold border border-slate-300 rounded focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white"
                                                                    >
                                                                @else
                                                                    <span class="font-mono font-bold text-slate-900">{{ number_format($item->physical_stock, 0, ',', '.') }}</span>
                                                                @endif
                                                            </td>
                                                            <td class="py-2 px-3 text-center font-mono font-bold">
                                                                <span
                                                                    x-text="formatDiff({{ $item->id }})"
                                                                    :class="{
                                                                        'bg-emerald-100 text-emerald-800': diff({{ $item->id }}) > 0,
                                                                        'bg-rose-100 text-rose-800': diff({{ $item->id }}) < 0,
                                                                        'bg-slate-100 text-slate-500': diff({{ $item->id }}) === 0
                                                                    }"
                                                                    class="inline-block px-2 py-0.5 rounded text-[10px]"
                                                                ></span>
                                                            </td>
                                                            <td class="py-2 px-3">
                                                                @if($isDraft)
                                                                    <div class="flex items-center gap-1.5">
                                                                        <input
                                                                            type="text"
                                                                            name="items[{{ $idx }}][reason]"
                                                                            value="{{ $defaultReason }}"
                                                                            placeholder="Catatan..."
                                                                            class="w-36 px-2 py-1 border border-slate-200 rounded focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white"
                                                                        >
                                                                        <button type="button"
                                                                            @click="openSplitModal({{ $item->id }}, @js($prod?->name ?? 'Produk'), @js($item->batch?->batch_number ?? ''), @js($edDate?->toDateString() ?? ''), {{ (float) $item->system_stock }})"
                                                                            class="px-2 py-1 rounded border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold whitespace-nowrap print:hidden cursor-pointer">
                                                                            Bagi ED
                                                                        </button>
                                                                        @if($isExtraAdded)
                                                                            <button type="button"
                                                                                @click="removeExtraItem(@js(route('inventory.opname.remove_item', ['opname' => $opname, 'item' => $item])))"
                                                                                class="px-2 py-1 rounded border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 font-semibold whitespace-nowrap print:hidden cursor-pointer">
                                                                                Hapus
                                                                            </button>
                                                                        @endif
                                                                    </div>
                                                                @else
                                                                    <span class="text-slate-600">{{ $item->reason ?? '-' }}</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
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

    @if($isDraft)
        <!-- Modal Bagi / Pecah Exp Date -->
        <div x-show="splitModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 print:hidden">
            <div @click.away="splitModal.open = false" class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden text-xs">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex items-center justify-between flex-shrink-0">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Bagi / Pecah Exp Date (ED)</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Jika fisik <span class="font-bold text-slate-800" x-text="splitModal.productName"></span>
                            punya lebih dari 1 Exp Date, bagi qty fisiknya di sini (Stok Sistem asal: <span class="font-mono font-bold text-slate-900" x-text="splitModal.systemStock"></span>).
                        </p>
                    </div>
                    <button type="button" @click="splitModal.open = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
                </div>

                <form method="POST"
                    :action="splitUrlTemplate.replace('__ITEM_ID__', splitModal.itemId)"
                    @submit.prevent="saveDraftThenSubmit($event.target)"
                    class="p-5 space-y-4 overflow-y-auto flex-1">
                    @csrf

                    <!-- Batch / ED 1 -->
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/70 space-y-2.5">
                        <div class="text-[11px] font-bold text-slate-700 uppercase tracking-wide">1. Exp Date Pertama (Baris Ini)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">No. Batch</label>
                                <input type="text" name="keep_batch_number" x-model="splitModal.keepBatchNumber"
                                    class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Exp Date (ED) *</label>
                                <input type="date" name="keep_expired_date" x-model="splitModal.keepExpiredDate" required
                                    class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Jumlah Fisik *</label>
                                <input type="number" name="keep_physical_stock" x-model.number="splitModal.keepQty" @input="onKeepQtyChange()" min="0" step="1" required
                                    class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono font-bold text-center">
                            </div>
                        </div>
                    </div>

                    <!-- Batch / ED Pecahan -->
                    <div class="p-3.5 rounded-lg border border-emerald-200 bg-emerald-50/50 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="text-[11px] font-bold text-emerald-800 uppercase tracking-wide">2. Exp Date Lainnya (Baris Baru)</div>
                            <button type="button" @click="addSplitRow()"
                                class="px-2 py-1 rounded border border-emerald-300 bg-white text-emerald-700 text-[11px] font-semibold hover:bg-emerald-50 cursor-pointer">
                                + Tambah ED Lagi
                            </button>
                        </div>

                        <template x-for="(sp, sIdx) in splitModal.splits" :key="sIdx">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                                <div class="sm:col-span-4">
                                    <label class="block font-semibold text-slate-600 mb-1">No. Batch (Opsional)</label>
                                    <input type="text" :name="`splits[${sIdx}][batch_number]`" x-model="sp.batch_number" placeholder="Otomatis jika kosong"
                                        class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono">
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block font-semibold text-slate-600 mb-1">Exp Date (ED) *</label>
                                    <input type="date" :name="`splits[${sIdx}][expired_date]`" x-model="sp.expired_date" required
                                        class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block font-semibold text-slate-600 mb-1">Jumlah Fisik *</label>
                                    <input type="number" :name="`splits[${sIdx}][physical_stock]`" x-model.number="sp.physical_stock" @input="onSplitQtyChange()" min="0" step="1" required
                                        class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white font-mono font-bold text-center">
                                </div>
                                <div class="sm:col-span-1 text-right">
                                    <button type="button" x-show="splitModal.splits.length > 1" @click="removeSplitRow(sIdx)"
                                        class="px-2 py-1.5 text-rose-600 hover:bg-rose-50 rounded font-bold cursor-pointer" title="Hapus baris">&times;</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-2 border-t border-slate-200">
                        <div class="text-xs">
                            Total Fisik Gabungan:
                            <span class="font-mono font-bold" :class="splitTotalPhysical() === splitModal.systemStock ? 'text-emerald-700' : 'text-amber-700'" x-text="splitTotalPhysical()"></span>
                            <span class="text-slate-500">(vs Stok Sistem: <span class="font-mono font-semibold" x-text="splitModal.systemStock"></span>)</span>
                        </div>
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="splitModal.open = false"
                                class="px-3.5 py-1.5 border border-slate-300 text-slate-700 rounded font-medium hover:bg-slate-50 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-4 py-1.5 bg-slate-900 text-white rounded font-semibold hover:bg-slate-800 cursor-pointer">
                                Simpan Pembagian ED
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
