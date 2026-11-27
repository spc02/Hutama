@extends('layouts.app')

@section('title', 'Audit Trail & Log Aktivitas')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Audit Trail & Log Aktivitas Sistem</h1>
            <p class="text-xs text-slate-500">Rekam jejak setiap aksi pengguna, perubahan stok, harga, login, dan transaksi penting.</p>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Waktu</th>
                        <th class="py-2.5 px-3">Pengguna</th>
                        <th class="py-2.5 px-3">Modul</th>
                        <th class="py-2.5 px-3">Aksi</th>
                        <th class="py-2.5 px-3">Uraian Aktivitas</th>
                        <th class="py-2.5 px-3 font-mono">Alamat IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ $log->created_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-slate-100 font-bold uppercase">{{ $log->module }}</span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-slate-100 uppercase">{{ $log->action }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-slate-800">{{ $log->description }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada catatan aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
