@extends('layouts.app')

@section('title', 'Buka Cabang Outlet Baru')

@section('content')
<div class="max-w-2xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('branches.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Cabang
        </a>
        <h1 class="text-lg font-bold text-slate-900">Buka Cabang Outlet Apotek Baru</h1>
        <p class="text-xs text-slate-500">Tambahkan outlet cabang apotek baru beserta kode, SIA, dan alamatnya.</p>
    </div>

    <form method="POST" action="{{ route('branches.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kode Cabang <span class="text-rose-500">*</span></label>
                <input type="text" name="code" required class="w-full px-3 py-2 font-mono uppercase border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="CBG-03">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Outlet Cabang <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Apotek Hutama 3">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nomor SIA (Izin Apotek)</label>
                <input type="text" name="sia_number" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="503/456/SIA/2024">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">No. Telepon Outlet</label>
                <input type="text" name="phone" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="0271-889900">
            </div>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Alamat Lokasi Cabang</label>
            <textarea name="address" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Jl. Veteran No. 45..."></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('branches.index') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Simpan &amp; Buka Cabang</button>
        </div>
    </form>
</div>
@endsection
