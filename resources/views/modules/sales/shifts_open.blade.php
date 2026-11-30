@extends('layouts.app')

@section('title', 'Buka Shift Kasir Baru')

@section('content')
<div class="max-w-md space-y-4">
    <div class="space-y-1">
        <a href="{{ route('shifts.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Shift &amp; Rekonsiliasi Kas
        </a>
        <h1 class="text-lg font-bold text-slate-900">Buka Shift Kasir Baru</h1>
        <p class="text-xs text-slate-500">Masukkan nama shift dan modal uang tunai awal di laci kasir.</p>
    </div>

    <form action="{{ route('shifts.open') }}" method="POST" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        @php
            $currentHour = (int) now()->format('H');
            $isMorning = $currentHour < 14;
        @endphp
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Pilih Jadwal Shift</label>
            <select name="shift_name" class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                <option value="Shift Pagi (07:00 - 14:00)" {{ $isMorning ? 'selected' : '' }}>Shift Pagi (07:00 - 14:00)</option>
                <option value="Shift Siang (14:00 - 21:00)" {{ !$isMorning ? 'selected' : '' }}>Shift Siang (14:00 - 21:00)</option>
                <option value="Shift Lembur / Tambahan">Shift Lembur / Tambahan</option>
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nama Petugas / Kasir yang Bertugas <span class="text-rose-500">*</span></label>
            <input type="text" name="staff_name" value="{{ old('staff_name') }}" placeholder="Contoh: Salsa / Alsa / Rina" required autofocus
                class="w-full px-3 py-2 rounded-md border border-slate-300 font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
            <p class="text-[11px] text-slate-400 mt-1">Nama ini akan otomatis tercatat di nota dan laporan penilaian KPI Owner.</p>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Modal Awal Kas di Laci (Rp)</label>
            <input type="number" name="starting_cash" value="200000" required class="w-full px-3 py-2 rounded-md border border-slate-300 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('shifts.index') }}" class="px-4 py-2 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold hover:bg-slate-800">Buka Shift</button>
        </div>
    </form>
</div>
@endsection
