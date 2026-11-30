@extends('layouts.app')

@section('title', 'Shift & Rekonsiliasi Kas')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Shift &amp; Rekonsiliasi Kasir POS</h1>
            <p class="text-xs text-slate-500">Histori modal awal laci, penerimaan uang tunai, dan rekonsiliasi tutup shift.</p>
        </div>
        <div>
            @if(!$activeShift)
                <a href="{{ route('shifts.open.form') }}" class="inline-block px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
                    + Buka Shift Kasir Baru
                </a>
            @else
                <a href="{{ route('shifts.close.form', $activeShift) }}" class="inline-block px-3 py-1.5 bg-rose-700 text-white rounded text-xs font-semibold hover:bg-rose-800 transition">
                    Tutup Shift &amp; Rekonsiliasi
                </a>
            @endif
        </div>
    </div>

    <!-- Active Shift Banner -->
    @if($activeShift)
        <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-3.5 flex items-center justify-between text-xs">
            <div class="flex items-center space-x-3">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <div>
                    <span class="font-bold text-emerald-900">{{ $activeShift->shift_name }}</span>
                    @if($activeShift->staff_name)
                        <span class="ml-1.5 px-2 py-0.5 rounded bg-emerald-200/70 text-emerald-900 font-bold">{{ $activeShift->staff_name }}</span>
                    @endif
                    <span class="text-slate-600 ml-1">Sedang Berjalan</span>
                    <span class="text-slate-500 ml-2">Dimulai {{ $activeShift->started_at->format('H:i') }} WIB</span>
                </div>
            </div>
            <div class="flex items-center space-x-4 font-mono">
                <div>Modal Awal: <strong class="text-slate-900">Rp {{ number_format($activeShift->starting_cash, 0, ',', '.') }}</strong></div>
                <div>Kas Masuk: <strong class="text-emerald-700">+Rp {{ number_format($activeShift->cash_in, 0, ',', '.') }}</strong></div>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama Shift</th>
                        <th class="py-2.5 px-3">Kasir Bertugas</th>
                        <th class="py-2.5 px-3">Mulai</th>
                        <th class="py-2.5 px-3">Selesai</th>
                        <th class="py-2.5 px-3 text-right">Modal Awal</th>
                        <th class="py-2.5 px-3 text-right">Kas Masuk</th>
                        <th class="py-2.5 px-3 text-right">Kas Aktual</th>
                        <th class="py-2.5 px-3 text-right">Selisih</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($shifts as $sh)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $sh->shift_name }}</td>
                            <td class="py-2.5 px-3 font-medium">
                                <div class="font-bold text-slate-900">{{ $sh->staff_name ?: ($sh->cashier->name ?? '-') }}</div>
                                @if($sh->staff_name && $sh->cashier && $sh->staff_name !== $sh->cashier->name)
                                    <div class="text-[10px] text-slate-400">Akun: {{ $sh->cashier->name }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-mono">{{ $sh->started_at->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-3 font-mono">{{ $sh->ended_at ? $sh->ended_at->format('d/m/Y H:i') : '-' }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($sh->starting_cash, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-emerald-700">+ Rp {{ number_format($sh->cash_in, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold">{{ $sh->actual_cash !== null ? 'Rp ' . number_format($sh->actual_cash, 0, ',', '.') : '-' }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold {{ $sh->difference < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                {{ $sh->difference !== null ? ($sh->difference < 0 ? '-' : '+') . 'Rp ' . number_format(abs($sh->difference), 0, ',', '.') : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($sh->status === 'open')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 uppercase">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400 text-xs">Belum ada shift kasir tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($shifts->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $shifts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
