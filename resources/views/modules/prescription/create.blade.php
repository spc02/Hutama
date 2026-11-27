@extends('layouts.app')

@section('title', 'Input Resep Dokter Baru')

@section('content')
<div class="max-w-3xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('prescriptions.index') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Resep Dokter
        </a>
        <h1 class="text-lg font-bold text-slate-900">Input Resep Dokter Baru</h1>
        <p class="text-xs text-slate-500">Catat data pasien, dokter penulis resep, serta obat dan aturan pakai (Signa).</p>
    </div>

    <form method="POST" action="{{ route('prescriptions.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Pasien <span class="text-rose-500">*</span></label>
                <input type="text" name="patient_name" required placeholder="Bpk. Bambang Riyadi" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Dokter Penulis Resep <span class="text-rose-500">*</span></label>
                <select name="doctor_id" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    <option value="">-- Pilih Dokter --</option>
                    @foreach($doctors as $d)
                        <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->specialization ?? 'Dokter Umum' }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Resep <span class="text-rose-500">*</span></label>
                <input type="date" name="prescription_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border border-slate-300 rounded-md font-mono focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Usia Pasien (Thn)</label>
                <input type="number" step="1" min="0" name="patient_age" placeholder="45" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                <select name="patient_gender" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    <option value="L">Laki-Laki (L)</option>
                    <option value="P">Perempuan (P)</option>
                </select>
            </div>
        </div>

        <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/50 space-y-2.5">
            <span class="block font-bold text-slate-800">Obat &amp; Aturan Pakai (Signa)</span>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                <div class="sm:col-span-5">
                    <label class="block text-[11px] text-slate-600 mb-1">Pilih Obat <span class="text-rose-500">*</span></label>
                    <select name="items[0][product_id]" required class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded-md">
                        @foreach($products as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] text-slate-600 mb-1">Jumlah <span class="text-rose-500">*</span></label>
                    <input type="number" step="1" min="1" name="items[0][quantity_prescribed]" value="10" required class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded-md font-mono">
                </div>
                <div class="sm:col-span-5">
                    <label class="block text-[11px] text-slate-600 mb-1">Signa / Aturan Pakai <span class="text-rose-500">*</span></label>
                    <input type="text" name="items[0][dosage_instructions]" value="3 x sehari 1 tablet sesudah makan" required class="w-full px-2.5 py-2 bg-white border border-slate-300 rounded-md">
                </div>
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Alamat Pasien</label>
            <input type="text" name="patient_address" placeholder="Jl. Slamet Riyadi No. 12..." class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('prescriptions.index') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Simpan Resep</button>
        </div>
    </form>
</div>
@endsection
