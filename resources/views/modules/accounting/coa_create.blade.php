@extends('layouts.app')

@section('title', 'Tambah Akun COA Baru')

@section('content')
<div class="max-w-xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('accounting.coa') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Akun (COA)
        </a>
        <h1 class="text-lg font-bold text-slate-900">Tambah Akun COA Baru</h1>
        <p class="text-xs text-slate-500">Buat pos rekening/kategori pembukuan baru untuk apotek.</p>
    </div>

    <form method="POST" action="{{ route('accounting.coa.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kode Akun <span class="text-rose-500">*</span></label>
                <input type="text" name="code" required placeholder="6-1005" class="w-full px-3 py-2 border border-slate-300 rounded-md font-mono focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Klasifikasi Kategori <span class="text-rose-500">*</span></label>
                <select name="category" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    <option value="asset">Aset / Harta (1-xxxx)</option>
                    <option value="liability">Kewajiban / Hutang (2-xxxx)</option>
                    <option value="equity">Ekuitas / Modal (3-xxxx)</option>
                    <option value="revenue">Pendapatan (4-xxxx)</option>
                    <option value="expense">Beban Biaya (5/6-xxxx)</option>
                </select>
            </div>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nama Akun <span class="text-rose-500">*</span></label>
            <input type="text" name="name" required placeholder="Beban Pemeliharaan Fasilitas Apotek" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Saldo Normal <span class="text-rose-500">*</span></label>
            <select name="normal_balance" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                <option value="debit">Debit</option>
                <option value="credit">Kredit</option>
            </select>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('accounting.coa') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Simpan Akun</button>
        </div>
    </form>
</div>
@endsection
