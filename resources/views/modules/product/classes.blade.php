@extends('layouts.app')

@section('title', 'Master Produk - Kelas Produk')

@section('content')
<div class="space-y-4" x-data="{
    showModal: false,
    isEdit: false,
    formAction: '{{ route('products.classes.store') }}',
    formName: '',
    formCode: '',
    formActive: true,
    openCreate() {
        this.isEdit = false;
        this.formAction = '{{ route('products.classes.store') }}';
        this.formName = '';
        this.formCode = '';
        this.formActive = true;
        this.showModal = true;
    },
    openEdit(id, name, code, active) {
        this.isEdit = true;
        this.formAction = '{{ url('/products/classes') }}/' + id;
        this.formName = name;
        this.formCode = code || '';
        this.formActive = !!active;
        this.showModal = true;
    }
}">
    @include('modules.product.partials.reference_tabs')

    <!-- Top Filter & Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('products.classes') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <div class="relative">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari kelas produk"
                    class="w-56 pl-8 pr-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 focus:ring-1 focus:ring-slate-900 focus:outline-none">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 font-medium">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua status</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                Filter
            </button>
        </form>

        @if(\App\Modules\User\Services\AccessControlService::can(auth()->user(), 'products.manage'))
            <button type="button" @click="openCreate()"
                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition shadow-xs">
                <span>+ Tambah Kelas</span>
            </button>
        @endif
    </div>

    <!-- Daftar Kelas Produk Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Daftar Kelas Produk</h2>
            <span class="px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-600">
                {{ $productClasses->total() }} kelas
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-2.5 px-4 w-12">NO.</th>
                        <th class="py-2.5 px-4">NAMA KELAS</th>
                        <th class="py-2.5 px-4">KODE</th>
                        <th class="py-2.5 px-4 text-center">PRODUK</th>
                        <th class="py-2.5 px-4 text-center">STATUS</th>
                        <th class="py-2.5 px-4 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($productClasses as $idx => $pc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-4 font-mono text-slate-500">{{ $productClasses->firstItem() + $idx }}</td>
                            <td class="py-2.5 px-4 font-bold text-slate-900">{{ $pc->name }}</td>
                            <td class="py-2.5 px-4 font-mono text-slate-600">{{ $pc->code ?: '-' }}</td>
                            <td class="py-2.5 px-4 text-center font-mono">{{ $pc->products_count }}</td>
                            <td class="py-2.5 px-4 text-center">
                                @if($pc->is_active)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1">
                                @if(\App\Modules\User\Services\AccessControlService::can(auth()->user(), 'products.manage'))
                                    <button type="button"
                                        @click="openEdit({{ $pc->id }}, @js($pc->name), @js($pc->code), {{ $pc->is_active ? 'true' : 'false' }})"
                                        class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('products.classes.destroy', $pc) }}" class="inline" onsubmit="return confirm('Hapus kelas produk ini?')">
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
                            <td colspan="6" class="py-10 text-center text-slate-400">Belum ada kelas produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($productClasses->hasPages())
            <div class="p-3 border-t border-slate-100">{{ $productClasses->links() }}</div>
        @endif
    </div>

    <!-- Modal Create / Edit Kelas Produk -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.outside="showModal = false" class="bg-white rounded-xl max-w-md w-full border border-slate-200 shadow-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900" x-text="isEdit ? 'Edit Kelas Produk' : 'Tambah Kelas Produk'"></h3>
                <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
            </div>
            <form :action="formAction" method="POST" class="p-5 space-y-3 text-xs">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kelas <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="formName" required placeholder="Contoh: Obat Paten / Generik / Fast Moving"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:ring-1 focus:ring-slate-900 focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode (Opsional)</label>
                    <input type="text" name="code" x-model="formCode" placeholder="Contoh: KLS-01"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono uppercase">
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer pt-1">
                    <input type="checkbox" name="is_active" value="1" x-model="formActive" class="rounded border-slate-300 text-emerald-600">
                    <span class="font-semibold text-slate-700">Aktif</span>
                </label>
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
