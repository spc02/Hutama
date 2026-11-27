@extends('layouts.app')

@section('title', 'Tutup & Rekonsiliasi Shift Kasir')

@section('content')
<div class="max-w-md space-y-4">
    <div class="space-y-1">
        <a href="{{ route('shifts.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Shift &amp; Rekonsiliasi Kas
        </a>
        <h1 class="text-lg font-bold text-slate-900">Tutup &amp; Rekonsiliasi Shift Kasir</h1>
        <p class="text-xs text-slate-500">{{ $shift->shift_name }} &bull; Dimulai {{ $shift->started_at->format('d/m/Y H:i') }}</p>
    </div>

    <form action="{{ route('shifts.close', $shift->id) }}" method="POST" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
            <div class="flex justify-between"><span>Modal Awal:</span><span class="font-mono">Rp {{ number_format($shift->starting_cash, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Kas Masuk:</span><span class="font-mono text-emerald-700 font-bold">+Rp {{ number_format($shift->cash_in, 0, ',', '.') }}</span></div>
            <div class="flex justify-between font-bold border-t border-slate-200 pt-1.5"><span>Target Kas di Laci:</span><span class="font-mono">Rp {{ number_format($shift->expected_cash, 0, ',', '.') }}</span></div>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Kas Fisik Aktual di Laci (Rp) <span class="text-rose-500">*</span></label>
            <input type="number" name="actual_cash" required class="w-full px-3 py-2 rounded-md border border-slate-300 font-mono font-bold focus:outline-none">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Catatan Kasir</label>
            <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-md border border-slate-300 focus:outline-none" placeholder="Catatan selisih jika ada..."></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('shifts.index') }}" class="px-4 py-2 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 rounded-md bg-rose-700 text-white font-semibold hover:bg-rose-800">Tutup Shift</button>
        </div>
    </form>
</div>
@endsection
