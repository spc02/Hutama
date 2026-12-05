@extends('layouts.app')

@section('title', 'Pelayanan Kefarmasian')

@section('content')
<div class="space-y-4" x-data="{
    showModal: false,
    isEdit: false,
    formAction: '{{ route('sales.pharmacy_care.store') }}',
    formServiceAt: '{{ now()->format('Y-m-d\TH:i') }}',
    formType: '{{ $selectedType !== 'all' ? $selectedType : 'swamedikasi' }}',
    formPatient: '',
    formAge: '',
    formGender: '',
    formPhone: '',
    formComplaint: '',
    formAssessment: '',
    formActionTaken: '',
    formMedicine: '',
    formFollowUp: '',
    formStaff: '{{ addslashes($staffOptions->first() ?? auth()->user()->name) }}',
    typeDescriptions: {
        swamedikasi: 'Pasien datang dengan keluhan ringan dan dipilihkan obat tanpa resep.',
        pio: 'Pelayanan Informasi Obat kepada pasien, keluarga, atau tenaga kesehatan.',
        konseling: 'Konseling penggunaan obat, kepatuhan, dan edukasi terapi pasien.',
        meso: 'Monitoring Efek Samping Obat yang dialami pasien.',
        home_care: 'Kunjungan pelayanan kefarmasian ke rumah pasien.'
    },
    openCreate() {
        this.isEdit = false;
        this.formAction = '{{ route('sales.pharmacy_care.store') }}';
        this.formServiceAt = '{{ now()->format('Y-m-d\TH:i') }}';
        this.formType = '{{ $selectedType !== 'all' ? $selectedType : 'swamedikasi' }}';
        this.formPatient = '';
        this.formAge = '';
        this.formGender = '';
        this.formPhone = '';
        this.formComplaint = '';
        this.formAssessment = '';
        this.formActionTaken = '';
        this.formMedicine = '';
        this.formFollowUp = '';
        this.formStaff = '{{ addslashes($staffOptions->first() ?? auth()->user()->name) }}';
        this.showModal = true;
    },
    openEdit(id, serviceAt, type, patient, age, gender, phone, complaint, assessment, actionTaken, medicine, followUp, staff) {
        this.isEdit = true;
        this.formAction = '{{ url('/sales/pharmacy-care') }}/' + id;
        this.formServiceAt = serviceAt;
        this.formType = type;
        this.formPatient = patient;
        this.formAge = age || '';
        this.formGender = gender || '';
        this.formPhone = phone || '';
        this.formComplaint = complaint;
        this.formAssessment = assessment || '';
        this.formActionTaken = actionTaken === '-' ? '' : (actionTaken || '');
        this.formMedicine = medicine || '';
        this.formFollowUp = followUp || '';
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
                        @php
                            $editServiceAt = ($rec->service_date?->toDateString() ?? date('Y-m-d')).'T'.($rec->service_time ?: '09:00');
                        @endphp
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-2.5 px-4 font-mono whitespace-nowrap text-slate-600">
                                <div>{{ $rec->service_date?->format('d/m/Y') }}</div>
                                @if($rec->service_time)
                                    <div class="text-[10px] text-slate-400">{{ $rec->service_time }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    {{ $types[$rec->service_type] ?? strtoupper($rec->service_type) }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4">
                                <div class="font-bold text-slate-900">{{ $rec->patient_name }}</div>
                                @if($rec->patient_age || $rec->patient_gender || $rec->patient_phone)
                                    <div class="text-[10px] text-slate-500">
                                        {{ $rec->patient_age ? $rec->patient_age.' th' : '' }}
                                        {{ $rec->patient_gender ? '('.$rec->patient_gender.')' : '' }}
                                        {{ $rec->patient_phone ? '• '.$rec->patient_phone : '' }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-2.5 px-4">
                                <div>{{ $rec->complaint }}</div>
                                @if($rec->pharmacist_assessment)
                                    <div class="text-[10px] text-slate-500 mt-0.5 italic">Penilaian: {{ $rec->pharmacist_assessment }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-4">
                                <div>{{ $rec->action_taken }}</div>
                                @if($rec->follow_up_date)
                                    <div class="text-[10px] font-mono text-amber-700 mt-0.5">Tindak lanjut: {{ $rec->follow_up_date->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-4 font-medium text-slate-800">{{ $rec->medicine_info ?: '-' }}</td>
                            <td class="py-2.5 px-4 font-semibold text-slate-700 whitespace-nowrap">{{ $rec->staff_name }}</td>
                            <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                    @click="openEdit({{ $rec->id }}, '{{ $editServiceAt }}', '{{ $rec->service_type }}', @js($rec->patient_name), '{{ $rec->patient_age }}', '{{ $rec->patient_gender }}', @js($rec->patient_phone), @js($rec->complaint), @js($rec->pharmacist_assessment), @js($rec->action_taken), @js($rec->medicine_info), '{{ $rec->follow_up_date?->toDateString() }}', @js($rec->staff_name))"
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
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60">
        <div @click.outside="showModal = false" class="bg-white rounded-2xl max-w-2xl w-full border border-slate-200 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
            <!-- Emerald Header -->
            <div class="px-5 py-3.5 bg-emerald-800 text-white flex items-center justify-between">
                <h3 class="text-sm font-extrabold" x-text="isEdit ? 'Edit Catatan Pelayanan' : 'Catat Pelayanan'"></h3>
                <button type="button" @click="showModal = false" class="text-emerald-100 hover:text-white text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>

            <form :action="formAction" method="POST" class="p-5 overflow-y-auto space-y-3.5 text-xs">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <input type="hidden" name="service_type" x-model="formType">

                <!-- Pill Jenis Pelayanan + Deskripsi -->
                <div class="space-y-1.5">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($types as $tKey => $tLabel)
                            <button type="button" @click="formType = '{{ $tKey }}'"
                                :class="formType === '{{ $tKey }}' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                class="px-3.5 py-1.5 rounded-full border font-bold text-xs cursor-pointer transition">
                                {{ $tLabel }}
                            </button>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-slate-500" x-text="typeDescriptions[formType] || ''"></p>
                </div>

                <!-- Nama pasien & Waktu -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama pasien <span class="text-rose-500">*</span></label>
                        <input type="text" name="patient_name" x-model="formPatient" list="pcCustomersList" required placeholder="Nama pasien..."
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:ring-1 focus:ring-emerald-600 focus:outline-none">
                        <datalist id="pcCustomersList">
                            @foreach($customers as $c)
                                <option value="{{ $c->name }}">{{ $c->name }}{{ $c->phone ? ' - '.$c->phone : '' }}</option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Waktu <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" name="service_at" x-model="formServiceAt" required
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
                    </div>
                </div>

                <!-- Umur & Jenis kelamin -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Umur</label>
                        <input type="number" min="0" max="150" name="patient_age" x-model="formAge" placeholder="mis. 34"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis kelamin</label>
                        <select name="patient_gender" x-model="formGender" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                            <option value="">&mdash;</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>

                <!-- No. HP / WhatsApp -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="patient_phone" x-model="formPhone" placeholder="untuk tindak lanjut"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                </div>

                <!-- Keluhan pasien -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keluhan pasien <span class="text-rose-500">*</span></label>
                    <textarea name="complaint" x-model="formComplaint" rows="2" required
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:ring-1 focus:ring-emerald-600 focus:outline-none"></textarea>
                </div>

                <!-- Penilaian apoteker -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Penilaian apoteker</label>
                    <textarea name="pharmacist_assessment" x-model="formAssessment" rows="2"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white"></textarea>
                </div>

                <!-- Obat & saran yang diberikan -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Obat &amp; saran yang diberikan</label>
                    <textarea name="action_taken" x-model="formActionTaken" rows="2"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white"></textarea>
                </div>

                <!-- Obat terkait -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Obat terkait</label>
                    <input type="text" name="medicine_info" x-model="formMedicine" list="pcProductsList" placeholder="nama obat, pisahkan dengan koma"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <datalist id="pcProductsList">
                        @foreach($products as $pr)
                            <option value="{{ $pr->name }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <!-- Tindak lanjut tanggal & Petugas -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tindak lanjut tanggal</label>
                        <input type="date" name="follow_up_date" x-model="formFollowUp"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Petugas / Apoteker</label>
                        <input type="text" name="staff_name" x-model="formStaff" list="pcStaffList"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <datalist id="pcStaffList">
                            @foreach($staffOptions as $st)
                                <option value="{{ $st }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" @click="showModal = false"
                        class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
