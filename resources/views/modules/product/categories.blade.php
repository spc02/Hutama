@extends('layouts.app')

@section('title', 'Master Produk - Kategori Produk')

@section('content')
@php
    $canManageProducts = \App\Modules\User\Services\AccessControlService::can(auth()->user(), 'products.manage');
@endphp
<div class="space-y-4" x-data="{
    showModal: false,
    isEdit: false,
    formAction: '{{ route('products.categories.store') }}',
    formCode: '',
    formName: '',
    openCreate() {
        this.isEdit = false;
        this.formAction = '{{ route('products.categories.store') }}';
        this.formCode = '';
        this.formName = '';
        this.showModal = true;
    },
    openEdit(id, code, name) {
        this.isEdit = true;
        this.formAction = '{{ url('/products/categories') }}/' + id;
        this.formCode = code || '';
        this.formName = name;
        this.showModal = true;
    }
}">
    @include('modules.product.partials.reference_tabs')

    <!-- Top Filter & Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('products.categories') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <div class="relative">
                <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Cari kategori produk"
                    class="w-56 pl-8 pr-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 focus:ring-1 focus:ring-slate-900 focus:outline-none">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                Filter
            </button>
        </form>

        @if($canManageProducts)
            <button type="button" @click="openCreate()"
                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition shadow-xs">
                <span>+ Tambah Kategori</span>
            </button>
        @endif
    </div>

    <!-- Daftar Kategori Produk Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar Kategori Produk</h2>
                <p class="text-[11px] text-slate-500">Pengelompokan produk obat, vitamin, alkes, perlengkapan bayi, dll.</p>
            </div>
            <span class="px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-600">
                {{ $categories->total() }} kategori
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-2.5 px-4 w-12">NO.</th>
                        <th class="py-2.5 px-4 w-32">KODE</th>
                        <th class="py-2.5 px-4">NAMA KATEGORI</th>
                        <th class="py-2.5 px-4 text-center">PRODUK</th>
                        <th class="py-2.5 px-4 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($categories as $idx => $cat)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-4 font-mono text-slate-500">{{ $categories->firstItem() + $idx }}</td>
                            <td class="py-2.5 px-4 font-mono font-bold text-slate-900">{{ $cat->code ?: '-' }}</td>
                            <td class="py-2.5 px-4 font-semibold text-slate-900">{{ $cat->name }}</td>
                            <td class="py-2.5 px-4 text-center font-mono">{{ $cat->products_count }}</td>
                            <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1">
                                @if($canManageProducts)
                                    <button type="button"
                                        @click="openEdit({{ $cat->id }}, @js($cat->code), @js($cat->name))"
                                        class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('products.categories.destroy', $cat) }}" class="inline" onsubmit="return confirm('Hapus kategori produk ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[11px] font-semibold text-rose-700 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400">Belum ada kategori produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($categories->hasPages())
            <div class="p-3 border-t border-slate-100">{{ $categories->links() }}</div>
        @endif
    </div>

    <!-- Modal Create / Edit Kategori Produk -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.outside="showModal = false" class="bg-white rounded-xl max-w-md w-full border border-slate-200 shadow-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900" x-text="isEdit ? 'Edit Kategori Produk' : 'Tambah Kategori Produk'"></h3>
                <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
            </div>
            <form :action="formAction" method="POST" class="p-5 space-y-3 text-xs">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Kategori (Opsional)</label>
                    <input type="text" name="code" x-model="formCode" placeholder="Otomatis jika kosong (mis. KAT-01)"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono uppercase focus:ring-1 focus:ring-slate-900 focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="formName" required placeholder="Contoh: Susu & Perlengkapan Bayi"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:ring-1 focus:ring-slate-900 focus:outline-none">
                </div>
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
