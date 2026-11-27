@extends('layouts.app')

@section('title', 'Chart of Accounts (COA)')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Bagan Akun Standar Apotek (Chart of Accounts)</h1>
            <p class="text-xs text-slate-500">Struktur rekening akuntansi untuk pencatatan otomatis transaksi penjualan, HPP, persediaan, dan hutang/piutang.</p>
        </div>
        <a href="{{ route('accounting.coa.create') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Tambah Akun (COA)
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Kode Akun</th>
                        <th class="py-2.5 px-3">Nama Akun Rekening</th>
                        <th class="py-2.5 px-3">Klasifikasi Kategori</th>
                        <th class="py-2.5 px-3 text-center">Saldo Normal</th>
                        <th class="py-2.5 px-3 text-center">Tipe Sistem</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($accounts as $acc)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $acc->code }}</td>
                            <td class="py-2.5 px-3 font-medium">{{ $acc->name }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase bg-slate-100 font-semibold">{{ $acc->category }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono uppercase text-slate-600 font-bold">{{ $acc->normal_balance }}</td>
                            <td class="py-2.5 px-3 text-center">
                                @if($acc->is_system)
                                    <span class="text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded font-medium">Auto-Post</span>
                                @else
                                    <span class="text-[10px] bg-slate-50 text-slate-500 px-1.5 py-0.5 rounded">Custom</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Belum ada bagan akun terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($accounts->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
