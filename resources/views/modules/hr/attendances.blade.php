@extends('layouts.app')

@section('title', 'HR - Absensi Karyawan')

@section('content')
@php
    $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y');
    $hadirHariIni = $todayAttendances->whereIn('status', ['hadir', 'terlambat'])->count();
    $telatHariIni = $todayAttendances->where('status', 'terlambat')->count();
@endphp
<div class="space-y-4" x-data="{ showManualModal: false, tab: '{{ request()->has('page') ? 'riwayat' : 'rekap' }}' }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Absensi Karyawan</h1>
            <p class="text-xs text-slate-500">Pilih nama lalu klik Absen Masuk. Shift dan keterlambatan otomatis terdeteksi oleh jam.</p>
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

    <!-- Form Absen Masuk Cepat (1-Klik) -->
    <div class="bg-white p-4 rounded-xl border border-emerald-300 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="text-xs font-bold text-emerald-600 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Absen Masuk Hari Ini ({{ now()->format('d/m/Y') }} &bull; {{ now()->format('H:i') }} WIB)</span>
            </h2>
            <span class="text-[11px] text-slate-500">
                Hadir hari ini: <strong class="text-emerald-600">{{ $hadirHariIni }}</strong>
                @if($telatHariIni > 0) &bull; Telat: <strong class="text-amber-600">{{ $telatHariIni }}</strong> @endif
            </span>
        </div>
        <form method="POST" action="{{ route('hr.attendances.clock_in') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs items-end">
            @csrf
            <div>
                @if($employees->isEmpty())
                    <label class="block font-semibold text-slate-600 mb-1">Ketik Nama Anda <span class="text-rose-500">*</span></label>
                    <input type="text" name="new_employee_name" required placeholder="Contoh: Alya / Nila"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-semibold">
                @else
                    <label class="block font-semibold text-slate-600 mb-1">Nama Karyawan</label>
                    <select name="employee_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-semibold">
                        <option value="">-- Pilih Nama --</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->branch->name ?? '-' }})</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Catatan (Opsional)</label>
                <input type="text" name="notes" placeholder="Contoh: Ganti shift / Tepat waktu" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition">
                    Absen Masuk Sekarang
                </button>
            </div>
        </form>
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
                <span class="font-semibold text-slate-600">Tanggal Harian:</span>
                <input type="date" name="date" value="{{ $date }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300">
            </div>
            <div class="flex items-center gap-1.5">
                <span class="font-semibold text-slate-600">Rekap Bulan:</span>
                <input type="month" name="month" value="{{ $month }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300">
            </div>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Tampilkan</button>
        </form>
    </div>

    <!-- Input Manual (Khusus Owner/Supervisor) -->
    @if($canManageHr)
    <div x-show="showManualModal" x-cloak class="bg-white p-4 rounded-xl border border-slate-300 shadow-xs">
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
                    @foreach($workShifts as $ws)
                        <option value="{{ $ws->label }}">{{ $ws->label }}</option>
                    @endforeach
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

    <!-- Kehadiran Hari Ini -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
            <span class="font-bold text-xs text-slate-800">Kehadiran Tanggal {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</span>
            <span class="text-[11px] font-mono text-slate-500">{{ $todayAttendances->count() }} Catatan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Karyawan</th>
                        <th class="py-2.5 px-3">Shift Otomatis</th>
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
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $att->employee->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $att->employee->branch->name ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-slate-700">{{ $att->shift_name }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-emerald-700">
                                {{ $att->clock_in ? $att->clock_in->format('H:i') : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-semibold text-slate-700">
                                {{ $att->clock_out ? $att->clock_out->format('H:i') : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badge }}">{{ $att->status }}</span>
                                @if($att->status === 'terlambat' && ($att->late_minutes ?? 0) > 0)
                                    <span class="ml-1 text-[10px] font-mono font-bold text-amber-600">+{{ $att->late_minutes }}m</span>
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
                        <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada absensi tercatat pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab Ringan: Rekap Bulanan vs Riwayat Harian (Pagination 15/halaman -> Zero Lag) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 bg-slate-50/60 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1">
                <button type="button" @click="tab = 'rekap'"
                    :class="tab === 'rekap' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition">
                    Rekap Bulan {{ $monthLabel }} ({{ $monthlyEmployeeSummary->count() }} Orang)
                </button>
                <button type="button" @click="tab = 'riwayat'"
                    :class="tab === 'riwayat' ? 'border-emerald-600 text-emerald-700 bg-white font-bold shadow-2xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="px-3.5 py-2 text-xs rounded-t-lg border-b-2 transition">
                    Riwayat Harian ({{ $monthAttendances->total() }})
                </button>
            </div>
        </div>

        <!-- Tab 1: Rekap Per Karyawan (Ringkas & Super Cepat) -->
        <div x-show="tab === 'rekap'" class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama Karyawan</th>
                        <th class="py-2.5 px-3">Cabang</th>
                        <th class="py-2.5 px-3 text-center">Tepat Waktu</th>
                        <th class="py-2.5 px-3 text-center">Terlambat</th>
                        <th class="py-2.5 px-3 text-center">Total Menit Telat</th>
                        <th class="py-2.5 px-3 text-center">Izin / Sakit</th>
                        <th class="py-2.5 px-3 text-center">Total Masuk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($monthlyEmployeeSummary as $ms)
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $ms['name'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $ms['position'] }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-slate-600">{{ $ms['branch_name'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold text-emerald-700">{{ $ms['hadir'] }} hr</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold {{ $ms['telat'] > 0 ? 'text-amber-600' : 'text-slate-400' }}">{{ $ms['telat'] }}x</td>
                            <td class="py-2.5 px-3 text-center font-mono {{ $ms['late_minutes'] > 0 ? 'text-amber-600 font-semibold' : 'text-slate-400' }}">
                                {{ $ms['late_minutes'] > 0 ? $ms['late_minutes'] . ' menit' : '-' }}
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono text-blue-700">{{ $ms['izin_sakit'] }} hr</td>
                            <td class="py-2.5 px-3 text-center font-mono font-extrabold text-slate-900">{{ $ms['total_masuk'] }} hr</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada data karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tab 2: Riwayat Harian (Pagination 15 baris/halaman) -->
        <div x-show="tab === 'riwayat'" x-cloak>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">Nama Karyawan</th>
                            <th class="py-2.5 px-3">Shift</th>
                            <th class="py-2.5 px-3 text-center">Masuk - Pulang</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($monthAttendances as $ma)
                            @php
                                $maBadge = match($ma->status) {
                                    'hadir' => 'bg-emerald-100 text-emerald-800',
                                    'terlambat' => 'bg-amber-100 text-amber-800',
                                    'izin' => 'bg-blue-100 text-blue-800',
                                    'sakit' => 'bg-purple-100 text-purple-800',
                                    default => 'bg-rose-100 text-rose-800',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/75">
                                <td class="py-2.5 px-3 font-mono">{{ $ma->attendance_date->format('d/m/Y') }}</td>
                                <td class="py-2.5 px-3">
                                    <span class="font-bold text-slate-900">{{ $ma->employee->name ?? '-' }}</span>
                                    <span class="text-[11px] text-slate-500 ml-1">({{ $ma->employee->branch->name ?? '-' }})</span>
                                </td>
                                <td class="py-2.5 px-3">{{ $ma->shift_name }}</td>
                                <td class="py-2.5 px-3 text-center font-mono">
                                    {{ $ma->clock_in ? $ma->clock_in->format('H:i') : '--:--' }} - {{ $ma->clock_out ? $ma->clock_out->format('H:i') : '--:--' }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $maBadge }}">{{ $ma->status }}</span>
                                    @if($ma->status === 'terlambat' && ($ma->late_minutes ?? 0) > 0)
                                        <span class="ml-1 text-[10px] font-mono font-bold text-amber-600">+{{ $ma->late_minutes }}m</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada riwayat absensi bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-t border-slate-100">
                {{ $monthAttendances->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
