@extends('layouts.app')

@section('title', 'Outlet & Cabang Apotek')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Manajemen Outlet &amp; Cabang Apotek Multi-Tenant</h1>
            <p class="text-xs text-slate-500">Struktur multi-cabang dengan Surat Izin Apotek (SIA) dan gudang lokal masing-masing.</p>
        </div>
        <a href="{{ route('branches.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Tambah Cabang
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Kode Cabang</th>
                        <th class="py-2.5 px-3">Nama Outlet</th>
                        <th class="py-2.5 px-3">No. SIA (Izin Apotek)</th>
                        <th class="py-2.5 px-3">Alamat & Kontak</th>
                        <th class="py-2.5 px-3 text-center">Peran</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($branches as $br)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $br->code }}</td>
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $br->name }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $br->sia_number ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-slate-500">
                                <div>{{ $br->address }}</div>
                                <div class="text-[11px] font-mono text-slate-400">{{ $br->phone }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($br->is_main)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-900 text-white uppercase">Cabang Pusat</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 uppercase">Outlet Cabang</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800">Aktif</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada cabang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($branches->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $branches->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
