@extends('layouts.app')

@section('title', 'HR - Absensi Karyawan')

@section('content')
@php
    $currentHour = (int) now()->format('H');
    $isMorning = $currentHour < 14;
@endphp
<div class="space-y-5" x-data="{ showManualModal: false }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Absensi Karyawan</h1>
            <p class="text-xs text-slate-500">Catat jam masuk &amp; pulang karyawan per shift (Shift Pagi 07:00–14:00 &amp; Shift Siang 14:00–21:00).</p>
        </div>
        <div class="flex items-center gap-2">
            @if($canManageHr)
            <button type="button" @click="showManualModal = !showManualModal"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold transition">
                + Input Izin / Manual
            </button>
            @endif
        </div>
    </div>

    <!-- Filter Cabang & Tanggal -->
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('hr.attendances') }}" class="flex flex-wrap items-center gap-3 text-xs">
            @if($canAll)
            <div class="flex items-center gap-1.5">
                <span class="font-semibold text-slate-600">Cabang:</span>
                <select name="branch_id" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">
                    <option value="all" {{ $selectedBranchId === 'all' ? 'selected' : '' }}>Semua Cabang</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="flex items-center gap-1.5">
                <span class="font-semibold text-slate-600">Tanggal:</span>
                <input type="date" name="date" value="{{ $date }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300">
            </div>
            <div class="flex items-center gap-1.5">
                <span class="font-semibold text-slate-600">Rekap Bulan:</span>
                <input type="month" name="month" value="{{ $month }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300">
            </div>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Terapkan</button>
        </form>
    </div>

    <!-- Form Absen Masuk Cepat (1-Klik) -->
    <div class="bg-white p-4 rounded-xl border border-emerald-200 shadow-xs">
        <h2 class="text-xs font-bold text-emerald-900 mb-3 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>Absen Masuk Hari Ini ({{ now()->format('d/m/Y') }} &bull; Jam {{ now()->format('H:i') }} WIB)</span>
        </h2>
        @if($employees->isEmpty())
            <div class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-3">
                Belum ada data karyawan aktif.
                @if($canManageHr)
                    Silakan tambahkan karyawan di menu <a href="{{ route('hr.employees') }}" class="font-bold underline">HR &rarr; Karyawan</a> terlebih dahulu.
                @endif
            </div>
        @else
            <form method="POST" action="{{ route('hr.attendances.clock_in') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs items-end">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Nama Karyawan</label>
                    <select name="employee_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-semibold">
                        <option value="">-- Pilih Nama --</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->branch->name ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Jadwal Shift</label>
                    <select name="shift_name" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        @foreach($workShifts as $ws)
                            <option value="{{ $ws->label }}" {{ ($isMorning && str_contains($ws->name, 'Pagi')) || (!$isMorning && str_contains($ws->name, 'Siang')) ? 'selected' : '' }}>
                                {{ $ws->label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Catatan (Opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Tepat waktu / Ganti shift" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition">
                        Absen Masuk Sekarang
                    </button>
                </div>
            </form>
        @endif
    </div>

    <!-- Modal / Panel Input Manual (Khusus Owner/Supervisor) -->
    @if($canManageHr)
    <div x-show="showManualModal" x-cloak class="bg-slate-50 p-4 rounded-xl border border-slate-300 shadow-xs">
        <h3 class="text-xs font-bold text-slate-800 mb-3">Input Absensi Manual (Izin / Sakit / Koreksi)</h3>
        <form method="POST" action="{{ route('hr.attendances.manual') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs items-end">
            @csrf
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Karyawan</label>
                <select name="employee_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tanggal</label>
                <input type="date" name="attendance_date" value="{{ $date }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Shift</label>
                <select name="shift_name" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="Shift Pagi (07:00 - 14:00)">Shift Pagi (07:00 - 14:00)</option>
                    <option value="Shift Siang (14:00 - 21:00)">Shift Siang (14:00 - 21:00)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="hadir">Hadir</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="alpha">Alpha</option>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Simpan Manual</button>
            </div>
        </form>
    </div>
    @endif

    <!-- Daftar Absensi Tanggal Dipilih -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 font-bold text-xs text-slate-800">
            Kehadiran Tanggal {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }} ({{ $todayAttendances->count() }} Catatan)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Karyawan</th>
                        <th class="py-2.5 px-3">Cabang</th>
                        <th class="py-2.5 px-3">Shift</th>
                        <th class="py-2.5 px-3 text-center">Jam Masuk</th>
                        <th class="py-2.5 px-3 text-center">Jam Pulang</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($todayAttendances as $att)
                        @php
                            $badge = match($att->status) {
                                'hadir' => 'bg-emerald-100 text-emerald-800',
                                'terlambat' => 'bg-amber-100 text-amber-800',
                                'izin' => 'bg-blue-100 text-blue-800',
                                'sakit' => 'bg-purple-100 text-purple-800',
                                default => 'bg-rose-100 text-rose-800',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $att->employee->name ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-slate-600">{{ $att->employee->branch->name ?? '-' }}</td>
                            <td class="py-2.5 px-3">{{ $att->shift_name }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-semibold text-emerald-700">
                                {{ $att->clock_in ? $att->clock_in->format('H:i') : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-semibold text-slate-700">
                                {{ $att->clock_out ? $att->clock_out->format('H:i') : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badge }}">{{ $att->status }}</span>
                                @if($att->status === 'terlambat' && ($att->late_minutes ?? 0) > 0)
                                    <div class="text-[10px] text-amber-700 font-semibold mt-0.5">+{{ $att->late_minutes }} mnt</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                @if($att->clock_in && !$att->clock_out)
                                    <form method="POST" action="{{ route('hr.attendances.clock_out', $att) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 text-white hover:bg-rose-700 text-[11px] font-semibold">
                                            Absen Pulang
                                        </button>
                                    </form>
                                @else
                                    <span class="text-slate-400 text-[11px]">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada absensi tercatat pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Bulan Ini -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 font-bold text-xs text-slate-800">
            Riwayat Absensi Bulan {{ $month }} (100 Terakhir)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Nama Karyawan</th>
                        <th class="py-2 px-3">Cabang</th>
                        <th class="py-2 px-3">Shift</th>
                        <th class="py-2 px-3 text-center">Masuk - Pulang</th>
                        <th class="py-2 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($monthAttendances as $ma)
                        <tr>
                            <td class="py-2 px-3 font-mono">{{ $ma->attendance_date->format('d/m/Y') }}</td>
                            <td class="py-2 px-3 font-semibold text-slate-900">{{ $ma->employee->name ?? '-' }}</td>
                            <td class="py-2 px-3 text-slate-500">{{ $ma->employee->branch->name ?? '-' }}</td>
                            <td class="py-2 px-3">{{ $ma->shift_name }}</td>
                            <td class="py-2 px-3 text-center font-mono">
                                {{ $ma->clock_in ? $ma->clock_in->format('H:i') : '--:--' }} - {{ $ma->clock_out ? $ma->clock_out->format('H:i') : '--:--' }}
                            </td>
                            <td class="py-2 px-3 text-center uppercase text-[10px] font-bold">{{ $ma->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada riwayat absensi bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
