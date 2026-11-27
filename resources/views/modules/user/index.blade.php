@extends('layouts.app')

@section('title', 'Manajemen Pengguna & Hak Akses')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Manajemen Pengguna &amp; Hak Akses (RBAC)</h1>
            <p class="text-xs text-slate-500">Kelola staf apotek, kasir, apoteker, penetapan cabang, dan aktivasi akun.</p>
        </div>
        <a href="{{ route('users.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Tambah Pengguna Baru
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama & Email</th>
                        <th class="py-2.5 px-3">Role Kewenangan</th>
                        <th class="py-2.5 px-3">Penempatan Cabang</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-[11px] font-mono text-slate-400">{{ $u->email }}</div>
                            </td>
                            <td class="py-2.5 px-3">
                                @if($u->is_super_admin)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-900 text-white uppercase">Super Admin</span>
                                @else
                                    @foreach($u->roles as $role)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-800">{{ $role->name }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-medium text-slate-800">
                                {{ $u->currentBranch?->name ?? 'Cabang Pusat' }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($u->is_active)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-800">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($u->id !== auth()->id())
                                    <form action="{{ route('users.toggle', $u->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded text-[11px] font-medium {{ $u->is_active ? 'text-rose-600 hover:bg-rose-50' : 'text-emerald-600 hover:bg-emerald-50' }}">
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Sesi Anda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Belum ada data pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
