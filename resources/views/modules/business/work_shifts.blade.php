@extends('layouts.app')

@section('title', 'Master Shift Kerja')

@section('content')
<div class="space-y-5" x-data="{ editingId: null }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-lg font-bold text-slate-900">Master Shift Kerja</h1>
                <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ $shifts->count() >= $maxShifts ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $shifts->count() }} / {{ $maxShifts }} Shift
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">Atur jadwal shift kerja apotek (maksimal {{ $maxShifts }} shift). Jadwal ini otomatis muncul di menu HR &amp; Absensi.</p>
        </div>
    </div>

    <!-- Form Tambah Shift -->
    @if($shifts->count() < $maxShifts)
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <h2 class="text-xs font-bold text-slate-800 mb-3">+ Tambah Shift Baru (Sisa kuota {{ $maxShifts - $shifts->count() }} shift)</h2>
            <form method="POST" action="{{ route('work_shifts.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs items-end">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Nama Shift <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="Contoh: Shift Malam" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Jam Masuk</label>
                    <input type="time" name="start_time" value="21:00" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Jam Pulang</label>
                    <input type="time" name="end_time" value="07:00" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Toleransi Telat (Menit)</label>
                    <input type="number" name="late_tolerance_minutes" value="15" min="0" max="120" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                </div>
                <div>
                    <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition">
                        Simpan Shift
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3.5 text-xs flex items-center justify-between">
            <span><strong>Batas Maksimal Tercapai ({{ $maxShifts }}/{{ $maxShifts }} Shift):</strong> Anda sudah memiliki {{ $maxShifts }} shift. Ubah atau hapus salah satu jika ingin mengganti.</span>
        </div>
    @endif

    <!-- Daftar Shift -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 text-center w-12">No</th>
                        <th class="py-2.5 px-3">Nama Shift</th>
                        <th class="py-2.5 px-3 text-center">Jam Kerja</th>
                        <th class="py-2.5 px-3 text-center">Toleransi Telat</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @foreach($shifts as $idx => $sh)
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-3 px-3 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                            <td class="py-3 px-3 font-bold text-slate-900">{{ $sh->name }}</td>
                            <td class="py-3 px-3 text-center font-mono font-semibold text-emerald-700">{{ $sh->start_time }} - {{ $sh->end_time }}</td>
                            <td class="py-3 px-3 text-center font-mono">{{ $sh->late_tolerance_minutes }} menit</td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $sh->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $sh->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                <button type="button" @click="editingId = (editingId === {{ $sh->id }} ? null : {{ $sh->id }})"
                                    class="px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-[11px] font-semibold">
                                    Edit
                                </button>
                                @if($shifts->count() > 1)
                                    <form method="POST" action="{{ route('work_shifts.destroy', $sh) }}" class="inline ml-1" onsubmit="return confirm('Hapus shift {{ $sh->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-[11px] font-semibold">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        <tr x-show="editingId === {{ $sh->id }}" x-cloak class="bg-slate-50">
                            <td colspan="6" class="p-3">
                                <form method="POST" action="{{ route('work_shifts.update', $sh) }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-xs items-end">
                                    @csrf
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Nama Shift</label>
                                        <input type="text" name="name" value="{{ $sh->name }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Jam Masuk</label>
                                        <input type="time" name="start_time" value="{{ $sh->start_time }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Jam Pulang</label>
                                        <input type="time" name="end_time" value="{{ $sh->end_time }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Toleransi (Menit)</label>
                                        <input type="number" name="late_tolerance_minutes" value="{{ $sh->late_tolerance_minutes }}" min="0" max="120" class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
                                    </div>
                                    <div class="flex items-center gap-2 pb-1.5">
                                        <label class="inline-flex items-center gap-1">
                                            <input type="checkbox" name="is_active" value="1" {{ $sh->is_active ? 'checked' : '' }}>
                                            <span>Aktif</span>
                                        </label>
                                    </div>
                                    <div>
                                        <button type="submit" class="w-full px-3 py-1.5 rounded bg-slate-900 text-white font-semibold">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
