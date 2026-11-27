@extends('layouts.app')

@section('title', 'Data Pelanggan & Pasien')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Master Data Pelanggan &amp; Pasien Apotek</h1>
            <p class="text-xs text-slate-500">Database kontak pelanggan, histori transaksi, level membership, dan loyalty point.</p>
        </div>
        <a href="{{ route('customers.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Tambah Pelanggan
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Kode & Nama</th>
                        <th class="py-2.5 px-3">No. Telepon / WhatsApp</th>
                        <th class="py-2.5 px-3">Alamat</th>
                        <th class="py-2.5 px-3 text-center">Level Member</th>
                        <th class="py-2.5 px-3 text-center">Poin Loyalitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($customers as $c)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $c->name }}</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ $c->code ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $c->phone ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-slate-500">{{ $c->address ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase bg-slate-100 font-bold">{{ $c->member_level }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-900">{{ $c->loyalty_points }} Pts</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Belum ada pelanggan terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($customers->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $customers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
