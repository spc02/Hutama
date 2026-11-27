@extends('layouts.app')

@section('title', 'Registrasi Apoteker (SIPA)')

@section('content')
<div class="max-w-2xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('pharmacists.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Apoteker
        </a>
        <h1 class="text-lg font-bold text-slate-900">Registrasi Apoteker Penanggung Jawab / Pendamping</h1>
        <p class="text-xs text-slate-500">Catat data STRA, SIPA, dan penempatan cabang apoteker.</p>
    </div>

    <form method="POST" action="{{ route('pharmacists.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap &amp; Gelar Apoteker <span class="text-rose-500">*</span></label>
            <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="apt. Siti Rahmawati, S.Farm">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nomor STRA <span class="text-rose-500">*</span></label>
                <input type="text" name="stra_number" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="19951010/STRA-IAI/2023">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nomor SIPA <span class="text-rose-500">*</span></label>
                <input type="text" name="sipa_number" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="503/014/SIPA/DPMPTSP/2024">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Penempatan Cabang <span class="text-rose-500">*</span></label>
                <select name="branch_id" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }} ({{ $branch->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tautkan Akun User</label>
                <select name="user_id" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    <option value="">-- Tanpa Akun User --</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">No. Kontak / WA</label>
                <input type="text" name="phone" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="082133445566">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="apoteker@apotek.com">
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('pharmacists.index') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Daftarkan Apoteker</button>
        </div>
    </form>
</div>
@endsection
