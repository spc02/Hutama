@extends('layouts.app')

@section('title', 'Data Supplier & PBF')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Master Data Supplier (Pedagang Besar Farmasi)</h1>
            <p class="text-xs text-slate-500">Pemasok resmi obat, alkes, syarat pembayaran tempo, dan kontak person.</p>
        </div>
        <a href="{{ route('suppliers.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Tambah Supplier
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Kode & Nama PBF</th>
                        <th class="py-2.5 px-3">Kontak Person</th>
                        <th class="py-2.5 px-3">Telepon & Email</th>
                        <th class="py-2.5 px-3">Alamat</th>
                        <th class="py-2.5 px-3 text-center">Termin Tempo</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($suppliers as $sup)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $sup->name }}</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ $sup->code }}</div>
                            </td>
                            <td class="py-2.5 px-3">{{ $sup->contact_person ?? '-' }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">
                                <div>{{ $sup->phone ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $sup->email ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-slate-500">{{ $sup->address ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-medium">{{ $sup->payment_term_days }} Hari</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800">Aktif</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada data supplier terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($suppliers->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
