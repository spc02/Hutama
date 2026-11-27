@extends('layouts.app')

@section('title', 'Daftarkan Pelanggan / Pasien Baru')

@section('content')
<div class="max-w-2xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('customers.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Pelanggan
        </a>
        <h1 class="text-lg font-bold text-slate-900">Daftarkan Pelanggan / Pasien Baru</h1>
        <p class="text-xs text-slate-500">Catat data pelanggan atau pasien member apotek.</p>
    </div>

    <form method="POST" action="{{ route('customers.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap Pasien / Pembeli <span class="text-rose-500">*</span></label>
            <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Ibu Rina Setiawati">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">No. WhatsApp / HP</label>
                <input type="text" name="phone" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="085712345678">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Level Member</label>
                <select name="member_level" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    <option value="reguler">Reguler</option>
                    <option value="silver">Silver</option>
                    <option value="gold">Gold</option>
                    <option value="vip">VIP Pasien Kronis</option>
                </select>
            </div>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Email</label>
            <input type="email" name="email" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="pasien@gmail.com">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Alamat Domisili</label>
            <textarea name="address" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Perum Griya Indah Blok C3..."></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('customers.index') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Daftarkan Pelanggan</button>
        </div>
    </form>
</div>
@endsection
