@extends('layouts.app')

@section('title', 'Pelayanan Kefarmasian')

@section('content')
<div class="space-y-4" x-data="{
    showModal: false,
    isEdit: false,
    formAction: '{{ route('sales.pharmacy_care.store') }}',
    formDate: '{{ date('Y-m-d') }}',
    formType: '{{ $selectedType !== 'all' ? $selectedType : 'swamedikasi' }}',
    formPatient: '',
    formComplaint: '',
    formActionTaken: '',
    formMedicine: '',
    formStaff: '{{ addslashes($staffOptions->first() ?? auth()->user()->name) }}',
    openCreate() {
        this.isEdit = false;
        this.formAction = '{{ route('sales.pharmacy_care.store') }}';
        this.formDate = '{{ date('Y-m-d') }}';
        this.formType = '{{ $selectedType !== 'all' ? $selectedType : 'swamedikasi' }}';
        this.formPatient = '';
        this.formComplaint = '';
        this.formActionTaken = '';
        this.formMedicine = '';
        this.formStaff = '{{ addslashes($staffOptions->first() ?? auth()->user()->name) }}';
        this.showModal = true;
    },
    openEdit(id, date, type, patient, complaint, actionTaken, medicine, staff) {
        this.isEdit = true;
        this.formAction = '{{ url('/sales/pharmacy-care') }}/' + id;
        this.formDate = date;
        this.formType = type;
        this.formPatient = patient;
        this.formComplaint = complaint;
        this.formActionTaken = actionTaken;
        this.formMedicine = medicine || '';
        this.formStaff = staff;
        this.showModal = true;
    }
}">
    @if($errors->any())
        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
            @foreach($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Sub-Navigation Bar -->
    <div class="bg-white rounded-xl border border-slate-200 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs shadow-xs">
        <div class="flex flex-wrap items-center gap-1">
            <span class="px-2.5 py-1.5 font-bold text-slate-900">Penjualan</span>
            <span class="text-slate-300">|</span>
            <a href="{{ route('sales.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">Daftar Penjualan</a>
            <a href="{{ route('sales.returns') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">Retur Penjualan</a>
            <a href="{{ route('sales.pharmacy_care') }}" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border-b-2 border-emerald-600 font-bold">Pelayanan Kefarmasian</a>
        </div>
        <a href="{{ route('prescriptions.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-semibold">
            Penjualan Resep &rarr;
        </a>
    </div>

    <!-- Filter & Catat Pelayanan Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('sales.pharmacy_care') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="hidden" name="type" value="{{ $selectedType }}">
            <div class="relative">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari pasien, keluhan, atau obat"
                    class="w-60 pl-8 pr-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 focus:ring-1 focus:ring-slate-900 focus:outline-none">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="date" name="start_date" value="{{ $startDate }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
            <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                Filter
            </button>
        </form>

        <button type="button" @click="openCreate()"
            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition shadow-xs">
            <span>+ Catat Pelayanan</span>
        </button>
    </div>

    <!-- Pill Filter Jenis Pelayanan -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('sales.pharmacy_care', ['type' => 'all', 'start_date' => $startDate, 'end_date' => $endDate, 'q' => $search]) }}"
            class="px-3.5 py-1.5 rounded-full border font-semibold inline-flex items-center gap-1.5 transition {{ $selectedType === 'all' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
            <span>Semua</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $selectedType === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $typeCounts['all'] }}</span>
        </a>
        @foreach($types as $tKey => $tLabel)
            <a href="{{ route('sales.pharmacy_care', ['type' => $tKey, 'start_date' => $startDate, 'end_date' => $endDate, 'q' => $search]) }}"
                class="px-3.5 py-1.5 rounded-full border font-semibold inline-flex items-center gap-1.5 transition {{ $selectedType === $tKey ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                <span>{{ $tLabel }}</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $selectedType === $tKey ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $typeCounts[$tKey] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ $selectedType === 'all' ? 'Semua Pelayanan Kefarmasian' : ($types[$selectedType] ?? 'Pelayanan') }}</h2>
            <span class="px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-600">
                {{ $records->total() }} catatan
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-2.5 px-4">TANGGAL</th>
                        <th class="py-2.5 px-4">JENIS</th>
                        <th class="py-2.5 px-4">PASIEN</th>
                        <th class="py-2.5 px-4">KELUHAN / PERTANYAAN</th>
                        <th class="py-2.5 px-4">TINDAKAN</th>
                        <th class="py-2.5 px-4">OBAT</th>
                        <th class="py-2.5 px-4">PETUGAS</th>
                        <th class="py-2.5 px-4 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($records as $rec)
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-2.5 px-4 font-mono whitespace-nowrap text-slate-600">{{ $rec->service_date?->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    {{ $types[$rec->service_type] ?? strtoupper($rec->service_type) }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4 font-bold text-slate-900">{{ $rec->patient_name }}</td>
                            <td class="py-2.5 px-4">{{ $rec->complaint }}</td>
                            <td class="py-2.5 px-4">{{ $rec->action_taken }}</td>
                            <td class="py-2.5 px-4 font-medium text-slate-800">{{ $rec->medicine_info ?: '-' }}</td>
                            <td class="py-2.5 px-4 font-semibold text-slate-700 whitespace-nowrap">{{ $rec->staff_name }}</td>
                            <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                    @click="openEdit({{ $rec->id }}, '{{ $rec->service_date?->toDateString() }}', '{{ $rec->service_type }}', @js($rec->patient_name), @js($rec->complaint), @js($rec->action_taken), @js($rec->medicine_info), @js($rec->staff_name))"
                                    class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('sales.pharmacy_care.destroy', $rec) }}" class="inline" onsubmit="return confirm('Hapus catatan pelayanan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-1 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[11px] font-semibold text-rose-700 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                Belum ada catatan pada rentang tanggal ini. Klik "Catat Pelayanan" untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="p-3 border-t border-slate-100">{{ $records->links() }}</div>
        @endif
    </div>

    <!-- Modal Catat / Edit Pelayanan Kefarmasian -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.outside="showModal = false" class="bg-white rounded-xl max-w-lg w-full border border-slate-200 shadow-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900" x-text="isEdit ? 'Edit Catatan Pelayanan' : 'Catat Pelayanan Kefarmasian'"></h3>
                <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
            </div>
            <form :action="formAction" method="POST" class="p-5 space-y-3 text-xs">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                        <input type="date" name="service_date" x-model="formDate" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Pelayanan <span class="text-rose-500">*</span></label>
                        <select name="service_type" x-model="formType" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                            @foreach($types as $tKey => $tLabel)
                                <option value="{{ $tKey }}">{{ $tLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Pasien <span class="text-rose-500">*</span></label>
                        <input type="text" name="patient_name" x-model="formPatient" list="pcCustomersList" required placeholder="Nama pasien..."
                            class="w-full px-3 py-2 rounded-lg border border-slate-300">
                        <datalist id="pcCustomersList">
                            @foreach($customers as $c)
                                <option value="{{ $c->name }}">{{ $c->name }}{{ $c->phone ? ' - '.$c->phone : '' }}</option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Petugas / Apoteker <span class="text-rose-500">*</span></label>
                        <input type="text" name="staff_name" x-model="formStaff" list="pcStaffList" required
                            class="w-full px-3 py-2 rounded-lg border border-slate-300">
                        <datalist id="pcStaffList">
                            @foreach($staffOptions as $st)
                                <option value="{{ $st }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keluhan / Pertanyaan Pasien <span class="text-rose-500">*</span></label>
                    <textarea name="complaint" x-model="formComplaint" rows="2" required placeholder="Contoh: Demam 2 hari, menanyakan dosis atau efek samping obat..."
                        class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tindakan / Edukasi Apoteker <span class="text-rose-500">*</span></label>
                    <textarea name="action_taken" x-model="formActionTaken" rows="2" required placeholder="Contoh: Edukasi cara minum, rekomendasi obat, atau pemantauan MESO..."
                        class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Obat Terkait (Opsional)</label>
                    <input type="text" name="medicine_info" x-model="formMedicine" list="pcProductsList" placeholder="Nama obat yang diberikan / dikonsulkan..."
                        class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    <datalist id="pcProductsList">
                        @foreach($products as $pr)
                            <option value="{{ $pr->name }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
