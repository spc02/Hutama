@extends('layouts.app')

@section('title', 'Tambah Dokter Penulis Resep Baru')

@section('content')
<div class="max-w-2xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('doctors.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Dokter
        </a>
        <h1 class="text-lg font-bold text-slate-900">Tambah Dokter Penulis Resep Baru</h1>
        <p class="text-xs text-slate-500">Daftarkan dokter mitra dan nomor SIP untuk keperluan resep apotek.</p>
    </div>

    <form method="POST" action="{{ route('doctors.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap &amp; Gelar Dokter <span class="text-rose-500">*</span></label>
            <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="dr. Ahmad Santoso, Sp.A">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nomor SIP</label>
                <input type="text" name="sip_number" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="446.1/123/SIP/2024">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Spesialisasi</label>
                <input type="text" name="specialization" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Dokter Anak / Penyakit Dalam">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">No. Kontak / HP</label>
                <input type="text" name="phone" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="081399887766">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="dr.ahmad@klinik.com">
            </div>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Alamat Tempat Praktik / Rumah Sakit</label>
            <textarea name="address" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Klinik Pratama Sehat, Jl..."></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('doctors.index') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Simpan Dokter</button>
        </div>
    </form>
</div>
@endsection
