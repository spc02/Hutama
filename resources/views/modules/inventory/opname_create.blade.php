@extends('layouts.app')

@section('title', 'Buka Sesi Stock Opname Baru')

@section('content')
<div class="max-w-xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('inventory.opname') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Daftar Sesi Opname
        </a>
        <h1 class="text-lg font-bold text-slate-900">Buka Sesi Stock Opname Baru</h1>
        <p class="text-xs text-slate-500">Sistem akan mengambil snapshot stok aktif di cabang ini untuk dicocokkan dengan fisik rak.</p>
    </div>

    <form method="POST" action="{{ route('inventory.opname.store') }}" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Tanggal Opname <span class="text-rose-500">*</span></label>
            <input type="date" name="opname_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none font-mono">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Filter Rak Penyimpanan (Opsional)</label>
            <select name="rack_location" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                <option value="all" {{ old('rack_location', 'all') === 'all' ? 'selected' : '' }}>
                    Semua Rak (Seluruh Stok Aktif Cabang)
                </option>
                @foreach($rackCounts as $rackName => $batchCount)
                    <option value="{{ $rackName }}" {{ old('rack_location') === $rackName ? 'selected' : '' }}>
                        {{ $rackName }} ({{ $batchCount }} batch aktif)
                    </option>
                @endforeach
                @if(($noRackCount ?? 0) > 0)
                    <option value="__empty__" {{ old('rack_location') === '__empty__' ? 'selected' : '' }}>
                        Belum Diatur Rak ({{ $noRackCount }} batch aktif)
                    </option>
                @endif
            </select>
            <p class="text-[11px] text-slate-400 mt-1">Pilih rak tertentu jika ingin opname bertahap per rak agar lebih cepat dan rapi.</p>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Catatan Sesi</label>
            <textarea name="notes" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none" placeholder="Opname akhir bulan rak obat tablet & sirup...">{{ old('notes') }}</textarea>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('inventory.opname') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Mulai Snapshot Stok</button>
        </div>
    </form>
</div>
@endsection
