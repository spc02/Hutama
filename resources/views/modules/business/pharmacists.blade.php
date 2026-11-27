@extends('layouts.app')

@section('title', 'Data Apoteker')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Apoteker Penanggung Jawab &amp; Pendamping (APJ)</h1>
            <p class="text-xs text-slate-500">Legalitas kefarmasian: Surat Tanda Registrasi Apoteker (STRA) dan Surat Izin Praktik Apoteker (SIPA).</p>
        </div>
        <a href="{{ route('pharmacists.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Tambah Apoteker
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama Apoteker</th>
                        <th class="py-2.5 px-3">Nomor STRA</th>
                        <th class="py-2.5 px-3">Nomor SIPA</th>
                        <th class="py-2.5 px-3">Penempatan Cabang</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($pharmacists as $p)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $p->name }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $p->stra_number ?? '-' }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $p->sipa_number ?? '-' }}</td>
                            <td class="py-2.5 px-3 font-medium text-slate-800">{{ $p->branch?->name ?? 'Cabang Utama' }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800">Aktif & Berwenang</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Belum ada apoteker terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pharmacists->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $pharmacists->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
