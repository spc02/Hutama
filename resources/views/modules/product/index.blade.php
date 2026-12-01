@extends('layouts.app')

@section('title', 'Katalog Master Produk Obat')

@section('content')
<div class="space-y-4">
    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Master Data Produk & Obat</h1>
            <p class="text-xs text-slate-500">Kelola katalog sediaan farmasi, satuan dasar, harga beli, dan harga jual.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('products.export') }}"
                class="inline-flex items-center px-3 py-1.5 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition-colors">
                Export CSV/Excel
            </a>
            <a href="{{ route('products.import') }}"
                class="inline-flex items-center px-3 py-1.5 rounded-md border border-blue-300 bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold shadow-xs transition-colors">
                Upload Massal (CSV)
            </a>
            <a href="{{ route('products.create') }}"
                class="inline-flex items-center px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs transition-colors">
                + Tambah Obat Baru
            </a>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-3.5 rounded-lg border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs">
            <div class="sm:col-span-2">
                <input type="text" name="search" value="{{ request('search') }}" 
                    placeholder="Cari nama obat, kode, barcode, rak..." 
                    class="w-full px-3 py-1.5 rounded border border-slate-300 text-xs focus:ring-1 focus:ring-slate-500 focus:outline-none">
            </div>
            <div>
                <select name="category_id" class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-1 focus:ring-slate-500 focus:outline-none">
                    <option value="">-- Semua Kategori --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="rack_location" onchange="this.form.submit()" class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-1 focus:ring-slate-500 focus:outline-none">
                    <option value="">-- Semua Rak --</option>
                    @foreach(($rackOptions ?? collect()) as $rackOpt)
                        <option value="{{ $rackOpt }}" {{ request('rack_location') === $rackOpt ? 'selected' : '' }}>{{ $rackOpt }}</option>
                    @endforeach
                    <option value="__empty__" {{ request('rack_location') === '__empty__' ? 'selected' : '' }}>Belum Diatur Rak</option>
                </select>
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="px-3 py-1.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium">Filter</button>
                <a href="{{ route('products.index') }}" class="px-2 py-1.5 text-slate-500 hover:text-slate-800">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    @php
        $acl = \App\Modules\User\Services\AccessControlService::class;
        $u = auth()->user();
        $showCat = $acl::canViewColumn($u, 'products_index', 'category');
        $showBuy = $acl::canViewColumn($u, 'products_index', 'buy_price');
        $showSell = $acl::canViewColumn($u, 'products_index', 'sell_price');
        $showMargin = $acl::canViewColumn($u, 'products_index', 'margin');
        $showStock = $acl::canViewColumn($u, 'products_index', 'stock');
        $showType = $acl::canViewColumn($u, 'products_index', 'type');
        $canManageProd = $acl::can($u, 'products.manage');
        $canDeleteProd = $acl::can($u, 'products.delete');
    @endphp
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Kode &amp; Barcode</th>
                        <th class="py-2.5 px-3">Nama Produk / Zat Aktif</th>
                        @if($showCat)<th class="py-2.5 px-3">Kategori</th>@endif
                        @if($showBuy)<th class="py-2.5 px-3 text-right">Harga Beli</th>@endif
                        @if($showSell)<th class="py-2.5 px-3 text-right">Harga Jual</th>@endif
                        @if($showMargin)<th class="py-2.5 px-3 text-center">Margin</th>@endif
                        @if($showStock)<th class="py-2.5 px-3 text-center">Total Stok</th>@endif
                        @if($showType)<th class="py-2.5 px-3 text-center">Tipe</th>@endif
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($products as $p)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-medium text-slate-900">
                                {{ $p->code }}
                                @if($p->barcode)
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $p->barcode }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                    @if($p->generic_name)
                                        <span class="text-[11px] text-slate-500 italic">{{ $p->generic_name }}</span>
                                    @endif
                                    @if($p->rack_location)
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-semibold">
                                            {{ $p->rack_location }}
                                        </span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-400 text-[10px]">
                                            Belum ada rak
                                        </span>
                                    @endif
                                </div>
                            </td>
                            @if($showCat)<td class="py-2.5 px-3 text-slate-600">{{ $p->category?->name ?? '-' }}</td>@endif
                            @if($showBuy)<td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($p->buy_price, 0, ',', '.') }}</td>@endif
                            @if($showSell)<td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($p->sell_price, 0, ',', '.') }}</td>@endif
                            @if($showMargin)
                                <td class="py-2.5 px-3 text-center">
                                    <span class="px-1.5 py-0.5 rounded text-[11px] font-mono bg-slate-100 text-slate-700">
                                        {{ number_format($p->margin_percentage, 1) }}%
                                    </span>
                                </td>
                            @endif
                            @if($showStock)
                                <td class="py-2.5 px-3 text-center font-mono font-bold">
                                    @if($p->total_stock <= $p->min_stock)
                                        <span class="text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded">{{ $p->total_stock }} {{ $p->baseUnit->code }}</span>
                                    @else
                                        <span class="text-slate-800">{{ $p->total_stock }} {{ $p->baseUnit->code }}</span>
                                    @endif
                                </td>
                            @endif
                            @if($showType)
                                <td class="py-2.5 px-3 text-center">
                                    @if($p->requires_prescription)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-800">Resep (K)</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-emerald-100 text-emerald-800">Bebas</span>
                                    @endif
                                </td>
                            @endif
                            <td class="py-2.5 px-3 text-center">
                                <div class="flex items-center justify-center space-x-1.5">
                                    @if($acl::can($u, 'inventory.stock'))
                                        <a href="{{ route('inventory.stock_card', ['product_id' => $p->id]) }}" title="Lihat Kartu Stok"
                                            class="p-1 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-100">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        </a>
                                    @endif
                                    @if($canManageProd)
                                        <a href="{{ route('products.edit', $p->id) }}" title="Edit Produk"
                                            class="p-1 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-100">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        </a>
                                    @endif
                                    @if($canDeleteProd)
                                        <form action="{{ route('products.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Hapus produk obat ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Produk" class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400 text-xs">Belum ada produk obat yang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
