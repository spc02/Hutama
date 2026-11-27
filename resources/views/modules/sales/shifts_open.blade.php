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
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nama Shift</label>
            <select name="shift_name" class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white focus:outline-none">
                <option value="Shift Pagi">Shift Pagi (08:00 - 15:00)</option>
                <option value="Shift Siang">Shift Siang (15:00 - 22:00)</option>
                <option value="Shift Malam">Shift Malam</option>
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Modal Awal Kas di Laci (Rp)</label>
            <input type="number" name="starting_cash" value="200000" required class="w-full px-3 py-2 rounded-md border border-slate-300 font-mono font-bold focus:outline-none">
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('shifts.index') }}" class="px-4 py-2 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 rounded-md bg-slate-900 text-white font-semibold hover:bg-slate-800">Buka Shift</button>
        </div>
    </form>
</div>
@endsection
