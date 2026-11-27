@extends('layouts.app')

@section('title', 'Tambah Supplier (PBF) Baru')

@section('content')
<div class="max-w-2xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('suppliers.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Supplier
        </a>
        <h1 class="text-lg font-bold text-slate-900">Tambah Data Supplier (PBF) Baru</h1>
        <p class="text-xs text-slate-500">Daftarkan distributor atau Pedagang Besar Farmasi resmi.</p>
    </div>

    <form method="POST" action="{{ route('suppliers.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nama Perusahaan / PBF <span class="text-rose-500">*</span></label>
            <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="PT. Kimia Farma Trading">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Kontak Person (Sales/Admin)</label>
                <input type="text" name="contact_person" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Bpk. Hendra">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">No. Telepon / WA</label>
                <input type="text" name="phone" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="081234567890">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Email Resmi</label>
                <input type="email" name="email" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="order@distributor.com">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Termin Pembayaran (Hari)</label>
                <input type="number" name="payment_term_days" value="30" min="0" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">NPWP Supplier</label>
            <input type="text" name="npwp" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="01.234.567.8-901.000">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Alamat Kantor / Gudang</label>
            <textarea name="address" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Jl. Raya Industri Farmasi No. 12..."></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('suppliers.index') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Simpan Supplier</button>
        </div>
    </form>
</div>
@endsection
