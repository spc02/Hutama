@extends('layouts.app')

@section('title', 'Registrasi Pengguna / Karyawan Baru')

@section('content')
<div class="max-w-xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('users.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Pengguna
        </a>
        <h1 class="text-lg font-bold text-slate-900">Registrasi Pengguna / Karyawan Baru</h1>
        <p class="text-xs text-slate-500">Buat akun akses staf baru beserta role dan penempatan cabangnya.</p>
    </div>

    <form method="POST" action="{{ route('users.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
            <input type="text" name="name" required placeholder="Bpk. Hendra Wijaya" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Alamat Email Login <span class="text-rose-500">*</span></label>
            <input type="email" name="email" required placeholder="hendra@apotek.test" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Password Akses <span class="text-rose-500">*</span></label>
            <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Role / Peran <span class="text-rose-500">*</span></label>
                <select name="role_id" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Penempatan Cabang <span class="text-rose-500">*</span></label>
                <select name="branch_id" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->code }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('users.index') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Simpan Pengguna</button>
        </div>
    </form>
</div>
@endsection
