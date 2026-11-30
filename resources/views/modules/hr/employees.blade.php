@extends('layouts.app')

@section('title', 'HR - Data Karyawan')

@section('content')
<div class="space-y-5" x-data="{ editingId: null }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Data Karyawan Apotek</h1>
            <p class="text-xs text-slate-500">Kelola profil karyawan per cabang (Grabag &amp; Banyuwangi), jabatan, gaji pokok, dan tunjangan.</p>
        </div>
        @if($canAll)
        <form method="GET" action="{{ route('hr.employees') }}" class="flex items-center gap-2 text-xs">
            <select name="branch_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">
                <option value="all" {{ $selectedBranchId === 'all' ? 'selected' : '' }}>Semua Cabang</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
        </form>
        @endif
    </div>

    <!-- Form Tambah Karyawan -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
        <h2 class="text-xs font-bold text-slate-800 mb-3">+ Tambah Karyawan Baru</h2>
        <form method="POST" action="{{ route('hr.employees.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs items-end">
            @csrf
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="Contoh: Salsa" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-semibold">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Cabang Penempatan</label>
                <select name="branch_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Jabatan / Posisi</label>
                <select name="position" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="Kasir">Kasir</option>
                    <option value="Apoteker">Apoteker (APA/Pendamping)</option>
                    <option value="TTK / Asisten Apoteker">TTK / Asisten Apoteker</option>
                    <option value="Admin / Gudang">Admin / Gudang</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Shift Default</label>
                <select name="default_shift" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="Shift Pagi (07:00 - 14:00)">Shift Pagi (07:00 - 14:00)</option>
                    <option value="Shift Siang (14:00 - 21:00)">Shift Siang (14:00 - 21:00)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">No. HP / WhatsApp</label>
                <input type="text" name="phone" placeholder="08..." class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Gaji Pokok (Rp)</label>
                <input type="number" name="base_salary" value="1800000" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tunjangan / Uang Makan (Rp)</label>
                <input type="number" name="allowance" value="300000" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition">
                    Simpan Karyawan
                </button>
            </div>
        </form>
    </div>

    <!-- Daftar Karyawan -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 font-bold text-xs text-slate-800">
            Daftar Karyawan ({{ $employees->count() }} Orang)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Kode</th>
                        <th class="py-2.5 px-3">Nama &amp; Jabatan</th>
                        <th class="py-2.5 px-3">Cabang</th>
                        <th class="py-2.5 px-3">Shift Default</th>
                        <th class="py-2.5 px-3 text-right">Gaji Pokok</th>
                        <th class="py-2.5 px-3 text-right">Tunjangan</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ $emp->employee_code }}</td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $emp->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $emp->position }} @if($emp->phone) &bull; {{ $emp->phone }} @endif</div>
                            </td>
                            <td class="py-2.5 px-3 font-semibold">{{ $emp->branch->name ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-slate-600">{{ $emp->default_shift }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-semibold">Rp {{ number_format($emp->base_salary, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($emp->allowance, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $emp->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $emp->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                <button type="button" @click="editingId = (editingId === {{ $emp->id }} ? null : {{ $emp->id }})"
                                    class="px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-[11px] font-semibold">
                                    Edit
                                </button>
                            </td>
                        </tr>
                        <tr x-show="editingId === {{ $emp->id }}" x-cloak class="bg-slate-50">
                            <td colspan="8" class="p-3">
                                <form method="POST" action="{{ route('hr.employees.update', $emp) }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-xs items-end">
                                    @csrf
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Nama</label>
                                        <input type="text" name="name" value="{{ $emp->name }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Cabang</label>
                                        <select name="branch_id" class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                                            @foreach($branches as $b)
                                                <option value="{{ $b->id }}" {{ $emp->branch_id === $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Jabatan</label>
                                        <input type="text" name="position" value="{{ $emp->position }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white">
                                    </div>
                                    <input type="hidden" name="default_shift" value="{{ $emp->default_shift }}">
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Gaji Pokok</label>
                                        <input type="number" name="base_salary" value="{{ (int) $emp->base_salary }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-0.5">Tunjangan</label>
                                        <input type="number" name="allowance" value="{{ (int) $emp->allowance }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 bg-white font-mono">
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="inline-flex items-center gap-1">
                                            <input type="checkbox" name="is_active" value="1" {{ $emp->is_active ? 'checked' : '' }}>
                                            <span>Aktif</span>
                                        </label>
                                        <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white font-semibold">Simpan</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400">Belum ada data karyawan. Silakan tambahkan di form di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
