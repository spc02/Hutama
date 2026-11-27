@extends('layouts.app')

@section('title', 'Tambah Aktiva Tetap Baru')

@section('content')
<div class="max-w-xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Daftarkan Aktiva Tetap Baru</h1>
            <p class="text-xs text-slate-500">Hitung otomatis penyusutan metode garis lurus.</p>
        </div>
        <a href="{{ route('accounting.fixed_assets') }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white text-xs font-semibold text-slate-700">&larr; Kembali</a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form action="{{ route('accounting.fixed_assets.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Aset *</label>
                    <input type="text" name="code" value="{{ old('code', 'AST-' . rand(100, 999)) }}" required class="w-full px-3 py-2 rounded border border-slate-300 uppercase font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kategori *</label>
                    <input type="text" name="category" value="{{ old('category', 'Peralatan Apotek') }}" required class="w-full px-3 py-2 rounded border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Aktiva Tetap *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Kulkas Vaksin Medical 200L" class="w-full px-3 py-2 rounded border border-slate-300">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Perolehan *</label>
                    <input type="date" name="acquisition_date" value="{{ old('acquisition_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Harga Perolehan (Rp) *</label>
                    <input type="number" name="acquisition_cost" value="{{ old('acquisition_cost') }}" min="1" required class="w-full px-3 py-2 rounded border border-slate-300 font-mono font-bold">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Umur Ekonomis (Bulan) *</label>
                <input type="number" name="useful_life_months" value="{{ old('useful_life_months', 48) }}" min="1" required class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
            </div>
            <div class="pt-1">
                <label class="inline-flex items-center space-x-2 cursor-pointer">
                    <input type="checkbox" name="post_journal" value="1" checked class="rounded border-slate-300 text-slate-900">
                    <span class="font-semibold text-slate-700">Posting jurnal perolehan aset (Debit 1-2001 / Kredit 1-1002 Bank)</span>
                </label>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('accounting.fixed_assets') }}" class="px-4 py-2 rounded border border-slate-300 text-slate-700 font-semibold">Batal</a>
                <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">Simpan Aset Tetap</button>
            </div>
        </form>
    </div>
</div>
@endsection
