@extends('layouts.app')

@section('title', 'HR - Cuti & Izin Karyawan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Pengajuan Cuti &amp; Izin</h1>
            <p class="text-xs text-slate-500">Pengajuan cuti tahunan, izin pribadi, sakit, atau lembur karyawan beserta persetujuan Owner.</p>
        </div>
        @if($canAll)
        <form method="GET" action="{{ route('hr.leaves') }}" class="flex items-center gap-2 text-xs">
            <select name="branch_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">
                <option value="all" {{ $selectedBranchId === 'all' ? 'selected' : '' }}>Semua Cabang</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
        </form>
        @endif
    </div>

    <!-- Form Pengajuan Cuti / Izin -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
        <h2 class="text-xs font-bold text-slate-800 mb-3">Buat Pengajuan Baru</h2>
        @if($employees->isEmpty())
            <div class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-3">
                Belum ada data karyawan aktif. Tambahkan karyawan terlebih dahulu di menu HR &rarr; Karyawan.
            </div>
        @else
            <form method="POST" action="{{ route('hr.leaves.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs items-end">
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
                    <label class="block font-semibold text-slate-600 mb-1">Jenis Pengajuan</label>
                    <select name="leave_type" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="cuti">Cuti</option>
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="lembur">Lembur</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition">
                        Kirim Pengajuan
                    </button>
                </div>
                <div class="sm:col-span-5">
                    <label class="block font-semibold text-slate-600 mb-1">Alasan / Keterangan</label>
                    <input type="text" name="reason" required placeholder="Contoh: Keperluan keluarga / Sakit demam / Tukar shift" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </form>
        @endif
    </div>

    <!-- Daftar Pengajuan -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 font-bold text-xs text-slate-800">
            Daftar Pengajuan Cuti &amp; Izin
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Karyawan</th>
                        <th class="py-2.5 px-3">Jenis</th>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3 text-center">Durasi</th>
                        <th class="py-2.5 px-3">Alasan</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        @if($canApprove)
                        <th class="py-2.5 px-3 text-right">Persetujuan</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($leaves as $lv)
                        @php
                            $statusClass = match($lv->status) {
                                'approved' => 'bg-emerald-100 text-emerald-800',
                                'rejected' => 'bg-rose-100 text-rose-800',
                                default => 'bg-amber-100 text-amber-800',
                            };
                            $statusText = match($lv->status) {
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                default => 'Menunggu',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $lv->employee->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $lv->employee->branch->name ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 px-3 uppercase font-bold text-slate-700">{{ $lv->leave_type }}</td>
                            <td class="py-2.5 px-3 font-mono">
                                {{ $lv->start_date->format('d/m/Y') }}
                                @if($lv->start_date->ne($lv->end_date))
                                    s/d {{ $lv->end_date->format('d/m/Y') }}
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold">{{ $lv->total_days }} Hari</td>
                            <td class="py-2.5 px-3 max-w-xs">{{ $lv->reason }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $statusClass }}">{{ $statusText }}</span>
                            </td>
                            @if($canApprove)
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                @if($lv->status === 'pending')
                                    <form method="POST" action="{{ route('hr.leaves.status', $lv) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700 text-[11px] font-semibold">Setujui</button>
                                    </form>
                                    <form method="POST" action="{{ route('hr.leaves.status', $lv) }}" class="inline ml-1">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 text-white hover:bg-rose-700 text-[11px] font-semibold">Tolak</button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">Oleh {{ $lv->approver->name ?? 'Owner' }}</span>
                                @endif
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canApprove ? 7 : 6 }}" class="py-8 text-center text-slate-400">Belum ada pengajuan cuti atau izin.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-slate-100">
            {{ $leaves->links() }}
        </div>
    </div>
</div>
@endsection
