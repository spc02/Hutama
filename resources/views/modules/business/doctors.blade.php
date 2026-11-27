@extends('layouts.app')

@section('title', 'Data Dokter & Tenaga Medis')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Master Data Dokter Penulis Resep</h1>
            <p class="text-xs text-slate-500">Database dokter mitra, nomor Surat Izin Praktik (SIP), dan spesialisasi.</p>
        </div>
        <a href="{{ route('doctors.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Tambah Dokter
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama Dokter</th>
                        <th class="py-2.5 px-3">Nomor SIP</th>
                        <th class="py-2.5 px-3">Spesialisasi</th>
                        <th class="py-2.5 px-3">Telepon</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($doctors as $d)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $d->name }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $d->sip_number ?? '-' }}</td>
                            <td class="py-2.5 px-3">{{ $d->specialization ?? 'Dokter Umum' }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $d->phone ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800">Aktif</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Belum ada dokter terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($doctors->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $doctors->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
