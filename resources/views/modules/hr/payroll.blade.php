@extends('layouts.app')

@section('title', 'HR - Penggajian Karyawan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Penggajian Karyawan (Payroll)</h1>
            <p class="text-xs text-slate-500">Hitung gaji pokok, tunjangan, bonus/lembur, potongan kasbon, serta rekap kehadiran bulanan.</p>
        </div>
        <form method="POST" action="{{ route('hr.payroll.generate') }}" class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="period_month" value="{{ $periodMonth }}">
            <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-bold shadow-xs transition">
                + Siapkan / Hitung Gaji Bulan {{ $periodMonth }}
            </button>
        </form>
    </div>

    <!-- Filter Bulan & Cabang -->
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('hr.payroll') }}" class="flex flex-wrap items-center gap-3 text-xs">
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
                <span class="font-semibold text-slate-600">Periode Bulan:</span>
                <input type="month" name="month" value="{{ $periodMonth }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300">
            </div>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Tampilkan</button>
        </form>
    </div>

    <!-- 3 Kartu Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Anggaran Gaji ({{ $periodMonth }})</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono mt-1">Rp {{ number_format($totalNet, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-emerald-200 shadow-xs">
            <div class="text-[11px] font-semibold text-emerald-700 uppercase">Sudah Dibayar</div>
            <div class="text-xl font-extrabold text-emerald-700 font-mono mt-1">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-amber-200 shadow-xs">
            <div class="text-[11px] font-semibold text-amber-700 uppercase">Belum Dibayar (Draft)</div>
            <div class="text-xl font-extrabold text-amber-700 font-mono mt-1">Rp {{ number_format($totalDraft, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Tabel Payroll -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Karyawan</th>
                        <th class="py-2.5 px-3 text-center">Hadir / Telat</th>
                        <th class="py-2.5 px-3 text-right">Gaji Pokok</th>
                        <th class="py-2.5 px-3 text-right">Tunjangan</th>
                        <th class="py-2.5 px-3 text-right">Bonus / Lembur</th>
                        <th class="py-2.5 px-3 text-right">Potongan Kasbon</th>
                        <th class="py-2.5 px-3 text-right">Total Gaji Bersih</th>
                        <th class="py-2.5 px-3 text-center">Status &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($payrolls as $pr)
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $pr->employee->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $pr->employee->position ?? '-' }} &bull; {{ $pr->employee->branch->name ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-3 text-center font-mono">
                                <span class="font-bold text-emerald-700">{{ $pr->present_days }}</span> hr
                                @if($pr->late_days > 0)
                                    <span class="text-amber-600">({{ $pr->late_days }} telat)</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($pr->base_salary, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($pr->allowance, 0, ',', '.') }}</td>
                            @if($pr->status === 'draft')
                                <td class="py-2 px-3 text-right" colspan="2">
                                    <form method="POST" action="{{ route('hr.payroll.update', $pr) }}" class="flex items-center justify-end gap-1.5">
                                        @csrf
                                        <input type="number" name="bonus_overtime" value="{{ (int) $pr->bonus_overtime }}" title="Bonus / Lembur"
                                            class="w-24 px-2 py-1 rounded border border-slate-300 text-right font-mono text-xs">
                                        <input type="number" name="deduction_kasbon" value="{{ (int) $pr->deduction_kasbon }}" title="Potongan Kasbon"
                                            class="w-24 px-2 py-1 rounded border border-rose-300 text-right font-mono text-xs text-rose-700">
                                        <button type="submit" class="px-2 py-1 rounded bg-slate-800 text-white text-[10px] font-semibold hover:bg-slate-700">Simpan</button>
                                    </form>
                                </td>
                            @else
                                <td class="py-3 px-3 text-right font-mono text-emerald-700">+Rp {{ number_format($pr->bonus_overtime, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-mono text-rose-600">-Rp {{ number_format($pr->deduction_kasbon, 0, ',', '.') }}</td>
                            @endif
                            <td class="py-3 px-3 text-right font-mono font-extrabold text-slate-900">Rp {{ number_format($pr->net_salary, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                @if($pr->status === 'paid')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">
                                        Dibayar ({{ $pr->paid_date?->format('d/m') }})
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('hr.payroll.paid', $pr) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700 text-[11px] font-semibold">
                                            Tandai Dibayar
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400">
                                Belum ada daftar gaji untuk bulan {{ $periodMonth }}. Klik tombol <strong>"+ Siapkan / Hitung Gaji"</strong> di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
